<?php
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
    } else {
        $stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, is_verified, avatar, theme FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user["password_hash"])) {
            if ((int)$user["is_verified"] === 0) {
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
                <p class="eyebrow" style="margin:0">BENHA UNIVERSITY PORTAL</p>
                <h1>Login to your account</h1>
            </div>
        </div>
        <p class="muted">Manage your campus reports and messages.</p>
        <?php if ($error): ?><div class="error"><?= clean($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <label>Gmail address</label><input type="email" name="email" required placeholder="example@gmail.com" value="<?= clean($_POST["email"] ?? "") ?>">
            <label>Password</label><input type="password" name="password" required>
            <div style="display:flex;justify-content:space-between;align-items:center;margin:8px 0 14px;gap:10px;flex-wrap:wrap">
                <label class="check" style="margin:0"><input type="checkbox" name="remember"> Remember me for 30 days</label>
                <a href="forgot_password.php" style="font-size:13.5px;color:var(--blue);font-weight:600">Forgot your password?</a>
            </div>
            <button class="btn full" type="submit">Login</button>
        </form>
        <p class="auth-bottom">Don't have an account? <a href="register.php">Register</a></p>
    </div>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>