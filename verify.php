<?php
// verify.php - the user types the 6-digit code that was emailed after registering
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) { header("Location: profile.php"); exit; }

// The email comes ONLY from the session (set by register.php / login.php).
// It used to be readable from ?email=..., which let anyone trigger codes for other people.
$email = strtolower(trim($_SESSION["pending_verify_email"] ?? ""));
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
        unset($_SESSION["pending_verify_email"]);
        setFlash("success", "Account already verified. Please login.");
        header("Location: login.php");
        exit;
    } elseif ($action === "resend") {
        $wait = otpCooldownLeft($user["otp_sent_at"]);
        if ($wait > 0) {
            $error = "Please wait $wait seconds before requesting another code.";
        } else {
            $newOtp = createOtp($user["id"]);
            if (sendOtpEmail($user["email"], $user["name"], $newOtp)) {
                setFlash("success", DEMO_SHOW_OTP ? "A new code is shown below." : "A new 6-digit code has been sent to your Gmail.");
            } else {
                setFlash("error", "Failed to send the email. Check the SMTP settings.");
            }
            header("Location: verify.php");
            exit;
        }
    } else {
        $code = trim($_POST["otp_code"] ?? "");
        if (!preg_match('/^\d{6}$/', $code)) {
            $error = "The code must be exactly 6 digits.";
        } else {
            $result = checkOtp($user, $code);
            if ($result !== "ok") {
                $error = otpErrorText($result, $user);
            } else {
                $pdo->prepare("UPDATE users SET is_verified = 1 WHERE id = ?")->execute([$user["id"]]);
                clearOtp($user["id"]);
                unset($_SESSION["pending_verify_email"]);
                loginUser($user);
                setFlash("success", "Email verified! Welcome to Lost & Found.");
                header("Location: profile.php");
                exit;
            }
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

    <?php if ($error): ?><div class="error" role="alert"><?= clean($error) ?></div><?php endif; ?>

    <div class="auth-actions">
        <form method="POST" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="verify">
            <label for="otpCode">6-Digit Verification Code</label>
            <input type="text" id="otpCode" class="otp-input" name="otp_code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required data-otp data-label="Verification code" placeholder="123456">
            <button class="btn full" type="submit">Verify &amp; Activate Account</button>
        </form>

        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="resend">
            <button class="btn btn-soft full" type="submit">Resend code</button>
        </form>
    </div>

    <p class="auth-bottom">Wrong Gmail? <a href="register.php">Register again</a></p>
</div></div>
<?php require __DIR__ . "/php/footer.php"; ?>
