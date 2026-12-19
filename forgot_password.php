<?php
// forgot_password.php - reset a forgotten password with a 6-digit code sent to the Gmail
//   step 1: the user enters the Gmail  -> we email a code
//   step 2: the user enters code + new password
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) {
    header("Location: profile.php");
    exit;
}

$resetEmail = $_SESSION["reset_email"] ?? "";
$step = $resetEmail ? 2 : 1;
$errors = [];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $action = $_POST["action"] ?? "";

    // "Use a different Gmail address"
    if ($action === "restart") {
        unset($_SESSION["reset_email"], $_SESSION["demo_otp"]);
        header("Location: forgot_password.php");
        exit;
    }

    // ---- step 1: send the code ----
    if ($action === "send_otp") {
        $email = strtolower(trim($_POST["email"] ?? ""));

        if (strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL) || !str_ends_with($email, "@gmail.com")) {
            $errors[] = "Please enter a valid @gmail.com address.";
        } else {
            $stmt = $pdo->prepare("SELECT id, name, email, otp_sent_at FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if (!$user) {
                $errors[] = "No account found with this Gmail address.";
            } elseif (($wait = otpCooldownLeft($user["otp_sent_at"])) > 0) {
                $errors[] = "A code was just sent. Please wait $wait seconds before asking for another one.";
            } else {
                $otp = createOtp($user["id"]);
                if (sendOtpEmail($user["email"], $user["name"], $otp)) {
                    $_SESSION["reset_email"] = $user["email"];
                    setFlash("success", DEMO_SHOW_OTP ? "Code created. It is shown below." : "Verification code sent to " . $user["email"]);
                    header("Location: forgot_password.php");
                    exit;
                } else {
                    $errors[] = "Failed to send the verification code. Please try again.";
                }
            }
        }
    }

    // ---- step 2: check the code and save the new password ----
    if ($action === "reset_password" && $resetEmail) {
        $code = trim($_POST["otp_code"] ?? "");
        $newPass = $_POST["new_password"] ?? "";
        $confirmPass = $_POST["confirm_password"] ?? "";

        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$resetEmail]);
        $user = $stmt->fetch();

        if (!$user) {
            unset($_SESSION["reset_email"]);
            $errors[] = "Account not found.";
            $step = 1;
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $errors[] = "The code must be exactly 6 digits.";
        } elseif (($problem = passwordProblem($newPass)) !== "") {
            $errors[] = $problem;
        } elseif ($newPass !== $confirmPass) {
            $errors[] = "Passwords do not match.";
        } else {
            $result = checkOtp($user, $code);
            if ($result === "ok") {
                // the code proves the person owns this Gmail, so the account is verified too
                $pdo->prepare("UPDATE users SET password_hash = ?, is_verified = 1 WHERE id = ?")
                    ->execute([password_hash($newPass, PASSWORD_DEFAULT), $user["id"]]);
                clearOtp($user["id"]);
                deleteRememberTokens($user["id"]);      // log out every "remember me" device
                unset($_SESSION["reset_email"]);
                setFlash("success", "Password updated successfully! You can now log in.");
                header("Location: login.php");
                exit;
            }
            $errors[] = otpErrorText($result, $user);
            if (in_array($result, ["locked", "expired", "none"], true)) {
                unset($_SESSION["reset_email"]);        // this code is dead: start again from step 1
                $step = 1;
            }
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
            <div class="error" role="alert">
                <?php foreach ($errors as $e): ?>
                    <div><?= clean($e) ?></div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
            <form method="POST" novalidate data-validate>
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="send_otp">

                <label for="fpEmail">Registered Gmail address</label>
                <input type="email" id="fpEmail" name="email" maxlength="150" required data-gmail data-label="Gmail address" placeholder="example@gmail.com" value="<?= clean($_POST["email"] ?? "") ?>">

                <button class="btn full" type="submit">Send Verification Code</button>
            </form>
            <p class="auth-bottom">Remembered your password? <a href="login.php">Back to Login</a></p>

        <?php else: ?>
            <p class="muted">Enter the 6-digit code sent to <strong><?= clean($resetEmail) ?></strong>.</p>
            <form method="POST" novalidate data-validate>
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="reset_password">

                <label for="fpCode">6-Digit Verification Code</label>
                <input type="text" id="fpCode" class="otp-input" name="otp_code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required data-otp data-label="Verification code" placeholder="123456">

                <label for="fpNew">New Password</label>
                <input type="password" id="fpNew" name="new_password" maxlength="72" required data-password data-label="New password" placeholder="8+ characters, letters and numbers">

                <label for="fpConfirm">Confirm New Password</label>
                <input type="password" id="fpConfirm" name="confirm_password" maxlength="72" required data-match="#fpNew" data-label="Password confirmation" placeholder="Re-enter new password">

                <button class="btn full" type="submit">Reset Password</button>
            </form>

            <form method="POST" class="mt-12 text-center">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="restart">
                <button type="submit" class="link-button">Use a different Gmail address</button>
            </form>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>
