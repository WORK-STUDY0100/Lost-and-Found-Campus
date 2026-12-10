<?php
require_once __DIR__ . "/php/functions.php";

// 1. الإحصائيات العامة
$totalUsers    = (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$totalItems    = (int)$pdo->query("SELECT COUNT(*) FROM items")->fetchColumn();
$lostCount     = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'lost'")->fetchColumn();
$foundCount    = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE item_type = 'found'")->fetchColumn();
$returnedCount = (int)$pdo->query("SELECT COUNT(*) FROM items WHERE status = 'returned'")->fetchColumn();
$activeCount   = max(0, $totalItems - $returnedCount);
$recoveryRate  = $totalItems > 0 ? round(($returnedCount / $totalItems) * 100) : 0;

// 2. توزيع التصنيفات (Categories)
$catStmt = $pdo->query("SELECT category, COUNT(*) AS cnt FROM items GROUP BY category ORDER BY cnt DESC");
$catLabels = [];
$catCounts = [];
foreach ($catStmt->fetchAll() as $row) {
    $catLabels[] = $row["category"];
    $catCounts[] = (int)$row["cnt"];
}

// 3. أحدث 5 بلاغات
$recentItems = $pdo->query("SELECT id, title, category, item_type, status, location, created_at FROM items ORDER BY created_at DESC LIMIT 5")->fetchAll();

$pageTitle = "Campus Analytics Dashboard";
require __DIR__ . "/php/header.php";
?>

<section class="page-heading">
    <p class="eyebrow">LIVE ANALYTICS</p>
    <h1>Campus Lost & Found Dashboard</h1>
    <p>Real-time statistics of reported items, recovery rate, and category breakdown across the campus.</p>
</section>

<!-- بطاقات الأرقام الرئيسية -->
<div class="stats-grid" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:16px;margin-bottom:28px">
    <div class="stat-card" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:14px;padding:20px">
        <span style="font-size:13px;color:#64748b;font-weight:600">TOTAL REPORTS</span>
        <h2 style="margin:6px 0 0;font-size:32px;color:#172b45"><?= $totalItems ?></h2>
    </div>
    <div class="stat-card" style="background:#fef2f2;border:1px solid #fecaca;border-radius:14px;padding:20px">
        <span style="font-size:13px;color:#b91c1c;font-weight:600">LOST ITEMS</span>
        <h2 style="margin:6px 0 0;font-size:32px;color:#dc2626"><?= $lostCount ?></h2>
    </div>
    <div class="stat-card" style="background:#f0fdf4;border:1px solid #bbf7d0;border-radius:14px;padding:20px">
        <span style="font-size:13px;color:#15803d;font-weight:600">FOUND ITEMS</span>
        <h2 style="margin:6px 0 0;font-size:32px;color:#16a34a"><?= $foundCount ?></h2>
    </div>
    <div class="stat-card" style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:14px;padding:20px">
        <span style="font-size:13px;color:#1d4ed8;font-weight:600">RECOVERY RATE</span>
        <h2 style="margin:6px 0 0;font-size:32px;color:#2563eb"><?= $recoveryRate ?>%</h2>
        <small style="color:#475569"><?= $returnedCount ?> returned · <?= $totalUsers ?> students</small>
    </div>
</div>

<!-- الرسوم البيانية التفاعلية -->
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(300px,1fr));gap:20px;margin-bottom:32px">
    <div class="chart-card">
        <h3>Reports by Category</h3>
        <canvas id="categoryChart" height="220"></canvas>
    </div>
    <div class="chart-card">
        <h3>Lost vs Found & Status</h3>
        <canvas id="statusChart" height="220"></canvas>
    </div>
</div>

<!-- جدول أحدث النشاطات -->
<div class="section-title"><h2>Recent Campus Activity</h2><a class="btn btn-soft" href="items.php">View all items</a></div>
<?php if ($recentItems): ?>
<div class="table-wrap">
    <table>
        <thead><tr><th>Item</th><th>Category</th><th>Type</th><th>Location</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($recentItems as $r): ?>
            <tr>
                <td><a href="details.php?id=<?= (int)$r['id'] ?>"><?= clean($r['title']) ?></a></td>
                <td><?= clean($r['category']) ?></td>
                <td><span class="tag <?= clean($r['item_type']) ?>"><?= clean(ucfirst($r['item_type'])) ?></span></td>
                <td><?= clean($r['location']) ?></td>
                <td><span class="tag <?= $r['status'] === 'returned' ? 'returned' : clean($r['item_type']) ?>"><?= clean(ucfirst($r['status'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php else: ?>
    <div class="empty"><p>No reports recorded yet.</p></div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener("DOMContentLoaded", function () {
    const isDark = document.body.classList.contains("dark-theme");
    const textColor = isDark ? "#cbd5e1" : "#475569";
    const gridColor = isDark ? "#1e293b" : "#e2e8f0";
    const barColor  = isDark ? "#38bdf8" : "#286da8";

    const catLabels = <?= json_encode($catLabels) ?>;
    const catCounts = <?= json_encode($catCounts) ?>;

    new Chart(document.getElementById("categoryChart"), {
        type: "bar",
        data: {
            labels: catLabels.length ? catLabels : ["No Data"],
            datasets: [{
                label: "Number of Items",
                data: catCounts.length ? catCounts : [0],
                backgroundColor: barColor,
                borderRadius: 8
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { ticks: { color: textColor }, grid: { color: gridColor } },
                y: { beginAtZero: true, ticks: { precision: 0, color: textColor }, grid: { color: gridColor } }
            }
        }
    });

    new Chart(document.getElementById("statusChart"), {
        type: "doughnut",
        data: {
            labels: ["Lost", "Found", "Returned"],
            datasets: [{
                data: [<?= $lostCount ?>, <?= $foundCount ?>, <?= $returnedCount ?>],
                backgroundColor: ["#ef4444", "#22c55e", "#3b82f6"],
                borderColor: isDark ? "#111827" : "#ffffff",
                borderWidth: 3
            }]
        },
        options: {
            responsive: true,
            plugins: {
                legend: {
                    position: "bottom",
                    labels: { color: textColor, padding: 16 }
                }
            }
        }
    });
});
</script>

<?php require __DIR__ . "/php/footer.php"; ?>