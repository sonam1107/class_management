<?php
require_once 'config.php';
$page_title = 'Dashboard';

$counts = [];
foreach (['department', 'course', 'class', 'faculty'] as $t) {
    $counts[$t] = (int)$pdo->query("SELECT COUNT(*) FROM `$t`")->fetchColumn();
}

$recentFaculty = $pdo->query(
    'SELECT f.faculty_name, f.email, f.status, d.department_name
       FROM faculty f JOIN department d ON d.id = f.department_id
   ORDER BY f.id DESC LIMIT 5'
)->fetchAll();

$deptStats = $pdo->query(
    'SELECT d.department_name,
            (SELECT COUNT(*) FROM course  c WHERE c.department_id = d.id) AS courses,
            (SELECT COUNT(*) FROM faculty f WHERE f.department_id = d.id) AS faculty
       FROM department d
   ORDER BY courses DESC, d.department_name
      LIMIT 6'
)->fetchAll();
$maxCourses = max(1, ...array_map(fn($r) => (int)$r['courses'], $deptStats ?: [['courses' => 1]]));

$cards = [
    ['department.php', 'Departments', 'building', 'c1', $counts['department']],
    ['course.php',     'Courses',     'book',     'c2', $counts['course']],
    ['class.php',      'Classes',     'layers',   'c3', $counts['class']],
    ['faculty.php',    'Faculty',     'users',    'c4', $counts['faculty']],
];

require 'includes/header.php';
?>
<section class="hero">
    <h1>Welcome back, Admin 👋</h1>
    <p>Here is an overview of your institution. Manage departments, courses, classes and faculty from one place.</p>
    <div class="hero-actions">
        <a href="department.php" class="btn btn-white"><?= icon('plus', 16) ?>Add Department</a>
        <a href="faculty.php" class="btn btn-ghost"><?= icon('users', 16) ?>Add Faculty</a>
    </div>
</section>

<div class="stats">
    <?php foreach ($cards as [$href, $label, $ic, $cls, $num]): ?>
        <a class="stat <?= $cls ?>" href="<?= $href ?>">
            <div class="stat-top">
                <div>
                    <div class="num"><?= $num ?></div>
                    <div class="label">Total <?= $label ?></div>
                </div>
                <div class="stat-icon"><?= icon($ic, 24) ?></div>
            </div>
            <span class="stat-link">Manage <?= strtolower($label) ?> <?= icon('arrow', 15) ?></span>
        </a>
    <?php endforeach; ?>
</div>

<div class="grid-2">
    <div class="card">
        <h2><span class="h-icon sm"><?= icon('users') ?></span>Recent Faculty</h2>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Faculty</th><th>Department</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!$recentFaculty): ?>
                    <tr><td colspan="3" class="empty">No faculty added yet.</td></tr>
                <?php endif; ?>
                <?php foreach ($recentFaculty as $f): ?>
                    <tr>
                        <td><div class="person"><span class="avatar"><?= e(initials($f['faculty_name'])) ?></span>
                            <div><b><?= e($f['faculty_name']) ?></b><small><?= e($f['email']) ?></small></div></div></td>
                        <td><span class="tag"><?= e($f['department_name']) ?></span></td>
                        <td><?= status_badge($f['status']) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card">
        <h2><span class="h-icon sm"><?= icon('building') ?></span>Courses per Department</h2>
        <div class="bars">
            <?php if (!$deptStats): ?>
                <p class="empty">No departments yet.</p>
            <?php endif; ?>
            <?php foreach ($deptStats as $d): ?>
                <div class="bar-row">
                    <div class="bar-label"><?= e($d['department_name']) ?>
                        <span><?= (int)$d['courses'] ?> course<?= $d['courses'] == 1 ? '' : 's' ?> · <?= (int)$d['faculty'] ?> faculty</span></div>
                    <div class="bar"><i style="width: <?= round((int)$d['courses'] / $maxCourses * 100) ?>%"></i></div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php require 'includes/footer.php'; ?>
