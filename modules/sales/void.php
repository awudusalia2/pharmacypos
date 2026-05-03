<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
requireRole(['admin']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$sale = $pdo->prepare("SELECT * FROM sales WHERE id=?");
$sale->execute([$id]);
$sale = $sale->fetch();
if (!$sale || $sale['status'] !== 'completed') {
    setFlash('error', 'Sale not found or already voided.');
    header('Location: ' . BASE_URL . '/modules/sales/history.php');
    exit;
}

// Restore stock
$items = $pdo->prepare("SELECT * FROM sale_items WHERE sale_id=?");
$items->execute([$id]);
$items = $items->fetchAll();

$pdo->beginTransaction();
try {
    foreach ($items as $item) {
        if ($item['batch_id']) {
            $pdo->prepare("UPDATE medicine_batches SET quantity = quantity + ? WHERE id=?")->execute([$item['quantity'], $item['batch_id']]);
        }
    }
    $pdo->prepare("UPDATE sales SET status='voided' WHERE id=?")->execute([$id]);
    $pdo->commit();
    logActivity('Void Sale', 'sales', $id, 'Voided invoice: ' . $sale['invoice_number']);
    setFlash('success', 'Sale voided and stock restored.');
} catch (Exception $e) {
    $pdo->rollBack();
    setFlash('error', 'Failed to void sale: ' . $e->getMessage());
}
header('Location: ' . BASE_URL . '/modules/sales/history.php');
exit;
