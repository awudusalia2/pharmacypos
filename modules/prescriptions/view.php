<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$rx = $pdo->prepare("SELECT rx.*, c.name AS customer_name, u.full_name AS created_by_name FROM prescriptions rx LEFT JOIN customers c ON c.id=rx.customer_id LEFT JOIN users u ON u.id=rx.created_by WHERE rx.id=?");
$rx->execute([$id]); $rx = $rx->fetch();
if (!$rx) { setFlash('error','Prescription not found.'); header('Location: '.BASE_URL.'/modules/prescriptions/index.php'); exit; }

$items = $pdo->prepare("SELECT * FROM prescription_items WHERE prescription_id=?"); $items->execute([$id]); $items = $items->fetchAll();
$pageTitle = 'RX: '.$rx['prescription_number']; $currentModule = 'prescriptions';
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-medical me-2"></i><?= sanitize($rx['prescription_number']) ?></h4>
    <div class="d-flex gap-2">
        <?php if ($rx['status']==='pending'): ?>
        <a href="<?= BASE_URL ?>/modules/sales/pos.php?rx_id=<?= $id ?>" class="btn btn-success"><i class="fas fa-cash-register me-1"></i>Dispense at POS</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/prescriptions/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-3">Details</h6>
                <table class="table table-sm table-borderless small">
                    <tr><td class="text-muted">RX #</td><td><strong><?= sanitize($rx['prescription_number']) ?></strong></td></tr>
                    <tr><td class="text-muted">Patient</td><td><?= sanitize($rx['customer_name']??'Walk-in') ?></td></tr>
                    <tr><td class="text-muted">Doctor</td><td><?= sanitize($rx['doctor_name']) ?></td></tr>
                    <tr><td class="text-muted">License #</td><td><?= sanitize($rx['doctor_license']??'—') ?></td></tr>
                    <tr><td class="text-muted">Date</td><td><?= formatDate($rx['prescription_date']) ?></td></tr>
                    <tr><td class="text-muted">Status</td><td><span class="badge <?= ['pending'=>'bg-warning text-dark','dispensed'=>'bg-success','cancelled'=>'bg-danger'][$rx['status']]??'bg-secondary' ?>"><?= ucfirst($rx['status']) ?></span></td></tr>
                    <?php if ($rx['created_by_name']): ?><tr><td class="text-muted">Created by</td><td><?= sanitize($rx['created_by_name']) ?></td></tr><?php endif; ?>
                </table>
                <?php if ($rx['notes']): ?><hr><p class="small text-muted"><?= sanitize($rx['notes']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Prescribed Medicines</h6></div>
            <div class="card-body p-0"><div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead class="table-light"><tr><th>#</th><th>Medicine</th><th>Dosage</th><th>Qty</th><th>Instructions</th></tr></thead>
                    <tbody>
                    <?php foreach ($items as $i=>$item): ?>
                    <tr>
                        <td><?= $i+1 ?></td>
                        <td class="fw-semibold"><?= sanitize($item['medicine_name']) ?></td>
                        <td><?= sanitize($item['dosage']??'—') ?></td>
                        <td><?= $item['quantity_prescribed'] ?></td>
                        <td class="text-muted small"><?= sanitize($item['instructions']??'—') ?></td>
                    </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div></div>
        </div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
