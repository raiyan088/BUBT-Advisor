<?php
require __DIR__ . '/../db.php';
check_login('student');

$user_id = $_SESSION['user_id'];
$course_set_id = (int)($_GET['course_set_id'] ?? 0);

if ($course_set_id > 0) {
    $st = $pdo->prepare('SELECT * FROM plans WHERE id = ? AND student_id = ? AND status = ?');
    $st->execute([$course_set_id, $user_id, 'Approved']);
} else {
    $st = $pdo->prepare('SELECT * FROM plans WHERE student_id = ? AND status = ? ORDER BY id DESC LIMIT 1');
    $st->execute([$user_id, 'Approved']);
}
$course_set = $st->fetch();

$st = $pdo->prepare('SELECT u.*, a.name AS advisor_name FROM users u LEFT JOIN users a ON u.advisor_id = a.id WHERE u.id = ?');
$st->execute([$user_id]);
$me = $st->fetch();

$list = [];
if ($course_set) {
    $st = $pdo->prepare('SELECT c.* FROM plan_courses pc JOIN courses c ON c.id = pc.course_id WHERE pc.plan_id = ? ORDER BY c.code');
    $st->execute([$course_set['id']]);
    $list = $st->fetchAll();
}

$page_title = 'Course Print';
require __DIR__ . '/../header.php';
?>
<?php if (!$course_set) { ?>
    <h2>Course Print</h2>
    <div class='msg warning'>You have no approved course to print yet</div>
<?php } else { ?>
    <button type='button' class='no-print' onclick='window.print()'>Print</button>
    <div class='sheet'>
        <h2>BUBT Approved Advising Sheet</h2>
        <p>Semester: <b><?php echo h($course_set['semester']); ?></b></p>
        <p>Student: <b><?php echo h($me['name']); ?></b></p>
        <p>Student ID: <b><?php echo h($me['student_id']); ?></b> | CGPA: <b><?php echo h($me['cgpa']); ?></b></p>
        <p>Advisor: <b><?php echo h($me['advisor_name']); ?></b></p>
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
        <p>Total credits: <b><?php echo h($course_set['total_credits']); ?></b></p>
        <p>Status: <b><?php echo h($course_set['status']); ?></b></p>
        <p>Advisor signature: ____________________</p>
    </div>
<?php } ?>
<?php require __DIR__ . '/../footer.php'; ?>
