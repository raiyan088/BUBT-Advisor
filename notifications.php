<?php
require 'db.php';
check_login();

$user_id = $_SESSION['user_id'];

$st = $pdo->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC');
$st->execute([$user_id]);
$list = $st->fetchAll();

$st = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?');
$st->execute([$user_id]);

$page_title = 'Notifications';
require 'header.php';
?>
<h2>Notifications</h2>
<table>
    <tr>
        <th>Message</th>
        <th>Time</th>
        <th>Status</th>
    </tr>
    <?php foreach ($list as $n) { ?>
    <tr>
        <td><?php echo h($n['message']); ?></td>
        <td><?php echo h($n['created_at']); ?></td>
        <td><?php echo $n['is_read'] ? 'Read' : 'New'; ?></td>
    </tr>
    <?php } ?>
    <?php if (count($list) == 0) { ?>
    <tr><td colspan='3'>No notifications</td></tr>
    <?php } ?>
</table>
<?php require 'footer.php'; ?>
