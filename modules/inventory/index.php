<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Medicines';
$currentModule = 'inventory';
$pdo = getDB();

// Filters
$search = trim($_GET['search'] ?? '');
$categoryFilter = (int)($_GET['category'] ?? 0);
$filter = $_GET['filter'] ?? '';

$where = ["m.status != 'deleted'"];
$params = [];
if ($search) {
    $where[] = "(m.name LIKE ? OR m.generic_name LIKE ? OR m.barcode LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($categoryFilter) {
    $where[] = "m.category_id = ?";
    $params[] = $categoryFilter;
}

$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$countStmt = $pdo->prepare("SELECT COUNT(*) FROM medicines m $whereSQL");
$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page'] ?? 1));

// Fetch
$stmt = $pdo->prepare("
    SELECT m.*, cat.name AS category_name, u.abbreviation AS unit_abbr,
           COALESCE((SELECT SUM(mb.quantity) FROM medicine_batches mb WHERE mb.medicine_id = m.id AND mb.expiry_date >= CURDATE()), 0) AS stock,
           (SELECT MIN(mb2.expiry_date) FROM medicine_batches mb2 WHERE mb2.medicine_id = m.id AND mb2.quantity > 0 AND mb2.expiry_date >= CURDATE()) AS nearest_expiry
    FROM medicines m
    LEFT JOIN categories cat ON cat.id = m.category_id
    LEFT JOIN units u ON u.id = m.unit_id
    $whereSQL
    ORDER BY m.name ASC
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params);
$medicines = $stmt->fetchAll();

// Apply low_stock filter after (to simplify)
if ($filter === 'low_stock') {
    $medicines = array_filter($medicines, fn($m) => $m['stock'] <= $m['reorder_level']);
    $medicines = array_values($medicines);
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h4><i class="fas fa-pills me-2 text-primary"></i>Medicine Inventory</h4>
    <a href="<?= BASE_URL ?>/modules/inventory/add.php" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i>Add Medicine
    </a>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-md-5">
                <input type="text" name="search" class="form-control" placeholder="Search by name, generic name, or barcode..." value="<?= sanitize($search) ?>">
            </div>
            <div class="col-md-3">
                <select name="category" class="form-select">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat['id'] ?>" <?= $categoryFilter == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <select name="filter" class="form-select">
                    <option value="">All Status</option>
                    <option value="low_stock" <?= $filter === 'low_stock' ? 'selected' : '' ?>>Low Stock</option>
                </select>
            </div>
            <div class="col-auto d-flex gap-2">
                <button class="btn btn-primary" type="submit"><i class="fas fa-search me-1"></i>Search</button>
                <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary">Reset</a>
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
                        <th>Barcode</th>
                        <th>Medicine</th>
                        <th>Category</th>
                        <th>Unit Price</th>
                        <th>Stock</th>
                        <th>Nearest Expiry</th>
                        <th>Rx</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($medicines)): ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">No medicines found.</td></tr>
                    <?php else: ?>
                    <?php foreach ($medicines as $i => $med): ?>
                    <?php
                    $stockClass = $med['stock'] == 0 ? 'danger' : ($med['stock'] <= $med['reorder_level'] ? 'warning' : 'success');
                    $expiryClass = '';
                    if ($med['nearest_expiry']) {
                        $daysLeft = (int)((strtotime($med['nearest_expiry']) - time()) / 86400);
                        $expiryClass = $daysLeft <= 30 ? 'expiry-critical' : ($daysLeft <= 90 ? 'expiry-warning' : 'expiry-ok');
                    }
                    ?>
                    <tr>
                        <td class="text-muted small"><?= $pag['offset'] + $i + 1 ?></td>
                        <td><code><?= sanitize($med['barcode'] ?? '—') ?></code></td>
                        <td>
                            <div class="fw-semibold"><?= sanitize($med['name']) ?></div>
                            <?php if ($med['generic_name']): ?>
                            <small class="text-muted"><?= sanitize($med['generic_name']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><span class="badge bg-light text-dark border"><?= sanitize($med['category_name'] ?? '—') ?></span></td>
                        <td>
                            <?php
                            $priceStmt = $pdo->prepare("SELECT selling_price FROM medicine_batches WHERE medicine_id=? AND quantity>0 AND expiry_date>=CURDATE() ORDER BY expiry_date ASC LIMIT 1");
                            $priceStmt->execute([$med['id']]);
                            $price = $priceStmt->fetchColumn();
                            echo $price ? formatCurrency($price) : '<span class="text-muted">—</span>';
                            ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $stockClass ?>-subtle text-<?= $stockClass ?> border border-<?= $stockClass ?>">
                                <?= $med['stock'] ?> <?= sanitize($med['unit_abbr'] ?? '') ?>
                            </span>
                        </td>
                        <td class="<?= $expiryClass ?>">
                            <?= $med['nearest_expiry'] ? formatDate($med['nearest_expiry']) : '<span class="text-muted">—</span>' ?>
                        </td>
                        <td><?= $med['requires_prescription'] ? '<span class="badge bg-warning text-dark">Rx</span>' : '' ?></td>
                        <td>
                            <span class="badge <?= $med['status'] === 'active' ? 'bg-success' : 'bg-secondary' ?>">
                                <?= ucfirst(sanitize($med['status'])) ?>
                            </span>
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <a href="<?= BASE_URL ?>/modules/inventory/batches.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-info py-0" title="Batches"><i class="fas fa-layer-group"></i></a>
                                <a href="<?= BASE_URL ?>/modules/inventory/edit.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-primary py-0" title="Edit"><i class="fas fa-edit"></i></a>
                                <a href="<?= BASE_URL ?>/modules/inventory/delete.php?id=<?= $med['id'] ?>" class="btn btn-sm btn-outline-danger py-0 btn-delete" title="Delete"><i class="fas fa-trash"></i></a>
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
        <small class="text-muted">Showing <?= count($medicines) ?> of <?= $total ?> records</small>
        <?= renderPagination($pag, BASE_URL . '/modules/inventory/index.php?search=' . urlencode($search) . '&category=' . $categoryFilter) ?>
    </div>
</div>

<?php include BASE_PATH . '/includes/footer.php'; ?>
