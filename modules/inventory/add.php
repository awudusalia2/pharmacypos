<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
requireRole(['admin','pharmacist']);
$pageTitle = 'Add Medicine';
$currentModule = 'inventory';
$pdo = getDB();

$errors = [];
$importResult = null;
$data = ['name'=>'','generic_name'=>'','brand_name'=>'','barcode'=>'','category_id'=>'','unit_id'=>'',
         'manufacturer'=>'','description'=>'','requires_prescription'=>0,'reorder_level'=>10,'status'=>'active','max_discount_percentage'=>0];

if (isset($_GET['download']) && $_GET['download'] === 'medicine_template') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="medicine_import_template.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['barcode','name','generic_name','brand_name','category_id','unit_id','manufacturer','description','requires_prescription','reorder_level','max_discount_percentage','status']);
    fputcsv($out, ['899999900001','Paracetamol 500mg','Paracetamol','Biogesic','1','1','Unilab','Pain reliever','0','10','5','active']);
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['import_csv'])) {
        if (!isset($_FILES['csv_file']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Please choose a CSV file to import.';
        } elseif (($_FILES['csv_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'CSV upload failed. Please try again.';
        } else {
            $tmp = $_FILES['csv_file']['tmp_name'];
            $handle = fopen($tmp, 'r');
            if ($handle === false) {
                $errors[] = 'Unable to read CSV file.';
            } else {
                $header = fgetcsv($handle);
                if ($header === false) {
                    $errors[] = 'CSV file is empty.';
                } else {
                    $normalized = array_map(static fn($h) => strtolower(trim((string)$h)), $header);
                    $colIndex = array_flip($normalized);
                    if (!isset($colIndex['name'])) {
                        $errors[] = 'CSV is missing required column: name';
                    } else {
                        $importResult = ['inserted' => 0, 'skipped' => 0, 'row_errors' => []];
                        $dupStmt = $pdo->prepare("SELECT id FROM medicines WHERE barcode = ?");
                        $insStmt = $pdo->prepare("INSERT INTO medicines (barcode, name, generic_name, brand_name, category_id, unit_id, manufacturer, description, requires_prescription, reorder_level, max_discount_percentage, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");

                        $rowNo = 1;
                        while (($row = fgetcsv($handle)) !== false) {
                            $rowNo++;
                            if (count(array_filter($row, static fn($v) => trim((string)$v) !== '')) === 0) {
                                continue;
                            }

                            $get = static function($key) use ($colIndex, $row) {
                                if (!isset($colIndex[$key])) return '';
                                $idx = $colIndex[$key];
                                return isset($row[$idx]) ? trim((string)$row[$idx]) : '';
                            };

                            $name = $get('name');
                            if ($name === '') {
                                $importResult['skipped']++;
                                $importResult['row_errors'][] = "Row $rowNo: missing medicine name.";
                                continue;
                            }

                            $barcode = $get('barcode');
                            if ($barcode !== '') {
                                $dupStmt->execute([$barcode]);
                                if ($dupStmt->fetchColumn()) {
                                    $importResult['skipped']++;
                                    $importResult['row_errors'][] = "Row $rowNo: barcode already exists ($barcode).";
                                    continue;
                                }
                            }

                            $req = strtolower($get('requires_prescription'));
                            $requiresPrescription = in_array($req, ['1','true','yes','y'], true) ? 1 : 0;
                            $reorderLevel = $get('reorder_level') === '' ? 10 : (int)$get('reorder_level');
                            $maxDiscount = $get('max_discount_percentage') === '' ? 0 : (float)$get('max_discount_percentage');
                            $status = strtolower($get('status')) === 'inactive' ? 'inactive' : 'active';
                            $categoryId = $get('category_id') === '' ? null : (int)$get('category_id');
                            $unitId = $get('unit_id') === '' ? null : (int)$get('unit_id');

                            try {
                                $insStmt->execute([
                                    $barcode === '' ? null : $barcode,
                                    $name,
                                    $get('generic_name'),
                                    $get('brand_name'),
                                    $categoryId,
                                    $unitId,
                                    $get('manufacturer'),
                                    $get('description'),
                                    $requiresPrescription,
                                    $reorderLevel,
                                    $maxDiscount,
                                    $status
                                ]);
                                $importResult['inserted']++;
                            } catch (PDOException $e) {
                                $importResult['skipped']++;
                                $importResult['row_errors'][] = "Row $rowNo: " . $e->getMessage();
                            }
                        }

                        if ($importResult['inserted'] > 0) {
                            logActivity('Import Medicines CSV', 'inventory', 0, 'Inserted: ' . $importResult['inserted'] . ', Skipped: ' . $importResult['skipped']);
                        }
                    }
                }
                fclose($handle);
            }
        }
    } else {
        $data = array_map('trim', $_POST);
        $data['requires_prescription'] = isset($_POST['requires_prescription']) ? 1 : 0;

        if (empty($data['name'])) $errors[] = 'Medicine name is required.';

        if (empty($errors)) {
            // Check duplicate barcode
            if (!empty($data['barcode'])) {
                $check = $pdo->prepare("SELECT id FROM medicines WHERE barcode = ?");
                $check->execute([$data['barcode']]);
                if ($check->fetchColumn()) $errors[] = 'Barcode already exists.';
            }
        }

        if (empty($errors)) {
            $stmt = $pdo->prepare(" 
                INSERT INTO medicines (barcode, name, generic_name, brand_name, category_id, unit_id, manufacturer, description, requires_prescription, reorder_level, max_discount_percentage, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $data['barcode'] ?: null,
                $data['name'], $data['generic_name'], $data['brand_name'],
                $data['category_id'] ?: null, $data['unit_id'] ?: null,
                $data['manufacturer'], $data['description'],
                $data['requires_prescription'], (int)$data['reorder_level'],
                (float)$data['max_discount_percentage'], $data['status']
            ]);
            $newId = $pdo->lastInsertId();
            logActivity('Add Medicine', 'inventory', $newId, 'Added medicine: ' . $data['name']);
            setFlash('success', 'Medicine "' . $data['name'] . '" added successfully.');
            header('Location: ' . BASE_URL . '/modules/inventory/batches.php?id=' . $newId . '&new=1');
            exit;
        }
    }
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$units = $pdo->query("SELECT * FROM units ORDER BY name")->fetchAll();
include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h4><i class="fas fa-plus me-2 text-primary"></i>Add Medicine</h4>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/inventory/add.php?download=medicine_template" class="btn btn-outline-primary">
            <i class="fas fa-file-csv me-1"></i>Download CSV Template
        </a>
        <a href="<?= BASE_URL ?>/modules/inventory/index.php" class="btn btn-outline-secondary">
            <i class="fas fa-arrow-left me-1"></i>Back
        </a>
    </div>
</div>

<?php foreach ($errors as $e): ?>
<div class="alert alert-danger"><?= sanitize($e) ?></div>
<?php endforeach; ?>

<?php if ($importResult): ?>
<div class="alert alert-info">
    <strong>CSV Import Result:</strong> Inserted <?= (int)$importResult['inserted'] ?>, Skipped <?= (int)$importResult['skipped'] ?>.
    <?php if (!empty($importResult['row_errors'])): ?>
    <ul class="mt-2 mb-0">
        <?php foreach (array_slice($importResult['row_errors'], 0, 10) as $rowError): ?>
        <li><?= sanitize($rowError) ?></li>
        <?php endforeach; ?>
        <?php if (count($importResult['row_errors']) > 10): ?>
        <li>...and <?= count($importResult['row_errors']) - 10 ?> more row issue(s).</li>
        <?php endif; ?>
    </ul>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Bulk Import via CSV</h6></div>
    <div class="card-body">
        <form method="POST" enctype="multipart/form-data" class="row g-2 align-items-end">
            <input type="hidden" name="import_csv" value="1">
            <div class="col-md-8">
                <label class="form-label">CSV File</label>
                <input type="file" name="csv_file" class="form-control" accept=".csv" required>
            </div>
            <div class="col-md-4 d-grid">
                <button type="submit" class="btn btn-success"><i class="fas fa-upload me-2"></i>Upload CSV</button>
            </div>
            <div class="col-12"><small class="text-muted">Use the template for exact columns. Required column: <strong>name</strong>.</small></div>
        </form>
    </div>
</div>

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
                            <input type="text" name="generic_name" class="form-control" value="<?= sanitize($data['generic_name']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Barcode</label>
                            <div class="input-group">
                                <input type="text" name="barcode" id="barcode" class="form-control" value="<?= sanitize($data['barcode']) ?>" placeholder="Scan or enter barcode">
                                <button type="button" class="btn btn-outline-secondary" id="scanBarcode" title="Scan barcode">
                                    <i class="fas fa-barcode"></i>
                                </button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Manufacturer</label>
                            <input type="text" name="manufacturer" class="form-control" value="<?= sanitize($data['manufacturer']) ?>">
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
                            <textarea name="description" class="form-control" rows="3"><?= sanitize($data['description']) ?></textarea>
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
                        <div class="form-text">Alert when stock falls below this number</div>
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
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="fas fa-save me-2"></i>Save Medicine
            </button>
            <div class="form-text text-center mt-1">After saving, you'll be redirected to add stock batches.</div>
        </div>
    </div>
</form>

<!-- Barcode Scanner Modal -->
<div class="modal fade" id="scanModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title"><i class="fas fa-barcode me-2"></i>Scan Barcode</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div id="scanner-container" style="width:100%;height:250px;"></div>
                <p class="text-muted text-center small mt-2">Point camera at barcode or enter manually below</p>
                <input type="text" id="manual-barcode" class="form-control" placeholder="Or type barcode here...">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="useManualBarcode">Use This Barcode</button>
            </div>
        </div>
    </div>
</div>
<script>
document.getElementById('scanBarcode').addEventListener('click', function() {
    new bootstrap.Modal(document.getElementById('scanModal')).show();
});
document.getElementById('useManualBarcode').addEventListener('click', function() {
    const val = document.getElementById('manual-barcode').value.trim();
    if (val) {
        document.getElementById('barcode').value = val;
        bootstrap.Modal.getInstance(document.getElementById('scanModal')).hide();
    }
});
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?>
