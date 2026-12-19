<?php
// profile.php - my reports, received/sent messages, edit profile (name, avatar, theme) and change password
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

    // 1) manage my own reports: mark as returned / delete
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
                deleteImageFile($ownedItem["image_path"]);
                setFlash("success", "Report deleted permanently.");
            }
        }
        header("Location: profile.php");
        exit;
    }

    // 2) edit name, photo/avatar and theme (light / dark)
    if ($action === "update_profile") {
        $newName = cleanSingleLine($_POST["name"] ?? "");     // one line only (the name is also used in emails)
        $selectedPreset = $_POST["preset_avatar"] ?? "";
        $selectedTheme = ($_POST["theme"] ?? "light") === "dark" ? "dark" : "light";
        $avatarToSave = $currentUser["avatar"];

        if ($newName === "" || mb_strlen($newName) > MAX_NAME_LEN) {
            setFlash("error", "Please enter a valid name (1 to " . MAX_NAME_LEN . " characters).");
            header("Location: profile.php");
            exit;
        }

        $oldAvatarFile = ($avatarToSave && strpos($avatarToSave, "images/avatars/") === 0) ? $avatarToSave : null;

        if (isset($_FILES["custom_avatar"]) && $_FILES["custom_avatar"]["error"] !== UPLOAD_ERR_NO_FILE) {
            [$savedPath, $uploadError] = saveUploadedImage($_FILES["custom_avatar"], "images/avatars", (int)(1.5 * 1024 * 1024), "av_" . $userId . "_");
            if ($uploadError) {
                setFlash("error", $uploadError);
                header("Location: profile.php");
                exit;
            }
            $avatarToSave = $savedPath;
        } elseif ($selectedPreset !== "" && isset(getPresetAvatars()[$selectedPreset])) {
            $avatarToSave = $selectedPreset;
        }

        $pdo->prepare("UPDATE users SET name = ?, avatar = ?, theme = ? WHERE id = ?")->execute([$newName, $avatarToSave, $selectedTheme, $userId]);
        if ($oldAvatarFile && $oldAvatarFile !== $avatarToSave) deleteImageFile($oldAvatarFile);   // remove the old file only after the update worked
        $_SESSION["user_name"] = $newName;
        $_SESSION["user_avatar"] = $avatarToSave;
        $_SESSION["user_theme"] = $selectedTheme;
        setFlash("success", "Profile & appearance updated successfully!");
        header("Location: profile.php");
        exit;
    }

    // 3) send a 6-digit code to my Gmail (needed to change the password)
    if ($action === "send_pw_otp") {
        $wait = otpCooldownLeft($currentUser["otp_sent_at"]);
        if ($wait > 0) {
            setFlash("error", "Please wait $wait seconds before requesting another code.");
        } else {
            $otp = createOtp($userId);
            if (sendOtpEmail($currentUser["email"], $currentUser["name"], $otp)) {
                $_SESSION["pw_otp_sent"] = true;
                setFlash("success", DEMO_SHOW_OTP ? "Code created. It is shown below." : "Verification code sent to " . $currentUser["email"]);
            } else {
                setFlash("error", "Could not send the verification email. Check the SMTP settings.");
            }
        }
        header("Location: profile.php?open_settings=1");
        exit;
    }

    if ($action === "change_password") {
        $code = trim($_POST["otp_code"] ?? "");
        $newPass = $_POST["new_password"] ?? "";

        if (!preg_match('/^\d{6}$/', $code)) {
            setFlash("error", "The code must be exactly 6 digits.");
        } elseif (($problem = passwordProblem($newPass)) !== "") {
            setFlash("error", $problem);
        } else {
            $result = checkOtp($currentUser, $code);     // max 5 wrong tries per code
            if ($result !== "ok") {
                setFlash("error", otpErrorText($result, $currentUser));
            } else {
                $hash = password_hash($newPass, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $userId]);
                clearOtp($userId);
                deleteRememberTokens($userId);           // other devices must log in again
                unset($_SESSION["pw_otp_sent"]);
                setFlash("success", "Password changed successfully!");
                header("Location: profile.php");
                exit;
            }
        }
        header("Location: profile.php?open_settings=1");
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$userId]);
$items = $stmt->fetchAll();

// messages I received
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

