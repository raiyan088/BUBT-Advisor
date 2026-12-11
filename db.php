<?php
session_start();

define('SEMESTER', 'Fall 2026');

$pdo = new PDO('mysql:host=localhost;dbname=advising_db;charset=utf8mb4', 'root', 'KBRMS##088');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

define('BASE', in_array(basename(dirname($_SERVER['SCRIPT_FILENAME'])), ['admin', 'advisor', 'student']) ? '../' : '');

function check_login($role = '') {
    if (!isset($_SESSION['user_id'])) {
        header('Location: ' . BASE . 'login.php');
        exit;
    }
    if ($role != '' && $_SESSION['role'] != $role) {
        header('Location: ' . BASE . 'index.php');
        exit;
    }
}

function add_notification($user_id, $message) {
    global $pdo;
    $st = $pdo->prepare('INSERT INTO notifications (user_id, message) VALUES (?, ?)');
    $st->execute([$user_id, $message]);
}

function get_max_credits($cgpa) {
    if ($cgpa < 2.0) {
        return 12;
    }
    if ($cgpa <= 3.0) {
        return 15;
    }
    return 18;
}

function h($text) {
    return htmlspecialchars((string)$text, ENT_QUOTES, 'UTF-8');
}

function flash_redirect($url, $msg = '', $error = '', $data = []) {
    $_SESSION['flash'] = ['msg' => $msg, 'error' => $error, 'data' => $data];
    header('Location: ' . $url);
    exit;
}

function flash_load() {
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    if (!is_array($flash)) {
        return ['msg' => '', 'error' => '', 'data' => []];
    }
    return $flash;
}
