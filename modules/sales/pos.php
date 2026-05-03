<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'POS Terminal';
$currentModule = 'pos';
$pdo = getDB();

// Handle checkout POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    $cartJson = $_POST['cart_data'] ?? '[]';
    $cartItems = json_decode($cartJson, true);

    if (empty($cartItems)) {
        setFlash('error', 'Cart is empty.');
        header('Location: ' . BASE_URL . '/modules/sales/pos.php');
        exit;
    }

    $customerId = (int)$_POST['customer_id'] ?: null;
    $prescriptionId = (int)$_POST['prescription_id'] ?: null;
    $discountPct = (float)$_POST['discount_percentage'];
    $discountAmt = (float)$_POST['discount_amount'];
    $insuranceCoverage = (float)$_POST['insurance_coverage'];
    $taxPct = (float)getSetting('tax_percentage', 0);
    $paymentMethod = $_POST['payment_method'];
    $amountPaid = (float)$_POST['amount_paid'];
    $notes = trim($_POST['notes'] ?? '');

    // Calculate totals
    $subtotal = 0;
    foreach ($cartItems as $item) {
        $subtotal += (float)$item['total'];
    }
    $insuranceAmount = ($subtotal - $discountAmt) * ($insuranceCoverage / 100);
    $taxAmount = ($subtotal - $discountAmt - $insuranceAmount) * ($taxPct / 100);
    $total = max(0, $subtotal - $discountAmt - $insuranceAmount + $taxAmount);
    $changeAmount = max(0, $amountPaid - $total);

    $invoiceNo = generateInvoiceNumber();

    $pdo->beginTransaction();
    try {
        // Insert sale
        $stmt = $pdo->prepare("INSERT INTO sales (invoice_number, customer_id, user_id, prescription_id, subtotal, discount_amount, discount_percentage, insurance_coverage, tax_percentage, tax_amount, total, payment_method, amount_paid, change_amount, notes, status) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,'completed')");
        $stmt->execute([$invoiceNo, $customerId, $_SESSION['user_id'], $prescriptionId, $subtotal, $discountAmt, $discountPct, $insuranceAmount, $taxPct, $taxAmount, $total, $paymentMethod, $amountPaid, $changeAmount, $notes]);
        $saleId = $pdo->lastInsertId();

        foreach ($cartItems as $item) {
            $medicineId = (int)$item['id'];
            $qty = (int)$item['qty'];
            // Deduct stock FEFO
            $deductions = deductBatchStock($medicineId, $qty);
            if ($deductions === false) throw new Exception("Insufficient stock for: " . $item['name']);

            // Use first deducted batch for reference
            $batchId = $deductions[0]['batch_id'] ?? null;
            $batchStmt = $pdo->prepare("SELECT batch_number FROM medicine_batches WHERE id=?");
            $batchStmt->execute([$batchId]);
            $batchNo = $batchStmt->fetchColumn();

            $pdo->prepare("INSERT INTO sale_items (sale_id, medicine_id, medicine_name, batch_id, batch_number, quantity, unit_price, discount_percentage, discount_amount, total) VALUES (?,?,?,?,?,?,?,?,?,?)")
                ->execute([$saleId, $medicineId, $item['name'], $batchId, $batchNo, $qty, (float)$item['unit_price'], (float)$item['discount'], (float)($item['unit_price'] * $qty * $item['discount'] / 100), (float)$item['total']]);
        }

        // Update prescription status
        if ($prescriptionId) {
            $pdo->prepare("UPDATE prescriptions SET status='dispensed' WHERE id=?")->execute([$prescriptionId]);
        }

        // Update customer totals & loyalty
        if ($customerId) {
            $loyaltyPoints = (int)($total / max(1, (float)getSetting('loyalty_points_per_peso', 1)));
            $pdo->prepare("UPDATE customers SET total_purchases = total_purchases + ?, loyalty_points = loyalty_points + ? WHERE id=?")
                ->execute([$total, $loyaltyPoints, $customerId]);
        }

        $pdo->commit();
        logActivity('New Sale', 'sales', $saleId, "Invoice: $invoiceNo Total: $total");
        header('Location: ' . BASE_URL . '/modules/sales/invoice.php?id=' . $saleId . '&new=1');
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        setFlash('error', 'Transaction failed: ' . $e->getMessage());
        header('Location: ' . BASE_URL . '/modules/sales/pos.php');
        exit;
    }
}

$customers = $pdo->query("SELECT id, name, phone, insurance_provider_id, discount_percentage FROM customers WHERE status='active' ORDER BY name")->fetchAll();
$prescriptions = $pdo->query("SELECT p.id, p.prescription_number, c.name AS customer_name FROM prescriptions p LEFT JOIN customers c ON c.id=p.customer_id WHERE p.status='pending' ORDER BY p.created_at DESC LIMIT 50")->fetchAll();
$taxRate = (float)getSetting('tax_percentage', 0);

