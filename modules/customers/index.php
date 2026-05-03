<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Customers';
$currentModule = 'customers';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$where = ["c.status != 'deleted'"];
$params = [];
if ($search) {
    $where[] = "(c.name LIKE ? OR c.phone LIKE ? OR c.email LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
$whereSQL = 'WHERE ' . implode(' AND ', $where);

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM customers c $whereSQL")->execute($params) ? (function() use ($pdo, $whereSQL, $params) {
    $s = $pdo->prepare("SELECT COUNT(*) FROM customers c $whereSQL"); $s->execute($params); return (int)$s->fetchColumn();
})() : 0;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers c $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page'] ?? 1));

$stmt = $pdo->prepare("
    SELECT c.*, ip.name AS insurance_name, 
           (SELECT COUNT(*) FROM sales WHERE customer_id=c.id AND status='completed') AS sale_count
    FROM customers c
    LEFT JOIN insurance_providers ip ON ip.id = c.insurance_provider_id
    $whereSQL
    ORDER BY c.name ASC
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params);
$customers = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h4><i class="fas fa-users me-2 text-primary"></i>Customers</h4>
    <a href="<?= BASE_URL ?>/modules/customers/add.php" class="btn btn-primary">
        <i class="fas fa-user-plus me-1"></i>Add Customer
    </a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by name, phone, or email..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-auto d-flex gap-2">
                <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
                <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-outline-secondary">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Phone</th>
                        <th>Insurance</th>
                        <th>Discount</th>
                        <th>Loyalty Pts</th>
                        <th>Total Purchases</th>
                        <th>Transactions</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No customers found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($customers as $i => $c): ?>
                    <tr>
                        <td class="text-muted small"><?= $pag['offset'] + $i + 1 ?></td>
                        <td>
                            <div class="fw-semibold"><?= sanitize($c['name']) ?></div>
                            <?php if ($c['email']): ?><small class="text-muted"><?= sanitize($c['email']) ?></small><?php endif; ?>
                        </td>
                        <td><?= sanitize($c['phone'] ?? '—') ?></td>
                        <td>
                            <?php if ($c['insurance_name']): ?>
                            <span class="badge bg-info text-dark"><?= sanitize($c['insurance_name']) ?></span>
                            <?php else: ?><span class="text-muted">—</span><?php endif; ?>
                        </td>
                        <td><?= $c['discount_percentage'] > 0 ? $c['discount_percentage'] . '%' : '—' ?></td>
                        <td><span class="badge bg-warning text-dark"><?= number_format($c['loyalty_points']) ?></span></td>
                        <td class="fw-semibold text-success"><?= formatCurrency($c['total_purchases']) ?></td>
                        <td class="text-center"><?= $c['sale_count'] ?></td>
                        <td>
                            <span class="badge <?= $c['status']==='active'?'bg-success':'bg-secondary' ?>">
                                <?= ucfirst(sanitize($c['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= BASE_URL ?>/modules/customers/view.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-info py-0"><i class="fas fa-eye"></i></a>
                                <a href="<?= BASE_URL ?>/modules/customers/edit.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-edit"></i></a>
                                <a href="<?= BASE_URL ?>/modules/customers/delete.php?id=<?= $c['id'] ?>" class="btn btn-sm btn-outline-danger py-0 btn-delete"><i class="fas fa-trash"></i></a>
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
        <small class="text-muted">Showing <?= count($customers) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL . '/modules/customers/index.php?search=' . urlencode($search)) ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
