<?php
require_once __DIR__ . "/functions.php";
$pageTitle = $pageTitle ?? "Lost & Found";
$currentPage = basename($_SERVER["PHP_SELF"]);
$flash = getFlash();
$themeClass = getUserTheme() === "dark" ? "dark-theme" : "";

$brandSvgRaw = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><defs><linearGradient id="bgG" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#0f172a"/><stop offset="100%" stop-color="#1e3a8a"/></linearGradient><linearGradient id="lensG" x1="0" y1="0" x2="1" y2="1"><stop offset="0%" stop-color="#38bdf8"/><stop offset="100%" stop-color="#60a5fa"/></linearGradient></defs><rect width="64" height="64" rx="16" fill="url(#bgG)"/><polygon points="32,9 53,18 32,27 11,18" fill="#f8fafc"/><path d="M20,22.5 L20,28.5 C20,31.5 44,31.5 44,28.5 L44,22.5 L32,27.5 Z" fill="#cbd5e1"/><line x1="50" y1="19.5" x2="50" y2="28" stroke="#fbbf24" stroke-width="2.4" stroke-linecap="round"/><circle cx="50" cy="29.5" r="2.2" fill="#fbbf24"/><circle cx="29" cy="41" r="10.5" fill="none" stroke="url(#lensG)" stroke-width="4.8"/><circle cx="29" cy="41" r="5" fill="#38bdf8" fill-opacity="0.2"/><line x1="37" y1="49" x2="47" y2="57" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/></svg>';
$faviconSvg = rawurlencode($brandSvgRaw);
?>
<!DOCTYPE html>
<html lang="en" class="<?= $themeClass ?>">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= clean($pageTitle) ?> | Lost &amp; Found</title>
<link rel="icon" type="image/svg+xml" href="data:image/svg+xml;utf8,<?= $faviconSvg ?>">
<?php foreach (["base", "layout", "components", "forms", "home", "items", "auth", "profile", "dashboard", "animations", "dark-theme", "responsive"] as $cssFile): ?>
<link rel="stylesheet" href="css/<?= $cssFile ?>.css">
<?php endforeach; ?>
<script src="js/main.js" defer></script>
<script src="js/validation.js" defer></script>
<?php foreach (($extraScripts ?? []) as $scriptFile): ?>
<script src="js/<?= clean($scriptFile) ?>.js" defer></script>
<?php endforeach; ?>
</head>
<body class="<?= $themeClass ?>">
<header class="site-header">
    <a class="brand" href="index.php">
        <svg class="brand-logo-svg" width="32" height="32" viewBox="0 0 64 64" aria-hidden="true">
            <defs>
                <linearGradient id="navBgG" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#0f172a"/>
                    <stop offset="100%" stop-color="#1e3a8a"/>
                </linearGradient>
                <linearGradient id="navLensG" x1="0" y1="0" x2="1" y2="1">
                    <stop offset="0%" stop-color="#38bdf8"/>
                    <stop offset="100%" stop-color="#60a5fa"/>
                </linearGradient>
            </defs>
            <rect width="64" height="64" rx="16" fill="url(#navBgG)"/>
            <!-- graduation cap -->
            <polygon points="32,9 53,18 32,27 11,18" fill="#f8fafc"/>
            <path d="M20,22.5 L20,28.5 C20,31.5 44,31.5 44,28.5 L44,22.5 L32,27.5 Z" fill="#cbd5e1"/>
            <line x1="50" y1="19.5" x2="50" y2="28" stroke="#fbbf24" stroke-width="2.4" stroke-linecap="round"/>
            <circle cx="50" cy="29.5" r="2.2" fill="#fbbf24"/>
            <!-- search lens -->
            <circle cx="29" cy="41" r="10.5" fill="none" stroke="url(#navLensG)" stroke-width="4.8"/>
            <circle cx="29" cy="41" r="5" fill="#38bdf8" fill-opacity="0.2"/>
            <line x1="37" y1="49" x2="47" y2="57" stroke="#ffffff" stroke-width="5" stroke-linecap="round"/>
        </svg>
        <span>Lost <span class="amp">&</span> Found</span>
    </a>
    <button type="button" class="nav-toggle" id="navToggle" aria-label="Open menu" aria-expanded="false" aria-controls="mainNav">
        <span></span><span></span><span></span>
    </button>
    <nav id="mainNav">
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
    <div class="flash-wrap">
        <div class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'error' ?>" role="alert">
            <span><?= clean($flash['message']) ?></span>
            <button type="button" class="flash-close" aria-label="Close message">&times;</button>
        </div>
    </div>
<?php endif; ?>
<?php if (DEMO_SHOW_OTP && !empty($_SESSION["demo_otp"]) && in_array($currentPage, ["verify.php", "forgot_password.php", "profile.php"], true)): ?>
    <div class="flash-wrap">
        <div class="alert alert-info" role="status">
            <span><b>Demo mode:</b> no Gmail SMTP account is configured, so no email is sent.
            Your verification code is <b><?= clean($_SESSION["demo_otp"]["code"]) ?></b>.</span>
        </div>
    </div>
<?php endif; ?>
