<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
requireRole(['admin','pharmacist']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$medicine = $pdo->prepare("SELECT * FROM medicines WHERE id = ?");
$medicine->execute([$id]);
$medicine = $medicine->fetch();
if (!$medicine) { setFlash('error', 'Medicine not found.'); header('Location: ' . BASE_URL . '/modules/inventory/index.php'); exit; }

$pageTitle = 'Edit: ' . $medicine['name'];
$currentModule = 'inventory';
$errors = [];
$data = $medicine;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    $data['requires_prescription'] = isset($_POST['requires_prescription']) ? 1 : 0;
    if (empty($data['name'])) $errors[] = 'Medicine name is required.';
    if (!empty($data['barcode'])) {
        $check = $pdo->prepare("SELECT id FROM medicines WHERE barcode = ? AND id != ?");
        $check->execute([$data['barcode'], $id]);
        if ($check->fetchColumn()) $errors[] = 'Barcode already in use by another medicine.';
    }
    if (empty($errors)) {
        $pdo->prepare("UPDATE medicines SET barcode=?,name=?,generic_name=?,brand_name=?,category_id=?,unit_id=?,manufacturer=?,description=?,requires_prescription=?,reorder_level=?,max_discount_percentage=?,status=? WHERE id=?")
            ->execute([$data['barcode']?:null, $data['name'],$data['generic_name'],$data['brand_name'],
                       $data['category_id']?:null,$data['unit_id']?:null,$data['manufacturer'],$data['description'],
                       $data['requires_prescription'],(int)$data['reorder_level'],(float)$data['max_discount_percentage'],$data['status'],$id]);
        logActivity('Edit Medicine','inventory',$id,'Updated: '.$data['name']);
        setFlash('success','Medicine updated successfully.');
        header('Location: ' . BASE_URL . '/modules/inventory/index.php');
        exit;
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$units = $pdo->query("SELECT * FROM units ORDER BY name")->fetchAll();
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-edit me-2 text-primary"></i>Edit Medicine</h4>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/inventory/batches.php?id=<?= $id ?>" class="btn btn-outline-info"><i class="fas fa-layer-group me-1"></i>Manage Batches</a>
        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
    </div>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>
<form method="POST" class="needs-validation" novalidate>
    <div class="row g-3">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Medicine Information</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required-mark">Brand/Product Name</label>
                            <input type="text" name="name" class="form-control" value="<?= sanitize($data['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Generic Name</label>
                            <input type="text" name="generic_name" class="form-control" value="<?= sanitize($data['generic_name'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Barcode</label>
                            <input type="text" name="barcode" class="form-control" value="<?= sanitize($data['barcode'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" name="manufacturer" class="form-control" value="<?= sanitize($data['manufacturer'] ?? '') ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Category</label>
                            <select name="category_id" class="form-select">
                                <option value="">— Select Category —</option>
                                <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= $data['category_id'] == $cat['id'] ? 'selected' : '' ?>><?= sanitize($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Unit</label>
                            <select name="unit_id" class="form-select">
                                <option value="">— Select Unit —</option>
                                <?php foreach ($units as $unit): ?>
                                <option value="<?= $unit['id'] ?>" <?= $data['unit_id'] == $unit['id'] ? 'selected' : '' ?>><?= sanitize($unit['name']) ?> (<?= sanitize($unit['abbreviation']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control" rows="3"><?= sanitize($data['description'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Settings</h6></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Reorder Level</label>
                        <input type="number" name="reorder_level" class="form-control" value="<?= (int)$data['reorder_level'] ?>" min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Max Discount (%)</label>
                        <input type="number" name="max_discount_percentage" class="form-control" value="<?= (float)$data['max_discount_percentage'] ?>" min="0" max="100" step="0.01">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active" <?= $data['status'] === 'active' ? 'selected' : '' ?>>Active</option>
                            <option value="inactive" <?= $data['status'] === 'inactive' ? 'selected' : '' ?>>Inactive</option>
                        </select>
                    </div>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="requires_prescription" id="rxCheck" <?= $data['requires_prescription'] ? 'checked' : '' ?>>
                        <label class="form-check-label" for="rxCheck">Requires Prescription (Rx)</label>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="fas fa-save me-2"></i>Update Medicine</button>
        </div>
    </div>
</form>
<?php include BASE_PATH . '/includes/footer.php'; ?>
