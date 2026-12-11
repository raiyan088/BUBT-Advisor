<?php
require __DIR__ . '/../db.php';
check_login('student');

$user_id = $_SESSION['user_id'];
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];

$st = $pdo->prepare('SELECT * FROM users WHERE id = ?');
$st->execute([$user_id]);
$me = $st->fetch();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action == 'book_appointment') {
        $date = trim($_POST['date'] ?? '');
        $time = trim($_POST['time'] ?? '');
        $reason = trim($_POST['reason'] ?? '');

        if (!$me['advisor_id']) {
            $error = 'You have no advisor assigned yet. Please contact the admin';
        } elseif (!preg_match('/^[0-9]{4}-[0-9]{2}-[0-9]{2}$/', $date) || !checkdate((int)substr($date, 5, 2), (int)substr($date, 8, 2), (int)substr($date, 0, 4))) {
            $error = 'Please choose a valid date';
        } elseif ($date < date('Y-m-d')) {
            $error = 'Date cannot be in the past';
        } elseif (!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/', $time)) {
            $error = 'Please choose a valid time';
        } elseif ($reason == '') {
            $error = 'Please write a reason';
        } else {
            $st = $pdo->prepare('INSERT INTO appointments (student_id, advisor_id, `date`, `time`, reason, status) VALUES (?, ?, ?, ?, ?, ?)');
            $st->execute([$user_id, $me['advisor_id'], $date, $time, substr($reason, 0, 255), 'Pending']);
            add_notification($me['advisor_id'], $me['name'] . ' booked an appointment on ' . $date . ' at ' . $time);
            $msg = 'Appointment request sent';
        }
    }
    flash_redirect('appointments.php', $msg, $error);
}

$st = $pdo->prepare('SELECT a.*, u.name AS advisor_name FROM appointments a JOIN users u ON a.advisor_id = u.id WHERE a.student_id = ? ORDER BY a.id DESC');
$st->execute([$user_id]);
$appointments = $st->fetchAll();

$page_title = 'Appointments';
require __DIR__ . '/../header.php';
?>
<h2>Book Appointment</h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>
<form method='post' action='appointments.php' class='box'>
    <input type='hidden' name='action' value='book_appointment'>
    <div class='row'>
        <div>
            <label>Date</label>
            <input type='date' name='date' min='<?php echo date('Y-m-d'); ?>' required>
        </div>
        <div>
            <label>Time</label>
            <input type='time' name='time' required>
        </div>
    </div>
    <label>Reason</label>
    <input type='text' name='reason' maxlength='255' required>
    <button type='submit'>Book Appointment</button>
</form>

<h3>My Appointments</h3>
<table>
    <tr>
        <th>Advisor</th>
        <th>Date</th>
        <th>Time</th>
        <th>Reason</th>
        <th>Status</th>
    </tr>
    <?php foreach ($appointments as $a) { ?>
    <tr>
        <td><?php echo h($a['advisor_name']); ?></td>
        <td><?php echo h($a['date']); ?></td>
        <td><?php echo h(substr($a['time'], 0, 5)); ?></td>
        <td><?php echo h($a['reason']); ?></td>
        <td><?php echo h($a['status']); ?></td>
    </tr>
    <?php } ?>
    <?php if (count($appointments) == 0) { ?>
    <tr><td colspan='5'>No appointments</td></tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
