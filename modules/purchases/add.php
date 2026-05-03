<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pageTitle = 'New Purchase Order'; $currentModule = 'purchases';
$pdo = getDB();
$errors = [];
$presetSupplierId = (int)($_GET['supplier_id'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $supplierId = (int)$_POST['supplier_id'];
    $orderDate = $_POST['order_date'];
    $expectedDate = $_POST['expected_date'] ?: null;
    $notes = trim($_POST['notes'] ?? '');
    $items = $_POST['items'] ?? [];

    if (!$supplierId) $errors[] = 'Supplier is required.';
    if (empty($orderDate)) $errors[] = 'Order date is required.';
    if (empty($items)) $errors[] = 'Add at least one item.';

    if (empty($errors)) {
        $poNumber = generatePONumber();
        $subtotal = 0;
        foreach ($items as $item) {
            $subtotal += (float)$item['cost_price'] * (int)$item['quantity_ordered'];
        }

        $pdo->beginTransaction();
        try {
            $pdo->prepare("INSERT INTO purchase_orders (po_number, supplier_id, user_id, order_date, expected_date, status, subtotal, total, notes) VALUES (?,?,?,?,?,'pending',?,?,?)")
                ->execute([$poNumber, $supplierId, $_SESSION['user_id'], $orderDate, $expectedDate, $subtotal, $subtotal, $notes]);
            $poId = $pdo->lastInsertId();

            foreach ($items as $item) {
                $total = (float)$item['cost_price'] * (int)$item['quantity_ordered'];
                $pdo->prepare("INSERT INTO purchase_order_items (po_id, medicine_id, medicine_name, batch_number, quantity_ordered, cost_price, selling_price, expiry_date, total) VALUES (?,?,?,?,?,?,?,?,?)")
                    ->execute([$poId, $item['medicine_id']?:null, $item['medicine_name'], $item['batch_number'], (int)$item['quantity_ordered'], (float)$item['cost_price'], (float)$item['selling_price'], $item['expiry_date']?:null, $total]);
            }
            $pdo->commit();
            logActivity('New PO','purchases',$poId,"PO: $poNumber");
            setFlash('success',"Purchase order $poNumber created.");
            header('Location: '.BASE_URL.'/modules/purchases/view.php?id='.$poId);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            $errors[] = 'Failed: '.$e->getMessage();
        }
    }
}

$suppliers = $pdo->query("SELECT * FROM suppliers WHERE status='active' ORDER BY name")->fetchAll();
$medicines = $pdo->query("SELECT id, name, generic_name FROM medicines WHERE status='active' ORDER BY name")->fetchAll();
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-invoice me-2 text-primary"></i>New Purchase Order</h4>
    <a href="<?= BASE_URL ?>/modules/purchases/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<form method="POST" id="po-form">
    <div class="row g-3">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Order Details</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required-mark">Supplier</label>
                            <select name="supplier_id" class="form-select" required>
                                <option value="">— Select Supplier —</option>
                                <?php foreach ($suppliers as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= $presetSupplierId==$s['id']?'selected':'' ?>><?= sanitize($s['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label required-mark">Order Date</label>
                            <input type="date" name="order_date" class="form-control" value="<?= date('Y-m-d') ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Expected Delivery</label>
                            <input type="date" name="expected_date" class="form-control">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
            </div>
            <!-- Items -->
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h6 class="mb-0 fw-bold">Order Items</h6>
                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()"><i class="fas fa-plus me-1"></i>Add Item</button>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0" id="items-table">
                            <thead class="table-light"><tr><th>Medicine</th><th>Batch #</th><th>Qty</th><th>Cost Price</th><th>Sell Price</th><th>Expiry</th><th>Total</th><th></th></tr></thead>
                            <tbody id="items-body">
                                <tr id="empty-row"><td colspan="8" class="text-center text-muted py-3">No items added yet.</td></tr>
                            </tbody>
                            <tfoot><tr class="table-light fw-bold"><td colspan="6" class="text-end">Grand Total:</td><td id="grand-total">GHS0.00</td><td></td></tr></tfoot>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold mb-2"><i class="fas fa-save me-2"></i>Create Purchase Order</button>
                    <a href="?" class="btn btn-outline-secondary w-100">Cancel</a>
                </div>
            </div>
        </div>
    </div>
</form>

<template id="item-template">
    <tr>
        <td>
            <select name="items[__IDX__][medicine_id]" class="form-select form-select-sm" onchange="setMedicineName(this,__IDX__)">
                <option value="">— Custom Item —</option>
                <?php foreach ($medicines as $m): ?>
                <option value="<?= $m['id'] ?>" data-name="<?= sanitize($m['name']) ?>"><?= sanitize($m['name']) ?></option>
                <?php endforeach; ?>
            </select>
            <input type="text" name="items[__IDX__][medicine_name]" class="form-control form-control-sm mt-1" placeholder="Medicine name" required>
        </td>
        <td><input type="text" name="items[__IDX__][batch_number]" class="form-control form-control-sm" placeholder="Batch #"></td>
        <td><input type="number" name="items[__IDX__][quantity_ordered]" class="form-control form-control-sm item-qty" min="1" value="1" required onchange="updateRowTotal(this)"></td>
        <td><input type="number" name="items[__IDX__][cost_price]" class="form-control form-control-sm item-cost" step="0.01" min="0" value="0" required onchange="updateRowTotal(this)"></td>
        <td><input type="number" name="items[__IDX__][selling_price]" class="form-control form-control-sm" step="0.01" min="0" value="0"></td>
        <td><input type="date" name="items[__IDX__][expiry_date]" class="form-control form-control-sm"></td>
        <td class="row-total fw-semibold small">GHS0.00</td>
        <td><button type="button" class="btn btn-sm btn-outline-danger py-0" onclick="removeItem(this)"><i class="fas fa-times"></i></button></td>
    </tr>
</template>

<script>
let itemIndex = 0;
function addItem() {
    document.getElementById('empty-row').style.display='none';
    const tpl = document.getElementById('item-template').innerHTML.replace(/__IDX__/g, itemIndex++);
    document.getElementById('items-body').insertAdjacentHTML('beforeend', tpl);
}
function removeItem(btn) {
    btn.closest('tr').remove();
    if (!document.querySelectorAll('#items-body tr:not(#empty-row)').length) {
        document.getElementById('empty-row').style.display='';
    }
    updateGrandTotal();
}
function setMedicineName(sel, idx) {
    const opt = sel.options[sel.selectedIndex];
    const name = opt.getAttribute('data-name') || '';
    const row = sel.closest('tr');
    row.querySelector('input[name*="[medicine_name]"]').value = name;
}
function updateRowTotal(input) {
    const row = input.closest('tr');
    const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
    const cost = parseFloat(row.querySelector('.item-cost').value) || 0;
    row.querySelector('.row-total').textContent = 'GHS' + (qty * cost).toFixed(2);
    updateGrandTotal();
}
function updateGrandTotal() {
    let total = 0;
    document.querySelectorAll('.row-total').forEach(el => total += parseFloat(el.textContent.replace('GHS','').replace(',','')) || 0);
    document.getElementById('grand-total').textContent = 'GHS' + total.toFixed(2);
}
addItem(); // start with one row
</script>
<?php include BASE_PATH . '/includes/footer.php'; ?>
