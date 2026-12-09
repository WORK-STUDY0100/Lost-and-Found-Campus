<?php
require_once __DIR__ . "/php/functions.php";
$id = filter_input(INPUT_GET, "id", FILTER_VALIDATE_INT);
if (!$id) { http_response_code(404); exit("Item not found."); }

$stmt = $pdo->prepare(
    "SELECT items.*, users.name AS poster_name
     FROM items JOIN users ON users.id = items.user_id WHERE items.id = ?"
);
$stmt->execute([$id]);
$item = $stmt->fetch();
if (!$item) { http_response_code(404); exit("Item not found."); }

if ($_SERVER["REQUEST_METHOD"] === "POST" && isLoggedIn()) {
    verifyCsrf();
    $action = $_POST["form_action"] ?? "";
    if ($action === "send_message") {
        $msg = trim($_POST["message"] ?? "");
        if ($msg !== "" && (int)$_SESSION["user_id"] !== (int)$item["user_id"]) {
            $stmt = $pdo->prepare("INSERT INTO messages (item_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $_SESSION["user_id"], $item["user_id"], $msg]);
            setFlash("success", "Your message was sent securely to the owner!");
            header("Location: details.php?id=" . $id);
            exit;
        }
    } elseif ($action === "report_abuse") {
        $reason = trim($_POST["reason"] ?? "");
        if ($reason !== "") {
            $stmt = $pdo->prepare("INSERT INTO reports (item_id, reporter_id, reason) VALUES (?, ?, ?)");
            $stmt->execute([$id, $_SESSION["user_id"], $reason]);
            setFlash("success", "Report submitted. Our admin team will review it.");
            header("Location: details.php?id=" . $id);
            exit;
        }
    }
}

$pageTitle = "Item Details";
require __DIR__ . "/php/header.php";
?>
<section class="detail">
    <div>
        <?php if ($item["image_path"]): ?><img class="detail-image" src="<?= clean($item["image_path"]) ?>" alt="Item photo"><?php else: ?><div class="detail-placeholder">⌕</div><?php endif; ?>
    </div>
    <div>
        <span class="tag <?= $item["item_type"] === "lost" ? "lost" : "found" ?>"><?= clean(ucfirst($item["item_type"])) ?></span>
        <h1><?= clean($item["title"]) ?></h1>
        <p><?= nl2br(clean($item["description"])) ?></p>
        <div class="facts">
            <p><b>Category:</b> <?= clean($item["category"]) ?></p>
            <p><b>Location:</b> <?= clean($item["location"]) ?></p>
            <p><b>Posted by:</b> <?= clean($item["poster_name"]) ?></p>
            <p><b>Date:</b> <?= clean($item["created_at"]) ?></p>
            <p><b>Status:</b> <?= clean(ucfirst($item["status"])) ?></p>
        </div>

        <?php if (isLoggedIn()): ?>
            <?php if ((int)$_SESSION["user_id"] === (int)$item["user_id"]): ?>
                <a class="btn" href="edit-item.php?id=<?= (int)$item["id"] ?>">Edit report</a>
                <?php if ($item["status"] === "active"): ?>
                <form method="POST" action="profile.php" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                    <input type="hidden" name="item_id" value="<?= (int)$item["id"] ?>">
                    <input type="hidden" name="action" value="returned">
                    <button class="btn btn-soft" type="submit">Mark as returned</button>
                </form>
                <?php endif; ?>
            <?php else: ?>
                <div class="box-panel">
                    <h3>Message <?= clean($item["poster_name"]) ?></h3>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="form_action" value="send_message">
                        <textarea name="message" rows="3" required placeholder="Write a message about this item (e.g. where/when to meet)..."></textarea>
                        <button class="btn" type="submit" style="margin-top:8px">Send message</button>
                    </form>
                </div>

                <div class="box-panel">
                    <h3>Report inappropriate post</h3>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="form_action" value="report_abuse">
                        <input name="reason" required placeholder="Why are you reporting this post?">
                        <button class="btn btn-danger" type="submit" style="margin-top:8px">Submit report</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="muted">Want to contact the owner? <a href="login.php" style="color:var(--blue);font-weight:700">Login with your Gmail</a> first.</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . "/php/footer.php"; ?>