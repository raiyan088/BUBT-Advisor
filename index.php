<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

if ($_SESSION['role'] == 'admin') {
    header('Location: admin/monitor.php');
} elseif ($_SESSION['role'] == 'advisor') {
    header('Location: advisor/course.php');
} else {
    header('Location: student/course.php');
}
exit;
