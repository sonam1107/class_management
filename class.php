<?php
require_once 'config.php';
$page_title = 'Classes';

$errors  = [];
$form    = ['id' => '', 'class_name' => '', 'course_id' => '', 'semester' => '', 'section' => ''];
$courses = $pdo->query('SELECT id, course_name, no_of_sem, status FROM course ORDER BY course_name')->fetchAll();
$courseById = array_column($courses, null, 'id');

/* ---------------- SAVE (insert / update) & DELETE ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM class WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success', 'Class deleted successfully.');
        } catch (PDOException $ex) {
            flash('error', db_error_message($ex, 'class'));
        }
        redirect('class.php');
    }

    if ($action === 'save') {
        $form = [
            'id'         => trim($_POST['id'] ?? ''),
            'class_name' => trim($_POST['class_name'] ?? ''),
            'course_id'  => trim($_POST['course_id'] ?? ''),
            'semester'   => trim($_POST['semester'] ?? ''),
            'section'    => strtoupper(trim($_POST['section'] ?? '')),
        ];

        if ($form['class_name'] === '')            $errors[] = 'Class name is required.';
        if (text_length($form['class_name']) > 100)  $errors[] = 'Class name must be at most 100 characters.';
        if (!ctype_digit($form['course_id']))      $errors[] = 'Please select a course.';
        if (!ctype_digit($form['semester']) || (int)$form['semester'] < 1) {
            $errors[] = 'Semester must be a whole number (1 or more).';
        } elseif (ctype_digit($form['course_id']) && isset($courseById[$form['course_id']])
                  && (int)$form['semester'] > (int)$courseById[$form['course_id']]['no_of_sem']) {
            $errors[] = 'Semester cannot be more than ' . $courseById[$form['course_id']]['no_of_sem'] . ' for the selected course.';
        }
        if ($form['section'] === '')               $errors[] = 'Section is required.';
        if (text_length($form['section']) > 10)      $errors[] = 'Section must be at most 10 characters.';

        if (!$errors) {
            $params = [$form['class_name'], (int)$form['course_id'], (int)$form['semester'], $form['section']];
            try {
                if ($form['id'] === '') {
                    $pdo->prepare('INSERT INTO class (class_name, course_id, semester, section) VALUES (?, ?, ?, ?)')
                        ->execute($params);
                    flash('success', 'Class saved successfully.');
                } else {
                    $params[] = (int)$form['id'];
                    $pdo->prepare('UPDATE class SET class_name = ?, course_id = ?, semester = ?, section = ? WHERE id = ?')
                        ->execute($params);
                    flash('success', 'Class updated successfully.');
                }
                redirect('class.php');
            } catch (PDOException $ex) {
                $errors[] = db_error_message($ex, 'class');
            }
        }
    }
}

/* ---------------- EDIT ---------------- */
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM class WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    } else {
        flash('error', 'Class not found.');
        redirect('class.php');
    }
}

/* ---------------- LIST ---------------- */
$search = trim($_GET['q'] ?? '');
$sql    = 'SELECT cl.*, co.course_name FROM class cl JOIN course co ON co.id = cl.course_id';
$args   = [];
if ($search !== '') {
    $sql .= ' WHERE cl.class_name LIKE ? OR co.course_name LIKE ? OR cl.section LIKE ?';
    $args = array_fill(0, 3, "%$search%");
}
$sql .= ' ORDER BY cl.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($args);
$rows = $stmt->fetchAll();

$editing = $form['id'] !== '' && $form['id'] !== null;
// Show the form for Add / Edit / failed save, otherwise show the list
$view = ($editing || $errors || ($_GET['view'] ?? '') === 'add') ? 'add' : 'list';
require 'includes/header.php';
?>
<div class="page-head">
    <div>
        <h1><span class="h-icon"><?= icon('layers') ?></span>Classes</h1>
        <p><?= $view === 'add' ? ($editing ? 'Update the details below and save your changes.' : 'Fill in the details below to add a new record.') : 'View, search, edit or delete records.' ?></p>
    </div>
    <?php if ($view === 'add'): ?>
        <a href="class.php" class="btn btn-secondary"><?= icon('list', 16) ?>Class List</a>
    <?php else: ?>
        <a href="class.php?view=add" class="btn"><?= icon('plus', 16) ?>Add Class</a>
    <?php endif; ?>
