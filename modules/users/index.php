<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pageTitle = 'Users'; $currentModule = 'users';
$pdo = getDB();

$search = trim($_GET['search'] ?? '');
$where = ['1=1']; $params = [];
if ($search) { $where[] = "(full_name LIKE ? OR username LIKE ?)"; $s = "%$search%"; $params = [$s, $s]; }
$wSQL = 'WHERE '.implode(' AND ',$where);

$total = (int)$pdo->prepare("SELECT COUNT(*) FROM users $wSQL")->execute($params)?$pdo->prepare("SELECT COUNT(*) FROM users $wSQL")->fetchColumn():0;
$cStmt = $pdo->prepare("SELECT COUNT(*) FROM users $wSQL"); $cStmt->execute($params); $total = (int)$cStmt->fetchColumn();
$pag = paginate($total, (int)($_GET['page']??1));

$stmt = $pdo->prepare("SELECT * FROM users $wSQL ORDER BY created_at DESC LIMIT {$pag['per_page']} OFFSET {$pag['offset']}");
$stmt->execute($params); $users = $stmt->fetchAll();

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-users me-2 text-primary"></i>Users</h4>
    <a href="<?= BASE_URL ?>/modules/users/add.php" class="btn btn-primary"><i class="fas fa-plus me-1"></i>New User</a>
</div>

<div class="card border-0 shadow-sm mb-3"><div class="card-body py-2">
<form method="GET" class="row g-2 align-items-end">
    <div class="col-md-4"><input type="text" name="search" class="form-control" placeholder="Search name or username…" value="<?= sanitize($search) ?>"></div>
    <div class="col-auto d-flex gap-2">
        <button class="btn btn-primary"><i class="fas fa-search me-1"></i>Search</button>
        <a href="?" class="btn btn-outline-secondary">Reset</a>
    </div>
</form></div></div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0"><div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light"><tr><th>Name</th><th>Username</th><th>Role</th><th>Email</th><th>Phone</th><th>Last Login</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            <?php if (empty($users)): ?><tr><td colspan="8" class="text-center text-muted py-4">No users.</td></tr>
            <?php else: foreach ($users as $u): ?>
            <tr>
                <td class="fw-semibold"><?= sanitize($u['full_name']) ?></td>
                <td><code><?= sanitize($u['username']) ?></code></td>
                <td><span class="badge bg-secondary"><?= ucfirst($u['role']) ?></span></td>
                <td class="small text-muted"><?= sanitize($u['email']??'—') ?></td>
                <td class="small text-muted"><?= sanitize($u['phone']??'—') ?></td>
                <td class="small text-muted"><?= $u['last_login'] ? formatDateTime($u['last_login']) : '—' ?></td>
                <td><span class="badge <?= $u['status']==='active'?'bg-success':'bg-secondary' ?>"><?= ucfirst($u['status']) ?></span></td>
                <td>
                    <div class="d-flex gap-1">
                        <a href="<?= BASE_URL ?>/modules/users/edit.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-primary py-0"><i class="fas fa-edit"></i></a>
                        <a href="<?= BASE_URL ?>/modules/users/profile.php?id=<?= $u['id'] ?>" class="btn btn-sm btn-outline-secondary py-0"><i class="fas fa-eye"></i></a>
                    </div>
                </td>
            </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div></div>
    <div class="card-footer bg-white d-flex justify-content-between">
        <small class="text-muted">Showing <?= count($users) ?> of <?= $total ?></small>
        <?= renderPagination($pag, BASE_URL.'/modules/users/index.php?search='.urlencode($search)) ?>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
