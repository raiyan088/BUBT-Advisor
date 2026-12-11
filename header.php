<?php
$unread = 0;
$nav_role = '';
if (isset($_SESSION['user_id'])) {
    $nav_role = $_SESSION['role'];
    $st = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $st->execute([$_SESSION['user_id']]);
    $unread = $st->fetchColumn();
}
?>
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title><?php echo isset($page_title) ? h($page_title) : 'Advising System'; ?></title>
    <link rel='stylesheet' href='<?php echo BASE; ?>css/style.css'>
</head>
<body>
<div class='navbar no-print'>
    <span class='brand'>BUBT Advising</span>
    <?php if ($nav_role == 'admin') { ?>
        <a href='<?php echo BASE; ?>admin/users.php'>Users</a>
        <a href='<?php echo BASE; ?>admin/courses.php'>Courses</a>
        <a href='<?php echo BASE; ?>admin/monitor.php'>Monitor Courses</a>
    <?php } ?>
    <?php if ($nav_role == 'student') { ?>
        <a href='<?php echo BASE; ?>student/course.php'>My Course</a>
        <a href='<?php echo BASE; ?>student/history.php'>History</a>
        <a href='<?php echo BASE; ?>student/appointments.php'>Appointments</a>
        <a href='<?php echo BASE; ?>student/print.php'>Course Print</a>
    <?php } ?>
    <?php if ($nav_role == 'advisor') { ?>
        <a href='<?php echo BASE; ?>advisor/students.php'>My Students</a>
        <a href='<?php echo BASE; ?>advisor/course.php'>Student Course</a>
        <a href='<?php echo BASE; ?>advisor/appointments.php'>Appointments</a>
    <?php } ?>
    <?php if ($nav_role != '') { ?>
        <a href='<?php echo BASE; ?>notifications.php'>Notifications<?php if ($unread > 0) { ?> <span class='badge'><?php echo (int)$unread; ?></span><?php } ?></a>
        <a href='<?php echo BASE; ?>logout.php' class='right'>Logout (<?php echo h($_SESSION['name']); ?>)</a>
    <?php } ?>
</div>
<div class='container'>
