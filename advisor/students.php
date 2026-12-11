<?php
require __DIR__ . '/../db.php';
check_login('advisor');

$advisor_id = $_SESSION['user_id'];
$q = trim($_GET['q'] ?? '');

$sql = 'SELECT u.*, (SELECT p.status FROM plans p WHERE p.student_id = u.id ORDER BY p.id DESC LIMIT 1) AS course_status FROM users u WHERE u.role = ? AND u.advisor_id = ?';
$params = ['student', $advisor_id];
if ($q != '') {
    $sql .= ' AND (u.name LIKE ? OR u.student_id LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$sql .= ' ORDER BY u.student_id';

$st = $pdo->prepare($sql);
$st->execute($params);
$students = $st->fetchAll();

$page_title = 'My Students';
require __DIR__ . '/../header.php';
?>
<h2>My Students</h2>
<form method='get' action='students.php' class='box'>
    <label>Search by name or student ID</label>
    <input type='text' name='q' value='<?php echo h($q); ?>'>
    <button type='submit'>Search</button>
    <a href='students.php' class='btn gray'>Reset</a>
</form>

<table>
    <tr>
        <th>Student ID</th>
        <th>Name</th>
        <th>Email</th>
        <th>CGPA</th>
        <th>Latest Course Status</th>
    </tr>
    <?php foreach ($students as $s) { ?>
    <tr>
        <td><?php echo h($s['student_id']); ?></td>
        <td><?php echo h($s['name']); ?></td>
        <td><?php echo h($s['email']); ?></td>
        <td><?php echo h($s['cgpa']); ?></td>
        <td><?php echo $s['course_status'] ? h($s['course_status']) : 'No course'; ?></td>
    </tr>
    <?php } ?>
    <?php if (count($students) == 0) { ?>
    <tr><td colspan='5'>No students found</td></tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
