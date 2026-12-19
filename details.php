<?php
// details.php - one item: photo, facts, and (for other users) a message form + abuse report form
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

$messageError = "";
$reportError = "";

if ($_SERVER["REQUEST_METHOD"] === "POST" && isLoggedIn()) {
    verifyCsrf();
    $action = $_POST["form_action"] ?? "";
    $isOwner = (int)$_SESSION["user_id"] === (int)$item["user_id"];

    if ($action === "send_message" && !$isOwner) {
        $msg = cleanMultiLine($_POST["message"] ?? "");
        if ($msg === "") {
            $messageError = "Please write a message first.";
        } elseif (mb_strlen($msg) > MAX_MESSAGE_LEN) {
            $messageError = "The message must be at most " . MAX_MESSAGE_LEN . " characters.";
        } else {
            $stmt = $pdo->prepare("INSERT INTO messages (item_id, sender_id, receiver_id, message) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $_SESSION["user_id"], $item["user_id"], $msg]);
            setFlash("success", "Your message was sent to the owner!");
            header("Location: details.php?id=" . $id);
            exit;
        }
    } elseif ($action === "report_abuse" && !$isOwner) {
        $reason = cleanSingleLine($_POST["reason"] ?? "");
        if ($reason === "") {
            $reportError = "Please write the reason for your report.";
        } elseif (mb_strlen($reason) > MAX_REASON_LEN) {
            // reports.reason is VARCHAR(255): a longer text used to crash the page (HTTP 500)
            $reportError = "The reason must be at most " . MAX_REASON_LEN . " characters.";
        } else {
            // one pending report per user and item is enough
            $stmt = $pdo->prepare("SELECT id FROM reports WHERE item_id = ? AND reporter_id = ? AND status = 'pending'");
            $stmt->execute([$id, $_SESSION["user_id"]]);
            if ($stmt->fetch()) {
                $reportError = "You already reported this post. The admin will review it.";
            } else {
                $stmt = $pdo->prepare("INSERT INTO reports (item_id, reporter_id, reason) VALUES (?, ?, ?)");
                $stmt->execute([$id, $_SESSION["user_id"], $reason]);
                setFlash("success", "Report submitted. Our admin team will review it.");
                header("Location: details.php?id=" . $id);
                exit;
            }
        }
    }
}

$pageTitle = "Item Details";
require __DIR__ . "/php/header.php";
?>
<section class="detail">
    <div>
        <?php if ($item["image_path"]): ?>
            <img class="detail-image" src="<?= clean($item["image_path"]) ?>" alt="Photo of <?= clean($item["title"]) ?>">
        <?php else: ?>
            <div class="detail-placeholder">⌕</div>
        <?php endif; ?>
    </div>
    <div>
        <div class="tag-row">
            <span class="tag <?= $item["item_type"] === "lost" ? "lost" : "found" ?>"><?= clean(ucfirst($item["item_type"])) ?></span>
            <?php if ($item["status"] === "returned"): ?><span class="tag returned">Returned</span><?php endif; ?>
        </div>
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
                <div class="detail-actions">
                    <a class="btn" href="edit-item.php?id=<?= (int)$item["id"] ?>">Edit report</a>
                    <?php if ($item["status"] === "active"): ?>
                        <form method="POST" action="profile.php" class="inline" data-confirm="Mark this report as returned?">
                            <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                            <input type="hidden" name="item_id" value="<?= (int)$item["id"] ?>">
                            <input type="hidden" name="action" value="returned">
                            <button class="btn btn-soft" type="submit">Mark as returned</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="box-panel">
                    <h3>Message <?= clean($item["poster_name"]) ?></h3>
                    <?php if ($messageError): ?><div class="error" role="alert"><?= clean($messageError) ?></div><?php endif; ?>
                    <form method="POST" novalidate data-validate>
                        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="form_action" value="send_message">
                        <textarea name="message" rows="3" maxlength="1000" required data-counter data-label="Message" placeholder="Write a message about this item (e.g. where/when to meet)..."><?= clean($_POST["message"] ?? "") ?></textarea>
                        <button class="btn mt-8" type="submit">Send message</button>
                    </form>
                </div>

                <div class="box-panel">
                    <h3>Report inappropriate post</h3>
                    <?php if ($reportError): ?><div class="error" role="alert"><?= clean($reportError) ?></div><?php endif; ?>
                    <form method="POST" novalidate data-validate>
                        <input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>">
                        <input type="hidden" name="form_action" value="report_abuse">
                        <input name="reason" maxlength="255" required data-label="Reason" placeholder="Why are you reporting this post?" value="<?= clean($_POST["reason"] ?? "") ?>">
                        <button class="btn btn-danger mt-8" type="submit">Submit report</button>
                    </form>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <p class="muted login-hint">Want to contact the owner? <a class="link-strong" href="login.php">Login with your Gmail</a> first.</p>
        <?php endif; ?>
    </div>
</section>
<?php require __DIR__ . "/php/footer.php"; ?>
