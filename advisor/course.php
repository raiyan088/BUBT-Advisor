<?php
require __DIR__ . '/../db.php';
check_login('advisor');

$advisor_id = $_SESSION['user_id'];
$statuses = ['Submitted', 'Under Review', 'Revision Required', 'Approved'];
$msg = '';
$error = '';
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
$course_set_id = (int)($_GET['course_set_id'] ?? $_POST['course_set_id'] ?? 0);
$course_set = null;
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];

if ($course_set_id > 0) {
    $st = $pdo->prepare('SELECT p.*, u.name AS student_name, u.student_id AS student_number, u.cgpa FROM plans p JOIN users u ON p.student_id = u.id WHERE p.id = ? AND u.advisor_id = ? AND p.status <> ?');
    $st->execute([$course_set_id, $advisor_id, 'Draft']);
    $course_set = $st->fetch();
    if (!$course_set) {
        $error = 'Course not found';
    }
}

if ($course_set && $course_set['status'] == 'Submitted') {
    $st = $pdo->prepare('UPDATE plans SET status = ? WHERE id = ?');
    $st->execute(['Under Review', $course_set['id']]);
    $course_set['status'] = 'Under Review';
}

if ($course_set && $_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $comment = trim($_POST['comment'] ?? '');

    if ($action == 'approve' || $action == 'revise') {
        if ($course_set['status'] != 'Under Review') {
            $error = 'Only a course list that is Under Review can be approved or sent for revision';
        } elseif ($action == 'revise' && $comment == '') {
            $error = 'Comment is required to request a revision';
        } else {
            $new_status = $action == 'approve' ? 'Approved' : 'Revision Required';
            $st = $pdo->prepare('UPDATE plans SET status = ? WHERE id = ?');
            $st->execute([$new_status, $course_set['id']]);
            if ($comment != '') {
                $st = $pdo->prepare('INSERT INTO comments (plan_id, advisor_id, comment) VALUES (?, ?, ?)');
                $st->execute([$course_set['id'], $advisor_id, $comment]);
                add_notification($course_set['student_id'], 'New comment on your course list from your advisor');
            }
            if ($action == 'approve') {
                add_notification($course_set['student_id'], 'Your course list has been approved');
                $msg = 'Course list approved';
            } else {
                add_notification($course_set['student_id'], 'Your advisor requested a revision of your course list');
                $msg = 'Revision requested';
            }
            $course_set['status'] = $new_status;
        }
    } elseif ($action == 'comment') {
        if ($comment == '') {
            $error = 'Please write a comment';
        } else {
            $st = $pdo->prepare('INSERT INTO comments (plan_id, advisor_id, comment) VALUES (?, ?, ?)');
            $st->execute([$course_set['id'], $advisor_id, $comment]);
            add_notification($course_set['student_id'], 'New comment on your course list from your advisor');
            $msg = 'Comment added';
        }
    } else {
        $error = 'Invalid action';
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    flash_redirect('course.php' . ($course_set_id > 0 ? '?course_set_id=' . $course_set_id : ''), $msg, $error);
}

$page_title = 'Student Course';
require __DIR__ . '/../header.php';
?>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<?php if ($course_set) {
    $st = $pdo->prepare('SELECT c.* FROM plan_courses pc JOIN courses c ON c.id = pc.course_id WHERE pc.plan_id = ? ORDER BY c.code');
    $st->execute([$course_set['id']]);
    $list = $st->fetchAll();
    $st = $pdo->prepare('SELECT cm.*, u.name AS advisor_name FROM comments cm JOIN users u ON cm.advisor_id = u.id WHERE cm.plan_id = ? ORDER BY cm.id DESC');
    $st->execute([$course_set['id']]);
    $comments = $st->fetchAll();
?>
<h2>Review Course #<?php echo (int)$course_set['id']; ?></h2>
<div class='box'>
    <p>Student: <b><?php echo h($course_set['student_name']); ?></b> (<?php echo h($course_set['student_number']); ?>) | CGPA: <b><?php echo h($course_set['cgpa']); ?></b></p>
    <p>Semester: <b><?php echo h($course_set['semester']); ?></b> | Total credits: <b><?php echo h($course_set['total_credits']); ?></b></p>
    <p>Status: <span class='status <?php echo h($course_set['status']); ?>'><?php echo h($course_set['status']); ?></span></p>
</div>

<table>
    <tr>
        <th>Code</th>
        <th>Title</th>
        <th>Credits</th>
        <th>Day</th>
        <th>Time Slot</th>
    </tr>
    <?php foreach ($list as $c) { ?>
    <tr>
        <td><?php echo h($c['code']); ?></td>
        <td><?php echo h($c['title']); ?></td>
        <td><?php echo h($c['credits']); ?></td>
        <td><?php echo h($c['day']); ?></td>
        <td><?php echo h($c['time_slot']); ?></td>
    </tr>
    <?php } ?>
</table>

<form method='post' action='course.php?course_set_id=<?php echo (int)$course_set['id']; ?>' class='box'>
    <input type='hidden' name='course_set_id' value='<?php echo (int)$course_set['id']; ?>'>
    <label>Comment</label>
    <textarea name='comment' rows='3'></textarea>
    <?php if ($course_set['status'] == 'Under Review') { ?>
        <button type='submit' name='action' value='approve' class='green'>Approve</button>
        <button type='submit' name='action' value='revise' class='red'>Request Revision</button>
    <?php } ?>
    <button type='submit' name='action' value='comment'>Add Comment Only</button>
    <a href='course.php' class='btn gray'>Back to list</a>
</form>

<h3>Comments</h3>
<?php if (count($comments) == 0) { ?>
    <p>No comments yet</p>
<?php } ?>
<?php foreach ($comments as $cm) { ?>
    <p><b><?php echo h($cm['advisor_name']); ?></b> (<?php echo h($cm['created_at']); ?>): <?php echo h($cm['comment']); ?></p>
<?php } ?>

<?php } else {
    $sql = 'SELECT p.*, u.name AS student_name, u.student_id AS student_number FROM plans p JOIN users u ON p.student_id = u.id WHERE u.advisor_id = ? AND p.status <> ?';
    $params = [$advisor_id, 'Draft'];
    if ($q != '') {
        $sql .= ' AND (u.name LIKE ? OR u.student_id LIKE ?)';
        $params[] = '%' . $q . '%';
        $params[] = '%' . $q . '%';
    }
    if (in_array($status, $statuses)) {
        $sql .= ' AND p.status = ?';
        $params[] = $status;
    }
    $sql .= ' ORDER BY p.id DESC';
    $st = $pdo->prepare($sql);
    $st->execute($params);
    $course_sets = $st->fetchAll();
?>
<h2>Student Course</h2>
<form method='get' action='course.php' class='box'>
    <div class='row'>
        <div>
            <label>Search by name or student ID</label>
            <input type='text' name='q' value='<?php echo h($q); ?>'>
        </div>
        <div>
            <label>Status</label>
            <select name='status'>
                <option value=''>All</option>
                <?php foreach ($statuses as $s) { ?>
                    <option value='<?php echo h($s); ?>'<?php echo $status == $s ? ' selected' : ''; ?>><?php echo h($s); ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
    <button type='submit'>Filter</button>
    <a href='course.php' class='btn gray'>Reset</a>
</form>

<table>
    <tr>
        <th>Course</th>
        <th>Student</th>
        <th>Student ID</th>
        <th>Semester</th>
        <th>Credits</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($course_sets as $p) { ?>
    <tr>
        <td><?php echo (int)$p['id']; ?></td>
        <td><?php echo h($p['student_name']); ?></td>
        <td><?php echo h($p['student_number']); ?></td>
        <td><?php echo h($p['semester']); ?></td>
        <td><?php echo h($p['total_credits']); ?></td>
        <td><span class='status <?php echo h($p['status']); ?>'><?php echo h($p['status']); ?></span></td>
        <td><a href='course.php?course_set_id=<?php echo (int)$p['id']; ?>' class='btn'>Review</a></td>
    </tr>
    <?php } ?>
    <?php if (count($course_sets) == 0) { ?>
    <tr><td colspan='7'>No courses found</td></tr>
    <?php } ?>
</table>
<?php } ?>
<?php require __DIR__ . '/../footer.php'; ?>