include BASE_PATH . '/includes/header.php';
?>

<style>
.pos-container { display: grid; grid-template-columns: 1fr 400px; gap: 1rem; height: calc(100vh - 140px); }
.pos-left { display: flex; flex-direction: column; gap: 0.75rem; overflow: hidden; }
.pos-search-area { flex-shrink: 0; }
.pos-medicines { flex: 1; overflow-y: auto; }
.pos-right { display: flex; flex-direction: column; background: #fff; border-radius: 12px; border: 1px solid #dee2e6; overflow: hidden; }
.pos-cart-body { flex: 1; overflow-y: auto; padding: 0.5rem; }
.pos-footer { border-top: 2px solid #dee2e6; padding: 0.75rem; background: #f8f9fa; }
</style>

<div class="d-flex justify-content-between align-items-center mb-2">
    <h5 class="mb-0 fw-bold"><i class="fas fa-cash-register me-2 text-primary"></i>POS Terminal</h5>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/modules/sales/history.php" class="btn btn-sm btn-outline-secondary"><i class="fas fa-history me-1"></i>History</a>
    </div>
</div>

<div class="pos-container">
    <!-- LEFT: Medicine Search -->
    <div class="pos-left">
        <div class="pos-search-area">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2">
                    <div class="row g-2 align-items-center">
                        <div class="col-md-5">
                            <div class="input-group">
                                <span class="input-group-text bg-white"><i class="fas fa-barcode text-muted"></i></span>
                                <input type="text" id="barcode-input" class="form-control fw-semibold" placeholder="Scan barcode or search medicine..." autocomplete="off">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <select id="customer-select" class="form-select">
                                <option value="">Walk-in Customer</option>
                                <?php foreach ($customers as $c): ?>
                                <option value="<?= $c['id'] ?>" data-discount="<?= $c['discount_percentage'] ?>" data-insurance-id="<?= $c['insurance_provider_id'] ?>">
                                    <?= sanitize($c['name']) ?> <?= $c['phone'] ? '('.$c['phone'].')' : '' ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select id="prescription-select" class="form-select">
                                <option value="">No Prescription</option>
                                <?php foreach ($prescriptions as $rx): ?>
                                <option value="<?= $rx['id'] ?>"><?= sanitize($rx['prescription_number']) ?> — <?= sanitize($rx['customer_name'] ?? 'Unknown') ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-auto">
                            <button class="btn btn-outline-secondary btn-sm" id="refreshSearch"><i class="fas fa-sync"></i></button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="pos-medicines">
            <div id="medicine-results" class="row g-2">
                <div class="col-12 text-center text-muted py-5">
                    <i class="fas fa-search fa-2x mb-2 d-block"></i>Search or scan barcode to find medicines
                </div>
            </div>
        </div>
    </div>

    <!-- RIGHT: Cart -->
    <div class="pos-right">
        <div class="bg-primary text-white px-3 py-2 d-flex justify-content-between align-items-center">
            <span class="fw-bold"><i class="fas fa-shopping-cart me-2"></i>Cart <span id="cart-count" class="badge bg-white text-primary ms-1">0</span></span>
            <button class="btn btn-sm btn-outline-light" onclick="if(confirm('Clear cart?'))POSCart.clear()"><i class="fas fa-trash me-1"></i>Clear</button>
        </div>
        <div class="pos-cart-body" id="cart-items">
            <div class="text-center text-muted py-4"><i class="fas fa-shopping-cart fa-2x mb-2 d-block"></i>Cart is empty</div>
        </div>
        <div class="pos-footer">
            <!-- Discount -->
            <div class="d-flex gap-2 mb-2 align-items-center">
                <label class="small text-muted mb-0" style="min-width:70px">Discount:</label>
                <div class="input-group input-group-sm flex-grow-1">
                    <input type="number" id="discount-value" class="form-control" value="0" min="0" max="100" step="0.01" onchange="applyDiscount()">
                    <select id="discount-type" class="form-select" style="max-width:70px" onchange="applyDiscount()">
                        <option value="percentage">%</option>
                        <option value="fixed">GHS</option>
                    </select>
                </div>
                <div class="input-group input-group-sm flex-grow-1">
                    <span class="input-group-text small">Ins%</span>
                    <input type="number" id="insurance-pct" class="form-control" value="0" min="0" max="100" step="0.01" onchange="applyInsurance()">
                </div>
            </div>
            <!-- Totals -->
            <table class="table table-sm mb-2" style="font-size:0.85rem">
                <tr><td>Subtotal</td><td class="text-end fw-semibold" id="cart-subtotal">GHS0.00</td></tr>
                <tr><td>Discount</td><td class="text-end text-danger" id="cart-discount">−GHS0.00</td></tr>
                <tr><td>Insurance</td><td class="text-end text-info" id="cart-insurance">−GHS0.00</td></tr>
                <?php if ($taxRate > 0): ?><tr><td>Tax (<?= $taxRate ?>%)</td><td class="text-end text-warning" id="cart-tax">+GHS0.00</td></tr><?php endif; ?>
                <tr class="table-primary fw-bold fs-6"><td>TOTAL</td><td class="text-end" id="cart-total">GHS0.00</td></tr>
            </table>
            <button class="btn btn-success w-100 py-2 fw-bold fs-6" id="btn-checkout" disabled onclick="openCheckout()">
                <i class="fas fa-check-circle me-2"></i>CHECKOUT
            </button>
        </div>
    </div>
</div>

<!-- Checkout Modal -->
<div class="modal fade" id="checkoutModal" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="fas fa-check-circle me-2"></i>Checkout</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Payment Method</label>
                        <div class="d-flex flex-wrap gap-2" id="payment-methods">
                            <?php foreach(['cash'=>'Cash','card'=>'Card','gcash'=>'GCash','maya'=>'Maya','insurance'=>'Insurance','other'=>'Other'] as $val=>$label): ?>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="pay_method" id="pm_<?= $val ?>" value="<?= $val ?>" <?= $val==='cash'?'checked':'' ?> onchange="document.getElementById('payment_method').value=this.value">
                                <label class="form-check-label" for="pm_<?= $val ?>"><?= $label ?></label>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Amount Paid</label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text">GHS</span>
                            <input type="number" id="amount-paid-input" class="form-control" step="0.01" min="0" oninput="calcChange()">
                        </div>
                        <div class="mt-2 d-flex gap-2 flex-wrap" id="quick-amounts"></div>
                    </div>
                    <div class="col-md-6">
                        <div class="bg-light p-3 rounded">
                            <div class="d-flex justify-content-between"><span>Total Amount:</span><strong id="modal-total" class="fs-5 text-success">GHS0.00</strong></div>
                            <div class="d-flex justify-content-between mt-1"><span>Change:</span><strong id="modal-change" class="fs-5 text-primary">GHS0.00</strong></div>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Notes</label>
                        <textarea id="sale-notes" class="form-control" rows="2" placeholder="Optional notes..."></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-success btn-lg px-5" onclick="submitSale()"><i class="fas fa-check me-2"></i>Complete Sale</button>
            </div>
        </div>
    </div>
</div>

<!-- Hidden checkout form -->
<form id="checkout-form" method="POST" style="display:none">
    <input type="hidden" name="action" value="checkout">
    <input type="hidden" name="cart_data" id="form-cart-data">
    <input type="hidden" name="customer_id" id="form-customer-id">
    <input type="hidden" name="prescription_id" id="form-prescription-id">
    <input type="hidden" name="discount_percentage" id="form-discount-pct">
    <input type="hidden" name="discount_amount" id="form-discount-amt">
    <input type="hidden" name="insurance_coverage" id="form-insurance">
    <input type="hidden" name="payment_method" id="payment_method" value="cash">
    <input type="hidden" name="amount_paid" id="form-amount-paid">
    <input type="hidden" name="notes" id="form-notes">
</form>

<script>
POSCart.taxRate = <?= $taxRate ?>;

function applyDiscount() {
    POSCart.discount = parseFloat(document.getElementById('discount-value').value) || 0;
    POSCart.discountType = document.getElementById('discount-type').value;
    POSCart.render();
}

function applyInsurance() {
    POSCart.insuranceCoverage = parseFloat(document.getElementById('insurance-pct').value) || 0;
    POSCart.render();
}

// Customer select → auto-fill discount & insurance
document.getElementById('customer-select').addEventListener('change', function() {
    const opt = this.options[this.selectedIndex];
    const disc = parseFloat(opt.getAttribute('data-discount')) || 0;
    document.getElementById('discount-value').value = disc;
    document.getElementById('discount-type').value = 'percentage';
    applyDiscount();
});

// Medicine search via AJAX
let searchTimeout;
document.getElementById('barcode-input').addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const q = this.value.trim();
    if (q.length < 1) { loadAllMedicines(); return; }
    searchTimeout = setTimeout(() => searchMedicine(q), 300);
});

