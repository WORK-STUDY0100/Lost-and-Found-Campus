<?php
// items.php - browse page: search + filter by type, category and status (GET form)
require_once __DIR__ . "/php/functions.php";
$pageTitle = "Browse Items";
$extraScripts = ["items"];

// 1) read the filters from the URL (GET) and clean them
$search   = cleanSingleLine($_GET["search"] ?? "");
$search   = mb_substr($search, 0, 100);
$type     = $_GET["type"] ?? "";
$category = $_GET["category"] ?? "";
$status   = $_GET["status"] ?? "active";          // active (default) | returned | all

// 2) build the SQL. Only fixed text is added to $sql, user values go in $params (prepared statement)
$sql = "SELECT items.*, users.name AS poster_name
        FROM items JOIN users ON users.id = items.user_id
        WHERE 1 = 1";
$params = [];

if (!in_array($status, ["active", "returned", "all"], true)) $status = "active";
if ($status !== "all") {
    $sql .= " AND items.status = ?";
    $params[] = $status;
}
if ($search !== "") {
    // escape % and _ so they are searched as normal characters
    $like = "%" . addcslashes($search, "%_\\") . "%";
    $sql .= " AND (items.title LIKE ? OR items.description LIKE ? OR items.location LIKE ?)";
    array_push($params, $like, $like, $like);
}
if (in_array($type, ["lost", "found"], true)) {
    $sql .= " AND items.item_type = ?";
    $params[] = $type;
} else {
    $type = "";
}
if (in_array($category, ITEM_CATEGORIES, true)) {
    $sql .= " AND items.category = ?";
    $params[] = $category;
} else {
    $category = "";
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

<form class="filters" method="GET" id="filterForm">
    <input type="search" name="search" id="liveSearch" maxlength="100" placeholder="Search title, description or location..." value="<?= clean($search) ?>" aria-label="Search items">
    <select name="type" aria-label="Type">
        <option value="">All types</option>
        <option value="lost" <?= $type === "lost" ? "selected" : "" ?>>Lost</option>
        <option value="found" <?= $type === "found" ? "selected" : "" ?>>Found</option>
    </select>
    <select name="category" aria-label="Category">
        <option value="">All categories</option>
        <?php foreach (ITEM_CATEGORIES as $c): ?>
            <option value="<?= clean($c) ?>" <?= $category === $c ? "selected" : "" ?>><?= clean($c) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="status" aria-label="Status">
        <option value="active" <?= $status === "active" ? "selected" : "" ?>>Still active</option>
        <option value="returned" <?= $status === "returned" ? "selected" : "" ?>>Returned</option>
        <option value="all" <?= $status === "all" ? "selected" : "" ?>>All statuses</option>
    </select>
    <button class="btn" type="submit">Search</button>
</form>

<?php if ($items): ?>
    <p class="results-info" id="resultsInfo" data-total="<?= count($items) ?>"><?= count($items) ?> item<?= count($items) === 1 ? "" : "s" ?> found</p>
    <div class="grid" id="itemsGrid">
        <?php foreach ($items as $item): ?>
            <?php $isMine = isLoggedIn() && (int)$item["user_id"] === (int)$_SESSION["user_id"]; ?>
            <article class="item-card" data-search="<?= clean(mb_strtolower($item["title"] . " " . $item["description"] . " " . $item["location"] . " " . $item["category"])) ?>">
                <?php if ($item["image_path"]): ?>
                    <img src="<?= clean($item["image_path"]) ?>" alt="Photo of <?= clean($item["title"]) ?>" loading="lazy">
                <?php else: ?>
                    <div class="image-placeholder">⌕</div>
                <?php endif; ?>
                <div class="item-body">
                    <div class="tag-row">
                        <span class="tag <?= $item["item_type"] === "lost" ? "lost" : "found" ?>"><?= clean(ucfirst($item["item_type"])) ?></span>
                        <?php if ($item["status"] === "returned"): ?><span class="tag returned">Returned</span><?php endif; ?>
                        <?php if ($isMine): ?><span class="tag tag-me">Me</span><?php endif; ?>
                    </div>
                    <h3><?= clean($item["title"]) ?></h3>
                    <p><?= clean(mb_strimwidth($item["description"], 0, 110, "...")) ?></p>
                    <small><?= clean($item["category"]) ?> · <?= clean($item["location"]) ?></small>
                    <a class="more" href="details.php?id=<?= (int)$item["id"] ?>">View details →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
    <div class="empty is-hidden" id="noLiveResults">
        <h3>No matching items</h3>
        <p>Try another word.</p>
    </div>
<?php else: ?>
    <div class="empty">
        <h3>No matching items</h3>
        <p>Try another search or filter.</p>
    </div>
<?php endif; ?>
<?php require __DIR__ . "/php/footer.php"; ?>
