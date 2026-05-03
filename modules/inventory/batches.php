<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
requireRole(['admin','pharmacist']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$medicine = $pdo->prepare("SELECT * FROM medicines WHERE id=?");
$medicine->execute([$id]);
$medicine = $medicine->fetch();
if (!$medicine) { setFlash('error','Medicine not found.'); header('Location: '.BASE_URL.'/modules/inventory/index.php'); exit; }

$pageTitle = 'Batches: ' . $medicine['name'];
$currentModule = 'inventory';
$errors = [];

// Handle add batch
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_batch') {
    $batchNo = trim($_POST['batch_number'] ?? '');
    $qty = (int)$_POST['quantity'];
    $costPrice = (float)$_POST['cost_price'];
    $sellPrice = (float)$_POST['selling_price'];
    $mfgDate = $_POST['manufacture_date'] ?: null;
    $expDate = $_POST['expiry_date'] ?? '';
    $supplierId = (int)$_POST['supplier_id'] ?: null;

    if (empty($batchNo)) $errors[] = 'Batch number is required.';
    if ($qty <= 0) $errors[] = 'Quantity must be greater than 0.';
    if (empty($expDate)) $errors[] = 'Expiry date is required.';

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO medicine_batches (medicine_id, batch_number, quantity, cost_price, selling_price, manufacture_date, expiry_date, supplier_id) VALUES (?,?,?,?,?,?,?,?)")
            ->execute([$id, $batchNo, $qty, $costPrice, $sellPrice, $mfgDate, $expDate, $supplierId]);
        logActivity('Add Batch','inventory',$id,"Added batch $batchNo for {$medicine['name']}");
        setFlash('success','Batch added successfully.');
        header('Location: '.BASE_URL.'/modules/inventory/batches.php?id='.$id);
        exit;
    }
}

// Handle delete batch
if (isset($_GET['del_batch'])) {
    $bid = (int)$_GET['del_batch'];
    $pdo->prepare("DELETE FROM medicine_batches WHERE id=? AND medicine_id=?")->execute([$bid, $id]);
    setFlash('success','Batch deleted.');
    header('Location: '.BASE_URL.'/modules/inventory/batches.php?id='.$id);
    exit;
}

$batches = $pdo->prepare("SELECT mb.*, s.name AS supplier_name FROM medicine_batches mb LEFT JOIN suppliers s ON s.id=mb.supplier_id WHERE mb.medicine_id=? ORDER BY mb.expiry_date ASC");
$batches->execute([$id]);
$batches = $batches->fetchAll();
$totalStock = array_sum(array_column($batches, 'quantity'));
$suppliers = $pdo->query("SELECT * FROM suppliers WHERE status='active' ORDER BY name")->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-layer-group me-2 text-primary"></i>Stock Batches: <?= sanitize($medicine['name']) ?></h4>
    <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>

<?php if (isset($_GET['new'])): ?>
<div class="alert alert-success"><i class="fas fa-check-circle me-1"></i>Medicine added! Now add initial stock batch below.</div>
<?php endif; ?>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<div class="row g-3">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-bold"><i class="fas fa-plus me-2"></i>Add New Batch</h6></div>
            <div class="card-body">
                <form method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="action" value="add_batch">
                    <div class="mb-3">
                        <label class="form-label required-mark">Batch Number</label>
                        <input type="text" name="batch_number" class="form-control" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label required-mark">Quantity</label>
                            <input type="number" name="quantity" class="form-control" min="1" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Supplier</label>
                            <select name="supplier_id" class="form-select">
                                <option value="">— None —</option>
                                <?php foreach ($suppliers as $s): ?><option value="<?= $s['id'] ?>"><?= sanitize($s['name']) ?></option><?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label required-mark">Cost Price</label>
                            <div class="input-group"><span class="input-group-text">GHS</span><input type="number" name="cost_price" class="form-control" step="0.01" min="0" required></div>
                        </div>
                        <div class="col-6">
                            <label class="form-label required-mark">Selling Price</label>
                            <div class="input-group"><span class="input-group-text">GHS</span><input type="number" name="selling_price" class="form-control" step="0.01" min="0" required></div>
                        </div>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Manufacture Date</label>
                            <input type="date" name="manufacture_date" class="form-control">
                        </div>
                        <div class="col-6">
                            <label class="form-label required-mark">Expiry Date</label>
                            <input type="date" name="expiry_date" class="form-control" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-plus me-2"></i>Add Batch</button>
                </form>
            </div>
        </div>
    </div>
    <div class="col-md-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold">Current Batches</h6>
                <span class="badge bg-primary">Total Stock: <?= $totalStock ?></span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0 table-sm">
                        <thead class="table-light">
                            <tr><th>Batch #</th><th>Qty</th><th>Cost</th><th>Sell</th><th>Expiry</th><th>Status</th><th></th></tr>
                        </thead>
                        <tbody>
                            <?php if (empty($batches)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No batches yet.</td></tr>
                            <?php else: ?>
                            <?php foreach ($batches as $b): ?>
                            <?php
                            $today = new DateTime();
                            $exp = new DateTime($b['expiry_date']);
                            $diff = $today->diff($exp)->days;
                            $isExpired = $exp < $today;
                            $statusClass = $isExpired ? 'danger' : ($diff <= 30 ? 'warning' : ($diff <= 90 ? 'info' : 'success'));
                            $statusText = $isExpired ? 'Expired' : ($diff <= 30 ? 'Critical' : ($diff <= 90 ? 'Warning' : 'Good'));
                            ?>
                            <tr>
                                <td><code><?= sanitize($b['batch_number']) ?></code></td>
                                <td><?= $b['quantity'] ?></td>
                                <td><?= formatCurrency($b['cost_price']) ?></td>
                                <td><?= formatCurrency($b['selling_price']) ?></td>
                                <td class="<?= $isExpired ? 'expiry-critical' : ($diff<=90?'expiry-warning':'expiry-ok') ?>"><?= formatDate($b['expiry_date']) ?></td>
                                <td><span class="badge bg-<?= $statusClass ?>"><?= $statusText ?></span></td>
                                <td><a href="?id=<?= $id ?>&del_batch=<?= $b['id'] ?>" class="btn btn-sm btn-outline-danger py-0 btn-delete"><i class="fas fa-trash"></i></a></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
