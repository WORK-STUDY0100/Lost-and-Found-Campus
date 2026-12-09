<?php
require_once __DIR__ . "/php/functions.php";
requireLogin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $id = filter_input(INPUT_POST, "item_id", FILTER_VALIDATE_INT);
    $action = $_POST["action"] ?? "";
    if ($id && in_array($action, ["returned", "delete"], true)) {
        $stmt = $pdo->prepare("SELECT id, image_path FROM items WHERE id = ? AND user_id = ?");
        $stmt->execute([$id, $_SESSION["user_id"]]);
        $ownedItem = $stmt->fetch();
        if ($ownedItem) {
            if ($action === "returned") {
                $stmt = $pdo->prepare("UPDATE items SET status = 'returned' WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $_SESSION["user_id"]]);
                setFlash("success", "Item marked as returned!");
            } else {
                $stmt = $pdo->prepare("DELETE FROM items WHERE id = ? AND user_id = ?");
                $stmt->execute([$id, $_SESSION["user_id"]]);
                if ($ownedItem["image_path"]) {
                    $path = __DIR__ . "/" . $ownedItem["image_path"];
                    if (is_file($path)) unlink($path);
                }
                setFlash("success", "Report deleted permanently.");
            }
        }
        header("Location: profile.php");
        exit;
    }
}

$stmt = $pdo->prepare("SELECT * FROM items WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION["user_id"]]);
$items = $stmt->fetchAll();

$msgStmt = $pdo->prepare(
    "SELECT messages.*, items.title AS item_title, users.name AS sender_name, users.email AS sender_email
     FROM messages
     JOIN items ON items.id = messages.item_id
     JOIN users ON users.id = messages.sender_id
     WHERE messages.receiver_id = ?
     ORDER BY messages.created_at DESC"
);
$msgStmt->execute([$_SESSION["user_id"]]);
$inbox = $msgStmt->fetchAll();

$pageTitle = "My Profile";
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">YOUR ACCOUNT</p>
    <h1>Hello, <?= clean($_SESSION["user_name"]) ?></h1>
    <p><?= clean($_SESSION["user_email"]) ?></p>
</section>

<div class="section-title">
    <h2>My reports</h2><a class="btn" href="report.php">+ New report</a>
</div>
<?php if ($items): ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Type</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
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
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php else: ?><div class="empty">
        <h3>No reports yet</h3>
        <p>Your reports will appear here.</p><a class="btn" href="report.php">Create a report</a>
    </div><?php endif; ?>

<div class="section-title">
    <h2>Messages received (<?= count($inbox) ?>)</h2>
</div>
<?php if ($inbox): ?>
    <?php foreach ($inbox as $m): ?>
        <div class="msg-card">
            <small>From <b><?= clean($m["sender_name"]) ?></b> (<?= clean($m["sender_email"]) ?>) regarding <a href="details.php?id=<?= (int)$m["item_id"] ?>"><?= clean($m["item_title"]) ?></a> · <?= clean($m["created_at"]) ?></small>
            <p style="margin:5px 0 0"><?= nl2br(clean($m["message"])) ?></p>
        </div>
    <?php endforeach; ?>
<?php else: ?>
    <div class="empty">
        <p>No messages received yet.</p>
    </div>
<?php endif; ?>
<?php require __DIR__ . "/php/footer.php"; ?>