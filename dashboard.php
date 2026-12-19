<?php
// dashboard.php - public statistics page (numbers from the database, charts drawn by js/dashboard.js)
require_once __DIR__ . "/php/functions.php";

// 1) totals (COUNT queries)
$totalUsers    = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalItems    = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$returnedCount = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn();
// "active" lost / found only, so the three numbers (lost + found + returned) add up to the total
$lostCount     = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'lost' AND status = 'active'")->fetchColumn();
$foundCount    = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found' AND status = 'active'")->fetchColumn();
$recoveryRate  = $totalItems > 0 ? round(($returnedCount / $totalItems) * 100) : 0;

// 2) reports per category
$categories = $pdo->query("SELECT category, COUNT(*) AS cnt FROM items GROUP BY category ORDER BY cnt DESC")->fetchAll();

// 3) newest 5 reports
$recentItems = $pdo->query("SELECT id, title, category, item_type, status, location, created_at FROM items ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = "Campus Analytics Dashboard";
$extraScripts = ["dashboard"];
require __DIR__ . "/php/header.php";
?>

<section class="page-heading">
    <p class="eyebrow">LIVE ANALYTICS</p>
    <h1>Campus Lost &amp; Found Dashboard</h1>
    <p>Real-time statistics of reported items, recovery rate, and category breakdown across the campus.</p>
</section>

<!-- main numbers -->
<div class="stats-grid">
    <div class="stat-card stat-total">
        <span class="stat-label">Total reports</span>
        <p class="stat-number" data-count="<?= $totalItems ?>"><?= $totalItems ?></p>
    </div>
    <div class="stat-card stat-lost">
        <span class="stat-label">Lost (still active)</span>
        <p class="stat-number" data-count="<?= $lostCount ?>"><?= $lostCount ?></p>
    </div>
    <div class="stat-card stat-found">
        <span class="stat-label">Found (still active)</span>
        <p class="stat-number" data-count="<?= $foundCount ?>"><?= $foundCount ?></p>
    </div>
    <div class="stat-card stat-returned">
        <span class="stat-label">Recovery rate</span>
        <p class="stat-number" data-count="<?= $recoveryRate ?>" data-suffix="%"><?= $recoveryRate ?>%</p>
        <small class="stat-note"><?= $returnedCount ?> returned · <?= $totalUsers ?> students</small>
    </div>
</div>

<!-- charts (plain HTML + CSS, js/dashboard.js only sets the sizes and colours) -->
<div class="chart-row">
    <div class="chart-card">
        <h3>Reports by category</h3>
        <?php if ($categories): ?>
            <ul class="bar-chart" id="categoryChart">
                <?php foreach ($categories as $row): ?>
                    <li data-value="<?= (int)$row["cnt"] ?>">
                        <span class="bar-label"><?= clean($row["category"]) ?></span>
                        <span class="bar-track"><span class="bar-fill"></span></span>
                        <span class="bar-value"><?= (int)$row["cnt"] ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php else: ?>
            <p class="muted">No data yet.</p>
        <?php endif; ?>
    </div>
    <div class="chart-card">
        <h3>Lost vs found vs returned</h3>
        <div class="donut-wrap">
            <div class="donut" id="statusDonut" data-values="<?= $lostCount ?>,<?= $foundCount ?>,<?= $returnedCount ?>" data-colors="#ef4444,#22c55e,#3b82f6" role="img" aria-label="Donut chart of lost, found and returned reports">
                <div class="donut-center"><strong><?= $totalItems ?></strong><small>reports</small></div>
            </div>
            <ul class="legend">
                <li><span class="dot dot-lost"></span> Lost <b><?= $lostCount ?></b></li>
                <li><span class="dot dot-found"></span> Found <b><?= $foundCount ?></b></li>
                <li><span class="dot dot-returned"></span> Returned <b><?= $returnedCount ?></b></li>
            </ul>
        </div>
    </div>
</div>

<!-- latest activity -->
<div class="section-title"><h2>Recent campus activity</h2><a class="btn btn-soft" href="items.php">View all items</a></div>
<?php if ($recentItems): ?>
<div class="table-wrap">
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Type</th><th>Location</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentItems as $r): ?>
            <tr>
                <td><a href="details.php?id=<?= (int)$r["id"] ?>"><?= clean($r["title"]) ?></a></td>
                <td><?= clean($r["category"]) ?></td>
                <td><span class="tag <?= clean($r["item_type"]) ?>"><?= clean(ucfirst($r["item_type"])) ?></span></td>
                <td><?= clean($r["location"]) ?></td>
                <td><span class="tag <?= $r["status"] === "returned" ? "returned" : "tag-active" ?>"><?= clean(ucfirst($r["status"])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><p>No reports recorded yet.</p></div>
<?php endif; ?>

<?php require __DIR__ . "/php/footer.php"; ?>
