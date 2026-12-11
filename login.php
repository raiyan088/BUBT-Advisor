<?php
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit;
}

$flash = flash_load();
$error = $flash['error'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $login_id = trim($_POST['login_id'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE login_id = ?');
    $st->execute([$login_id]);
    $user = $st->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['role'] = $user['role'];
        $_SESSION['name'] = $user['name'];
        $_SESSION['student_id'] = $user['student_id'];
        header('Location: index.php');
        exit;
    }
    flash_redirect('login.php', '', 'Invalid login ID or password', ['login_id' => $login_id]);
}
?>
<!DOCTYPE html>
<html lang='en'>
<head>
    <meta charset='UTF-8'>
    <meta name='viewport' content='width=device-width, initial-scale=1'>
    <title>Login</title>
    <link rel='stylesheet' href='css/style.css'>
</head>
<body class='login-page'>
<div class='login-box'>
    <?php if ($error != '') { ?>
        <div class='msg error'><?php echo h($error); ?></div>
    <?php } ?>
    <form method='post' action='login.php'>
        <label>Login ID</label>
        <input type='text' name='login_id' value='<?php echo h($flash['data']['login_id'] ?? ''); ?>' required>
        <label>Password</label>
        <input type='password' name='password' required>
        <button type='submit'>Login</button>
    </form>
</div>
</body>
</html>
