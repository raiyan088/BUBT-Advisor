<?php
require __DIR__ . '/../db.php';
check_login('student');

$user_id = $_SESSION['user_id'];
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];
$selected = isset($flash['data']['selected']) ? array_map('intval', $flash['data']['selected']) : null;

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$user_id]);
$me = $st->fetch();
$max_credits = get_max_credits($me['cgpa']);

$st = $pdo->prepare('SELECT * FROM plans WHERE student_id = ? AND semester = ? ORDER BY id DESC LIMIT 1');
$st->execute([$user_id, SEMESTER]);
$course_set = $st->fetch();
$editable = !$course_set || $course_set['status'] == 'Draft' || $course_set['status'] == 'Revision Required';

$st = $pdo->prepare('SELECT course_id FROM completed_courses WHERE user_id = ?');
$st->execute([$user_id]);
$done = $st->fetchAll(PDO::FETCH_COLUMN);

$courses = $pdo->query('SELECT c.*, p.code AS prereq_code FROM courses c LEFT JOIN courses p ON c.prereq_id = p.id WHERE c.offered = 1 ORDER BY c.code')->fetchAll();
$offered = [];
foreach ($courses as $c) {
    $offered[$c['id']] = $c;
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $ids = $_POST['course_ids'] ?? [];
    if (!is_array($ids)) {
        $ids = [];
    }
    $ids = array_values(array_unique(array_map('intval', $ids)));
    $selected = $ids;

    if (!$editable) {
        $error = 'This course selection can no longer be edited';
    } elseif ($action != 'save' && $action != 'submit') {
        $error = 'Invalid action';
    } elseif ($action == 'submit' && !$me['advisor_id']) {
        $error = 'You have no advisor assigned yet. Please contact the admin';
    } else {
        $total = 0;
        $slots = [];
        foreach ($ids as $cid) {
            if (!isset($offered[$cid])) {
                $error = 'A selected course is not offered in ' . SEMESTER;
                break;
            }
            $c = $offered[$cid];
            if (in_array($cid, $done)) {
                $error = $c['code'] . ' is already completed';
                break;
            }
            if ($c['prereq_id'] && !in_array($c['prereq_id'], $done)) {
                $error = $c['code'] . ' needs prerequisite ' . $c['prereq_code'];
                break;
            }
            $key = $c['day'] . '|' . $c['time_slot'];
            if (isset($slots[$key])) {
                $error = 'Time clash between ' . $slots[$key] . ' and ' . $c['code'];
                break;
            }
            $slots[$key] = $c['code'];
            $total += $c['credits'];
        }
        if ($error == '' && $total < 9) {
            $error = 'Total credits must be at least 9 (now ' . $total . ')';
        } elseif ($error == '' && $total > $max_credits) {
            $error = 'Total credits cannot be more than ' . $max_credits . ' for your CGPA (now ' . $total . ')';
        }

        if ($error == '') {
            $status = $action == 'submit' ? 'Submitted' : 'Draft';
            if (!$course_set) {
                $st = $pdo->prepare('INSERT INTO plans (student_id, semester, status, total_credits) VALUES (?, ?, ?, ?)');
                $st->execute([$user_id, SEMESTER, $status, $total]);
                $course_set_id = $pdo->lastInsertId();
            } else {
                $course_set_id = $course_set['id'];
                $st = $pdo->prepare('UPDATE plans SET status = ?, total_credits = ? WHERE id = ?');
                $st->execute([$status, $total, $course_set_id]);
            }
            $st = $pdo->prepare('DELETE FROM plan_courses WHERE plan_id = ?');
            $st->execute([$course_set_id]);
            foreach ($ids as $cid) {
                $st = $pdo->prepare('INSERT INTO plan_courses (plan_id, course_id) VALUES (?, ?)');
                $st->execute([$course_set_id, $cid]);
            }
            if ($action == 'submit') {
                add_notification($me['advisor_id'], $me['name'] . ' submitted courses for review');
                $msg = 'Course list submitted to your advisor';
            } else {
                $msg = 'Course list saved as Draft';
            }
            $selected = null;
            $st = $pdo->prepare('SELECT * FROM plans WHERE id = ?');
            $st->execute([$course_set_id]);
            $course_set = $st->fetch();
            $editable = $course_set['status'] == 'Draft' || $course_set['status'] == 'Revision Required';
        }
    }
    flash_redirect('course.php', $msg, $error, $error != '' ? ['selected' => $ids] : []);
}

