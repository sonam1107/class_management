<?php
require_once 'config.php';
$page_title = 'Faculty';

$statuses    = ['Active', 'Inactive'];
$errors      = [];
$form        = ['id' => '', 'faculty_name' => '', 'mobile_no' => '', 'address' => '', 'department_id' => '', 'email' => '', 'status' => 'Active'];
$departments = $pdo->query('SELECT id, department_name, status FROM department ORDER BY department_name')->fetchAll();

/* ---------------- SAVE (insert / update) & DELETE ---------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'delete') {
        try {
            $pdo->prepare('DELETE FROM faculty WHERE id = ?')->execute([(int)$_POST['id']]);
            flash('success', 'Faculty member deleted successfully.');
        } catch (PDOException $ex) {
            flash('error', db_error_message($ex, 'faculty member'));
        }
        redirect('faculty.php');
    }

    if ($action === 'save') {
        $form = [
            'id'            => trim($_POST['id'] ?? ''),
            'faculty_name'  => trim($_POST['faculty_name'] ?? ''),
            'mobile_no'     => trim($_POST['mobile_no'] ?? ''),
            'address'       => trim($_POST['address'] ?? ''),
            'department_id' => trim($_POST['department_id'] ?? ''),
            'email'         => strtolower(trim($_POST['email'] ?? '')),
            'status'        => $_POST['status'] ?? 'Active',
        ];

        if ($form['faculty_name'] === '')           $errors[] = 'Faculty name is required.';
        if (text_length($form['faculty_name']) > 100) $errors[] = 'Faculty name must be at most 100 characters.';
        if (!preg_match('/^[0-9]{10}$/', $form['mobile_no'])) $errors[] = 'Mobile number must be exactly 10 digits.';
        if (!ctype_digit($form['department_id']))  $errors[] = 'Please select a department.';
        if (!filter_var($form['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Please enter a valid email address.';
        if (text_length($form['email']) > 150)        $errors[] = 'Email must be at most 150 characters.';
        if (!in_array($form['status'], $statuses, true)) $errors[] = 'Please select a valid status.';

        if (!$errors) {
            $params = [$form['faculty_name'], $form['mobile_no'], $form['address'], (int)$form['department_id'], $form['email'], $form['status']];
            try {
                if ($form['id'] === '') {
                    $pdo->prepare('INSERT INTO faculty (faculty_name, mobile_no, address, department_id, email, status) VALUES (?, ?, ?, ?, ?, ?)')
                        ->execute($params);
                    flash('success', 'Faculty member saved successfully.');
                } else {
                    $params[] = (int)$form['id'];
                    $pdo->prepare('UPDATE faculty SET faculty_name = ?, mobile_no = ?, address = ?, department_id = ?, email = ?, status = ? WHERE id = ?')
                        ->execute($params);
                    flash('success', 'Faculty member updated successfully.');
                }
                redirect('faculty.php');
            } catch (PDOException $ex) {
                $errors[] = ($ex->errorInfo[1] ?? 0) == 1062
                    ? 'A faculty member with this email already exists.'
                    : db_error_message($ex, 'faculty member');
            }
        }
    }
}

/* ---------------- EDIT ---------------- */
if (isset($_GET['edit']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
    $stmt = $pdo->prepare('SELECT * FROM faculty WHERE id = ?');
    $stmt->execute([(int)$_GET['edit']]);
    $row = $stmt->fetch();
    if ($row) {
        $form = $row;
    } else {
        flash('error', 'Faculty member not found.');
        redirect('faculty.php');
    }
}

/* ---------------- LIST ---------------- */
$search = trim($_GET['q'] ?? '');
$sql    = 'SELECT f.*, d.department_name FROM faculty f JOIN department d ON d.id = f.department_id';
$args   = [];
if ($search !== '') {
    $sql .= ' WHERE f.faculty_name LIKE ? OR f.email LIKE ? OR f.mobile_no LIKE ? OR d.department_name LIKE ?';
    $args = array_fill(0, 4, "%$search%");
}
$sql .= ' ORDER BY f.id DESC';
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
        <h1><span class="h-icon"><?= icon('users') ?></span>Faculty</h1>
        <p><?= $view === 'add' ? ($editing ? 'Update the details below and save your changes.' : 'Fill in the details below to add a new record.') : 'View, search, edit or delete records.' ?></p>
    </div>
    <?php if ($view === 'add'): ?>
        <a href="faculty.php" class="btn btn-secondary"><?= icon('list', 16) ?>Faculty List</a>
    <?php else: ?>
        <a href="faculty.php?view=add" class="btn"><?= icon('plus', 16) ?>Add Faculty</a>
    <?php endif; ?>
</div>

<?php if ($view === 'add'): ?>

<div class="card">
    <h2><span class="h-icon sm"><?= icon($editing ? 'edit' : 'plus') ?></span><?= $editing ? 'Edit Faculty #' . e($form['id']) : 'Add New Faculty' ?></h2>
    <?php show_errors($errors); ?>
    <?php if (!$departments): ?>
        <div class="alert alert-error">No departments found. Please <a href="department.php">add a department</a> first.</div>
    <?php endif; ?>
    <form method="post" action="faculty.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="id" value="<?= e($form['id']) ?>">
        <div class="form-grid">
            <div class="form-group">
                <label for="faculty_name">Faculty Name <span class="req">*</span></label>
                <input type="text" id="faculty_name" name="faculty_name" maxlength="100" required value="<?= e($form['faculty_name']) ?>">
            </div>
            <div class="form-group">
                <label for="mobile_no">Mobile No <span class="req">*</span></label>
                <input type="tel" id="mobile_no" name="mobile_no" pattern="[0-9]{10}" maxlength="10" placeholder="10 digit number" required value="<?= e($form['mobile_no']) ?>">
            </div>
            <div class="form-group">
                <label for="email">Email <span class="req">*</span></label>
                <input type="email" id="email" name="email" maxlength="150" required value="<?= e($form['email']) ?>">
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
                <label for="address">Address</label>
                <textarea id="address" name="address"><?= e($form['address']) ?></textarea>
            </div>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn"><?= icon('save', 16) ?><?= $editing ? 'Update' : 'Save' ?></button>
            <a href="<?= $editing ? 'faculty.php' : 'faculty.php?view=add' ?>" class="btn btn-secondary"><?= icon($editing ? 'x' : 'reset', 16) ?><?= $editing ? 'Cancel' : 'Reset' ?></a>
        </div>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2><span class="h-icon sm"><?= icon('users') ?></span>Faculty List <span class="count"><?= count($rows) ?></span></h2>
    <form method="get" class="search-bar">
        <input type="text" name="q" placeholder="Search by name, email, mobile or department" value="<?= e($search) ?>">
        <button class="btn"><?= icon('search', 16) ?>Search</button>
        <?php if ($search !== ''): ?><a href="faculty.php" class="btn btn-secondary"><?= icon('x', 16) ?>Clear</a><?php endif; ?>
    </form>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>ID</th><th>Faculty Name</th><th>Mobile No</th><th>Email</th><th>Department</th><th>Address</th><th>Status</th><th>Actions</th></tr>
            </thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="8" class="empty">No faculty members found.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="id">#<?= e($r['id']) ?></td>
                    <td><div class="person"><span class="avatar"><?= e(initials($r['faculty_name'])) ?></span><?= e($r['faculty_name']) ?></div></td>
                    <td><?= e($r['mobile_no']) ?></td>
                    <td><?= e($r['email']) ?></td>
                    <td><span class="tag"><?= e($r['department_name']) ?></span></td>
                    <td class="desc"><?= nl2br(e($r['address'])) ?></td>
                    <td><?= status_badge($r['status']) ?></td>
                    <td class="actions">
                        <a href="faculty.php?edit=<?= e($r['id']) ?>" class="btn btn-sm btn-edit" title="Edit"><?= icon('edit', 14) ?>Edit</a>
                        <form method="post" action="faculty.php" class="inline" data-confirm="Delete this faculty member? This cannot be undone.">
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
