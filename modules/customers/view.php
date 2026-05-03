<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$c = $pdo->prepare("SELECT c.*, ip.name AS insurance_name, ip.coverage_percentage FROM customers c LEFT JOIN insurance_providers ip ON ip.id=c.insurance_provider_id WHERE c.id=?");
$c->execute([$id]); $c = $c->fetch();
if (!$c) { setFlash('error','Not found.'); header('Location: '.BASE_URL.'/modules/customers/index.php'); exit; }
$pageTitle = 'Customer: ' . $c['name'];
$currentModule = 'customers';

$sales = $pdo->prepare("SELECT * FROM sales WHERE customer_id=? AND status='completed' ORDER BY sale_date DESC LIMIT 20");
$sales->execute([$id]); $sales = $sales->fetchAll();

$prescriptions = $pdo->prepare("SELECT * FROM prescriptions WHERE customer_id=? ORDER BY created_at DESC LIMIT 10");
$prescriptions->execute([$id]); $prescriptions = $prescriptions->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-user me-2 text-primary"></i><?= sanitize($c['name']) ?></h4>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $id ?>" class="btn btn-outline-primary"><i class="fas fa-edit me-1"></i>Edit</a>
        <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Customer Info</h6>
                <table class="table table-sm table-borderless mb-0 small">
                    <tr><td class="text-muted">Phone:</td><td><?= sanitize($c['phone']??'—') ?></td></tr>
                    <tr><td class="text-muted">Email:</td><td><?= sanitize($c['email']??'—') ?></td></tr>
                    <tr><td class="text-muted">DOB:</td><td><?= $c['date_of_birth'] ? formatDate($c['date_of_birth']) : '—' ?></td></tr>
                    <tr><td class="text-muted">Gender:</td><td><?= ucfirst($c['gender']??'—') ?></td></tr>
                    <tr><td class="text-muted">Address:</td><td><?= sanitize($c['address']??'—') ?></td></tr>
                    <tr><td class="text-muted">Insurance:</td><td><?= $c['insurance_name'] ? sanitize($c['insurance_name']) . ' (' . $c['coverage_percentage'] . '%)' : '—' ?></td></tr>
                    <tr><td class="text-muted">Ins. #:</td><td><?= sanitize($c['insurance_number']??'—') ?></td></tr>
                    <tr><td class="text-muted">Discount:</td><td><?= $c['discount_percentage'] > 0 ? $c['discount_percentage'].'%' : '—' ?></td></tr>
                </table>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-body text-center">
                <div class="row g-2">
                    <div class="col-6">
                        <div class="bg-primary bg-opacity-10 rounded p-2">
                            <div class="fw-bold fs-5 text-primary"><?= number_format($c['loyalty_points']) ?></div>
                            <div class="text-muted small">Loyalty Points</div>
                        </div>
                    </div>
                    <div class="col-6">
                        <div class="bg-success bg-opacity-10 rounded p-2">
                            <div class="fw-bold text-success"><?= formatCurrency($c['total_purchases']) ?></div>
                            <div class="text-muted small">Total Purchases</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Purchase History</h6></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Invoice</th><th>Total</th><th>Payment</th><th>Date</th><th></th></tr></thead>
                        <tbody>
                        <?php if (empty($sales)): ?><tr><td colspan="5" class="text-center text-muted py-3">No purchases yet.</td></tr>
                        <?php else: foreach ($sales as $s): ?>
                        <tr>
                            <td><code class="text-primary small"><?= sanitize($s['invoice_number']) ?></code></td>
                            <td class="fw-bold"><?= formatCurrency($s['total']) ?></td>
                            <td><?= ucfirst($s['payment_method']) ?></td>
                            <td class="text-muted small"><?= formatDateTime($s['sale_date']) ?></td>
                            <td><a href="<?= BASE_URL ?>/modules/sales/invoice.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank"><i class="fas fa-print"></i></a></td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between">
                <h6 class="mb-0 fw-bold">Prescriptions</h6>
                <a href="<?= BASE_URL ?>/modules/prescriptions/add.php?customer_id=<?= $id ?>" class="btn btn-sm btn-outline-primary">+ Add Rx</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Rx #</th><th>Doctor</th><th>Date</th><th>Status</th></tr></thead>
                        <tbody>
                        <?php if (empty($prescriptions)): ?><tr><td colspan="4" class="text-center text-muted py-3">No prescriptions.</td></tr>
                        <?php else: foreach ($prescriptions as $rx): ?>
                        <tr>
                            <td><code><?= sanitize($rx['prescription_number']) ?></code></td>
                            <td><?= sanitize($rx['doctor_name']??'—') ?></td>
                            <td><?= formatDate($rx['prescription_date']) ?></td>
                            <td><span class="badge <?= $rx['status']==='dispensed'?'bg-success':($rx['status']==='pending'?'bg-warning text-dark':'bg-secondary') ?>"><?= ucfirst($rx['status']) ?></span></td>
                        </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
