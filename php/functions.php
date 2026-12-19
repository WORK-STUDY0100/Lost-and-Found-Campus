<?php
// =====================================================================
//  functions.php - helper functions shared by every page
//  Every page starts with:  require_once __DIR__ . "/php/functions.php";
// =====================================================================
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/avatars.php";

// ---------- constants (one place to change a rule) ----------
const ITEM_CATEGORIES = ["Electronics", "Books", "Accessories", "Clothing", "Keys", "Other"];
const MAX_NAME_LEN        = 100;   // users.name        VARCHAR(100)
const MAX_TITLE_LEN       = 150;   // items.title       VARCHAR(150)
const MAX_LOCATION_LEN    = 150;   // items.location    VARCHAR(150)
const MAX_DESCRIPTION_LEN = 2000;  // items.description TEXT (we limit it ourselves)
const MAX_MESSAGE_LEN     = 1000;  // messages.message  TEXT (we limit it ourselves)
const MAX_REASON_LEN      = 255;   // reports.reason    VARCHAR(255)

const OTP_LIFETIME     = 600;      // a code is valid for 10 minutes
const OTP_MAX_ATTEMPTS = 5;        // wrong tries allowed for ONE code
const OTP_COOLDOWN     = 60;       // seconds to wait before another code is emailed

// ---------- output / text cleaning ----------
// Safe text for HTML (stops XSS). Use it on everything printed from the database or the user.
function clean($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

// One-line text: removes new lines / tabs / control characters, trims the spaces.
function cleanSingleLine($value) {
    $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', (string)$value);
    return trim(preg_replace('/\s+/u', ' ', $value));
}

// Multi-line text (descriptions, messages): keeps new lines but removes other control characters.
function cleanMultiLine($value) {
    $value = str_replace("\r\n", "\n", (string)$value);
    return trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value));
}

// ---------- login state ----------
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

// ---------- flash messages (shown once after a redirect) ----------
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

// ---------- CSRF protection for every POST form ----------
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

// ---------- password rule (same rule in register, reset and change password) ----------
// Returns an error text, or "" when the password is fine. js/validation.js uses the same rule.
function passwordProblem($password) {
    if (strlen($password) < 8 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        return "Password must be 8 to 72 characters and include both letters and numbers.";
    }
    return "";
}

// ---------- login / logout of the session ----------
function loginUser($user) {
    session_regenerate_id(true);
    $_SESSION["user_id"] = (int)$user["id"];
    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["user_role"] = $user["role"] ?? "user";
    $_SESSION["user_avatar"] = $user["avatar"] ?? null;
    $_SESSION["user_theme"] = ($user["theme"] ?? "light") === "dark" ? "dark" : "light";
}

function clearLoginSession() {
    foreach (["user_id", "user_name", "user_email", "user_role", "user_avatar", "user_theme"] as $key) {
        unset($_SESSION[$key]);
    }
}

