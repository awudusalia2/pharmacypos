<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$isNew = isset($_GET['new']);

$sale = $pdo->prepare("
    SELECT s.*, c.name AS customer_name, c.phone AS customer_phone, c.address AS customer_address,
           c.insurance_number, ip.name AS insurance_name,
           u.full_name AS cashier, p.prescription_number
    FROM sales s
    LEFT JOIN customers c ON c.id = s.customer_id
    LEFT JOIN insurance_providers ip ON ip.id = c.insurance_provider_id
    LEFT JOIN users u ON u.id = s.user_id
    LEFT JOIN prescriptions p ON p.id = s.prescription_id
    WHERE s.id = ?
");
$sale->execute([$id]);
$sale = $sale->fetch();
if (!$sale) { echo 'Invoice not found.'; exit; }

$items = $pdo->prepare("SELECT si.*, m.generic_name FROM sale_items si LEFT JOIN medicines m ON m.id=si.medicine_id WHERE si.sale_id=?");
$items->execute([$id]);
$items = $items->fetchAll();

$pharmacy = [
    'name'      => getSetting('pharmacy_name', 'PharmaCare Plus'),
    'address'   => getSetting('pharmacy_address', ''),
    'phone'     => getSetting('pharmacy_phone', ''),
    'email'     => getSetting('pharmacy_email', ''),
    'license'   => getSetting('pharmacy_license', ''),
    'rph'       => getSetting('pharmacist_name', ''),
    'rph_lic'   => getSetting('pharmacist_license', ''),
    'footer'    => getSetting('receipt_footer', ''),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Invoice <?= sanitize($sale['invoice_number']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: 'Courier New', monospace; font-size: 12px; background: #f0f0f0; }
        .receipt { max-width: 350px; margin: 20px auto; background: white; padding: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); }
        .divider { border-top: 1px dashed #999; margin: 8px 0; }
        h1 { font-size: 16px; font-weight: bold; }
        .text-right { text-align: right; }
        table { width: 100%; border-collapse: collapse; }
        td { padding: 2px 0; font-size: 11px; }
        .total-row td { font-weight: bold; font-size: 13px; border-top: 1px solid #000; }
        @media print {
            body { background: white; }
            .receipt { box-shadow: none; margin: 0; padding: 10px; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
    <?php if ($isNew): ?>
    <div class="no-print text-center mb-3 mt-2">
        <div class="alert alert-success d-inline-block">
            <strong>Sale completed!</strong> <?= formatCurrency($sale['change_amount']) ?> change.
        </div>
        <br>
        <button onclick="window.print()" class="btn btn-primary me-2"><i class="fas fa-print me-1"></i>Print Receipt</button>
        <a href="<?= BASE_URL ?>/modules/sales/pos.php" class="btn btn-success">New Sale</a>
        <a href="<?= BASE_URL ?>/modules/sales/history.php" class="btn btn-outline-secondary">Sales History</a>
    </div>
    <?php else: ?>
    <div class="no-print text-center mb-3 mt-2">
        <button onclick="window.print()" class="btn btn-primary me-2"><i class="fas fa-print me-1"></i>Print</button>
        <a href="<?= BASE_URL ?>/modules/sales/history.php" class="btn btn-outline-secondary">Back</a>
    </div>
    <?php endif; ?>

    <div class="receipt">
        <div class="text-center">
            <h1><?= sanitize($pharmacy['name']) ?></h1>
            <?php if ($pharmacy['address']): ?><div><?= sanitize($pharmacy['address']) ?></div><?php endif; ?>
            <?php if ($pharmacy['phone']): ?><div>Tel: <?= sanitize($pharmacy['phone']) ?></div><?php endif; ?>
            <?php if ($pharmacy['license']): ?><div>License: <?= sanitize($pharmacy['license']) ?></div><?php endif; ?>
        </div>

        <div class="divider"></div>
        <table>
            <tr><td>Invoice #:</td><td class="text-right"><strong><?= sanitize($sale['invoice_number']) ?></strong></td></tr>
            <tr><td>Date:</td><td class="text-right"><?= formatDateTime($sale['sale_date']) ?></td></tr>
            <tr><td>Cashier:</td><td class="text-right"><?= sanitize($sale['cashier']) ?></td></tr>
            <?php if ($sale['customer_name']): ?>
            <tr><td>Customer:</td><td class="text-right"><?= sanitize($sale['customer_name']) ?></td></tr>
            <?php endif; ?>
            <?php if ($sale['prescription_number']): ?>
            <tr><td>Rx #:</td><td class="text-right"><?= sanitize($sale['prescription_number']) ?></td></tr>
            <?php endif; ?>
        </table>

        <div class="divider"></div>
        <table>
            <tr><td><strong>Item</strong></td><td class="text-right"><strong>Qty</strong></td><td class="text-right"><strong>Price</strong></td><td class="text-right"><strong>Total</strong></td></tr>
        </table>
        <div class="divider"></div>
        <table>
            <?php foreach ($items as $item): ?>
            <tr>
                <td colspan="4"><strong><?= sanitize($item['medicine_name']) ?></strong></td>
            </tr>
            <tr>
                <td><?= sanitize($item['generic_name'] ?? '') ?></td>
                <td class="text-right"><?= $item['quantity'] ?></td>
                <td class="text-right">GHS<?= number_format($item['unit_price'], 2) ?></td>
                <td class="text-right">GHS<?= number_format($item['total'], 2) ?></td>
            </tr>
            <?php if ($item['discount_percentage'] > 0): ?>
            <tr><td colspan="3" class="text-right">Discount (<?= $item['discount_percentage'] ?>%):</td><td class="text-right">-GHS<?= number_format($item['discount_amount'], 2) ?></td></tr>
            <?php endif; ?>
            <?php endforeach; ?>
        </table>

        <div class="divider"></div>
        <table>
            <tr><td>Subtotal:</td><td class="text-right">GHS<?= number_format($sale['subtotal'], 2) ?></td></tr>
            <?php if ($sale['discount_amount'] > 0): ?>
            <tr><td>Discount:</td><td class="text-right">-GHS<?= number_format($sale['discount_amount'], 2) ?></td></tr>
            <?php endif; ?>
            <?php if ($sale['insurance_coverage'] > 0): ?>
            <tr><td>Insurance Coverage:</td><td class="text-right">-GHS<?= number_format($sale['insurance_coverage'], 2) ?></td></tr>
            <?php endif; ?>
            <?php if ($sale['tax_amount'] > 0): ?>
            <tr><td>Tax:</td><td class="text-right">+GHS<?= number_format($sale['tax_amount'], 2) ?></td></tr>
            <?php endif; ?>
            <tr class="total-row"><td>TOTAL:</td><td class="text-right">GHS<?= number_format($sale['total'], 2) ?></td></tr>
            <tr><td>Payment (<?= ucfirst(sanitize($sale['payment_method'])) ?>):</td><td class="text-right">GHS<?= number_format($sale['amount_paid'], 2) ?></td></tr>
            <?php if ($sale['change_amount'] > 0): ?>
            <tr><td>Change:</td><td class="text-right">GHS<?= number_format($sale['change_amount'], 2) ?></td></tr>
            <?php endif; ?>
        </table>

        <div class="divider"></div>
        <?php if ($pharmacy['rph']): ?>
        <div class="text-center">
            <div><?= sanitize($pharmacy['rph']) ?></div>
            <div>License #: <?= sanitize($pharmacy['rph_lic']) ?></div>
            <div>Registered Pharmacist</div>
        </div>
        <div class="divider"></div>
        <?php endif; ?>

        <div class="text-center"><?= sanitize($pharmacy['footer']) ?></div>
        <div class="text-center text-muted" style="font-size:10px;margin-top:8px">*** THIS IS YOUR OFFICIAL RECEIPT ***</div>
    </div>

<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
</body>
</html>
