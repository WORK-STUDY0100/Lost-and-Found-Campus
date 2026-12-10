<?php
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) {
    header("Location: profile.php");
    exit;
}

$step = $_SESSION['reset_step'] ?? 1;
$resetEmail = $_SESSION['reset_email'] ?? "";
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $action = $_POST["action"] ?? "";

    if ($action === "restart") {
        unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_otp_exp']);
        header("Location: forgot_password.php");
        exit;
    }

    if ($action === "send_otp") {
        $email = strtolower(trim($_POST["email"] ?? ""));

        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, "@gmail.com")) {
            $errors[] = "Please enter a valid @gmail.com address.";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, email FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $errors[] = "No account found with this Gmail address.";
            } else {
                $otp = (string)random_int(100000, 999999);
                if (sendOtpEmail($user["email"], $user["name"], $otp)) {
                    $_SESSION['reset_step'] = 2;
                    $_SESSION['reset_email'] = $user["email"];
                    $_SESSION['reset_otp'] = password_hash($otp, PASSWORD_DEFAULT);
                    $_SESSION['reset_otp_exp'] = time() + 600;
                    setFlash("success", "Verification code sent to " . $user["email"]);
                    header("Location: forgot_password.php");
                    exit;
                } else {
                    $errors[] = "Failed to send verification code. Please try again.";
                }
            }
        }
    }

    if ($action === "reset_password") {
        $code = trim($_POST["otp_code"] ?? "");
        $newPass = $_POST["new_password"] ?? "";
        $confirmPass = $_POST["confirm_password"] ?? "";

        if (empty($_SESSION['reset_otp']) || empty($_SESSION['reset_otp_exp']) || time() > $_SESSION['reset_otp_exp']) {
            $errors[] = "Verification code has expired. Please request a new one.";
            unset($_SESSION['reset_step'], $_SESSION['reset_otp'], $_SESSION['reset_otp_exp']);
            $step = 1;
        } elseif (!password_verify($code, $_SESSION['reset_otp'])) {
            $errors[] = "Invalid 6-digit verification code.";
        } elseif (strlen($newPass) < 8 || !preg_match('/[A-Z]/', $newPass) || !preg_match('/[0-9]/', $newPass)) {
            $errors[] = "Password must be at least 8 characters and include an uppercase letter and a number.";
        } elseif ($newPass !== $confirmPass) {
            $errors[] = "Passwords do not match.";
        } else {
            $hash = password_hash($newPass, PASSWORD_DEFAULT);
            $upd = $pdo->prepare("UPDATE users SET password_hash = ? WHERE email = ?");
            $upd->execute([$hash, $resetEmail]);

            unset($_SESSION['reset_step'], $_SESSION['reset_email'], $_SESSION['reset_otp'], $_SESSION['reset_otp_exp']);
            setFlash("success", "Password updated successfully! You can now log in.");
            header("Location: login.php");
            exit;
        }
    }
}

$pageTitle = "Reset Password";
require __DIR__ . "/php/header.php";
?>
<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow">ACCOUNT RECOVERY</p>
        <h1>Forgot your password?</h1>
        <p class="muted">Verify your Gmail account with a 6-digit code to reset your password.</p>

        <?php if ($errors): ?>
            <div class="error">
                <?php foreach ($errors as $e): ?>
                    <div><?= clean($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="send_otp">

                <label>Registered Gmail address</label>
                <input type="email" name="email" placeholder="example@gmail.com" value="<?= clean($_POST['email'] ?? '') ?>" required>

                <button class="btn full" type="submit" style="margin-top:12px">Send Verification Code</button>
            </form>
            <p class="auth-bottom">Remembered your password? <a href="login.php">Back to Login</a></p>

        <?php else: ?>
            <p class="muted" style="margin-bottom:12px">
                Enter the 6-digit code sent to <strong><?= clean($resetEmail) ?></strong>.
            </p>
            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="reset_password">

                <label>6-Digit Verification Code</label>
                <input type="text" name="otp_code" maxlength="6" placeholder="123456" required>

                <label>New Password</label>
                <input type="password" name="new_password" placeholder="At least 8 chars, 1 uppercase, 1 number" required>

                <label>Confirm New Password</label>
                <input type="password" name="confirm_password" placeholder="Re-enter new password" required>

                <button class="btn full" type="submit" style="margin-top:12px">Reset Password</button>
            </form>

            <form method="POST" style="margin-top:12px;text-align:center">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="restart">
                <button type="submit" style="background:none;border:none;color:#286da8;cursor:pointer;font-size:13px;text-decoration:underline">
                    Use a different Gmail address
                </button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>