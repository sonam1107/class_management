<?php
$current = basename($_SERVER['PHP_SELF']);
$currentView = $view ?? 'list';          // set by each CRUD page: "add" or "list"
$editingNow  = !empty($editing);

// Left menu: each table has its own "Add" and "List" link
$menu = [
    'department.php' => ['Departments', 'building', 'Department'],
    'course.php'     => ['Courses',     'book',     'Course'],
    'class.php'      => ['Classes',     'layers',   'Class'],
    'faculty.php'    => ['Faculty',     'users',    'Faculty'],
];

if (isset($menu[$current])) {
    [$groupLabel, , $single] = $menu[$current];
    $crumbs = [[$groupLabel, $current]];
    $crumbs[] = [$currentView === 'add' ? ($editingNow ? "Edit $single" : "Add $single") : "$single List", null];
} else {
    $crumbs = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($page_title ?? 'Dashboard') ?> | Class Management System</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="layout">
    <aside class="sidebar" id="sidebar">
        <a href="index.php" class="brand">
            <span class="brand-logo"><?= icon('cap', 22) ?></span>
            <span class="brand-text">Class Management<small>System</small></span>
        </a>
        <nav class="side-nav">
            <div class="nav-label">Main</div>
            <a href="index.php" class="<?= $current === 'index.php' ? 'active' : '' ?>"><?= icon('dashboard', 19) ?><span>Dashboard</span></a>

            <div class="nav-label">Manage</div>
            <?php foreach ($menu as $file => [$label, $ic, $single]):
                $open   = $current === $file;
                $addOn  = $open && $currentView === 'add';
                $listOn = $open && $currentView !== 'add'; ?>
                <div class="nav-group<?= $open ? ' open' : '' ?>">
                    <button type="button" class="nav-group-title" aria-expanded="<?= $open ? 'true' : 'false' ?>">
                        <?= icon($ic, 19) ?><span><?= $label ?></span><span class="chev"><?= icon('chevron', 16) ?></span>
                    </button>
                    <div class="sub-nav">
                        <a href="<?= $file ?>?view=add" class="<?= $addOn ? 'active' : '' ?>"><?= icon($addOn && $editingNow ? 'edit' : 'plus', 15) ?><span><?= $addOn && $editingNow ? "Edit $single" : "Add $single" ?></span></a>
                        <a href="<?= $file ?>" class="<?= $listOn ? 'active' : '' ?>"><?= icon('list', 15) ?><span><?= $single ?> List</span></a>
                    </div>
                </div>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-card">
            <div class="sidebar-card-icon"><?= icon('cap', 20) ?></div>
            <b>Academic Year <?= date('Y') ?>–<?= date('y') + 1 ?></b>
            <span>Manage departments, courses, classes and faculty in one place.</span>
        </div>
    </aside>
    <div class="overlay" id="overlay"></div>

    <div class="main">
        <header class="topbar">
            <button class="menu-btn" id="menuBtn" aria-label="Open menu"><?= icon('menu', 22) ?></button>
            <div class="crumbs">
                <a href="index.php">Home</a>
                <?php foreach ($crumbs as $i => [$text, $link]): ?>
                    <span>/</span>
                    <?php if ($link): ?><a href="<?= $link ?>"><?= e($text) ?></a><?php else: ?><b><?= e($text) ?></b><?php endif; ?>
                <?php endforeach; ?>
            </div>
            <div class="topbar-right">
                <span class="date-chip"><?= icon('calendar', 16) ?><?= date('D, d M Y') ?></span>
                <span class="user-chip"><span class="avatar sm">AD</span><span class="user-name">Admin</span></span>
            </div>
        </header>

        <main class="content">
<?php if ($f = get_flash()): ?>
            <div class="toast toast-<?= e($f['type']) ?>" role="status">
                <span class="toast-icon"><?= icon($f['type'] === 'success' ? 'check' : 'alert', 18) ?></span>
                <span class="toast-msg"><?= e($f['message']) ?></span>
                <button class="toast-close" aria-label="Close"><?= icon('x', 16) ?></button>
            </div>
<?php endif; ?>
