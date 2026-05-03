<?php
require_once dirname(__DIR__) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("
    SELECT m.*, COALESCE(SUM(b.quantity),0) AS stock,
        COALESCE(MAX(b.selling_price), 0) AS batch_price,
           MIN(b.id) AS batch_id
    FROM medicines m
    LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.quantity>0 AND (b.expiry_date IS NULL OR b.expiry_date >= CURDATE())
    WHERE m.id=? AND m.status='active'
    GROUP BY m.id
");
$stmt->execute([$id]);
$med = $stmt->fetch(PDO::FETCH_ASSOC);
header('Content-Type: application/json');
if (!$med) { echo json_encode(['error'=>'Not found']); exit; }
echo json_encode([
    'id' => (int)$med['id'],
    'name' => $med['name'],
    'generic_name' => $med['generic_name'],
    'barcode' => $med['barcode'],
    'selling_price' => (float)$med['batch_price'],
    'stock' => (int)$med['stock'],
    'batch_id' => (int)$med['batch_id'],
    'requires_prescription' => (bool)$med['requires_prescription'],
]);
