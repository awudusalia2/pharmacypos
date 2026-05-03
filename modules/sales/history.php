<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Sales History';
$currentModule = 'sales';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$dateFrom = $_GET['date_from'] ?? date('Y-m-01');
$dateTo   = $_GET['date_to']   ?? date('Y-m-d');
$payMethod = $_GET['payment'] ?? '';

$where = ["(s.status IS NULL OR s.status != 'voided')"];
$params = [];

if ($search) {
    $where[] = "(s.invoice_number LIKE ? OR c.name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%";
}
if ($dateFrom) { $where[] = "DATE(s.sale_date) >= ?"; $params[] = $dateFrom; }
if ($dateTo)   { $where[] = "DATE(s.sale_date) <= ?"; $params[] = $dateTo; }
if ($payMethod) { $where[] = "s.payment_method = ?"; $params[] = $payMethod; }

$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM sales s LEFT JOIN customers c ON c.id=s.customer_id $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page'] ?? 1));

$stmt = $pdo->prepare("
    SELECT s.*, c.name AS customer_name, u.full_name AS cashier
    FROM sales s
    LEFT JOIN customers c ON c.id = s.customer_id
    LEFT JOIN users u ON u.id = s.user_id
    $whereSQL
    ORDER BY s.sale_date DESC
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params);
$sales = $stmt->fetchAll();

// Totals
$totalStmt = $pdo->prepare("SELECT SUM(s.total) FROM sales s LEFT JOIN customers c ON c.id=s.customer_id $whereSQL AND s.status='completed'");
$totalStmt->execute($params);
$grandTotal = (float)$totalStmt->fetchColumn();

include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h4><i class="fas fa-receipt me-2 text-primary"></i>Sales History</h4>
    <a href="<?= BASE_URL ?>/modules/sales/pos.php" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>New Sale
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-3">
                <input type="text" name="search" class="form-control" placeholder="Invoice # or customer..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_from" class="form-control" value="<?= sanitize($dateFrom) ?>">
            </div>
            <div class="col-md-2">
                <input type="date" name="date_to" class="form-control" value="<?= sanitize($dateTo) ?>">
            </div>
            <div class="col-md-2">
                <select name="payment" class="form-select">
                    <option value="">All Payments</option>
                    <?php foreach(['cash'=>'Cash','card'=>'Card','gcash'=>'GCash','maya'=>'Maya','insurance'=>'Insurance','other'=>'Other'] as $v=>$l): ?>
                    <option value="<?= $v ?>" <?= $payMethod===$v?'selected':'' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Filter</button>
                <a href="<?= BASE_URL ?>/modules/sales/history.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center py-3">
            <div class="text-muted small">Results</div>
            <div class="fw-bold fs-5"><?= $total ?> transactions</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm text-center py-3">
            <div class="text-muted small">Total Revenue</div>
            <div class="fw-bold fs-5 text-success"><?= formatCurrency($grandTotal) ?></div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Invoice #</th>
                        <th>Customer</th>
                        <th>Cashier</th>
                        <th>Payment</th>
                        <th>Subtotal</th>
                        <th>Discount</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th>Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($sales)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No sales found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($sales as $s): ?>
                    <tr>
                        <td><code class="text-primary"><?= sanitize($s['invoice_number']) ?></code></td>
                        <td><?= $s['customer_name'] ? sanitize($s['customer_name']) : '<span class="text-muted">Walk-in</span>' ?></td>
                        <td class="text-muted small"><?= sanitize($s['cashier']) ?></td>
                        <td><span class="badge bg-light text-dark border"><?= ucfirst(sanitize($s['payment_method'])) ?></span></td>
                        <td><?= formatCurrency($s['subtotal']) ?></td>
                        <td class="text-danger"><?= $s['discount_amount'] > 0 ? '−' . formatCurrency($s['discount_amount']) : '—' ?></td>
                        <td class="fw-bold"><?= formatCurrency($s['total']) ?></td>
                        <td>
                            <span class="badge <?= $s['status']==='completed'?'bg-success':($s['status']==='refunded'?'bg-warning text-dark':'bg-danger') ?>">
                                <?= ucfirst(sanitize($s['status'])) ?>
                            </span>
                        </td>
                        <td class="text-muted small"><?= formatDateTime($s['sale_date']) ?></td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= BASE_URL ?>/modules/sales/invoice.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary py-0" target="_blank" title="View Invoice"><i class="fas fa-print"></i></a>
                                <?php if ($s['status'] === 'completed' && hasRole(['admin'])): ?>
                                <a href="<?= BASE_URL ?>/modules/sales/void.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-danger py-0 btn-void" title="Void"><i class="fas fa-ban"></i></a>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted">Showing <?= count($sales) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL . '/modules/sales/history.php?search=' . urlencode($search) . '&date_from=' . $dateFrom . '&date_to=' . $dateTo . '&payment=' . $payMethod) ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
