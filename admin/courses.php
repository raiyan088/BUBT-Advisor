<?php
require __DIR__ . '/../db.php';
check_login('admin');

$msg = '';
$error = '';
$days = ['SAT', 'SUN', 'MON', 'TUE', 'WED', 'THR', 'FRI'];
$slots = ['08:00 AM-09:15 AM', '09:15 AM-10:30 AM', '03:15 PM-04:30 PM', '05:45 PM-07:00 PM'];
$edit_id = (int)($_GET['edit'] ?? 0);
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add' || $action == 'update') {
        $id = (int)($_POST['id'] ?? 0);
        $code = trim($_POST['code'] ?? '');
        $title = trim($_POST['title'] ?? '');
        $credits = trim($_POST['credits'] ?? '');
        $day = $_POST['day'] ?? '';
        $time_slot = $_POST['time_slot'] ?? '';
        $prereq_id = (int)($_POST['prereq_id'] ?? 0);
        $offered = isset($_POST['offered']) ? 1 : 0;

        if ($action == 'update') {
            $edit_id = $id;
        }

        if ($code == '' || $title == '') {
            $error = 'Code and title are required';
        } elseif (!is_numeric($credits) || $credits <= 0 || $credits > 6) {
            $error = 'Credits must be a number between 0.5 and 6';
        } elseif (!in_array($day, $days)) {
            $error = 'Invalid day';
        } elseif (!in_array($time_slot, $slots)) {
            $error = 'Invalid time slot';
        } elseif ($action == 'update' && $prereq_id == $id) {
            $error = 'A course cannot be its own prerequisite';
        } else {
            $st = $pdo->prepare('SELECT id FROM courses WHERE code = ? AND id <> ?');
            $st->execute([$code, $action == 'update' ? $id : 0]);
            if ($st->fetch()) {
                $error = 'This course code already exists';
            } else {
                $prereq = null;
                if ($prereq_id > 0) {
                    $st = $pdo->prepare('SELECT id FROM courses WHERE id = ?');
                    $st->execute([$prereq_id]);
                    if ($st->fetch()) {
                        $prereq = $prereq_id;
                    } else {
                        $error = 'Prerequisite course not found';
                    }
                }
                if ($error == '') {
                    if ($action == 'add') {
                        $st = $pdo->prepare('INSERT INTO courses (code, title, credits, day, time_slot, prereq_id, offered) VALUES (?, ?, ?, ?, ?, ?, ?)');
                        $st->execute([$code, $title, $credits, $day, $time_slot, $prereq, $offered]);
                        $msg = 'Course added';
                    } else {
                        $st = $pdo->prepare('UPDATE courses SET code = ?, title = ?, credits = ?, day = ?, time_slot = ?, prereq_id = ?, offered = ? WHERE id = ?');
                        $st->execute([$code, $title, $credits, $day, $time_slot, $prereq, $offered, $id]);
                        $msg = 'Course updated';
                        $edit_id = 0;
                    }
                }
            }
        }
    }

    if ($action == 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $st = $pdo->prepare('SELECT COUNT(*) FROM courses WHERE prereq_id = ?');
        $st->execute([$id]);
        $used_prereq = $st->fetchColumn();
        $st = $pdo->prepare('SELECT COUNT(*) FROM plan_courses WHERE course_id = ?');
        $st->execute([$id]);
        $used_course_set = $st->fetchColumn();

        if ($used_prereq > 0) {
            $error = 'Cannot delete: this course is a prerequisite of another course';
        } elseif ($used_course_set > 0) {
            $error = 'Cannot delete: this course is used in a student course list';
        } else {
            $st = $pdo->prepare('DELETE FROM completed_courses WHERE course_id = ?');
            $st->execute([$id]);
            $st = $pdo->prepare('DELETE FROM courses WHERE id = ?');
            $st->execute([$id]);
            $msg = 'Course deleted';
        }
    }
    $keep = [];
    if ($error != '' && ($action == 'add' || $action == 'update')) {
        $keep = ['id' => (int)($_POST['id'] ?? 0), 'code' => trim($_POST['code'] ?? ''), 'title' => trim($_POST['title'] ?? ''), 'credits' => trim($_POST['credits'] ?? ''), 'day' => $_POST['day'] ?? '', 'time_slot' => $_POST['time_slot'] ?? '', 'prereq_id' => (int)($_POST['prereq_id'] ?? 0), 'offered' => isset($_POST['offered']) ? 1 : 0];
    }
    flash_redirect('courses.php' . ($edit_id > 0 ? '?edit=' . $edit_id : ''), $msg, $error, $keep);
}

