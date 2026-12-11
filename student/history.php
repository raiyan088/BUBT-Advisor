<?php
require __DIR__ . '/../db.php';
check_login('student');

$user_id = $_SESSION['user_id'];
$flash = flash_load();
$msg = $flash['msg'];
$error = $flash['error'];

$st = $pdo->prepare('SELECT * FROM plans WHERE student_id = ? ORDER BY id DESC');
$st->execute([$user_id]);
$course_sets = $st->fetchAll();

$page_title = 'History';
require __DIR__ . '/../header.php';
?>
<h2>My Course History</h2>
<?php if ($msg != '') { ?>
    <div class='msg success'><?php echo h($msg); ?></div>
<?php } ?>
<?php if ($error != '') { ?>
    <div class='msg error'><?php echo h($error); ?></div>
<?php } ?>

<?php foreach ($course_sets as $p) {
    $st = $pdo->prepare('SELECT GROUP_CONCAT(c.code ORDER BY c.code SEPARATOR ", ") FROM plan_courses pc JOIN courses c ON c.id = pc.course_id WHERE pc.plan_id = ?');
    $st->execute([$p['id']]);
    $codes = $st->fetchColumn();
    $st = $pdo->prepare('SELECT cm.*, u.name AS advisor_name FROM comments cm JOIN users u ON cm.advisor_id = u.id WHERE cm.plan_id = ? ORDER BY cm.id DESC');
    $st->execute([$p['id']]);
    $comments = $st->fetchAll();
?>
<div class='box'>
    <h3>Course #<?php echo (int)$p['id']; ?> - <?php echo h($p['semester']); ?></h3>
    <p>Status: <span class='status <?php echo h($p['status']); ?>'><?php echo h($p['status']); ?></span> | Total credits: <b><?php echo h($p['total_credits']); ?></b></p>
    <p>Courses: <?php echo h($codes); ?></p>
    <?php if ($p['status'] == 'Approved') { ?>
        <a href='print.php?course_set_id=<?php echo (int)$p['id']; ?>' class='btn'>Print</a>
    <?php } ?>
    <h3>Advisor Comments</h3>
    <?php if (count($comments) == 0) { ?>
        <p>No comments yet</p>
    <?php } ?>
    <?php foreach ($comments as $cm) { ?>
        <p><b><?php echo h($cm['advisor_name']); ?></b> (<?php echo h($cm['created_at']); ?>): <?php echo h($cm['comment']); ?></p>
    <?php } ?>
</div>
<?php } ?>
<?php if (count($course_sets) == 0) { ?>
    <div class='box'>You have no courses yet</div>
<?php } ?>
<?php require __DIR__ . '/../footer.php'; ?>
