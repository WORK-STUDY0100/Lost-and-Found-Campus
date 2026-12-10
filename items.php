<?php
require_once __DIR__ . "/php/functions.php";
$pageTitle = "Browse Items";
$search = trim($_GET["search"] ?? "");
$type = $_GET["type"] ?? "";
$category = $_GET["category"] ?? "";

$sql = "SELECT items.*, users.name AS poster_name
        FROM items JOIN users ON users.id = items.user_id
        WHERE items.status = 'active'";
$params = [];
if ($search !== "") {
    $sql .= " AND (items.title LIKE ? OR items.description LIKE ? OR items.location LIKE ?)";
    $like = "%" . $search . "%";
    array_push($params, $like, $like, $like);
}
if (in_array($type, ["lost", "found"], true)) {
    $sql .= " AND items.item_type = ?";
    $params[] = $type;
}
$categories = ["Electronics", "Books", "Accessories", "Clothing", "Keys", "Other"];
if (in_array($category, $categories, true)) {
    $sql .= " AND items.category = ?";
    $params[] = $category;
}
$sql .= " ORDER BY items.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$items = $stmt->fetchAll();
require __DIR__ . "/php/header.php";
?>
<section class="page-heading">
    <p class="eyebrow">CAMPUS BOARD</p>
    <h1>Browse reported items</h1>
    <p>Search for something you lost or explore things found around campus.</p>
</section>
<form class="filters" method="GET">
    <input type="search" name="search" placeholder="Search title, description or location..." value="<?= clean($search) ?>">
    <select name="type">
        <option value="">All types</option>
        <option value="lost" <?= $type === "lost" ? "selected" : "" ?>>Lost</option>
        <option value="found" <?= $type === "found" ? "selected" : "" ?>>Found</option>
    </select>
    <select name="category">
        <option value="">All categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= clean($c) ?>" <?= $category === $c ? "selected" : "" ?>><?= clean($c) ?></option><?php endforeach; ?>
    </select>
    <button class="btn" type="submit">Search</button>
</form>
<?php if ($items): ?>
    <div class="grid">
        <?php foreach ($items as $item): ?>
            <?php $isMine = isLoggedIn() && (int)$item["user_id"] === (int)$_SESSION["user_id"]; ?>
            <article class="item-card">
                <?php if ($item["image_path"]): ?><img src="<?= clean($item["image_path"]) ?>" alt="Item photo"><?php else: ?><div class="image-placeholder">⌕</div><?php endif; ?>
                <div class="item-body">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        <span class="tag <?= $item["item_type"] === "lost" ? "lost" : "found" ?>"><?= clean(ucfirst($item["item_type"])) ?></span>
                        <?php if ($isMine): ?>
                            <span class="tag" style="background:#dbeafe;color:#1d4ed8;font-weight:700">Me</span>
                        <?php endif; ?>
                    </div>
                    <h3><?= clean($item["title"]) ?></h3>
                    <p><?= clean(mb_strimwidth($item["description"], 0, 110, "...")) ?></p>
                    <small><?= clean($item["category"]) ?> · <?= clean($item["location"]) ?></small>
                    <a class="more" href="details.php?id=<?= (int)$item["id"] ?>">View details →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?><div class="empty">
        <h3>No matching items</h3>
        <p>Try another search or filter.</p>
    </div><?php endif; ?>
<?php require __DIR__ . "/php/footer.php"; ?>