document.getElementById('barcode-input').addEventListener('keydown', function(e) {
    if (e.key === 'Enter') { searchMedicine(this.value.trim(), true); }
});

document.getElementById('refreshSearch').addEventListener('click', function() {
    document.getElementById('barcode-input').value = '';
    loadAllMedicines();
});

function loadAllMedicines() {
    document.getElementById('medicine-results').innerHTML = '<div class="col-12 text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i> Loading...</div>';
    fetch('<?= BASE_URL ?>/api/search_medicine.php?q=&limit=24')
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => renderMedicines(data))
        .catch(err => { document.getElementById('medicine-results').innerHTML = '<div class="col-12 text-center text-danger py-3"><i class="fas fa-exclamation-triangle me-1"></i>Failed to load medicines. <a href="#" onclick="loadAllMedicines()">Retry</a></div>'; console.error(err); });
}

function searchMedicine(q, exact = false) {
    if (!q) { loadAllMedicines(); return; }
    fetch('<?= BASE_URL ?>/api/search_medicine.php?q=' + encodeURIComponent(q) + (exact ? '&exact=1' : ''))
        .then(r => { if (!r.ok) throw new Error('HTTP ' + r.status); return r.json(); })
        .then(data => {
            if (exact && data.length === 1) { addToCart(data[0]); document.getElementById('barcode-input').value = ''; return; }
            renderMedicines(data);
        })
        .catch(err => { console.error('Search error:', err); });
}

