<?php
require_once __DIR__ . "/functions.php";
$pageTitle = $pageTitle ?? "Lost & Found";
$currentPage = basename($_SERVER["PHP_SELF"]);
$flash = getFlash();
$themeClass = getUserTheme() === "dark" ? "dark-theme" : "";
$faviconSvg = rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="16" fill="#172b45"/><circle cx="28" cy="28" r="14" fill="none" stroke="#38bdf8" stroke-width="6"/><line x1="39" y1="39" x2="52" y2="52" stroke="#ffffff" stroke-width="6" stroke-linecap="round"/></svg>');
?>
<!DOCTYPE html>
<html lang="en" class="<?= $themeClass ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle) ?> | Lost & Found</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml;utf8,<?= $faviconSvg ?>">
<link rel="stylesheet" href="css/style.css">
<script src="js/script.js" defer></script>
</head>
<body class="<?= $themeClass ?>">
<header class="site-header">
    <a class="brand" href="index.php">
        <svg width="24" height="24" viewBox="0 0 64 64" style="vertical-align:-4px;margin-right:6px"><rect width="64" height="64" rx="14" fill="#172b45"/><circle cx="28" cy="28" r="14" fill="none" stroke="#38bdf8" stroke-width="6"/><line x1="39" y1="39" x2="52" y2="52" stroke="#ffffff" stroke-width="6" stroke-linecap="round"/></svg>
        Lost <span>&</span> Found
    </a>
    <nav>
        <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">Home</a>
        <a href="items.php" class="<?= $currentPage === 'items.php' ? 'active' : '' ?>">Browse items</a>
        <a href="dashboard.php" class="<?= $currentPage === 'dashboard.php' ? 'active' : '' ?>">Dashboard</a>
        <?php if (isLoggedIn()): ?>
            <a href="report.php" class="<?= $currentPage === 'report.php' ? 'active' : '' ?>">Report item</a>
            <a href="profile.php" class="<?= $currentPage === 'profile.php' ? 'active' : '' ?>">My profile</a>
            <?php if (isAdmin()): ?>
                <a href="admin.php" class="admin-link <?= $currentPage === 'admin.php' ? 'active' : '' ?>">Admin</a>
            <?php endif; ?>
            <a href="profile.php" class="user-pill" title="Open Profile & Settings">
                <img src="<?= clean(getUserAvatarUrl($_SESSION['user_avatar'] ?? null, $_SESSION['user_name'] ?? 'U')) ?>" alt="Avatar">
                <span><?= clean($_SESSION["user_name"]) ?></span>
            </a>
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