if ($selected === null) {
    $selected = [];
    if ($course_set) {
        $st = $pdo->prepare('SELECT course_id FROM plan_courses WHERE plan_id = ?');
        $st->execute([$course_set['id']]);
        $selected = array_map('intval', $st->fetchAll(PDO::FETCH_COLUMN));
    }
}

$advisor_name = '';
if ($me['advisor_id']) {
    $st = $pdo->prepare('SELECT name FROM users WHERE id = ?');
    $st->execute([$me['advisor_id']]);
    $advisor_name = $st->fetchColumn();
}

$page_title = 'My Course';
require __DIR__ . '/../header.php';
?>
<h2>My Course - <?php echo h(SEMESTER); ?></h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<div class='box'>
    <p>Student: <b><?php echo h($me['name']); ?></b> (<?php echo h($me['student_id']); ?>) | CGPA: <b><?php echo h($me['cgpa']); ?></b></p>
    <p>Credit limit: minimum <b>9</b>, maximum <b><?php echo h($max_credits); ?></b> | Advisor: <b><?php echo $advisor_name != '' ? h($advisor_name) : 'Not assigned'; ?></b></p>
    <p>Course status: <b><?php echo $course_set ? h($course_set['status']) : 'No course selected yet'; ?></b></p>
    <?php if (!$editable) { ?>
        <p>This course selection cannot be edited now. You can edit only when the status is Draft or Revision Required.</p>
    <?php } ?>
</div>

<form method='post' action='course.php' id='course_form' data-max='<?php echo h($max_credits); ?>' data-min='9'>
    <input type='hidden' name='course_set_id' value='<?php echo $course_set ? (int)$course_set['id'] : 0; ?>'>
    <table>
        <tr>
            <th>Select</th>
            <th>Code</th>
            <th>Title</th>
            <th>Credits</th>
            <th>Day</th>
            <th>Time Slot</th>
            <th>Prerequisite</th>
            <th>State</th>
        </tr>
        <?php foreach ($courses as $c) {
            $state = 'Available';
            if (in_array($c['id'], $done)) {
                $state = 'Completed';
            } elseif ($c['prereq_id'] && !in_array($c['prereq_id'], $done)) {
                $state = 'Locked';
            }
            $disabled = $state != 'Available' || !$editable;
        ?>
        <tr<?php echo $state != 'Available' ? " class='locked'" : ''; ?>>
            <td><input type='checkbox' class='course_box' name='course_ids[]' value='<?php echo (int)$c['id']; ?>' data-credits='<?php echo h($c['credits']); ?>' data-day='<?php echo h($c['day']); ?>' data-slot='<?php echo h($c['time_slot']); ?>' data-code='<?php echo h($c['code']); ?>'<?php echo in_array((int)$c['id'], $selected) ? ' checked' : ''; ?><?php echo $disabled ? ' disabled' : ''; ?>></td>
            <td><?php echo h($c['code']); ?></td>
            <td><?php echo h($c['title']); ?></td>
            <td><?php echo h($c['credits']); ?></td>
            <td><?php echo h($c['day']); ?></td>
            <td><?php echo h($c['time_slot']); ?></td>
            <td><?php echo h($c['prereq_code']); ?></td>
            <td><?php echo h($state); ?></td>
        </tr>
        <?php } ?>
        <?php if (count($courses) == 0) { ?>
        <tr><td colspan='8'>No offered courses</td></tr>
        <?php } ?>
    </table>

    <p>Selected credits: <b id='live_total'>0.0</b></p>
    <div id='live_warning' class='msg warning' style='display:none'></div>

    <?php if ($editable) { ?>
        <button type='submit' name='action' value='save'>Save as Draft</button>
        <button type='submit' name='action' value='submit' class='green'>Submit to Advisor</button>
    <?php } ?>
</form>
<script src='../js/course.js'></script>
<?php require __DIR__ . '/../footer.php'; ?>
