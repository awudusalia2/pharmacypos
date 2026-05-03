<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Suppliers';
$currentModule = 'suppliers';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$where = ["1=1"]; $params = [];
if ($search) { $where[] = "(s.name LIKE ? OR s.contact_person LIKE ? OR s.phone LIKE ?)"; $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%"; }
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM suppliers s $whereSQL"); $countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page'] ?? 1));

$stmt = $pdo->prepare("SELECT s.*, (SELECT COUNT(*) FROM purchase_orders WHERE supplier_id=s.id) AS po_count FROM suppliers s $whereSQL ORDER BY s.name ASC LIMIT {$pag['per_page']} OFFSET {$pag['offset']}");
$stmt->execute($params); $suppliers = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-truck me-2 text-primary"></i>Suppliers</h4>
    <a href="<?= BASE_URL ?>/modules/suppliers/add.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>Add Supplier</a>
</div>
<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5"><input type="text" name="search" class="form-control" placeholder="Search supplier..." value="<?= sanitize($search) ?>"></div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
            <a href="?" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light"><tr><th>#</th><th>Company</th><th>Contact Person</th><th>Phone</th><th>Email</th><th>POs</th><th>Status</th><th>Actions</th></tr></thead>
                <tbody>
                <?php if (empty($suppliers)): ?><tr><td colspan="8" class="text-center text-muted py-4">No suppliers found.</td></tr>
                <?php else: foreach ($suppliers as $i => $s): ?>
                <tr>
                    <td class="text-muted small"><?= $pag['offset']+$i+1 ?></td>
                    <td><div class="fw-semibold"><?= sanitize($s['name']) ?></div><?php if($s['tax_number']): ?><small class="text-muted">TIN: <?= sanitize($s['tax_number']) ?></small><?php endif; ?></td>
                    <td><?= sanitize($s['contact_person']??'—') ?></td>
                    <td><?= sanitize($s['phone']??'—') ?></td>
                    <td><?= sanitize($s['email']??'—') ?></td>
                    <td><span class="badge bg-primary"><?= $s['po_count'] ?></span></td>
                    <td><span class="badge <?= $s['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst($s['status']) ?></span></td>
                    <td>
                        <div class="d-flex gap-1">
                            <a href="<?= BASE_URL ?>/modules/suppliers/edit.php?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-edit"></i></a>
                            <a href="<?= BASE_URL ?>/modules/purchases/add.php?supplier_id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-success py-0" title="New PO"><i class="fas fa-file-invoice"></i></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; endif; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <small class="text-muted">Showing <?= count($suppliers) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL . '/modules/suppliers/index.php?search=' . urlencode($search)) ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
