<?php
require_once __DIR__ . "/php/functions.php";
require_once __DIR__ . "/php/mailer.php";
requireLogin();

$userId = (int)$_SESSION["user_id"];
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$userId]);
$currentUser = $stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $action = $_POST["action"] ?? "";

    // 1. إدارة الإعلانات (Returned / Delete)
    $id = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);
    if ($id && in_array($action, ["returned", "delete"], true)) {
        $stmt = $pdo->prepare("SELECT id, image_path FROM items WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $userId]);
        $ownedItem = $stmt->fetch();
        if ($ownedItem) {
            if ($action === "returned") {
                $pdo->prepare("UPDATE items SET status = 'returned' WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
                setFlash("success", "Item marked as returned!");
            } else {
                $pdo->prepare("DELETE FROM items WHERE id = ? AND user_id = ?")->execute([$id, $userId]);
                if ($ownedItem["image_path"] && is_file(__DIR__ . "/" . $ownedItem["image_path"])) {
                    @unlink(__DIR__ . "/" . $ownedItem["image_path"]);
                }
                setFlash("success", "Report deleted permanently.");
            }
        }
        header("Location: profile.php");
        exit;
    }

    // 2. تعديل الاسم والصورة أو الأفاتار والثيم (Light / Dark Mode)
    if ($action === "update_profile") {
        $newName = trim($_POST["name"] ?? "");
        $selectedPreset = $_POST["preset_avatar"] ?? "";
        $selectedTheme = ($_POST["theme"] ?? "light") === "dark" ? "dark" : "light";
        $avatarToSave = $currentUser["avatar"];

        if ($newName === "" || mb_strlen($newName) > 100) {
            setFlash("error", "Please enter a valid name.");
            header("Location: profile.php");
            exit;
        }

        // فحص رفع صورة شخصية
        if (isset($_FILES["custom_avatar"]) && $_FILES["custom_avatar"]["error"] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES["custom_avatar"];
            $info = ($file["error"] === UPLOAD_ERR_OK && is_uploaded_file($file["tmp_name"])) ? @getimagesize($file["tmp_name"]) : false;
            $mime = $info ? $info["mime"] : "";
            $allowed = ["image/jpeg" => "jpg", "image/png" => "png", "image/webp" => "webp"];
            if ($file["error"] !== UPLOAD_ERR_OK || !isset($allowed[$mime]) || $file["size"] > 1.5 * 1024 * 1024) {
                setFlash("error", "Avatar image must be JPG, PNG or WEBP under 1.5 MB.");
                header("Location: profile.php");
                exit;
            }
            $folder = __DIR__ . "/images/avatars/";
            if (!is_dir($folder)) @mkdir($folder, 0755, true);
            $fileName = "av_" . $userId . "_" . bin2hex(random_bytes(8)) . "." . $allowed[$mime];
            if (move_uploaded_file($file["tmp_name"], $folder . $fileName)) {
                if ($avatarToSave && str_starts_with($avatarToSave, "images/avatars/") && is_file(__DIR__ . "/" . $avatarToSave)) {
                    @unlink(__DIR__ . "/" . $avatarToSave);
                }
                $avatarToSave = "images/avatars/" . $fileName;
            }
        } elseif ($selectedPreset !== "" && isset(getPresetAvatars()[$selectedPreset])) {
            if ($avatarToSave && str_starts_with($avatarToSave, "images/avatars/") && is_file(__DIR__ . "/" . $avatarToSave)) {
                @unlink(__DIR__ . "/" . $avatarToSave);
            }
            $avatarToSave = $selectedPreset;
        }

        $pdo->prepare("UPDATE users SET name = ?, avatar = ?, theme = ? WHERE id = ?")->execute([$newName, $avatarToSave, $selectedTheme, $userId]);
        $_SESSION["user_name"] = $newName;
        $_SESSION["user_avatar"] = $avatarToSave;
        $_SESSION["user_theme"] = $selectedTheme;
        setFlash("success", "Profile & appearance updated successfully!");
        header("Location: profile.php");
        exit;
    }

    // 3. إرسال كود OTP لتغيير الباسورد
    if ($action === "send_pw_otp") {
        $otp = (string)random_int(100000, 999999);
        $expires = date("Y-m-d H:i:s", time() + 600);
        $pdo->prepare("UPDATE users SET otp_code = ?, otp_expires = ? WHERE id = ?")->execute([$otp, $expires, $userId]);

        if (sendOtpEmail($currentUser["email"], $currentUser["name"], $otp)) {
            $_SESSION["pw_otp_sent"] = true;
            setFlash("success", "Verification code sent to " . $currentUser["email"]);
        } else {
            setFlash("error", "Could not send verification email. Check SMTP settings.");
        }
        header("Location: profile.php?open_settings=1");
        exit;
    }

    // 4. تأكيد الكود وتغيير الباسورد
    if ($action === "change_password") {
        $code = trim($_POST["otp_code"] ?? "");
        $newPass = $_POST["new_password"] ?? "";
        if ($code === "" || $code !== $currentUser["otp_code"] || strtotime($currentUser["otp_expires"]) < time()) {
            setFlash("error", "Invalid or expired verification code.");
            header("Location: profile.php?open_settings=1");
            exit;
        }
        if (strlen($newPass) < 6 || !preg_match('/[A-Za-z]/', $newPass) || !preg_match('/[0-9]/', $newPass)) {
            setFlash("error", "New password must be at least 6 characters with letters and numbers.");
            header("Location: profile.php?open_settings=1");
            exit;
        }
        $hash = password_hash($newPass, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password_hash = ?, otp_code = NULL, otp_expires = NULL WHERE id = ?")->execute([$hash, $userId]);
        unset($_SESSION["pw_otp_sent"]);
        setFlash("success", "Password changed successfully!");
        header("Location: profile.php");
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

// الرسائل الواردة (Received)
$msgStmt = $pdo->prepare(
    "SELECT messages.*, items.title AS item_title, items.item_type AS item_type, items.status AS item_status,
            users.name AS sender_name, users.email AS sender_email
     FROM messages
     JOIN items ON items.id = messages.item_id
     JOIN users ON users.id = messages.sender_id
     WHERE messages.receiver_id = ?
     ORDER BY messages.created_at DESC"
);
$msgStmt->execute([$userId]);
$inbox = $msgStmt->fetchAll();

// الرسائل الصادرة (Sent)
$sentStmt = $pdo->prepare(
    "SELECT messages.*, items.title AS item_title, items.item_type AS item_type, items.status AS item_status,
            users.name AS receiver_name, users.email AS receiver_email
     FROM messages
     JOIN items ON items.id = messages.item_id
     JOIN users ON users.id = messages.receiver_id
     WHERE messages.sender_id = ?
     ORDER BY messages.created_at DESC"
);
$sentStmt->execute([$userId]);
$sentBox = $sentStmt->fetchAll();

$presets = getPresetAvatars();
$activeTheme = ($currentUser["theme"] ?? "light") === "dark" ? "dark" : "light";
$openSettings = isset($_GET["open_settings"]) || !empty($_SESSION["pw_otp_sent"]);
$pageTitle = "My Profile";
require __DIR__ . "/php/header.php";
?>

<section class="account-card">
    <button type="button" class="gear-btn" id="toggleSettingsBtn" title="Account Settings">
        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
    </button>

    <div class="account-header">
        <img class="profile-big-avatar" src="<?= clean(getUserAvatarUrl($currentUser['avatar'], $currentUser['name'])) ?>" alt="Profile Picture">
        <div>
            <p class="eyebrow">YOUR ACCOUNT</p>
            <h1>Hello, <?= clean($currentUser["name"]) ?></h1>
            <p class="muted" style="margin:2px 0 10px"><?= clean($currentUser["email"]) ?></p>
            <button type="button" class="btn btn-soft" id="toggleEditProfileBtn" style="padding:8px 14px;font-size:13px">Edit Your Profile</button>
        </div>
    </div>

    <!-- قسم تعديل البروفايل واختيار الأفاتار والثيم -->
    <div id="editProfilePanel" class="sub-panel" style="display:none">
        <h3>Edit Your Profile</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="preset_avatar" id="presetAvatarInput" value="">

            <label>Display Name</label>
            <input name="name" maxlength="100" required value="<?= clean($currentUser["name"]) ?>">

            <label>Appearance Theme (Saved to Your Account)</label>
            <div class="theme-picker">
                <label class="theme-option <?= $activeTheme === 'light' ? 'active' : '' ?>" onclick="previewTheme('light', this)">
                    <input type="radio" name="theme" value="light" <?= $activeTheme === 'light' ? 'checked' : '' ?>>
                    <span class="theme-swatch light-swatch">☀️</span>
                    <div>
                        <strong>Light Mode</strong>
                        <small>Clean bright campus look</small>
                    </div>
                </label>
                <label class="theme-option <?= $activeTheme === 'dark' ? 'active' : '' ?>" onclick="previewTheme('dark', this)">
                    <input type="radio" name="theme" value="dark" <?= $activeTheme === 'dark' ? 'checked' : '' ?>>
                    <span class="theme-swatch dark-swatch">🌙</span>
                    <div>
                        <strong>Dark Mode</strong>
                        <small>Sleek obsidian & neon sky</small>
                    </div>
                </label>
            </div>

            <label>Upload Custom Photo (JPG, PNG, WEBP - Max 1.5 MB)</label>
            <input type="file" name="custom_avatar" accept="image/jpeg,image/png,image/webp">

            <label>Or Choose an Avatar (20 Styles)</label>
            <div class="avatar-grid">
                <?php foreach ($presets as $key => $uri): ?>
                    <button type="button" class="avatar-choice <?= $currentUser['avatar'] === $key ? 'selected' : '' ?>" data-preset="<?= clean($key) ?>">
                        <img src="<?= clean($uri) ?>" alt="<?= clean($key) ?>">
                    </button>
                <?php endforeach; ?>
            </div>

            <button class="btn" type="submit" style="margin-top:16px">Save Profile</button>
        </form>
    </div>

    <!-- قسم الإعدادات (الترس): تغيير الباسورد بـ OTP + تسجيل الخروج -->
    <div id="settingsPanel" class="sub-panel" style="display:<?= $openSettings ? 'block' : 'none' ?>">
        <h3>Account Settings</h3>
        <div class="settings-box">
            <p style="margin:0 0 8px;font-weight:700">Change Password (Protected by Gmail OTP)</p>
            <form method="POST" style="margin-bottom:12px">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="send_pw_otp">
                <button class="btn btn-soft" type="submit">Send Verification Code to My Gmail</button>
            </form>

            <form method="POST">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="change_password">
                <label>6-Digit Code from Gmail</label>
                <input type="text" name="otp_code" maxlength="6" pattern="\d{6}" required placeholder="123456">
                <label>New Password (letters & numbers, 6+ chars)</label>
                <input type="password" name="new_password" minlength="6" required placeholder="e.g. omar2026">
                <button class="btn" type="submit" style="margin-top:10px">Verify & Update Password</button>
            </form>
        </div>

        <hr class="theme-divider">
        <a class="btn btn-danger" href="logout.php">Logout from Account</a>
    </div>
</section>

<div class="section-title"><h2>My reports</h2><a class="btn" href="report.php">+ New report</a></div>
<?php if ($items): ?>
<div class="table-wrap"><table>
<thead><tr><th>Item</th><th>Type</th><th>Status</th><th>Actions</th></tr></thead>
<tbody>
<?php foreach ($items as $item): ?>
<tr>
<td><a href="details.php?id=<?= (int)$item["id"] ?>"><?= clean($item["title"]) ?></a></td>
<td><?= clean(ucfirst($item["item_type"])) ?></td>
<td><span class="tag <?= $item["status"] === "returned" ? "returned" : $item["item_type"] ?>"><?= clean(ucfirst($item["status"])) ?></span></td>
<td class="actions">
<a class="mini" href="edit-item.php?id=<?= (int)$item["id"] ?>">Edit</a>
<?php if ($item["status"] === "active"): ?>
<form method="POST"><input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>"><input type="hidden" name="item_id" value="<?= (int)$item["id"] ?>"><input type="hidden" name="action" value="returned"><button class="mini" type="submit">Returned</button></form>
<?php endif; ?>
<form method="POST" data-confirm="Delete this report permanently?"><input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>"><input type="hidden" name="item_id" value="<?= (int)$item["id"] ?>"><input type="hidden" name="action" value="delete"><button class="mini delete" type="submit">Delete</button></form>
</td></tr>
<?php endforeach; ?>
</tbody></table></div>
<?php else: ?><div class="empty"><h3>No reports yet</h3><p>Your reports will appear here.</p><a class="btn" href="report.php">Create a report</a></div><?php endif; ?>

<div class="section-title"><h2>Messages received (<?= count($inbox) ?>)</h2></div>
<?php if ($inbox): ?>
    <?php foreach ($inbox as $m): ?>
        <div class="msg-card">
            <small>
                From <b><?= clean($m["sender_name"]) ?></b> (<?= clean($m["sender_email"]) ?>)
                regarding <a href="details.php?id=<?= (int)$m["item_id"] ?>"><b><?= clean($m["item_title"]) ?></b></a>
                <span class="tag <?= clean($m["item_type"]) ?>"><?= clean(ucfirst($m["item_type"])) ?></span>
                <span class="tag <?= $m["item_status"] === "returned" ? "returned" : clean($m["item_type"]) ?>"><?= clean(ucfirst($m["item_status"])) ?></span>
                · <?= clean($m["created_at"]) ?>
            </small>
            <p style="margin:6px 0 0"><?= nl2br(clean($m["message"])) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="empty"><p>No messages received yet.</p></div>
<?php endif; ?>

<div class="section-title"><h2>Messages sent (<?= count($sentBox) ?>)</h2></div>
<?php if ($sentBox): ?>
    <?php foreach ($sentBox as $s): ?>
        <div class="msg-card">
            <small>
                To <b><?= clean($s["receiver_name"]) ?></b> (<?= clean($s["receiver_email"]) ?>)
                regarding <a href="details.php?id=<?= (int)$s["item_id"] ?>"><b><?= clean($s["item_title"]) ?></b></a>
                <span class="tag <?= clean($s["item_type"]) ?>"><?= clean(ucfirst($s["item_type"])) ?></span>
                <span class="tag <?= $s["item_status"] === "returned" ? "returned" : clean($s["item_type"]) ?>"><?= clean(ucfirst($s["item_status"])) ?></span>
                · <?= clean($s["created_at"]) ?>
            </small>
            <p style="margin:6px 0 0"><?= nl2br(clean($s["message"])) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="empty"><p>No messages sent yet.</p></div>
<?php endif; ?>

<script>
function previewTheme(mode, el) {
    document.querySelectorAll('.theme-option').forEach(opt => opt.classList.remove('active'));
    el.classList.add('active');
    if (mode === 'dark') {
        document.documentElement.classList.add('dark-theme');
        document.body.classList.add('dark-theme');
    } else {
        document.documentElement.classList.remove('dark-theme');
        document.body.classList.remove('dark-theme');
    }
}
</script>

<?php require __DIR__ . "/php/footer.php"; ?>