<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$po = $pdo->prepare("SELECT * FROM purchase_orders WHERE id=? AND status='pending'"); $po->execute([$id]); $po = $po->fetch();
if (!$po) { setFlash('error','PO not found or already received.'); header('Location: '.BASE_URL.'/modules/purchases/index.php'); exit; }

$items = $pdo->prepare("SELECT * FROM purchase_order_items WHERE po_id=?"); $items->execute([$id]); $items = $items->fetchAll();
$pageTitle = 'Receive: '.$po['po_number']; $currentModule = 'purchases';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $receivedItems = $_POST['items'] ?? [];
    $pdo->beginTransaction();
    try {
        foreach ($receivedItems as $itemId => $data) {
            $qtyReceived = (int)$data['quantity_received'];
            if ($qtyReceived <= 0) continue;
            $item = array_values(array_filter($items, fn($i) => $i['id'] == $itemId))[0] ?? null;
            if (!$item) continue;

            // Update PO item
            $pdo->prepare("UPDATE purchase_order_items SET quantity_received=? WHERE id=?")->execute([$qtyReceived, $itemId]);

            // Add to stock batch
            if ($item['medicine_id']) {
                $pdo->prepare("INSERT INTO medicine_batches (medicine_id, batch_number, quantity, cost_price, selling_price, expiry_date, supplier_id, purchase_order_id) VALUES (?,?,?,?,?,?,?,?)")
                    ->execute([$item['medicine_id'], $item['batch_number']??'RCV-'.date('Ymd'), $qtyReceived, (float)$data['cost_price'], (float)$data['selling_price'], $data['expiry_date']?:null, $po['supplier_id'], $id]);
            }
        }
        $pdo->prepare("UPDATE purchase_orders SET status='received', received_date=CURDATE() WHERE id=?")->execute([$id]);
        $pdo->commit();
        logActivity('Receive PO','purchases',$id,'Received: '.$po['po_number']);
        setFlash('success','Stock received and added to inventory.');
        header('Location: '.BASE_URL.'/modules/purchases/view.php?id='.$id);
        exit;
    } catch (Exception $e) {
        $pdo->rollBack();
        $errors[] = $e->getMessage();
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-box me-2 text-success"></i>Receive Stock: <?= sanitize($po['po_number']) ?></h4>
    <a href="<?= BASE_URL ?>/modules/purchases/view.php?id=<?= $id ?>" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>
<div class="alert alert-info"><i class="fas fa-info-circle me-1"></i>Enter actual quantities received for each item. The stock will be added to the inventory batches.</div>
<form method="POST">
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table mb-0">
                <thead class="table-light"><tr><th>Medicine</th><th>Batch #</th><th>Ordered</th><th>Qty Received</th><th>Cost Price</th><th>Selling Price</th><th>Expiry Date</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                <tr>
                    <td class="fw-semibold"><?= sanitize($item['medicine_name']) ?></td>
                    <td>
                        <input type="text" name="items[<?= $item['id'] ?>][batch_number]" class="form-control form-control-sm" value="<?= sanitize($item['batch_number']??'') ?>" placeholder="Batch #">
                    </td>
                    <td class="fw-bold"><?= $item['quantity_ordered'] ?></td>
                    <td>
                        <input type="number" name="items[<?= $item['id'] ?>][quantity_received]" class="form-control form-control-sm" min="0" max="<?= $item['quantity_ordered'] ?>" value="<?= $item['quantity_ordered'] ?>">
                    </td>
                    <td>
                        <div class="input-group input-group-sm"><span class="input-group-text">GHS</span>
                        <input type="number" name="items[<?= $item['id'] ?>][cost_price]" class="form-control" step="0.01" value="<?= $item['cost_price'] ?>"></div>
                    </td>
                    <td>
                        <div class="input-group input-group-sm"><span class="input-group-text">GHS</span>
                        <input type="number" name="items[<?= $item['id'] ?>][selling_price]" class="form-control" step="0.01" value="<?= $item['selling_price'] ?>"></div>
                    </td>
                    <td>
                        <input type="date" name="items[<?= $item['id'] ?>][expiry_date]" class="form-control form-control-sm" value="<?= $item['expiry_date'] ?: '' ?>">
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="card-footer bg-white">
        <button type="submit" class="btn btn-success px-4"><i class="fas fa-check me-2"></i>Confirm Receipt & Add to Stock</button>
    </div>
</div>
</form>
<?php include BASE_PATH . '/includes/footer.php'; ?>
