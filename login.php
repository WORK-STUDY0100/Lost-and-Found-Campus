<?php
// login.php - sign in with Gmail + password, starts the PHP session
require_once __DIR__ . "/php/functions.php";
if (isLoggedIn()) {
    header("Location: profile.php");
    exit;
}
$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $email = strtolower(trim($_POST["email"] ?? ""));
    $password = $_POST["password"] ?? "";

    if (!$email || !$password) {
        $error = "Enter your email and password.";
    } elseif (strlen($email) > 150 || strlen($password) > 200) {
        $error = "Invalid Gmail or password.";
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_verified, avatar, theme FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user["password_hash"])) {
            if ((int)$user["is_verified"] === 0) {
                // correct password but the Gmail is not confirmed yet -> go to the code page
                $_SESSION["pending_verify_email"] = $user["email"];
                setFlash("error", "Please verify your Gmail first using the code we sent you.");
                header("Location: verify.php");
                exit;
            }
            loginUser($user);
            if (isset($_POST["remember"])) createRememberToken($user["id"]);
            setFlash("success", "Welcome back, " . $user["name"] . "!");
            header("Location: " . (($user["role"] ?? "user") === "admin" ? "admin.php" : "profile.php"));
            exit;
        } else {
            $error = "Invalid Gmail or password.";
        }
    }
}
$pageTitle = "Login";
require __DIR__ . "/php/header.php";
?>
<div class="auth-wrap">
    <div class="auth-card">
        <div class="auth-uni-header">
            <img src="images/benha-logo.png" alt="Benha University Logo">
            <div>
                <p class="eyebrow flush">BENHA UNIVERSITY PORTAL</p>
                <h1>Login to your account</h1>
            </div>
        </div>
        <p class="muted">Manage your campus reports and messages.</p>
        <?php if ($error): ?><div class="error" role="alert"><?= clean($error) ?></div><?php endif; ?>
        <form method="POST" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <label for="loginEmail">Gmail address</label>
            <input type="email" id="loginEmail" name="email" required maxlength="150" data-label="Gmail address" placeholder="example@gmail.com" value="<?= clean($_POST["email"] ?? "") ?>">
            <label for="loginPassword">Password</label>
            <input type="password" id="loginPassword" name="password" required maxlength="200" data-label="Password">
            <div class="auth-options">
                <label class="check"><input type="checkbox" name="remember"> Remember me for 30 days</label>
                <a href="forgot_password.php">Forgot your password?</a>
            </div>
            <button class="btn full" type="submit">Login</button>
        </form>
        <p class="auth-bottom">Don't have an account? <a href="register.php">Register</a></p>
    </div>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>
