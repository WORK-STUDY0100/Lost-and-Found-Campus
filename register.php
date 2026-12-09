<?php
require_once __DIR__ . "/php/functions.php";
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
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "This Gmail address is already registered.";
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')");
            $stmt->execute([$name, $email, $hash]);
            loginUser([
                "id" => $pdo->lastInsertId(),
                "name" => $name,
                "email" => $email,
                "role" => "user"
            ]);
            setFlash("success", "Welcome! Your account has been created.");
            header("Location: profile.php");
            exit;
        }
    }
}
$pageTitle = "Register";
require __DIR__ . "/php/header.php";
?>
<div class="auth-wrap"><div class="auth-card">
<p class="eyebrow">JOIN THE CAMPUS</p><h1>Create your account</h1><p class="muted">Use your Gmail account to publish and manage reports.</p>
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
    
    <button class="btn full" type="submit">Create account</button>
</form>
<p class="auth-bottom">Already have an account? <a href="login.php">Login</a></p>
</div></div>
<?php require __DIR__ . "/php/footer.php"; ?>