// messages I sent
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
$extraScripts = ["profile"];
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
            <p class="muted"><?= clean($currentUser["email"]) ?></p>
            <button type="button" class="btn btn-soft btn-small" id="toggleEditProfileBtn">Edit Your Profile</button>
        </div>
    </div>

    <!-- edit profile: name, theme, photo or one of the 20 avatars -->
    <div id="editProfilePanel" class="sub-panel is-hidden">
        <h3>Edit Your Profile</h3>
        <form method="POST" enctype="multipart/form-data" novalidate data-validate>
            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
            <input type="hidden" name="action" value="update_profile">
            <input type="hidden" name="preset_avatar" id="presetAvatarInput" value="">

            <label for="profName">Display Name</label>
            <input id="profName" name="name" maxlength="100" required data-label="Display name" value="<?= clean($currentUser["name"]) ?>">

            <label>Appearance Theme (Saved to Your Account)</label>
            <div class="theme-picker">
                <label class="theme-option <?= $activeTheme === 'light' ? 'active' : '' ?>" data-theme-option="light">
                    <input type="radio" name="theme" value="light" <?= $activeTheme === 'light' ? 'checked' : '' ?>>
                    <span class="theme-swatch light-swatch">☀️</span>
                    <div>
                        <strong>Light Mode</strong>
                        <small>Clean bright campus look</small>
                    </div>
                </label>
                <label class="theme-option <?= $activeTheme === 'dark' ? 'active' : '' ?>" data-theme-option="dark">
                    <input type="radio" name="theme" value="dark" <?= $activeTheme === 'dark' ? 'checked' : '' ?>>
                    <span class="theme-swatch dark-swatch">🌙</span>
                    <div>
                        <strong>Dark Mode</strong>
                        <small>Sleek obsidian & neon sky</small>
                    </div>
                </label>
            </div>

            <label for="profPhoto">Upload Custom Photo (JPG, PNG, WEBP - Max 1.5 MB)</label>
            <input type="file" id="profPhoto" name="custom_avatar" accept="image/jpeg,image/png,image/webp" data-max-size="1572864" data-preview="#avatarPreview" data-label="Photo">
            <img id="avatarPreview" class="image-preview avatar-preview is-hidden" alt="Selected photo preview">

            <label>Or Choose an Avatar (20 Styles)</label>
            <div class="avatar-grid">
                <?php foreach ($presets as $key => $uri): ?>
                    <button type="button" class="avatar-choice <?= $currentUser['avatar'] === $key ? 'selected' : '' ?>" data-preset="<?= clean($key) ?>">
                        <img src="<?= clean($uri) ?>" alt="<?= clean($key) ?>">
                    </button>
                <?php endforeach; ?>
            </div>

            <button class="btn mt-16" type="submit">Save Profile</button>
        </form>
    </div>

    <!-- settings (gear): change password with a Gmail code + logout -->
    <div id="settingsPanel" class="sub-panel <?= $openSettings ? '' : 'is-hidden' ?>">
        <h3>Account Settings</h3>
        <div class="settings-box">
            <p>Change Password (protected by a Gmail code)</p>
            <form method="POST" class="mb-12">
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="send_pw_otp">
                <button class="btn btn-soft" type="submit">Send Verification Code to My Gmail</button>
            </form>

            <form method="POST" novalidate data-validate>
                <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                <input type="hidden" name="action" value="change_password">
                <label for="pwCode">6-Digit Code from Gmail</label>
                <input type="text" id="pwCode" class="otp-input" name="otp_code" maxlength="6" inputmode="numeric" autocomplete="one-time-code" required data-otp data-label="Verification code" placeholder="123456">
                <label for="pwNew">New Password (letters &amp; numbers, 8+ characters)</label>
                <input type="password" id="pwNew" name="new_password" maxlength="72" required data-password data-label="New password" placeholder="e.g. omar2026">
                <button class="btn mt-10" type="submit">Verify &amp; Update Password</button>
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
            <p class="msg-text"><?= nl2br(clean($m["message"])) ?></p>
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
            <p class="msg-text"><?= nl2br(clean($s["message"])) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="empty"><p>No messages sent yet.</p></div>
<?php endif; ?>

<?php require __DIR__ . "/php/footer.php"; ?>