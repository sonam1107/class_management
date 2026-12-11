<?php
require_once 'config.php';
$page_title = 'Courses';

$statuses    = ['Active', 'Inactive'];
$errors      = [];
$form        = ['id' => '', 'course_name' => '', 'duration' => '', 'no_of_sem' => '', 'department_id' => '', 'description' => '', 'status' => 'Active'];
$departments = $pdo->query('SELECT id, department_name, status FROM department ORDER BY department_name')->fetchAll();

/* ---------------- SAVE (insert / update) & DELETE ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM course WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success', 'Course deleted successfully.');
        } catch (PDOException $ex) {
            flash('error', db_error_message($ex, 'course'));
        }
        redirect('course.php');
    }

    if ($action === 'save') {
        $form = [
            'id'            => trim($_POST['id'] ?? ''),
            'course_name'   => trim($_POST['course_name'] ?? ''),
            'duration'      => trim($_POST['duration'] ?? ''),
            'no_of_sem'     => trim($_POST['no_of_sem'] ?? ''),
            'department_id' => trim($_POST['department_id'] ?? ''),
            'description'   => trim($_POST['description'] ?? ''),
            'status'        => $_POST['status'] ?? 'Active',
        ];

        if ($form['course_name'] === '')            $errors[] = 'Course name is required.';
        if (text_length($form['course_name']) > 100)  $errors[] = 'Course name must be at most 100 characters.';
        if ($form['duration'] === '')               $errors[] = 'Duration is required.';
        if (text_length($form['duration']) > 50)      $errors[] = 'Duration must be at most 50 characters.';
        if (!ctype_digit($form['no_of_sem']) || (int)$form['no_of_sem'] < 1 || (int)$form['no_of_sem'] > 20)
            $errors[] = 'Number of semesters must be a whole number between 1 and 20.';
        if (!ctype_digit($form['department_id']))   $errors[] = 'Please select a department.';
        if (!in_array($form['status'], $statuses, true)) $errors[] = 'Please select a valid status.';

        if (!$errors) {
            $params = [$form['course_name'], $form['duration'], (int)$form['no_of_sem'], (int)$form['department_id'], $form['description'], $form['status']];
            try {
                if ($form['id'] === '') {
                    $pdo->prepare('INSERT INTO course (course_name, duration, no_of_sem, department_id, description, status) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute($params);
                    flash('success', 'Course saved successfully.');
                } else {
                    $params[] = (int)$form['id'];
                    $pdo->prepare('UPDATE course SET course_name = ?, duration = ?, no_of_sem = ?, department_id = ?, description = ?, status = ? WHERE id = ?')
                        ->execute($params);
                    flash('success', 'Course updated successfully.');
                }
                redirect('course.php');
            } catch (PDOException $ex) {
                $errors[] = db_error_message($ex, 'course');
            }
        }
    }
}

/* ---------------- EDIT ---------------- */
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM course WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    } else {
        flash('error', 'Course not found.');
        redirect('course.php');
    }
}

/* ---------------- LIST ---------------- */
$search = trim($_GET['q'] ?? '');
$sql    = 'SELECT c.*, d.department_name FROM course c JOIN department d ON d.id = c.department_id';
$args   = [];
if ($search !== '') {
    $sql .= ' WHERE c.course_name LIKE ? OR d.department_name LIKE ? OR c.duration LIKE ?';
    $args = array_fill(0, 3, "%$search%");
}
$sql .= ' ORDER BY c.id DESC';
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
        <h1><span class="h-icon"><?= icon('book') ?></span>Courses</h1>
        <p><?= $view === 'add' ? ($editing ? 'Update the details below and save your changes.' : 'Fill in the details below to add a new record.') : 'View, search, edit or delete records.' ?></p>
    </div>
    <?php if ($view === 'add'): ?>
        <a href="course.php" class="btn btn-secondary"><?= icon('list', 16) ?>Course List</a>
    <?php else: ?>
        <a href="course.php?view=add" class="btn"><?= icon('plus', 16) ?>Add Course</a>
    <?php endif; ?>
