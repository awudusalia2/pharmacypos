<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Prescriptions'; $currentModule = 'prescriptions';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? '';
$where = ['1=1']; $params = [];
if ($search) { $where[] = '(c.name LIKE ? OR rx.prescription_number LIKE ? OR rx.doctor_name LIKE ?)'; $s = "%$search%"; $params = array_merge($params,[$s,$s,$s]); }
if ($status) { $where[] = 'rx.status=?'; $params[] = $status; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM prescriptions rx LEFT JOIN customers c ON c.id=rx.customer_id $wSQL")->execute($params) ? $pdo->prepare("SELECT COUNT(*) FROM prescriptions rx LEFT JOIN customers c ON c.id=rx.customer_id $wSQL")->execute($params) : 0;
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM prescriptions rx LEFT JOIN customers c ON c.id=rx.customer_id $wSQL"); $cStmt->execute($params); $total = (int)$cStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page']??1));

$stmt = $pdo->prepare(" 
    SELECT rx.*, c.name AS customer_name
    FROM prescriptions rx
    LEFT JOIN customers c ON c.id=rx.customer_id
    $wSQL ORDER BY rx.created_at DESC
    LIMIT {$pag['per_page']} OFFSET {$pag['offset']}
");
$stmt->execute($params); $rxs = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-file-medical me-2 text-primary"></i>Prescriptions</h4>
    <a href="<?= BASE_URL ?>/modules/prescriptions/add.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New Prescription</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
    <form method="GET" class="row g-2 align-items-end">
        <div class="col-md-5"><input type="text" name="search" class="form-control" placeholder="Search RX#, patient, doctor…" value="<?= sanitize($search) ?>"></div>
        <div class="col-auto">
            <select name="status" class="form-select">
                <option value="">All Status</option>
                <?php foreach(['pending'=>'Pending','dispensed'=>'Dispensed','cancelled'=>'Cancelled'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $status===$v?'selected':'' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-auto d-flex gap-2">
            <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
            <a href="?" class="btn btn-outline-secondary">Reset</a>
        </div>
    </form>
</div></div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>RX #</th><th>Patient</th><th>Doctor</th><th>Date</th><th>Valid Until</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($rxs)): ?><tr><td colspan="7" class="text-center text-muted py-4">No prescriptions found.</td></tr>
            <?php else: foreach ($rxs as $rx): ?>
            <tr>
                <td><code class="text-primary"><?= sanitize($rx['rx_number']) ?></code></td>
                <td><?= sanitize($rx['customer_name']??'Walk-in') ?></td>
                <td><?= sanitize($rx['doctor_name']) ?></td>
                <td><?= formatDate($rx['prescription_date']) ?></td>
                <td><?= $rx['valid_until'] ? formatDate($rx['valid_until']) : '—' ?></td>
                <td><span class="badge <?= ['pending'=>'bg-warning text-dark','dispensed'=>'bg-success','cancelled'=>'bg-danger'][$rx['status']]??'bg-secondary' ?>"><?= ucfirst($rx['status']) ?></span></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= BASE_URL ?>/modules/prescriptions/view.php?id=<?= $rx['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-eye"></i></a>
                        <?php if ($rx['status']==='pending'): ?>
                        <a href="<?= BASE_URL ?>/modules/sales/pos.php?rx_id=<?= $rx['id'] ?>" class="btn btn-sm btn-outline-success py-0" title="Dispense at POS"><i class="fas fa-cash-register"></i></a>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div></div>
    <div class="card-footer bg-white d-flex justify-content-between">
        <small class="text-muted">Showing <?= count($rxs) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL.'/modules/prescriptions/index.php?search='.urlencode($search).'&status='.$status) ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
