<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pageTitle = 'Inventory Report'; $currentModule = 'reports';
$pdo = getDB();

$categoryId = (int)($_GET['category_id'] ?? 0);
$stockFilter = $_GET['stock_filter'] ?? '';
$where = ["m.status='active'"]; $params = [];
if ($categoryId) { $where[] = 'm.category_id=?'; $params[] = $categoryId; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$stmt = $pdo->prepare("
    SELECT m.name, m.generic_name, m.barcode, cat.name AS category, u.abbreviation AS unit,
           COALESCE(SUM(b.quantity),0) AS stock,
           COALESCE(SUM(b.quantity * b.cost_price),0) AS stock_value,
        m.reorder_level,
        COALESCE(MAX(b.selling_price),0) AS selling_price
    FROM medicines m
    LEFT JOIN categories cat ON cat.id=m.category_id
    LEFT JOIN units u ON u.id=m.unit_id
    LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.quantity>0
    $wSQL
    GROUP BY m.id
    ORDER BY m.name
");
$stmt->execute($params); $meds = $stmt->fetchAll();

if ($stockFilter === 'low') $meds = array_filter($meds, fn($m) => $m['stock'] <= $m['reorder_level'] && $m['stock'] > 0);
if ($stockFilter === 'out') $meds = array_filter($meds, fn($m) => $m['stock'] == 0);

$totalValue = array_sum(array_column($meds, 'stock_value'));
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-boxes me-2 text-primary"></i>Inventory Report</h4>
    <a href="#" onclick="window.print()" class="btn btn-outline-secondary"><i class="fas fa-print me-1"></i>Print</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
<form method="GET" class="row g-2 align-items-end">
    <div class="col-auto">
        <select name="category_id" class="form-select"><option value="">All Categories</option>
        <?php foreach ($categories as $c): ?><option value="<?= $c['id'] ?>" <?= $categoryId==$c['id']?'selected':'' ?>><?= sanitize($c['name']) ?></option><?php endforeach; ?></select>
    </div>
    <div class="col-auto">
        <select name="stock_filter" class="form-select">
            <option value="">All Stock Levels</option>
            <option value="low" <?= $stockFilter==='low'?'selected':'' ?>>Low Stock</option>
            <option value="out" <?= $stockFilter==='out'?'selected':'' ?>>Out of Stock</option>
        </select>
    </div>
    <div class="col-auto d-flex gap-2">
        <button class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
        <a href="?" class="btn btn-outline-secondary">Reset</a>
    </div>
</form></div></div>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Total Medicines</h5><h3 class="text-primary"><?= count($meds) ?></h3></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Total Stock Value</h5><h3 class="text-success"><?= formatCurrency($totalValue) ?></h3></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Low/Out of Stock</h5><h3 class="text-danger"><?= count(array_filter($meds, fn($m)=>$m['stock']<=$m['reorder_level'])) ?></h3></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light"><tr><th>Medicine</th><th>Generic</th><th>Category</th><th>Unit</th><th>Stock</th><th>Reorder</th><th>Sell Price</th><th>Stock Value</th><th>Status</th></tr></thead>
            <tbody>
            <?php if (empty($meds)): ?><tr><td colspan="9" class="text-center text-muted py-4">No data.</td></tr>
            <?php else: foreach ($meds as $m): $cls = $m['stock']==0 ? 'danger' : ($m['stock']<=$m['reorder_level'] ? 'warning' : 'success'); ?>
            <tr>
                <td class="fw-semibold"><?= sanitize($m['name']) ?></td>
                <td class="text-muted small"><?= sanitize($m['generic_name']??'') ?></td>
                <td><?= sanitize($m['category']??'') ?></td>
                <td><?= sanitize($m['unit']??'') ?></td>
                <td><span class="badge bg-<?= $cls ?>"><?= $m['stock'] ?></span></td>
                <td class="text-muted"><?= $m['reorder_level'] ?></td>
                <td><?= formatCurrency($m['selling_price']) ?></td>
                <td><?= formatCurrency($m['stock_value']) ?></td>
                <td><span class="badge bg-<?= $cls ?>"><?= $m['stock']==0 ? 'Out' : ($m['stock']<=$m['reorder_level'] ? 'Low' : 'OK') ?></span></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
            <tfoot><tr class="table-light fw-bold"><td colspan="7" class="text-end">Total Value:</td><td><?= formatCurrency($totalValue) ?></td><td></td></tr></tfoot>
        </table>
    </div></div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
