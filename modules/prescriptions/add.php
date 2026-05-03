<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pageTitle = 'New Prescription'; $currentModule = 'prescriptions';
$pdo = getDB();
$errors = [];
$data = ['customer_id'=>'','doctor_name'=>'','doctor_license'=>'','prescription_date'=>date('Y-m-d'),'notes'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = $_POST;
    if (empty($data['doctor_name'])) $errors[] = 'Doctor name required.';
    if (empty($data['prescription_date'])) $errors[] = 'Prescription date required.';
    $items = $_POST['items'] ?? [];
    if (empty($items)) $errors[] = 'Add at least one medicine.';

    if (empty($errors)) {
        $rxNumber = generateRxNumber();
        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO prescriptions (prescription_number, customer_id, doctor_name, doctor_license, prescription_date, notes, status, created_by) VALUES (?,?,?,?,?,?,'pending',?)")
                ->execute([$rxNumber, $data['customer_id']?:null, $data['doctor_name'], $data['doctor_license']??'', $data['prescription_date'], $data['notes'], $_SESSION['user_id']]);
            $rxId = $pdo->lastInsertId();
            foreach ($items as $item) {
                if (empty($item['medicine_name'])) continue;
                $pdo->prepare("INSERT INTO prescription_items (prescription_id, medicine_id, medicine_name, dosage, quantity_prescribed, instructions) VALUES (?,?,?,?,?,?)")
                    ->execute([$rxId, $item['medicine_id']?:null, $item['medicine_name'], $item['dosage']??'', (int)$item['quantity'], $item['instructions']??'']);
            }
            $pdo->commit();
            logActivity('New Prescription','prescriptions',$rxId,$rxNumber);
            setFlash('success',"Prescription $rxNumber saved.");
            header('Location: '.BASE_URL.'/modules/prescriptions/view.php?id='.$rxId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = $e->getMessage();
        }
    }
}

$customers = $pdo->query("SELECT id, name FROM customers WHERE status='active' ORDER BY name")->fetchAll();
$medicines = $pdo->query("SELECT id, name, generic_name FROM medicines WHERE status='active' ORDER BY name")->fetchAll();
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-medical me-2 text-primary"></i>New Prescription</h4>
    <a href="<?= BASE_URL ?>/modules/prescriptions/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<form method="POST">
<div class="row g-3">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm mb-3"><div class="card-header bg-white"><h6 class="mb-0 fw-bold">Prescription Info</h6></div>
        <div class="card-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label">Patient</label>
                <select name="customer_id" class="form-select"><option value="">— Walk-in —</option>
                <?php foreach ($customers as $c): ?><option value="<?= $c['id'] ?>" <?= ($data['customer_id']==$c['id'])?'selected':'' ?>><?= sanitize($c['name']) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-6"><label class="form-label required-mark">Prescribing Doctor</label>
                <input type="text" name="doctor_name" class="form-control" value="<?= sanitize($data['doctor_name']??'') ?>" required>
            </div>
            <div class="col-md-4"><label class="form-label">Doctor License #</label>
                <input type="text" name="doctor_license" class="form-control" value="<?= sanitize($data['doctor_license']??'') ?>">
            </div>
            <div class="col-md-4"><label class="form-label required-mark">Date</label>
                <input type="date" name="prescription_date" class="form-control" value="<?= sanitize($data['prescription_date']) ?>" required>
            </div>
            <div class="col-md-4"><label class="form-label">Doctor Phone</label>
                <input type="text" name="doctor_phone" class="form-control" value="<?= sanitize($data['doctor_phone']??'') ?>">
            </div>
            <div class="col-12"><label class="form-label">Notes</label>
                <textarea name="notes" class="form-control" rows="2"><?= sanitize($data['notes']??'') ?></textarea>
            </div>
        </div></div></div>

        <div class="card border-0 shadow-sm"><div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h6 class="mb-0 fw-bold">Prescribed Medicines</h6>
            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addRxItem()"><i class="fas fa-plus me-1"></i>Add</button>
        </div>
        <div class="card-body p-0"><div class="table-responsive">
            <table class="table table-sm mb-0">
                <thead class="table-light"><tr><th>Medicine</th><th>Dosage</th><th>Qty</th><th>Instructions</th><th></th></tr></thead>
                <tbody id="rx-items"><tr id="rx-empty"><td colspan="5" class="text-center text-muted py-3">No items added.</td></tr></tbody>
            </table>
        </div></div></div>
    </div>
    <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body">
        <button type="submit" class="btn btn-primary w-100 mb-2 fw-semibold"><i class="fas fa-save me-2"></i>Save Prescription</button>
        <a href="?" class="btn btn-outline-secondary w-100">Cancel</a>
    </div></div></div>
</div>
</form>

<template id="rx-item-tpl">
<tr>
    <td>
        <select name="items[__I__][medicine_id]" class="form-select form-select-sm" onchange="setRxName(this)">
            <option value="">— Custom —</option>
            <?php foreach ($medicines as $m): ?><option value="<?= $m['id'] ?>" data-name="<?= sanitize($m['name']) ?>"><?= sanitize($m['name']) ?></option><?php endforeach; ?>
        </select>
        <input type="text" name="items[__I__][medicine_name]" class="form-control form-control-sm mt-1" placeholder="Name" required>
    </td>
    <td><input type="text" name="items[__I__][dosage]" class="form-control form-control-sm" placeholder="e.g. 500mg"></td>
    <td><input type="number" name="items[__I__][quantity]" class="form-control form-control-sm" min="1" value="1" required></td>
    <td><input type="text" name="items[__I__][instructions]" class="form-control form-control-sm" placeholder="1x daily after meals"></td>
    <td><button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="this.closest('tr').remove()"><i class="fas fa-times"></i></button></td>
</tr>
</template>
<script>
let rxi=0;
function addRxItem(){
    document.getElementById('rx-empty').style.display='none';
    const t=document.getElementById('rx-item-tpl').innerHTML.replace(/__I__/g,rxi++);
    document.getElementById('rx-items').insertAdjacentHTML('beforeend',t);
}
function setRxName(sel){
    const n=sel.options[sel.selectedIndex].getAttribute('data-name')||'';
    sel.closest('tr').querySelector('input[name*="[medicine_name]"]').value=n;
}
addRxItem();
</script>
<?php include BASE_PATH . '/includes/footer.php'; ?>
