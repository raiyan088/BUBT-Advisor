<?php
require __DIR__ . '/../db.php';
check_login('admin');

$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $msg = '';
    $error = '';
    $action = $_POST['action'] ?? '';

    if ($action == 'create_student') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $student_id = trim($_POST['student_id'] ?? '');
        $cgpa = trim($_POST['cgpa'] ?? '');
        $password = $_POST['password'] ?? '';
        $advisor_id = (int)($_POST['advisor_id'] ?? 0);

        if ($name == '' || $email == '' || $password == '' || $cgpa === '') {
            $error = 'Please fill all required fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address';
        } elseif (!preg_match('/^[0-9]{11}$/', $student_id)) {
            $error = 'Student ID must be exactly 11 digits';
        } elseif ((int)$student_id < 20234203001 || (int)$student_id > 20234203180) {
            $error = 'Student ID must be between 20234203001 and 20234203180';
        } elseif (!is_numeric($cgpa) || $cgpa < 0 || $cgpa > 4) {
            $error = 'CGPA must be between 0 and 4';
        } else {
            $st = $pdo->prepare('SELECT id FROM users WHERE student_id = ? OR login_id = ? OR email = ?');
            $st->execute([$student_id, $student_id, $email]);
            if ($st->fetch()) {
                $error = 'This student ID or email already exists';
            } else {
                $adv = null;
                if ($advisor_id > 0) {
                    $st = $pdo->prepare('SELECT id, name FROM users WHERE id = ? AND role = ?');
                    $st->execute([$advisor_id, 'advisor']);
                    $adv = $st->fetch();
                    if (!$adv) {
                        $error = 'Selected advisor not found';
                    }
                }
                if ($error == '') {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $st = $pdo->prepare('INSERT INTO users (name, email, login_id, password, role, student_id, cgpa, advisor_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
                    $st->execute([$name, $email, $student_id, $hash, 'student', $student_id, $cgpa, $adv ? $adv['id'] : null]);
                    $new_id = $pdo->lastInsertId();
                    if ($adv) {
                        add_notification($new_id, 'Your advisor is ' . $adv['name']);
                        add_notification($adv['id'], 'New student assigned to you: ' . $name);
                    }
                    $msg = 'Student account created';
                }
            }
        }
    }

    if ($action == 'create_advisor') {
        $name = trim($_POST['name'] ?? '');
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($name == '' || $email == '' || $password == '') {
            $error = 'Please fill all required fields';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Invalid email address';
        } else {
            $st = $pdo->prepare('SELECT id FROM users WHERE email = ? OR login_id = ?');
            $st->execute([$email, $email]);
            if ($st->fetch()) {
                $error = 'This email already exists';
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $st = $pdo->prepare('INSERT INTO users (name, email, login_id, password, role) VALUES (?, ?, ?, ?, ?)');
                $st->execute([$name, $email, $email, $hash, 'advisor']);
                $msg = 'Advisor account created';
            }
        }
    }

    if ($action == 'assign_advisor') {
        $student_user_id = (int)($_POST['student_user_id'] ?? 0);
        $advisor_id = (int)($_POST['advisor_id'] ?? 0);

        $st = $pdo->prepare('SELECT id, name FROM users WHERE id = ? AND role = ?');
        $st->execute([$student_user_id, 'student']);
        $stu = $st->fetch();

        $st = $pdo->prepare('SELECT id, name FROM users WHERE id = ? AND role = ?');
        $st->execute([$advisor_id, 'advisor']);
        $adv = $st->fetch();

        if (!$stu || !$adv) {
            $error = 'Please select a student and an advisor';
        } else {
            $st = $pdo->prepare('UPDATE users SET advisor_id = ? WHERE id = ?');
            $st->execute([$adv['id'], $stu['id']]);
            add_notification($stu['id'], 'Your advisor is ' . $adv['name']);
            add_notification($adv['id'], 'New student assigned to you: ' . $stu['name']);
            $msg = 'Advisor assigned';
        }
    }
    flash_redirect('users.php', $msg, $error);
}

$advisors = $pdo->query("SELECT id, name FROM users WHERE role = 'advisor' ORDER BY name")->fetchAll();
$students = $pdo->query("SELECT id, name, student_id FROM users WHERE role = 'student' ORDER BY student_id")->fetchAll();
$users = $pdo->query("SELECT u.*, a.name AS advisor_name FROM users u LEFT JOIN users a ON u.advisor_id = a.id ORDER BY FIELD(u.role, 'admin', 'advisor', 'student'), u.id")->fetchAll();

$page_title = 'Manage Users';
require __DIR__ . '/../header.php';
?>
<h2>Manage Users</h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<div class='row'>
    <div>
        <form method='post' action='users.php' class='box'>
            <h3>Create Student</h3>
            <input type='hidden' name='action' value='create_student'>
            <label>Name</label>
            <input type='text' name='name' required>
            <label>Email</label>
            <input type='email' name='email' required>
            <label>Student ID (11 digits)</label>
            <input type='text' name='student_id' maxlength='11' required>
            <label>CGPA</label>
            <input type='number' name='cgpa' step='0.01' min='0' max='4' required>
            <label>Password</label>
            <input type='password' name='password' required>
            <label>Advisor (optional)</label>
            <select name='advisor_id'>
                <option value='0'>-- None --</option>
                <?php foreach ($advisors as $a) { ?>
                    <option value='<?php echo (int)$a['id']; ?>'><?php echo h($a['name']); ?></option>
                <?php } ?>
            </select>
            <button type='submit'>Create Student</button>
        </form>
    </div>
    <div>
        <form method='post' action='users.php' class='box'>
            <h3>Create Advisor</h3>
            <input type='hidden' name='action' value='create_advisor'>
            <label>Name</label>
            <input type='text' name='name' required>
            <label>Email</label>
            <input type='email' name='email' required>
            <label>Password</label>
            <input type='password' name='password' required>
            <button type='submit'>Create Advisor</button>
        </form>

        <form method='post' action='users.php' class='box'>
            <h3>Assign Advisor to Student</h3>
            <input type='hidden' name='action' value='assign_advisor'>
            <label>Student</label>
            <select name='student_user_id' required>
                <option value=''>-- Select student --</option>
                <?php foreach ($students as $s) { ?>
                    <option value='<?php echo (int)$s['id']; ?>'><?php echo h($s['student_id'] . ' - ' . $s['name']); ?></option>
                <?php } ?>
            </select>
            <label>Advisor</label>
            <select name='advisor_id' required>
                <option value=''>-- Select advisor --</option>
                <?php foreach ($advisors as $a) { ?>
                    <option value='<?php echo (int)$a['id']; ?>'><?php echo h($a['name']); ?></option>
                <?php } ?>
            </select>
            <button type='submit'>Assign</button>
        </form>
    </div>
</div>

<h3>All Users</h3>
<table>
    <tr>
        <th>ID</th>
        <th>Name</th>
        <th>Login ID</th>
        <th>Email</th>
        <th>Role</th>
        <th>CGPA</th>
        <th>Advisor</th>
    </tr>
    <?php foreach ($users as $u) { ?>
    <tr>
        <td><?php echo (int)$u['id']; ?></td>
        <td><?php echo h($u['name']); ?></td>
        <td><?php echo h($u['login_id']); ?></td>
        <td><?php echo h($u['email']); ?></td>
        <td><?php echo h($u['role']); ?></td>
        <td><?php echo h($u['cgpa']); ?></td>
        <td><?php echo h($u['advisor_name']); ?></td>
    </tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
