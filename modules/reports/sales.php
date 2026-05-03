<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pageTitle = 'Sales Report'; $currentModule = 'reports';
$pdo = getDB();

$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo = $_GET['date_to'] ?? date('Y-m-d');
$payMethod = $_GET['payment_method'] ?? '';

$where = ["s.status='completed'","DATE(s.created_at) BETWEEN ? AND ?"]; $params = [$dateFrom, $dateTo];
if ($payMethod) { $where[] = 's.payment_method=?'; $params[] = $payMethod; }
$wSQL = implode(' AND ', $where);

// Summary
$summary = $pdo->prepare("SELECT COUNT(*) AS tx_count, SUM(s.subtotal) AS subtotal, SUM(s.discount_amount) AS discount, SUM(s.total) AS total, SUM(s.tax_amount) AS tax FROM sales s WHERE $wSQL");
$summary->execute($params); $summary = $summary->fetch();

// By payment method
$byMethod = $pdo->prepare("SELECT payment_method, COUNT(*) AS cnt, SUM(total) AS total FROM sales s WHERE $wSQL GROUP BY payment_method ORDER BY total DESC");
$byMethod->execute($params); $byMethod = $byMethod->fetchAll();

// Daily chart data (last 30 or within range)
$daily = $pdo->prepare("SELECT DATE(s.created_at) AS day, SUM(total) AS total FROM sales s WHERE $wSQL GROUP BY day ORDER BY day");
$daily->execute($params); $daily = $daily->fetchAll();

// Top medicines
$topMeds = $pdo->prepare("SELECT si.medicine_name, SUM(si.quantity) AS qty, SUM(si.total) AS revenue FROM sale_items si JOIN sales s ON s.id=si.sale_id WHERE $wSQL GROUP BY si.medicine_name ORDER BY revenue DESC LIMIT 10");
$topMeds->execute($params); $topMeds = $topMeds->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-chart-bar me-2 text-primary"></i>Sales Report</h4>
    <a href="#" onclick="window.print()" class="btn btn-outline-secondary"><i class="fas fa-print me-1"></i>Print</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
<form method="GET" class="row g-2 align-items-end">
    <div class="col-auto"><label class="form-label small mb-0">From</label><input type="date" name="date_from" class="form-control" value="<?= $dateFrom ?>"></div>
    <div class="col-auto"><label class="form-label small mb-0">To</label><input type="date" name="date_to" class="form-control" value="<?= $dateTo ?>"></div>
    <div class="col-auto">
        <select name="payment_method" class="form-select">
            <option value="">All Methods</option>
            <?php foreach(['cash','card','gcash','maya','insurance','other'] as $m): ?>
            <option value="<?= $m ?>" <?= $payMethod===$m?'selected':'' ?>><?= ucfirst($m) ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
        <a href="?" class="btn btn-outline-secondary">Reset</a>
    </div>
</form></div></div>

<div class="row g-3 mb-3">
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Transactions</h5><h3 class="text-primary"><?= number_format($summary['tx_count']) ?></h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Gross Sales</h5><h3 class="text-success"><?= formatCurrency($summary['subtotal']??0) ?></h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Discounts</h5><h3 class="text-warning"><?= formatCurrency($summary['discount']??0) ?></h3></div></div>
    <div class="col-md-3"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Net Sales</h5><h3 class="text-danger"><?= formatCurrency($summary['total']??0) ?></h3></div></div>
</div>

<div class="row g-3">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white"><h6 class="mb-0">Daily Sales</h6></div>
        <div class="card-body"><canvas id="salesChart" height="120"></canvas></div></div>

        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0">Top 10 Medicines by Revenue</h6></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-sm mb-0"><thead class="table-light"><tr><th>#</th><th>Medicine</th><th>Qty Sold</th><th>Revenue</th></tr></thead>
            <tbody>
            <?php foreach ($topMeds as $i=>$m): ?>
            <tr><td><?= $i+1 ?></td><td><?= sanitize($m['medicine_name']) ?></td><td><?= $m['qty'] ?></td><td class="fw-semibold text-success"><?= formatCurrency($m['revenue']) ?></td></tr>
            <?php endforeach; if (empty($topMeds)): ?><tr><td colspan="4" class="text-center text-muted py-3">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0">By Payment Method</h6></div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-sm mb-0"><thead class="table-light"><tr><th>Method</th><th>Txns</th><th>Total</th></tr></thead>
            <tbody>
            <?php foreach ($byMethod as $bm): ?>
            <tr><td class="text-capitalize"><?= sanitize($bm['payment_method']) ?></td><td><?= $bm['cnt'] ?></td><td><?= formatCurrency($bm['total']) ?></td></tr>
            <?php endforeach; if (empty($byMethod)): ?><tr><td colspan="3" class="text-center text-muted py-3">No data</td></tr><?php endif; ?>
            </tbody></table>
        </div></div></div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const labels = <?= json_encode(array_column($daily, 'day')) ?>;
const totals = <?= json_encode(array_map(fn($r) => (float)$r['total'], $daily)) ?>;
new Chart(document.getElementById('salesChart'), {
    type: 'bar',
    data: { labels, datasets: [{ label: 'Sales (GHS)', data: totals, backgroundColor: '#4a90d9' }] },
    options: { responsive: true, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true } } }
});
</script>
<?php include BASE_PATH . '/includes/footer.php'; ?>
