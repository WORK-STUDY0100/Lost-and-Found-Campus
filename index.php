<?php
require_once __DIR__ . "/php/functions.php";
$pageTitle = "Home";
$stmt = $pdo->query(
    "SELECT items.*, users.name AS poster_name
     FROM items JOIN users ON users.id = items.user_id
     WHERE items.status = 'active'
     ORDER BY items.created_at DESC LIMIT 6"
);
$items = $stmt->fetchAll();
require __DIR__ . "/php/header.php";
?>
<section class="hero">
    <div>
        <div class="hero-uni-pill">
            <img src="images/benha-logo.png" alt="Benha University">
            <span>BENHA UNIVERSITY · SHOUBRA ENGINEERING</span>
        </div>
        <h1>Lost something?<br><span>Let's find it together.</span></h1>
        <p>Report lost belongings, share things you found, and help students reconnect with their items.</p>
        <div class="hero-buttons">
            <a class="btn" href="items.php">Browse items</a>
            <a class="btn btn-outline" href="<?= isLoggedIn() ? 'report.php' : 'register.php' ?>">Report an item</a>
        </div>
    </div>
    <div class="hero-crest-card">
        <div class="hero-crest-ring">
            <img src="images/benha-logo.png" alt="Benha University Crest">
        </div>
        <strong>Campus Lost & Found</strong>
        <small>Find it · Report it · Return it</small>
    </div>
</section>

<div class="section-title">
    <div>
        <p class="eyebrow">LATEST REPORTS</p>
        <h2>Recently reported items</h2>
    </div>
    <a href="items.php">View all →</a>
</div>

<?php if ($items): ?>
    <div class="grid">
        <?php foreach ($items as $item): ?>
            <?php $isMine = isLoggedIn() && (int)$item["user_id"] === (int)$_SESSION["user_id"]; ?>
            <article class="item-card">
                <?php if ($item["image_path"]): ?>
                    <img src="<?= clean($item["image_path"]) ?>" alt="Item photo">
                <?php else: ?>
                    <div class="image-placeholder">⌕</div>
                <?php endif; ?>
                <div class="item-body">
                    <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap">
                        <span class="tag <?= $item["item_type"] === "lost" ? "lost" : "found" ?>"><?= clean(ucfirst($item["item_type"])) ?></span>
                        <?php if ($isMine): ?>
                            <span class="tag" style="background:#dbeafe;color:#1d4ed8;font-weight:700">Me</span>
                        <?php endif; ?>
                    </div>
                    <h3><?= clean($item["title"]) ?></h3>
                    <p><?= clean(mb_strimwidth($item["description"], 0, 100, "...")) ?></p>
                    <small><?= clean($item["category"]) ?> · <?= clean($item["location"]) ?></small>
                    <a class="more" href="details.php?id=<?= (int)$item["id"] ?>">View details →</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php else: ?>
    <div class="empty">
        <h3>No reports yet</h3>
        <p>Be the first to publish a lost or found item.</p><a class="btn" href="<?= isLoggedIn() ? 'report.php' : 'register.php' ?>">Get started</a>
    </div>
<?php endif; ?>
<?php require __DIR__ . "/php/footer.php"; ?>