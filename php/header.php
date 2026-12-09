<?php
require_once __DIR__ . "/functions.php";
$pageTitle = $pageTitle ?? "Lost & Found";
$currentPage = basename($_SERVER["PHP_SELF"]);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle) ?> | Lost & Found</title>
<link rel="stylesheet" href="css/style.css">
<script src="js/script.js" defer></script>
</head>
<body>
<header class="site-header">
    <a class="brand" href="index.php">Lost <span>&</span> Found</a>
    <nav>
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
        <a href="items.php" class="<?= $currentPage === 'items.php' ? 'active' : '' ?>">Browse items</a>
        <?php if (isLoggedIn()): ?>
            <a href="report.php" class="<?= $currentPage === 'report.php' ? 'active' : '' ?>">Report item</a>
            <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">My profile</a>
            <?php if (isAdmin()): ?>
                <a href="admin.php" class="admin-link <?= $currentPage === 'admin.php' ? 'active' : '' ?>">Admin</a>
            <?php endif; ?>
            <a class="nav-cta" href="logout.php">Logout</a>
        <?php else: ?>
            <a href="login.php" class="<?= $currentPage === 'login.php' ? 'active' : '' ?>">Login</a>
            <a class="nav-cta" href="register.php">Register</a>
        <?php endif; ?>
    </nav>
</header>
<main class="container">
<?php if ($flash): ?>
    <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'error' ?>">
        <?= clean($flash['message']) ?>
    </div>
<?php endif; ?>