<?php
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) { header("Location: profile.php"); exit; }
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $name = trim($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (!$name || !$email || !$password || !$confirm) {
        $error = "Please complete all fields.";
    } elseif (mb_strlen($name) > 100 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid name and email address.";
    } elseif (!str_ends_with($email, "@gmail.com")) {
        $error = "Only @gmail.com addresses are allowed to register.";
    } elseif (strlen($password) < 6 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $error = "Password must be at least 6 characters and include both letters and numbers.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("SELECT id, is_verified FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing && (int)$existing["is_verified"] === 1) {
            $error = "This Gmail address is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $otp = (string)random_int(100000, 999999);
            $expires = date("Y-m-d H:i:s", time() + 600);

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE users SET name=?, password_hash=?, otp_code=?, otp_expires=? WHERE id=?");
                $stmt->execute([$name, $hash, $otp, $expires, $existing["id"]]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role, is_verified, otp_code, otp_expires) VALUES (?, ?, ?, 'user', 0, ?, ?)");
                $stmt->execute([$name, $email, $hash, $otp, $expires]);
            }

            if (sendOtpEmail($email, $name, $otp)) {
                $_SESSION["pending_verify_email"] = $email;
                setFlash("success", "Verification code sent! Check your Gmail inbox (or Spam).");
                header("Location: verify.php");
                exit;
            } else {
                $error = "Could not send verification email. Make sure you entered a real Gmail and SMTP is configured.";
            }
        }
    }
}
$pageTitle = "Register";
require __DIR__ . "/php/header.php";
?>
<div class="auth-wrap"><div class="auth-card">
<div class="auth-uni-header">
    <img src="images/benha-logo.png" alt="Benha University Logo">
    <div>
        <p class="eyebrow" style="margin:0">JOIN THE CAMPUS</p>
        <h1>Create your account</h1>
    </div>
</div>
<p class="muted">We will send a verification code to your Gmail.</p>
<?php if ($error): ?><div class="error"><?= clean($error) ?></div><?php endif; ?>
<form method="POST" id="registerForm">
    <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
    <label>Full name</label>
    <input name="name" maxlength="100" required placeholder="e.g. Omar Ahmed" value="<?= clean($_POST["name"] ?? "") ?>">
    
    <label>Gmail address</label>
    <input type="email" name="email" id="regEmail" maxlength="150" required placeholder="example@gmail.com" value="<?= clean($_POST["email"] ?? "") ?>">
    
    <label>Password</label>
    <input type="password" name="password" id="regPassword" minlength="6" required placeholder="e.g. omar2026">
    <div class="password-hints">
        <p>💡 Password Tips (Keep it easy to remember):</p>
        <ul>
            <li id="hint-length">At least 6 characters long</li>
            <li id="hint-mix">Mix of letters and numbers (e.g., <b>omar2026</b>)</li>
        </ul>
    </div>

    <label>Confirm password</label>
    <input type="password" name="confirm_password" id="regConfirm" minlength="6" required>
    
    <button class="btn full" type="submit">Send Verification Code</button>
</form>
<p class="auth-bottom">Already have an account? <a href="login.php">Login</a></p>
</div></div>
<?php require __DIR__ . "/php/footer.php"; ?>