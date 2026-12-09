<?php
require_once __DIR__ . "/php/functions.php";
if (!empty($_COOKIE["remember_login"])) {
    $parts = explode(":", $_COOKIE["remember_login"]);
    if (count($parts) === 2) {
        $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE selector = ?");
        $stmt->execute([$parts[0]]);
    }
}
setcookie("remember_login", "", [
    "expires" => time() - 3600,
    "path" => "/",
    "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
    "httponly" => true,
    "samesite" => "Lax"
]);
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $p = session_get_cookie_params();
    setcookie(session_name(), "", [
        "expires" => time() - 42000,
        "path" => $p["path"],
        "domain" => $p["domain"],
        "secure" => $p["secure"],
        "httponly" => $p["httponly"],
        "samesite" => "Lax"
    ]);
}
session_destroy();
header("Location: index.php");
exit;
