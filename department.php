<?php
require_once 'config.php';
$page_title = 'Departments';

$statuses = ['Active', 'Inactive'];
$errors   = [];
$form     = ['id' => '', 'department_name' => '', 'description' => '', 'location' => '', 'status' => 'Active'];

/* ---------------- SAVE (insert / update) & DELETE ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        try {
            $stmt = $pdo->prepare('DELETE FROM department WHERE id = ?');
            $stmt->execute([(int)$_POST['id']]);
            flash('success', 'Department deleted successfully.');
        } catch (PDOException $ex) {
            flash('error', db_error_message($ex, 'department'));
        }
        redirect('department.php');
    }

    if ($action === 'save') {
        $form = [
            'id'              => trim($_POST['id'] ?? ''),
            'department_name' => trim($_POST['department_name'] ?? ''),
            'description'     => trim($_POST['description'] ?? ''),
            'location'        => trim($_POST['location'] ?? ''),
            'status'          => $_POST['status'] ?? 'Active',
        ];

        if ($form['department_name'] === '')            $errors[] = 'Department name is required.';
        if (text_length($form['department_name']) > 100)  $errors[] = 'Department name must be at most 100 characters.';
        if (text_length($form['location']) > 150)         $errors[] = 'Location must be at most 150 characters.';
        if (!in_array($form['status'], $statuses, true)) $errors[] = 'Please select a valid status.';

        if (!$errors) {
            $params = [$form['department_name'], $form['description'], $form['location'], $form['status']];
            try {
                if ($form['id'] === '') {
                    $pdo->prepare('INSERT INTO department (department_name, description, location, status) VALUES (?, ?, ?, ?)')
                        ->execute($params);
                    flash('success', 'Department saved successfully.');
                } else {
                    $params[] = (int)$form['id'];
                    $pdo->prepare('UPDATE department SET department_name = ?, description = ?, location = ?, status = ? WHERE id = ?')
                        ->execute($params);
                    flash('success', 'Department updated successfully.');
                }
                redirect('department.php');
            } catch (PDOException $ex) {
                $errors[] = db_error_message($ex, 'department');
            }
        }
    }
}

/* ---------------- EDIT (load record into form) ---------------- */
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM department WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    } else {
        flash('error', 'Department not found.');
        redirect('department.php');
    }
}

/* ---------------- LIST ---------------- */
$search = trim($_GET['q'] ?? '');
$sql    = 'SELECT * FROM department';
$args   = [];
if ($search !== '') {
    $sql .= ' WHERE department_name LIKE ? OR location LIKE ? OR description LIKE ?';
    $args = array_fill(0, 3, "%$search%");
}
$sql .= ' ORDER BY id DESC';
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
        <h1><span class="h-icon"><?= icon('building') ?></span>Departments</h1>
        <p><?= $view === 'add' ? ($editing ? 'Update the details below and save your changes.' : 'Fill in the details below to add a new record.') : 'View, search, edit or delete records.' ?></p>
    </div>
    <?php if ($view === 'add'): ?>
        <a href="department.php" class="btn btn-secondary"><?= icon('list', 16) ?>Department List</a>
    <?php else: ?>
        <a href="department.php?view=add" class="btn"><?= icon('plus', 16) ?>Add Department</a>
    <?php endif; ?>
</div>

<?php if ($view === 'add'): ?>

<div class="card">
    <h2><span class="h-icon sm"><?= icon($editing ? 'edit' : 'plus') ?></span><?= $editing ? 'Edit Department #' . e($form['id']) : 'Add New Department' ?></h2>
    <?php show_errors($errors); ?>
    <form method="post" action="department.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="department_name">Department Name <span class="req">*</span></label>
                <input type="text" id="department_name" name="department_name" maxlength="100" required value="<?= e($form['department_name']) ?>">
            </div>
            <div class="form-group">
                <label for="location">Location</label>
                <input type="text" id="location" name="location" maxlength="150" value="<?= e($form['location']) ?>">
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
            <a href="<?= $editing ? 'department.php' : 'department.php?view=add' ?>" class="btn btn-secondary"><?= icon($editing ? 'x' : 'reset', 16) ?><?= $editing ? 'Cancel' : 'Reset' ?></a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2><span class="h-icon sm"><?= icon('building') ?></span>Department List <span class="count"><?= count($rows) ?></span></h2>
    <form method="get" class="search-bar">
        <input type="text" name="q" placeholder="Search by name, location or description" value="<?= e($search) ?>">
        <button class="btn"><?= icon('search', 16) ?>Search</button>
        <?php if ($search !== ''): ?><a href="department.php" class="btn btn-secondary"><?= icon('x', 16) ?>Clear</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>ID</th><th>Department Name</th><th>Description</th><th>Location</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty">No departments found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="id">#<?= e($r['id']) ?></td>
                    <td><?= e($r['department_name']) ?></td>
                    <td class="desc"><?= nl2br(e($r['description'])) ?></td>
                    <td><?= e($r['location']) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="actions">
                        <a href="department.php?edit=<?= e($r['id']) ?>" class="btn btn-sm btn-edit" title="Edit"><?= icon('edit', 14) ?>Edit</a>
                        <form method="post" action="department.php" class="inline" data-confirm="Delete this department? This cannot be undone.">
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
