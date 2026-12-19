<?php
// =====================================================================
//  config.php - database connection, PHP session and global settings
//  Default values = a normal local XAMPP install (user "root", no password).
//  To use other values (hosting, other password, Gmail SMTP) do NOT edit
//  this file: copy config.local.example.php to config.local.php and fill it.
// =====================================================================

date_default_timezone_set("Africa/Cairo");   // PHP and the OTP expiry times use the same clock

// ---- default settings (local XAMPP) ----
$host = "localhost";
$dbname = "lost_and_found";
$dbuser = "root";
$dbpass = "";

$smtpUser = "";      // Gmail address that sends the verification codes
$smtpPass = "";      // Gmail "App Password" (16 characters, NOT the normal password)
$showErrors = false; // true = show raw PHP errors while you are developing

// ---- private overrides (this file is NOT shared / uploaded to git) ----
if (is_file(__DIR__ . "/config.local.php")) {
    require __DIR__ . "/config.local.php";
}

define("SMTP_USER", $smtpUser);
define("SMTP_PASS", str_replace(" ", "", $smtpPass));
// If no SMTP account is set, the site runs in DEMO mode: the 6-digit code is shown
// on the page instead of being emailed (so the project can be tested without Gmail).
define("DEMO_SHOW_OTP", SMTP_USER === "" || SMTP_PASS === "");

// Visitors must never see raw PHP errors or database details.
ini_set("display_errors", $showErrors ? "1" : "0");
ini_set("log_errors", "1");
set_exception_handler(function ($e) {
    error_log("Lost&Found error: " . $e->getMessage() . " in " . $e->getFile() . ":" . $e->getLine());
    if (!headers_sent()) http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Something went wrong</title>'
       . '<link rel="stylesheet" href="css/base.css"><link rel="stylesheet" href="css/components.css"></head>'
       . '<body><div class="empty"><h3>Something went wrong</h3>'
       . '<p>The page could not be loaded. Please try again.</p>'
       . '<a class="btn" href="index.php">Back to home</a></div></body></html>';
    exit;
});

// ---- database connection (PDO + prepared statements everywhere) ----
try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false
        ]
    );
} catch (PDOException $e) {
    error_log("Lost&Found DB connection failed: " . $e->getMessage());
    http_response_code(500);
    exit("Database connection failed. Check php/config.php (or php/config.local.php) and import database.sql.");
}

// ---- session (cookie flags make session theft harder) ----
if (session_status() === PHP_SESSION_NONE) {
    ini_set("session.use_strict_mode", "1");
    session_set_cookie_params([
        "lifetime" => 0,
        "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true,
        "samesite" => "Lax"
    ]);
    session_start();
}
