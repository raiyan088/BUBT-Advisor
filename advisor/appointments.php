<?php
require __DIR__ . '/../db.php';
check_login('advisor');

$advisor_id = $_SESSION['user_id'];
$msg = '';
$error = '';
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];
$keep_id = (int)($flash['data']['id'] ?? 0);
$keep_date = $flash['data']['date'] ?? '';
$keep_time = $flash['data']['time'] ?? '';

$col = $pdo->query("SHOW COLUMNS FROM appointments LIKE 'accepted_once'")->fetch();
if (!$col) {
    $pdo->exec('ALTER TABLE appointments ADD accepted_once TINYINT NOT NULL DEFAULT 0');
    $pdo->exec("UPDATE appointments SET accepted_once = 1 WHERE status = 'Accepted'");
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    $appointment_id = (int)($_POST['appointment_id'] ?? 0);
    $date = trim($_POST['date'] ?? '');
    $time = trim($_POST['time'] ?? '');

    $st = $pdo->prepare('SELECT * FROM appointments WHERE id = ? AND advisor_id = ?');
    $st->execute([$appointment_id, $advisor_id]);
    $ap = $st->fetch();

    if (!$ap) {
        $error = 'Appointment not found';
    } elseif ($ap['status'] == 'Rejected') {
        $error = 'This appointment is already rejected';
    } elseif ($action == 'accept' && $ap['status'] == 'Accepted') {
        $error = 'This appointment is already accepted';
    } elseif ($action == 'accept' && (int)$ap['accepted_once'] == 1) {
        $error = 'This appointment was already accepted once and cannot be accepted again';
    } elseif ($action == 'accept') {
        $st = $pdo->prepare('UPDATE appointments SET status = ?, accepted_once = 1 WHERE id = ?');
        $st->execute(['Accepted', $ap['id']]);
        add_notification($ap['student_id'], 'Your appointment on ' . $ap['date'] . ' at ' . substr($ap['time'], 0, 5) . ' was accepted');
        $msg = 'Appointment accepted';
    } elseif ($action == 'reject') {
        $st = $pdo->prepare('UPDATE appointments SET status = ? WHERE id = ?');
        $st->execute(['Rejected', $ap['id']]);
        add_notification($ap['student_id'], 'Your appointment on ' . $ap['date'] . ' was rejected');
        $msg = 'Appointment rejected';
    } elseif ($action == 'reschedule') {
        $keep_id = (int)$ap['id'];
        $keep_date = $date;
        $keep_time = $time;
        if (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
            $error = 'Please choose a valid new date';
        } elseif ($date < date('Y-m-d')) {
            $error = 'New date cannot be in the past';
        } elseif (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
            $error = 'Please choose a valid new time';
        } elseif ($date == $ap['date'] && $time == substr($ap['time'], 0, 5)) {
            $error = 'New time must be different from the current appointment time. Please choose a different time.';
        } else {
            $st = $pdo->prepare('UPDATE appointments SET `date` = ?, `time` = ?, status = ? WHERE id = ?');
            $st->execute([$date, $time, 'Rescheduled', $ap['id']]);
            add_notification($ap['student_id'], 'Your appointment was rescheduled to ' . $date . ' at ' . $time);
            $msg = 'Appointment rescheduled';
        }
    } else {
        $error = 'Invalid action';
    }
    flash_redirect('appointments.php', $msg, $error, ['id' => $keep_id, 'date' => $keep_date, 'time' => $keep_time]);
}

$st = $pdo->prepare('SELECT a.*, u.name AS student_name, u.student_id AS student_number FROM appointments a JOIN users u ON a.student_id = u.id WHERE a.advisor_id = ? ORDER BY a.id DESC');
$st->execute([$advisor_id]);
$list = $st->fetchAll();

$page_title = 'Appointments';
require __DIR__ . '/../header.php';
?>
<h2>Appointments</h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<table>
    <tr>
        <th>Student</th>
        <th>Student ID</th>
        <th>Date</th>
        <th>Time</th>
        <th>Reason</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php foreach ($list as $a) { ?>
    <tr>
        <td><?php echo h($a['student_name']); ?></td>
        <td><?php echo h($a['student_number']); ?></td>
        <td><?php echo h($a['date']); ?></td>
        <td><?php echo h(substr($a['time'], 0, 5)); ?></td>
        <td><?php echo h($a['reason']); ?></td>
        <td><?php echo h($a['status']); ?></td>
        <td>
            <?php if ($a['status'] != 'Rejected') { ?>
            <form method='post' action='appointments.php'>
                <input type='hidden' name='appointment_id' value='<?php echo (int)$a['id']; ?>'>
                <input type='date' name='date' value='<?php echo h(($error != '' && $keep_id == (int)$a['id']) ? $keep_date : $a['date']); ?>'>
                <input type='time' name='time' value='<?php echo h(($error != '' && $keep_id == (int)$a['id']) ? $keep_time : substr($a['time'], 0, 5)); ?>'>
                <?php if ($a['status'] != 'Accepted' && (int)$a['accepted_once'] == 0) { ?>
                <button type='submit' name='action' value='accept' class='green'>Accept</button>
                <?php } ?>
                <button type='submit' name='action' value='reschedule'>Reschedule</button>
                <button type='submit' name='action' value='reject' class='red'>Reject</button>
            </form>
            <?php } ?>
        </td>
    </tr>
    <?php } ?>
    <?php if (count($list) == 0) { ?>
    <tr><td colspan='7'>No appointments</td></tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