</div>

<?php if ($view === 'add'): ?>

<div class="card">
    <h2><span class="h-icon sm"><?= icon($editing ? 'edit' : 'plus') ?></span><?= $editing ? 'Edit Course #' . e($form['id']) : 'Add New Course' ?></h2>
    <?php show_errors($errors); ?>
    <?php if (!$departments): ?>
        <div class="alert alert-error">No departments found. Please <a href="department.php">add a department</a> first.</div>
    <?php endif; ?>
    <form method="post" action="course.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="course_name">Course Name <span class="req">*</span></label>
                <input type="text" id="course_name" name="course_name" maxlength="100" required value="<?= e($form['course_name']) ?>">
            </div>
            <div class="form-group">
                <label for="duration">Duration <span class="req">*</span></label>
                <input type="text" id="duration" name="duration" maxlength="50" placeholder="e.g. 3 Years" required value="<?= e($form['duration']) ?>">
            </div>
            <div class="form-group">
                <label for="no_of_sem">No. of Semesters <span class="req">*</span></label>
                <input type="number" id="no_of_sem" name="no_of_sem" min="1" max="20" required value="<?= e($form['no_of_sem']) ?>">
            </div>
            <div class="form-group">
                <label for="department_id">Department <span class="req">*</span></label>
                <select id="department_id" name="department_id" required>
                    <option value="">-- Select Department --</option>
                    <?php foreach ($departments as $d): ?>
                        <option value="<?= e($d['id']) ?>" <?= (string)$form['department_id'] === (string)$d['id'] ? 'selected' : '' ?>>
                            <?= e($d['department_name']) ?><?= $d['status'] === 'Inactive' ? ' (Inactive)' : '' ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="status">Status <span class="req">*</span></label>
                <select id="status" name="status">
                    <?php foreach ($statuses as $s): ?>
                        <option value="<?= $s ?>" <?= $form['status'] === $s ? 'selected' : '' ?>><?= $s ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group full">
                <label for="description">Description</label>
                <textarea id="description" name="description"><?= e($form['description']) ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn"><?= icon('save', 16) ?><?= $editing ? 'Update' : 'Save' ?></button>
            <a href="<?= $editing ? 'course.php' : 'course.php?view=add' ?>" class="btn btn-secondary"><?= icon($editing ? 'x' : 'reset', 16) ?><?= $editing ? 'Cancel' : 'Reset' ?></a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2><span class="h-icon sm"><?= icon('book') ?></span>Course List <span class="count"><?= count($rows) ?></span></h2>
    <form method="get" class="search-bar">
        <input type="text" name="q" placeholder="Search by course, department or duration" value="<?= e($search) ?>">
        <button class="btn"><?= icon('search', 16) ?>Search</button>
        <?php if ($search !== ''): ?><a href="course.php" class="btn btn-secondary"><?= icon('x', 16) ?>Clear</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>ID</th><th>Course Name</th><th>Duration</th><th>Semesters</th><th>Department</th><th>Description</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="empty">No courses found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="id">#<?= e($r['id']) ?></td>
                    <td><?= e($r['course_name']) ?></td>
                    <td><?= e($r['duration']) ?></td>
                    <td><span class="pill"><?= e($r['no_of_sem']) ?></span></td>
                    <td><span class="tag"><?= e($r['department_name']) ?></span></td>
                    <td class="desc"><?= nl2br(e($r['description'])) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="actions">
                        <a href="course.php?edit=<?= e($r['id']) ?>" class="btn btn-sm btn-edit" title="Edit"><?= icon('edit', 14) ?>Edit</a>
                        <form method="post" action="course.php" class="inline" data-confirm="Delete this course? This cannot be undone.">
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
<?php require 'includes/footer.php'; ?>
