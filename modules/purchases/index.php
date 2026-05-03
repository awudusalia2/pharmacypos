<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Purchase Orders';
$currentModule = 'purchases';
$pdo = getDB();

$status = $_GET['status'] ?? '';
$where = ['1=1']; $params = [];
if ($status) { $where[] = 'po.status=?'; $params[] = $status; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM purchase_orders po $whereSQL"); $countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page'] ?? 1));

$stmt = $pdo->prepare("
    SELECT po.*, s.name AS supplier_name, u.full_name AS created_by_name,
           (SELECT COUNT(*) FROM purchase_order_items WHERE po_id=po.id) AS item_count
    FROM purchase_orders po
    LEFT JOIN suppliers s ON s.id=po.supplier_id
    LEFT JOIN users u ON u.id=po.user_id
    $whereSQL
    ORDER BY po.created_at DESC
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params); $pos = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-invoice me-2 text-primary"></i>Purchase Orders</h4>
    <a href="<?= BASE_URL ?>/modules/purchases/add.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New Purchase Order</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-auto">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach(['pending'=>'Pending','partial'=>'Partial','received'=>'Received','cancelled'=>'Cancelled'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary"><i class="fas fa-filter me-1"></i>Filter</button>
            <a href="?" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>PO #</th><th>Supplier</th><th>Items</th><th>Total</th><th>Order Date</th><th>Expected</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($pos)): ?><tr><td colspan="8" class="text-center text-muted py-4">No purchase orders.</td></tr>
                <?php else: foreach ($pos as $po): ?>
                <tr>
                    <td><code class="text-primary"><?= sanitize($po['po_number']) ?></code></td>
                    <td><?= sanitize($po['supplier_name']??'—') ?></td>
                    <td><span class="badge bg-secondary"><?= $po['item_count'] ?> items</span></td>
                    <td class="fw-bold"><?= formatCurrency($po['total']) ?></td>
                    <td><?= formatDate($po['order_date']) ?></td>
                    <td><?= $po['expected_date'] ? formatDate($po['expected_date']) : '—' ?></td>
                    <td>
                        <span class="badge <?= ['pending'=>'bg-warning text-dark','partial'=>'bg-info text-dark','received'=>'bg-success','cancelled'=>'bg-danger'][$po['status']] ?? 'bg-secondary' ?>">
                            <?= ucfirst($po['status']) ?>
                        </span>
                    </td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= BASE_URL ?>/modules/purchases/view.php?id=<?= $po['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-eye"></i></a>
                            <?php if ($po['status'] === 'pending'): ?>
                            <a href="<?= BASE_URL ?>/modules/purchases/receive.php?id=<?= $po['id'] ?>" class="btn btn-sm btn-outline-success py-0" title="Receive"><i class="fas fa-box"></i></a>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between">
        <small class="text-muted">Showing <?= count($pos) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL.'/modules/purchases/index.php?status='.$status) ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