function renderMedicines(list) {
    const container = document.getElementById('medicine-results');
    if (!list.length) { container.innerHTML = '<div class="col-12 text-center text-muted py-4"><i class="fas fa-search fa-2x mb-2 d-block"></i>No medicines found</div>'; return; }
    container.innerHTML = list.map(m => `
        <div class="col-md-4 col-6">
            <div class="medicine-card p-2 ${m.stock <= 0 ? 'out-of-stock' : ''}" onclick="${m.stock > 0 ? 'addToCart(' + JSON.stringify(m).replace(/"/g,'&quot;') + ')' : ''}">
                <div class="fw-semibold small">${escapeHtml(m.name)}</div>
                <div class="text-muted" style="font-size:0.75rem">${escapeHtml(m.generic_name || '')}</div>
                <div class="d-flex justify-content-between align-items-center mt-1">
                    <span class="text-success fw-bold small">GHS${parseFloat(m.selling_price).toFixed(2)}</span>
                    <span class="badge ${m.stock > 0 ? 'bg-success' : 'bg-danger'} bg-opacity-75 small">Stock: ${m.stock}</span>
                </div>
                ${m.requires_prescription ? '<span class="badge bg-warning text-dark" style="font-size:0.65rem">Rx</span>' : ''}
            </div>
        </div>
    `).join('');
}

function addToCart(medicine) {
    POSCart.addItem(medicine);
    document.getElementById('barcode-input').value = '';
    document.getElementById('barcode-input').focus();
}

function openCheckout() {
    if (POSCart.items.length === 0) return;
    const total = POSCart.total();
    document.getElementById('modal-total').textContent = 'GHS' + total.toFixed(2);
    document.getElementById('amount-paid-input').value = total.toFixed(2);
    document.getElementById('modal-change').textContent = 'GHS0.00';

    // Quick amounts
    const quickAmts = [total, Math.ceil(total/100)*100, Math.ceil(total/500)*500, 1000, 2000];
    document.getElementById('quick-amounts').innerHTML = [...new Set(quickAmts.map(a => Math.max(a, total)))].slice(0,5).map(a =>
        `<button type="button" class="btn btn-sm btn-outline-secondary" onclick="setQuickAmount(${a.toFixed(2)})">GHS${a.toFixed(0)}</button>`
    ).join('');

    new bootstrap.Modal(document.getElementById('checkoutModal')).show();
}

function setQuickAmount(amt) {
    document.getElementById('amount-paid-input').value = amt.toFixed(2);
    calcChange();
}

function calcChange() {
    const paid = parseFloat(document.getElementById('amount-paid-input').value) || 0;
    const total = POSCart.total();
    document.getElementById('modal-change').textContent = 'GHS' + Math.max(0, paid - total).toFixed(2);
}

function submitSale() {
    const paid = parseFloat(document.getElementById('amount-paid-input').value) || 0;
    const total = POSCart.total();
    if (paid < total) { alert('Amount paid is less than total amount!'); return; }

    document.getElementById('form-cart-data').value = JSON.stringify(POSCart.items);
    document.getElementById('form-customer-id').value = document.getElementById('customer-select').value;
    document.getElementById('form-prescription-id').value = document.getElementById('prescription-select').value;
    document.getElementById('form-discount-pct').value = POSCart.discountType === 'percentage' ? POSCart.discount : 0;
    document.getElementById('form-discount-amt').value = POSCart.discountAmount().toFixed(2);
    document.getElementById('form-insurance').value = POSCart.insuranceCoverage;
    document.getElementById('form-amount-paid').value = paid;
    document.getElementById('form-notes').value = document.getElementById('sale-notes').value;
    document.getElementById('checkout-form').submit();
}

// Load all medicines on start
loadAllMedicines();
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?>
