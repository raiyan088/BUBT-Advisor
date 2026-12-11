<?php
require __DIR__ . '/../db.php';
check_login('admin');

$statuses = ['Draft', 'Submitted', 'Under Review', 'Revision Required', 'Approved'];
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';

$where = [];
$params = [];

if ($q != '') {
    $where[] = '(u.name LIKE ? OR u.student_id LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
if (in_array($status, $statuses)) {
    $where[] = 'p.status = ?';
    $params[] = $status;
}

$sql = 'SELECT p.*, u.name AS student_name, u.student_id AS student_number, a.name AS advisor_name, (SELECT GROUP_CONCAT(c.code ORDER BY c.code SEPARATOR ", ") FROM plan_courses pc JOIN courses c ON c.id = pc.course_id WHERE pc.plan_id = p.id) AS course_codes FROM plans p JOIN users u ON p.student_id = u.id LEFT JOIN users a ON u.advisor_id = a.id';
if (count($where) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY p.id DESC';

$st = $pdo->prepare($sql);
$st->execute($params);
$course_sets = $st->fetchAll();

$counts = [];
foreach ($statuses as $s) {
    $counts[$s] = 0;
}
$rows = $pdo->query('SELECT status, COUNT(*) AS total FROM plans GROUP BY status')->fetchAll();
foreach ($rows as $r) {
    $counts[$r['status']] = (int)$r['total'];
}
$max = max(1, max($counts));

$page_title = 'Monitor Courses';
require __DIR__ . '/../header.php';
?>
<h2>Monitor Courses - <?php echo h(SEMESTER); ?></h2>

<div class='box'>
    <h3>Courses by Status</h3>
    <?php foreach ($counts as $label => $total) { ?>
    <div class='bar-row'>
        <div class='bar-label'><?php echo h($label); ?></div>
        <div class='bar-track'>
            <div class='bar-fill' style='width:<?php echo round($total / $max * 100); ?>%'></div>
        </div>
        <div class='bar-count'><?php echo $total; ?></div>
    </div>
    <?php } ?>
</div>

<form method='get' action='monitor.php' class='box'>
    <div class='row'>
        <div>
            <label>Search by name or student ID</label>
            <input type='text' name='q' value='<?php echo h($q); ?>'>
        </div>
        <div>
            <label>Status</label>
            <select name='status'>
                <option value=''>All</option>
                <?php foreach ($statuses as $s) { ?>
                    <option value='<?php echo h($s); ?>'<?php echo $status == $s ? ' selected' : ''; ?>><?php echo h($s); ?></option>
                <?php } ?>
            </select>
        </div>
    </div>
    <button type='submit'>Filter</button>
    <a href='monitor.php' class='btn gray'>Reset</a>
</form>

<table>
    <tr>
        <th>Course</th>
        <th>Student</th>
        <th>Student ID</th>
        <th>Advisor</th>
        <th>Semester</th>
        <th>Courses</th>
        <th>Credits</th>
        <th>Status</th>
    </tr>
    <?php foreach ($course_sets as $p) { ?>
    <tr>
        <td><?php echo (int)$p['id']; ?></td>
        <td><?php echo h($p['student_name']); ?></td>
        <td><?php echo h($p['student_number']); ?></td>
        <td><?php echo h($p['advisor_name']); ?></td>
        <td><?php echo h($p['semester']); ?></td>
        <td><?php echo h($p['course_codes']); ?></td>
        <td><?php echo h($p['total_credits']); ?></td>
        <td><span class='status <?php echo h($p['status']); ?>'><?php echo h($p['status']); ?></span></td>
    </tr>
    <?php } ?>
    <?php if (count($course_sets) == 0) { ?>
    <tr><td colspan='8'>No courses found</td></tr>
    <?php } ?>
</table>
<?php require __DIR__ . '/../footer.php'; ?>
