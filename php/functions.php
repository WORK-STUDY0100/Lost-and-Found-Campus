<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/avatars.php";

function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}
function isLoggedIn() {
    return isset($_SESSION["user_id"]);
}
function isAdmin() {
    return isLoggedIn() && ($_SESSION["user_role"] ?? "user") === "admin";
}
function getUserTheme() {
    return (isLoggedIn() && ($_SESSION["user_theme"] ?? "light") === "dark") ? "dark" : "light";
}
function requireLogin() {
    if (!isLoggedIn()) {
        setFlash("error", "Please login first to access this page.");
        header("Location: login.php");
        exit;
    }
}
function requireAdmin() {
    if (!isAdmin()) {
        setFlash("error", "Access denied. Admins only.");
        header("Location: index.php");
        exit;
    }
}
function setFlash($type, $message) {
    $_SESSION["flash"] = ["type" => $type, "message" => $message];
}
function getFlash() {
    if (!empty($_SESSION["flash"])) {
        $flash = $_SESSION["flash"];
        unset($_SESSION["flash"]);
        return $flash;
    }
    return null;
}
function csrfToken() {
    if (empty($_SESSION["csrf_token"])) {
        $_SESSION["csrf_token"] = bin2hex(random_bytes(32));
    }
    return $_SESSION["csrf_token"];
}
function verifyCsrf() {
    $sent = $_POST["csrf_token"] ?? "";
    $saved = $_SESSION["csrf_token"] ?? "";
    if (!$sent || !$saved || !hash_equals($saved, $sent)) {
        http_response_code(403);
        exit("Invalid request. Refresh the page and try again.");
    }
}
function loginUser($user) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["user_role"] = $user["role"] ?? "user";
    $_SESSION["user_avatar"] = $user["avatar"] ?? null;
    $_SESSION["user_theme"] = ($user["theme"] ?? "light") === "dark" ? "dark" : "light";
}
function createRememberToken($userId) {
    global $pdo;
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $hash = hash("sha256", $validator);
    $expires = date("Y-m-d H:i:s", time() + 30 * 86400);

    $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $selector, $hash, $expires]);

    setcookie("remember_login", $selector . ":" . $validator, [
        "expires" => time() + 30 * 86400, "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true, "samesite" => "Lax"
    ]);
}
function restoreRememberLogin() {
    global $pdo;
    if (isLoggedIn() || empty($_COOKIE["remember_login"])) return;

    $parts = explode(":", $_COOKIE["remember_login"]);
    if (count($parts) !== 2) return;
    [$selector, $validator] = $parts;

    $stmt = $pdo->prepare("SELECT * FROM remember_tokens WHERE selector = ? AND expires_at > NOW()");
    $stmt->execute([$selector]);
    $token = $stmt->fetch();

    if (!$token || !hash_equals($token["token_hash"], hash("sha256", $validator))) return;

    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, theme FROM users WHERE id = ?");
    $stmt->execute([$token["user_id"]]);
    $user = $stmt->fetch();
    if (!$user) return;

    $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?");
    $stmt->execute([$token["id"]]);

    loginUser($user);
    createRememberToken($user["id"]);
}
restoreRememberLogin();