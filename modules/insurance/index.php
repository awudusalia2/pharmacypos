<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pageTitle = 'Insurance Providers'; $currentModule = 'insurance';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$where = ['1=1']; $params = [];
if ($search) { $where[] = "name LIKE ?"; $params[] = "%$search%"; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM insurance_providers $wSQL")->execute($params)?$pdo->prepare("SELECT COUNT(*) FROM insurance_providers $wSQL")->fetchColumn():0;
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM insurance_providers $wSQL"); $cStmt->execute($params); $total = (int)$cStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page']??1));

$stmt = $pdo->prepare("SELECT * FROM insurance_providers $wSQL ORDER BY name LIMIT {$pag['per_page']} OFFSET {$pag['offset']}");
$stmt->execute($params); $ins = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-shield-alt me-2 text-primary"></i>Insurance Providers</h4>
    <a href="<?= BASE_URL ?>/modules/insurance/add.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New Provider</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
<form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search…" value="<?= sanitize($search) ?>"></div>
    <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
    <a href="?" class="btn btn-outline-secondary">Reset</a>
</form></div></div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Contact Person</th><th>Phone</th><th>Email</th><th>Coverage %</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($ins)): ?><tr><td colspan="7" class="text-center text-muted py-4">No insurance providers.</td></tr>
            <?php else: foreach ($ins as $i): ?>
            <tr>
                <td class="fw-semibold"><?= sanitize($i['name']) ?></td>
                <td><?= sanitize($i['contact_person']??'—') ?></td>
                <td class="small text-muted"><?= sanitize($i['phone']??'—') ?></td>
                <td class="small text-muted"><?= sanitize($i['email']??'—') ?></td>
                <td><?= $i['coverage_percentage'] ?>%</td>
                <td><span class="badge <?= $i['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst($i['status']) ?></span></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= BASE_URL ?>/modules/insurance/edit.php?id=<?= $i['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-edit"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div></div>
    <div class="card-footer bg-white d-flex justify-content-between">
        <small class="text-muted">Showing <?= count($ins) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL.'/modules/insurance/index.php?search='.urlencode($search)) ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
