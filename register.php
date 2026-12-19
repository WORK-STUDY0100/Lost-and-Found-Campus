<?php
// register.php - create an account, then send a 6-digit code to the Gmail
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";

if (isLoggedIn()) { header("Location: profile.php"); exit; }
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    // cleanSingleLine removes new lines: a name is one line only (also protects the email text)
    $name = cleanSingleLine($_POST["name"] ?? "");
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";
    $confirm = $_POST["confirm_password"] ?? "";

    if (!$name || !$email || !$password || !$confirm) {
        $error = "Please complete all fields.";
    } elseif (mb_strlen($name) > MAX_NAME_LEN || strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid name (max " . MAX_NAME_LEN . " characters) and email address.";
    } elseif (!str_ends_with($email, "@gmail.com")) {
        $error = "Only @gmail.com addresses are allowed to register.";
    } elseif ($problem = passwordProblem($password)) {
        $error = $problem;
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        $stmt = $pdo->prepare("SELECT id, is_verified, otp_sent_at FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $existing = $stmt->fetch();

        if ($existing && (int)$existing["is_verified"] === 1) {
            $error = "This Gmail address is already registered.";
        } elseif ($existing && ($wait = otpCooldownLeft($existing["otp_sent_at"])) > 0) {
            // stops people from using this form to flood somebody's inbox
            $error = "A code was just sent to this Gmail. Please wait $wait seconds and try again.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            if ($existing) {                       // registered before but never verified
                $userId = (int)$existing["id"];
                $pdo->prepare("UPDATE users SET name = ?, password_hash = ? WHERE id = ?")->execute([$name, $hash, $userId]);
            } else {
                $pdo->prepare("INSERT INTO users (name, email, password_hash, role, is_verified) VALUES (?, ?, ?, 'user', 0)")
                    ->execute([$name, $email, $hash]);
                $userId = (int)$pdo->lastInsertId();
            }

            $otp = createOtp($userId);
            if (sendOtpEmail($email, $name, $otp)) {
                $_SESSION["pending_verify_email"] = $email;
                setFlash("success", DEMO_SHOW_OTP ? "Account created. Enter the code shown below." : "Verification code sent! Check your Gmail inbox (or Spam).");
                header("Location: verify.php");
                exit;
            } else {
                $error = "Could not send the verification email. Check the SMTP settings in php/config.local.php.";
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
            <p class="eyebrow flush">JOIN THE CAMPUS</p>
            <h1>Create your account</h1>
        </div>
    </div>
    <p class="muted">We will send a verification code to your Gmail.</p>
    <?php if ($error): ?><div class="error" role="alert"><?= clean($error) ?></div><?php endif; ?>
    <form method="POST" id="registerForm" novalidate data-validate>
        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">

        <label for="regName">Full name</label>
        <input id="regName" name="name" maxlength="100" required data-label="Full name" placeholder="e.g. Omar Ahmed" value="<?= clean($_POST["name"] ?? "") ?>">

        <label for="regEmail">Gmail address</label>
        <input type="email" name="email" id="regEmail" maxlength="150" required data-gmail data-label="Gmail address" placeholder="example@gmail.com" value="<?= clean($_POST["email"] ?? "") ?>">

        <label for="regPassword">Password</label>
        <input type="password" name="password" id="regPassword" maxlength="72" required data-password data-label="Password" placeholder="e.g. omar2026">
        <div class="password-hints">
            <p>💡 Password tips (keep it easy to remember):</p>
            <ul>
                <li id="hint-length">At least 8 characters long</li>
                <li id="hint-mix">A mix of letters and numbers (e.g. <b>omar2026</b>)</li>
            </ul>
        </div>

        <label for="regConfirm">Confirm password</label>
        <input type="password" name="confirm_password" id="regConfirm" maxlength="72" required data-match="#regPassword" data-label="Password confirmation">

        <button class="btn full" type="submit">Send Verification Code</button>
    </form>
    <p class="auth-bottom">Already have an account? <a href="login.php">Login</a></p>
</div></div>
<?php require __DIR__ . "/php/footer.php"; ?>
