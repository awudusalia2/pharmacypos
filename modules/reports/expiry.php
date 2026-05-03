<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pageTitle = 'Expiry Report'; $currentModule = 'reports';
$pdo = getDB();

$tab = $_GET['tab'] ?? 'expiring';
$daysThreshold = (int)($_GET['days'] ?? 90);

$expiryDate = date('Y-m-d', strtotime("+$daysThreshold days"));
if ($tab === 'expiring') {
    $batches = $pdo->prepare("
        SELECT m.name, m.generic_name, b.batch_number, b.quantity, b.expiry_date, 
               DATEDIFF(b.expiry_date, CURDATE()) AS days_left,
               b.cost_price, b.selling_price, s.name AS supplier_name
        FROM medicine_batches b
        JOIN medicines m ON m.id=b.medicine_id
        LEFT JOIN suppliers s ON s.id=b.supplier_id
        WHERE b.quantity>0 AND b.expiry_date IS NOT NULL AND b.expiry_date BETWEEN CURDATE() AND ?
        ORDER BY b.expiry_date ASC
    ");
    $batches->execute([$expiryDate]);
} else {
    $batches = $pdo->prepare("
        SELECT m.name, m.generic_name, b.batch_number, b.quantity, b.expiry_date,
               DATEDIFF(CURDATE(), b.expiry_date) AS days_expired,
               b.cost_price, b.selling_price, s.name AS supplier_name
        FROM medicine_batches b
        JOIN medicines m ON m.id=b.medicine_id
        LEFT JOIN suppliers s ON s.id=b.supplier_id
        WHERE b.expiry_date < CURDATE()
        ORDER BY b.expiry_date DESC
    ");
    $batches->execute([]);
}
$batches = $batches->fetchAll();
$totalValue = array_sum(array_map(fn($b) => $b['quantity']*$b['cost_price'], $batches));

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-hourglass-end me-2 text-primary"></i>Expiry Report</h4>
    <a href="#" onclick="window.print()" class="btn btn-outline-secondary"><i class="fas fa-print me-1"></i>Print</a>
</div>

<ul class="nav nav-tabs mb-3"><li class="nav-item">
    <a class="nav-link <?= $tab==='expiring'?'active':'' ?>" href="?tab=expiring">Expiring Soon</a>
</li><li class="nav-item">
    <a class="nav-link <?= $tab==='expired'?'active':'' ?>" href="?tab=expired">Already Expired</a>
</li></ul>

<?php if ($tab === 'expiring'): ?>
<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
<form method="GET" class="row g-2 align-items-end">
    <input type="hidden" name="tab" value="expiring">
    <div class="col-auto"><label class="form-label small mb-0">Expiring within (days)</label><input type="number" name="days" class="form-control" min="1" value="<?= $daysThreshold ?>"></div>
    <button class="btn btn-primary"><i class="fas fa-filter me-1"></i>Apply</button>
    <a href="?tab=expiring" class="btn btn-outline-secondary">Reset</a>
</form></div></div>
<?php endif; ?>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small"><?= $tab==='expiring'?'Expiring Batches':'Expired Batches' ?></h5><h3 class="text-<?= $tab==='expired'?'danger':'warning' ?>"><?= count($batches) ?></h3></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Total Units</h5><h3><?= array_sum(array_column($batches,'quantity')) ?></h3></div></div>
    <div class="col-md-4"><div class="card border-0 shadow-sm text-center py-3"><h5 class="text-muted small">Cost Value</h5><h3 class="text-danger"><?= formatCurrency($totalValue) ?></h3></div></div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light"><tr><th>Medicine</th><th>Generic</th><th>Batch #</th><th>Stock</th><th>Cost Price</th><th>Total Cost</th><th>Expiry Date</th><th><?= $tab==='expiring'?'Days Left':'Days Expired' ?></th><th>Supplier</th></tr></thead>
            <tbody>
            <?php if (empty($batches)): ?><tr><td colspan="9" class="text-center text-muted py-4">No <?= $tab==='expiring'?'expiring':'expired' ?> batches.</td></tr>
            <?php else: foreach ($batches as $b): 
                $daysKey = $tab==='expiring' ? 'days_left' : 'days_expired';
                $cls = ($b[$daysKey] ?? 0) < 30 ? 'danger' : 'warning';
            ?>
            <tr>
                <td class="fw-semibold"><?= sanitize($b['name']) ?></td>
                <td class="small text-muted"><?= sanitize($b['generic_name']??'') ?></td>
                <td><code><?= sanitize($b['batch_number']) ?></code></td>
                <td><?= $b['quantity'] ?></td>
                <td><?= formatCurrency($b['cost_price']) ?></td>
                <td><?= formatCurrency($b['quantity']*$b['cost_price']) ?></td>
                <td><?= formatDate($b['expiry_date']) ?></td>
                <td><span class="badge bg-<?= $cls ?>"><?= abs($b[$daysKey]??0) ?></span></td>
                <td><?= sanitize($b['supplier_name']??'—') ?></td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
            <tfoot><tr class="table-light fw-bold"><td colspan="5" class="text-end">Total Cost Value:</td><td><?= formatCurrency($totalValue) ?></td><td colspan="3"></td></tr></tfoot>
        </table>
    </div></div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