</div>

<?php if ($view === 'add'): ?>

<div class="card">
    <h2><span class="h-icon sm"><?= icon($editing ? 'edit' : 'plus') ?></span><?= $editing ? 'Edit Class #' . e($form['id']) : 'Add New Class' ?></h2>
    <?php show_errors($errors); ?>
    <?php if (!$courses): ?>
        <div class="alert alert-error">No courses found. Please <a href="course.php">add a course</a> first.</div>
    <?php endif; ?>
    <form method="post" action="class.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="class_name">Class Name <span class="req">*</span></label>
                <input type="text" id="class_name" name="class_name" maxlength="100" required value="<?= e($form['class_name']) ?>">
            </div>
            <div class="form-group">
                <label for="course_id">Course <span class="req">*</span></label>
                <select id="course_id" name="course_id" required>
                    <option value="">-- Select Course --</option>
                    <?php foreach ($courses as $c): ?>
                        <option value="<?= e($c['id']) ?>" data-sem="<?= e($c['no_of_sem']) ?>" <?= (string)$form['course_id'] === (string)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['course_name']) ?> (<?= e($c['no_of_sem']) ?> sem)<?= $c['status'] === 'Inactive' ? ' - Inactive' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="semester">Semester <span class="req">*</span></label>
                <input type="number" id="semester" name="semester" min="1" max="20" required value="<?= e($form['semester']) ?>">
            </div>
            <div class="form-group">
                <label for="section">Section <span class="req">*</span></label>
                <input type="text" id="section" name="section" maxlength="10" placeholder="e.g. A" required value="<?= e($form['section']) ?>">
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn"><?= icon('save', 16) ?><?= $editing ? 'Update' : 'Save' ?></button>
            <a href="<?= $editing ? 'class.php' : 'class.php?view=add' ?>" class="btn btn-secondary"><?= icon($editing ? 'x' : 'reset', 16) ?><?= $editing ? 'Cancel' : 'Reset' ?></a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2><span class="h-icon sm"><?= icon('layers') ?></span>Class List <span class="count"><?= count($rows) ?></span></h2>
    <form method="get" class="search-bar">
        <input type="text" name="q" placeholder="Search by class, course or section" value="<?= e($search) ?>">
        <button class="btn"><?= icon('search', 16) ?>Search</button>
        <?php if ($search !== ''): ?><a href="class.php" class="btn btn-secondary"><?= icon('x', 16) ?>Clear</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>ID</th><th>Class Name</th><th>Course</th><th>Semester</th><th>Section</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty">No classes found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="id">#<?= e($r['id']) ?></td>
                    <td><?= e($r['class_name']) ?></td>
                    <td><span class="tag"><?= e($r['course_name']) ?></span></td>
                    <td><span class="pill"><?= e($r['semester']) ?></span></td>
                    <td><span class="pill"><?= e($r['section']) ?></span></td>
                    <td class="actions">
                        <a href="class.php?edit=<?= e($r['id']) ?>" class="btn btn-sm btn-edit" title="Edit"><?= icon('edit', 14) ?>Edit</a>
                        <form method="post" action="class.php" class="inline" data-confirm="Delete this class? This cannot be undone.">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="id" value="<?= e($r['id']) ?>">
                            <button type="submit" class="btn btn-sm btn-danger" title="Delete"><?= icon('trash', 14) ?>Delete</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<script>
// Limit the semester box to the number of semesters of the chosen course
(function () {
    const course = document.getElementById('course_id');
    const sem = document.getElementById('semester');
    if (!course || !sem) return;
    function sync() {
        const opt = course.options[course.selectedIndex];
        sem.max = (opt && opt.dataset.sem) ? opt.dataset.sem : 20;
    }
    course.addEventListener('change', sync);
    sync();
})();
</script>
<?php require 'includes/footer.php'; ?>