// ---------- "Remember me" cookie ----------
function rememberCookieOptions($expires) {
    return [
        "expires" => $expires, "path" => "/",
        "secure" => !empty($_SERVER["HTTPS"]) && $_SERVER["HTTPS"] !== "off",
        "httponly" => true, "samesite" => "Lax"
    ];
}
function createRememberToken($userId) {
    global $pdo;
    $selector = bin2hex(random_bytes(16));
    $validator = bin2hex(random_bytes(32));
    $hash = hash("sha256", $validator);
    $expires = date("Y-m-d H:i:s", time() + 30 * 86400);

    $stmt = $pdo->prepare("INSERT INTO remember_tokens (user_id, selector, token_hash, expires_at) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $selector, $hash, $expires]);

    setcookie("remember_login", $selector . ":" . $validator, rememberCookieOptions(time() + 30 * 86400));
}
function clearRememberCookie() {
    setcookie("remember_login", "", rememberCookieOptions(time() - 3600));
}
// After a password change every "remember me" device must log in again.
function deleteRememberTokens($userId) {
    global $pdo;
    $pdo->prepare("DELETE FROM remember_tokens WHERE user_id = ?")->execute([$userId]);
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

    // a token can be used only once: delete it and create a new one
    $stmt = $pdo->prepare("DELETE FROM remember_tokens WHERE id = ?");
    $stmt->execute([$token["id"]]);

    loginUser($user);
    createRememberToken($user["id"]);
}

// ---------- the logged-in account was deleted by the admin ----------
// Without this, the old session keeps "user_id" of a user that no longer exists,
// and the next INSERT (message, report ...) crashes with a foreign key error (HTTP 500).
// With this check, the user is logged out immediately. For users that still exist,
// the session data (name, role, avatar, theme) is refreshed from the database.
function dropDeletedUserSession() {
    global $pdo;
    if (!isLoggedIn()) return;

    $stmt = $pdo->prepare("SELECT id, name, email, role, avatar, theme FROM users WHERE id = ?");
    $stmt->execute([$_SESSION["user_id"]]);
    $user = $stmt->fetch();

    if (!$user) {
        clearLoginSession();
        clearRememberCookie();
        setFlash("error", "Your account no longer exists. Please register again.");
        return;
    }
    $_SESSION["user_name"] = $user["name"];
    $_SESSION["user_email"] = $user["email"];
    $_SESSION["user_role"] = $user["role"];
    $_SESSION["user_avatar"] = $user["avatar"];
    $_SESSION["user_theme"] = $user["theme"] === "dark" ? "dark" : "light";
}

// ---------- one-time codes (OTP) ----------
// The code itself is never stored: only its SHA-256 hash (users.otp_code).

// Seconds the user must still wait before we may send another code (0 = can send now).
function otpCooldownLeft($sentAt) {
    if (!$sentAt) return 0;
    return max(0, OTP_COOLDOWN - (time() - strtotime($sentAt)));
}

// Makes a new 6-digit code for the user, saves its hash and resets the attempts counter.
function createOtp($userId) {
    global $pdo;
    $otp = (string)random_int(100000, 999999);
    $stmt = $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires = ?, otp_attempts = 0, otp_sent_at = ? WHERE id = ?");
    $stmt->execute([
        hash("sha256", $otp),
        date("Y-m-d H:i:s", time() + OTP_LIFETIME),
        date("Y-m-d H:i:s"),
        $userId
    ]);
    return $otp;
}

function clearOtp($userId) {
    global $pdo;
    $pdo->prepare("UPDATE users SET otp_code = NULL, otp_expires = NULL, otp_attempts = 0 WHERE id = ?")->execute([$userId]);
    unset($_SESSION["demo_otp"]);
}

// Checks the code the user typed. Returns: "ok", "wrong", "expired", "locked" or "none".
// $user must be a fresh row of the users table.
function checkOtp($user, $code) {
    global $pdo;
    if (empty($user["otp_code"]) || empty($user["otp_expires"])) return "none";
    if (strtotime($user["otp_expires"]) < time()) return "expired";

    // Count this try BEFORE comparing, so many parallel guesses cannot pass the limit.
    $stmt = $pdo->prepare("UPDATE users SET otp_attempts = otp_attempts + 1 WHERE id = ? AND otp_attempts < ?");
    $stmt->execute([$user["id"], OTP_MAX_ATTEMPTS]);
    if ($stmt->rowCount() === 0) return "locked";
    $triesUsed = (int)$user["otp_attempts"] + 1;

    // hash_equals compares in constant time (a normal !== can leak information through timing)
    if (hash_equals($user["otp_code"], hash("sha256", $code))) return "ok";

    if ($triesUsed >= OTP_MAX_ATTEMPTS) {
        clearOtp($user["id"]);   // 5 wrong tries: this code is dead, a new one is needed
        return "locked";
    }
    return "wrong";
}

// Human readable text for the result of checkOtp()
function otpErrorText($result, $user) {
    switch ($result) {
        case "wrong":
            $left = OTP_MAX_ATTEMPTS - ((int)$user["otp_attempts"] + 1);
            return "Invalid verification code. You have $left attempt" . ($left === 1 ? "" : "s") . " left.";
        case "expired":
            return "This code has expired. Please request a new one.";
        case "locked":
            return "Too many wrong attempts. This code is no longer valid, please request a new one.";
        default:
            return "No active code. Please request a new one.";
    }
}

// ---------- uploaded images ----------
// Saves an uploaded JPG/PNG/WEBP into $folder (relative to the project, e.g. "images/uploads").
// Returns [path, error]: path like "images/uploads/abc.jpg" on success, or error text.
function saveUploadedImage($file, $folder, $maxBytes, $prefix = "") {
    $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
    $limitText = rtrim(rtrim(number_format($maxBytes / 1048576, 1), "0"), ".") . " MB";

    if ($file["error"] === UPLOAD_ERR_INI_SIZE || $file["error"] === UPLOAD_ERR_FORM_SIZE || $file["size"] > $maxBytes) {
        return [null, "The image is too large. Maximum size is $limitText."];
    }
    if ($file["error"] !== UPLOAD_ERR_OK || !is_uploaded_file($file["tmp_name"])) {
        return [null, "The image could not be uploaded. Please try again."];
    }
    // getimagesize really reads the file, so a renamed .exe/.php is rejected
    $info = @getimagesize($file["tmp_name"]);
    $mime = $info ? $info["mime"] : "";
    if (!isset($allowed[$mime])) {
        return [null, "Upload a JPG, PNG or WEBP image."];
    }

    $dir = dirname(__DIR__) . "/" . $folder . "/";
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        return [null, "The upload folder is not writable."];
    }
    $name = $prefix . bin2hex(random_bytes(12)) . "." . $allowed[$mime];   // random name: no clashes, no tricks
    if (!move_uploaded_file($file["tmp_name"], $dir . $name)) {
        return [null, "Could not save the image."];
    }
    return [$folder . "/" . $name, null];
}

// Deletes an image file from the images/ folder (ignores anything outside images/).
function deleteImageFile($relativePath) {
    if (!$relativePath || strpos($relativePath, "images/") !== 0 || strpos($relativePath, "..") !== false) return;
    $full = dirname(__DIR__) . "/" . $relativePath;
    if (is_file($full)) @unlink($full);
}

// Deletes every image that belongs to a user (item photos + custom avatar).
// Call it BEFORE deleting the user row, because the database rows are removed by ON DELETE CASCADE.
function deleteUserFiles($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT image_path FROM items WHERE user_id = ? AND image_path IS NOT NULL");
    $stmt->execute([$userId]);
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $path) deleteImageFile($path);

    $stmt = $pdo->prepare("SELECT avatar FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $avatar = $stmt->fetchColumn();
    if ($avatar && strpos($avatar, "images/avatars/") === 0) deleteImageFile($avatar);
}

// ---------- run on every request ----------
restoreRememberLogin();
dropDeletedUserSession();
