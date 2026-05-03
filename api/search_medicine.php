<?php
require_once dirname(__DIR__) . '/config/config.php';
requireLogin();
$pdo = getDB();

$q = trim($_GET['q'] ?? '');
$exact = (bool)($_GET['exact'] ?? 0);
$limit = min((int)($_GET['limit'] ?? 24), 100);

if ($exact) {
    $stmt = $pdo->prepare("
        SELECT m.id, m.name, m.generic_name, m.barcode, m.requires_prescription,
               COALESCE(b.id,0) AS batch_id,
               COALESCE(b.batch_number,'') AS batch_number,
             COALESCE(b.selling_price, 0) AS selling_price,
               COALESCE(SUM(b.quantity),0) AS stock
        FROM medicines m
        LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.quantity>0 AND (b.expiry_date IS NULL OR b.expiry_date >= CURDATE())
        WHERE m.status='active' AND m.barcode=?
        GROUP BY m.id, b.id
        ORDER BY b.expiry_date ASC
        LIMIT 1
    ");
    $stmt->execute([$q]);
} else {
    $search = '%'.$q.'%';
    $stmt = $pdo->prepare("
        SELECT m.id, m.name, m.generic_name, m.barcode, m.requires_prescription,
               COALESCE(SUM(b.quantity),0) AS stock,
             COALESCE(MAX(b.selling_price), 0) AS selling_price,
               MIN(b.id) AS batch_id,
               '' AS batch_number
        FROM medicines m
        LEFT JOIN medicine_batches b ON b.medicine_id=m.id AND b.quantity>0 AND (b.expiry_date IS NULL OR b.expiry_date >= CURDATE())
        WHERE m.status='active' AND (m.name LIKE ? OR m.generic_name LIKE ? OR m.barcode LIKE ?)
        GROUP BY m.id
        ORDER BY m.name ASC
        LIMIT $limit
    ");
    $stmt->execute([$search, $search, $search]);
}

$results = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Format results
$out = array_map(function($r) {
    return [
        'id' => (int)$r['id'],
        'name' => $r['name'],
        'generic_name' => $r['generic_name'],
        'barcode' => $r['barcode'],
        'selling_price' => (float)$r['selling_price'],
        'stock' => (int)$r['stock'],
        'batch_id' => (int)$r['batch_id'],
        'batch_number' => $r['batch_number'],
        'requires_prescription' => (bool)$r['requires_prescription'],
    ];
}, $results);

header('Content-Type: application/json');
echo json_encode($out);