$form = ['id' => 0, 'code' => '', 'title' => '', 'credits' => '3.0', 'day' => 'SAT', 'time_slot' => $slots[0], 'prereq_id' => 0, 'offered' => 1];
if ($edit_id > 0) {
    $st = $pdo->prepare('SELECT * FROM courses WHERE id = ?');
    $st->execute([$edit_id]);
    $row = $st->fetch();
    if ($row) {
        $form = $row;
        $form['prereq_id'] = (int)$row['prereq_id'];
    }
}

if (count($flash['data']) > 0) {
    $form = array_merge($form, $flash['data']);
}

$all_courses = $pdo->query('SELECT id, code, title FROM courses ORDER BY code')->fetchAll();
$list = $pdo->query('SELECT c.*, p.code AS prereq_code FROM courses c LEFT JOIN courses p ON c.prereq_id = p.id ORDER BY c.code')->fetchAll();

$page_title = 'Manage Courses';
require __DIR__ . '/../header.php';
?>
<h2>Manage Courses</h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<form method='post' action='courses.php' class='box'>
    <h3><?php echo $form['id'] > 0 ? 'Edit Course' : 'Add Course'; ?></h3>
    <input type='hidden' name='action' value='<?php echo $form['id'] > 0 ? 'update' : 'add'; ?>'>
    <input type='hidden' name='id' value='<?php echo (int)$form['id']; ?>'>
    <div class='row'>
        <div>
            <label>Code</label>
            <input type='text' name='code' value='<?php echo h($form['code']); ?>' required>
        </div>
        <div>
            <label>Title</label>
            <input type='text' name='title' value='<?php echo h($form['title']); ?>' required>
        </div>
        <div>
            <label>Credits</label>
            <input type='number' name='credits' step='0.5' min='0.5' max='6' value='<?php echo h($form['credits']); ?>' required>
        </div>
    </div>
    <div class='row'>
        <div>
            <label>Day</label>
            <select name='day'>
                <?php foreach ($days as $d) { ?>
                    <option value='<?php echo h($d); ?>'<?php echo $form['day'] == $d ? ' selected' : ''; ?>><?php echo h($d); ?></option>
                <?php } ?>
            </select>
        </div>
        <div>
            <label>Time Slot</label>
            <select name='time_slot'>
                <?php foreach ($slots as $s) { ?>
                    <option value='<?php echo h($s); ?>'<?php echo $form['time_slot'] == $s ? ' selected' : ''; ?>><?php echo h($s); ?></option>
                <?php } ?>
            </select>
        </div>
        <div>
            <label>Prerequisite</label>
            <select name='prereq_id'>
                <option value='0'>-- None --</option>
                <?php foreach ($all_courses as $c) { ?>
                    <?php if ($c['id'] != $form['id']) { ?>
                    <option value='<?php echo (int)$c['id']; ?>'<?php echo $form['prereq_id'] == $c['id'] ? ' selected' : ''; ?>><?php echo h($c['code'] . ' - ' . $c['title']); ?></option>
                    <?php } ?>
                <?php } ?>
            </select>
        </div>
    </div>
    <label><input type='checkbox' name='offered' value='1'<?php echo $form['offered'] ? ' checked' : ''; ?>> Offered this semester (<?php echo h(SEMESTER); ?>)</label>
    <button type='submit'><?php echo $form['id'] > 0 ? 'Update Course' : 'Add Course'; ?></button>
    <?php if ($form['id'] > 0) { ?>
        <a href='courses.php' class='btn gray'>Cancel</a>
    <?php } ?>
</form>

<table>
    <tr>
        <th>Code</th>
        <th>Title</th>
        <th>Credits</th>
        <th>Day</th>
        <th>Time Slot</th>
        <th>Prerequisite</th>
        <th>Offered</th>
        <th>Action</th>
    </tr>
    <?php foreach ($list as $c) { ?>
    <tr>
        <td><?php echo h($c['code']); ?></td>
        <td><?php echo h($c['title']); ?></td>
        <td><?php echo h($c['credits']); ?></td>
        <td><?php echo h($c['day']); ?></td>
        <td><?php echo h($c['time_slot']); ?></td>
        <td><?php echo h($c['prereq_code']); ?></td>
        <td><?php echo $c['offered'] ? 'Yes' : 'No'; ?></td>
        <td>
            <a href='courses.php?edit=<?php echo (int)$c['id']; ?>' class='btn'>Edit</a>
            <form method='post' action='courses.php' style='display:inline' onsubmit="return confirm('Delete this course?')">
                <input type='hidden' name='action' value='delete'>
                <input type='hidden' name='id' value='<?php echo (int)$c['id']; ?>'>
                <button type='submit' class='red'>Delete</button>
            </form>
        </td>
    </tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
