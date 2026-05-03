<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$po = $pdo->prepare("SELECT po.*, s.name AS supplier_name, s.contact_person, s.phone AS supplier_phone, u.full_name AS created_by_name FROM purchase_orders po LEFT JOIN suppliers s ON s.id=po.supplier_id LEFT JOIN users u ON u.id=po.user_id WHERE po.id=?");
$po->execute([$id]); $po = $po->fetch();
if (!$po) { setFlash('error','PO not found.'); header('Location: '.BASE_URL.'/modules/purchases/index.php'); exit; }
$items = $pdo->prepare("SELECT poi.*, m.name AS medicine_db_name FROM purchase_order_items poi LEFT JOIN medicines m ON m.id=poi.medicine_id WHERE poi.po_id=?");
$items->execute([$id]); $items = $items->fetchAll();
$pageTitle = 'PO: '.$po['po_number']; $currentModule = 'purchases';
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-invoice me-2 text-primary"></i><?= sanitize($po['po_number']) ?></h4>
    <div class="d-flex gap-2">
        <?php if ($po['status'] === 'pending'): ?>
        <a href="<?= BASE_URL ?>/modules/purchases/receive.php?id=<?= $id ?>" class="btn btn-success"><i class="fas fa-box me-1"></i>Receive Stock</a>
        <?php endif; ?>
        <a href="<?= BASE_URL ?>/modules/purchases/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>
<div class="row g-3">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm">
            <div class="card-body">
                <h6 class="fw-bold mb-3">PO Details</h6>
                <table class="table table-sm table-borderless mb-0 small">
                    <tr><td class="text-muted">PO Number:</td><td><strong><?= sanitize($po['po_number']) ?></strong></td></tr>
                    <tr><td class="text-muted">Supplier:</td><td><?= sanitize($po['supplier_name']??'—') ?></td></tr>
                    <tr><td class="text-muted">Contact:</td><td><?= sanitize($po['contact_person']??'—') ?></td></tr>
                    <tr><td class="text-muted">Order Date:</td><td><?= formatDate($po['order_date']) ?></td></tr>
                    <tr><td class="text-muted">Expected:</td><td><?= $po['expected_date'] ? formatDate($po['expected_date']) : '—' ?></td></tr>
                    <tr><td class="text-muted">Received:</td><td><?= $po['received_date'] ? formatDate($po['received_date']) : '—' ?></td></tr>
                    <tr><td class="text-muted">Total:</td><td><strong class="text-success"><?= formatCurrency($po['total']) ?></strong></td></tr>
                    <tr><td class="text-muted">Status:</td><td>
                        <span class="badge <?= ['pending'=>'bg-warning text-dark','partial'=>'bg-info text-dark','received'=>'bg-success','cancelled'=>'bg-danger'][$po['status']] ?? 'bg-secondary' ?>">
                            <?= ucfirst($po['status']) ?>
                        </span>
                    </td></tr>
                </table>
                <?php if ($po['notes']): ?><hr><p class="small text-muted"><?= sanitize($po['notes']) ?></p><?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Ordered Items</h6></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead class="table-light"><tr><th>Medicine</th><th>Batch #</th><th>Ordered</th><th>Received</th><th>Cost</th><th>Sell</th><th>Expiry</th><th>Total</th></tr></thead>
                        <tbody>
                        <?php foreach ($items as $item): ?>
                        <tr>
                            <td><?= sanitize($item['medicine_name']) ?></td>
                            <td><code><?= sanitize($item['batch_number']??'—') ?></code></td>
                            <td><?= $item['quantity_ordered'] ?></td>
                            <td><?= $item['quantity_received'] ?></td>
                            <td><?= formatCurrency($item['cost_price']) ?></td>
                            <td><?= formatCurrency($item['selling_price']) ?></td>
                            <td><?= $item['expiry_date'] ? formatDate($item['expiry_date']) : '—' ?></td>
                            <td class="fw-semibold"><?= formatCurrency($item['total']) ?></td>
                        </tr>
                        <?php endforeach; ?>
                        </tbody>
                        <tfoot><tr class="table-light fw-bold"><td colspan="7" class="text-end">Total:</td><td><?= formatCurrency($po['total']) ?></td></tr></tfoot>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
