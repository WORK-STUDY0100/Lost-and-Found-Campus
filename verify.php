<?php
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) { header("Location: profile.php"); exit; }

$email = strtolower(trim($_SESSION["pending_verify_email"] ?? $_GET["email"] ?? ""));
if (!$email) {
    header("Location: register.php");
    exit;
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $action = $_POST["action"] ?? "verify";

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user) {
        $error = "Account not found. Please register again.";
    } elseif ($user["is_verified"]) {
        setFlash("success", "Account already verified. Please login.");
        header("Location: login.php");
        exit;
    } elseif ($action === "resend") {
        $newOtp = (string)random_int(100000, 999999);
        $expires = date("Y-m-d H:i:s", time() + 600);
        $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE id = ?")
            ->execute([$newOtp, $expires, $user["id"]]);

        if (sendOtpEmail($user["email"], $user["name"], $newOtp)) {
            setFlash("success", "A new 6-digit code has been sent to your Gmail.");
        } else {
            $error = "Failed to send email. Check SMTP settings.";
        }
        header("Location: verify.php");
        exit;
    } else {
        $code = trim($_POST["otp_code"] ?? "");
        if ($code === "" || $code !== $user["otp_code"]) {
            $error = "Invalid verification code. Please check your Gmail.";
        } elseif (strtotime($user["otp_expires"]) < time()) {
            $error = "This code has expired. Click 'Resend code' below.";
        } else {
            $pdo->prepare("UPDATE users SET is_verified = 1, otp_code = NULL, otp_expires = NULL WHERE id = ?")
                ->execute([$user["id"]]);
            unset($_SESSION["pending_verify_email"]);
            loginUser($user);
            setFlash("success", "Email verified! Welcome to Lost & Found.");
            header("Location: profile.php");
            exit;
        }
    }
}

$pageTitle = "Verify Gmail";
require __DIR__ . "/php/header.php";
?>
<div class="auth-wrap"><div class="auth-card">
<p class="eyebrow">EMAIL VERIFICATION</p>
<h1>Check your Gmail</h1>
<p class="muted">We sent a 6-digit verification code to <b><?= clean($email) ?></b>.</p>

<?php if ($error): ?><div class="error"><?= clean($error) ?></div><?php endif; ?>

<form method="POST">
    <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
    <input type="hidden" name="action" value="verify">
    <label>6-Digit Verification Code</label>
    <input type="text" name="otp_code" maxlength="6" pattern="\d{6}" required placeholder="123456" style="letter-spacing:6px;font-size:20px;text-align:center;font-weight:700">
    <button class="btn full" type="submit">Verify & Activate Account</button>
</form>

<form method="POST" style="margin-top:10px">
    <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
    <input type="hidden" name="action" value="resend">
    <button class="btn btn-soft full" type="submit">Resend code</button>
</form>

<p class="auth-bottom">Wrong Gmail? <a href="register.php">Register again</a></p>
</div></div>
<?php require __DIR__ . "/php/footer.php"; ?>