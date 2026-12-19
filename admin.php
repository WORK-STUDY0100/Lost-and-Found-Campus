<?php
// admin.php - admin panel: abuse reports, all items, all users (admins only)
require_once __DIR__ . "/php/functions.php";
requireAdmin();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    verifyCsrf();
    $action = $_POST["action"] ?? "";
    $targetId = filter_input(INPUT_POST, "id", FILTER_VALIDATE_INT);

    if ($targetId && $action === "delete_item") {
        $stmt = $pdo->prepare("SELECT image_path FROM items WHERE id = ?");
        $stmt->execute([$targetId]);
        $img = $stmt->fetchColumn();
        $pdo->prepare("DELETE FROM items WHERE id = ?")->execute([$targetId]);
        deleteImageFile($img);
        setFlash("success", "Item removed by admin.");
    } elseif ($targetId && $action === "resolve_report") {
        $pdo->prepare("UPDATE reports SET status = 'resolved' WHERE id = ?")->execute([$targetId]);
        setFlash("success", "Report marked as resolved.");
    } elseif ($targetId && $action === "delete_user") {
        $stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
        $stmt->execute([$targetId]);
        $targetRole = $stmt->fetchColumn();

        if ($targetId === (int)$_SESSION["user_id"]) {
            setFlash("error", "You cannot delete your own account.");
        } elseif ($targetRole === false) {
            setFlash("error", "This user no longer exists.");
        } elseif ($targetRole === "admin") {
            setFlash("error", "Admin accounts cannot be deleted from this page.");
        } else {
            // 1) delete the user's photos and avatar from the images/ folder
            //    (the database rows disappear by themselves: ON DELETE CASCADE)
            deleteUserFiles($targetId);
            // 2) delete the user row
            $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$targetId]);
            setFlash("success", "User account deleted.");
        }
    }
    header("Location: admin.php");
    exit;
}

$totalUsers = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$lostCount = $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'lost'")->fetchColumn();
$foundCount = $pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found'")->fetchColumn();
$returnedCount = $pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn();

$allItems = $pdo->query("SELECT items.*, users.name AS poster FROM items JOIN users ON users.id = items.user_id ORDER BY items.created_at DESC")->fetchAll();
$allReports = $pdo->query("SELECT reports.*, items.title AS item_title, users.name AS reporter FROM reports JOIN items ON items.id = reports.item_id JOIN users ON users.id = reports.reporter_id ORDER BY reports.created_at DESC")->fetchAll();
$allUsers = $pdo->query("SELECT id, name, email, role, is_verified FROM users ORDER BY id DESC")->fetchAll();

$pageTitle = "Admin Dashboard";
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">CONTROL PANEL</p>
    <h1>Admin Dashboard</h1>
</section>

<div class="stats-grid">
    <div class="stat-card">
        <h3><?= (int)$totalUsers ?></h3>
        <p>Total Users</p>
    </div>
    <div class="stat-card">
        <h3><?= (int)$lostCount ?></h3>
        <p>Lost Items</p>
    </div>
    <div class="stat-card">
        <h3><?= (int)$foundCount ?></h3>
        <p>Found Items</p>
    </div>
    <div class="stat-card">
        <h3><?= (int)$returnedCount ?></h3>
        <p>Returned Items</p>
    </div>
</div>

<div class="section-title">
    <h2>Abuse reports (<?= count($allReports) ?>)</h2>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Item</th>
                <th>Reported By</th>
                <th>Reason</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allReports as $r): ?>
                <tr>
                    <td><a href="details.php?id=<?= (int)$r["item_id"] ?>"><?= clean($r["item_title"]) ?></a></td>
                    <td><?= clean($r["reporter"]) ?></td>
                    <td><?= clean($r["reason"]) ?></td>
                    <td><?= clean(ucfirst($r["status"])) ?></td>
                    <td class="actions">
                        <?php if ($r["status"] === "pending"): ?>
                            <form method="POST"><input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$r["id"] ?>"><input type="hidden" name="action" value="resolve_report"><button class="mini" type="submit">Resolve</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="section-title">
    <h2>All items (<?= count($allItems) ?>)</h2>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Title</th>
                <th>Type</th>
                <th>Posted By</th>
                <th>Status</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allItems as $it): ?>
                <tr>
                    <td><a href="details.php?id=<?= (int)$it["id"] ?>"><?= clean($it["title"]) ?></a></td>
                    <td><?= clean(ucfirst($it["item_type"])) ?></td>
                    <td><?= clean($it["poster"]) ?></td>
                    <td><?= clean(ucfirst($it["status"])) ?></td>
                    <td>
                        <form method="POST" data-confirm="Delete this item?"><input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$it["id"] ?>"><input type="hidden" name="action" value="delete_item"><button class="mini delete" type="submit">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<div class="section-title">
    <h2>Registered users (<?= count($allUsers) ?>)</h2>
</div>
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>ID</th>
                <th>Name</th>
                <th>Gmail</th>
                <th>Role</th>
                <th>Verified</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($allUsers as $u): ?>
                <tr>
                    <td><?= (int)$u["id"] ?></td>
                    <td><?= clean($u["name"]) ?></td>
                    <td><?= clean($u["email"]) ?></td>
                    <td><?= clean($u["role"]) ?></td>
                    <td><?= (int)$u["is_verified"] === 1 ? "Yes" : "No" ?></td>
                    <td>
                        <?php if ((int)$u["id"] !== (int)$_SESSION["user_id"] && $u["role"] !== "admin"): ?>
                            <form method="POST" data-confirm="Delete this user and all of their reports and photos?"><input type="hidden" name="csrf_token" value="<?= clean(csrfToken()) ?>"><input type="hidden" name="id" value="<?= (int)$u["id"] ?>"><input type="hidden" name="action" value="delete_user"><button class="mini delete" type="submit">Delete User</button></form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . "/php/footer.php"; ?>