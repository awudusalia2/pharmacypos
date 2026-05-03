<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$u = $pdo->prepare("SELECT * FROM users WHERE id=?"); $u->execute([$id]); $u = $u->fetch();
if (!$u) { setFlash('error','User not found.'); header('Location: '.BASE_URL.'/modules/users/index.php'); exit; }
$pageTitle = 'Profile: '.$u['full_name']; $currentModule = 'users';
$errors = []; $data = ['current_password'=>'','new_password'=>'','password_confirm'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['current_password'])) $errors[] = 'Current password required.';
    else if (!password_verify($data['current_password'], $u['password_hash'])) $errors[] = 'Current password incorrect.';
    if (empty($data['new_password'])) $errors[] = 'New password required.';
    else if (strlen($data['new_password']) < 6) $errors[] = 'Password must be 6+ chars.';
    if ($data['new_password'] !== $data['password_confirm']) $errors[] = 'Passwords do not match.';
    if (empty($errors)) {
        $hash = password_hash($data['new_password'], PASSWORD_BCRYPT);
        $pdo->prepare("UPDATE users SET password_hash=? WHERE id=?")->execute([$hash, $id]);
        setFlash('success','Password changed.'); header('Location: '.BASE_URL.'/modules/users/profile.php?id='.$id); exit;
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-user me-2 text-primary"></i>My Profile</h4>
</div>

<div class="row g-3">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0 fw-bold">User Information</h6></div>
        <div class="card-body">
            <table class="table table-sm table-borderless">
                <tr><td class="text-muted">Name:</td><td class="fw-semibold"><?= sanitize($u['full_name']) ?></td></tr>
                <tr><td class="text-muted">Username:</td><td><code><?= sanitize($u['username']) ?></code></td></tr>
                <tr><td class="text-muted">Email:</td><td><?= sanitize($u['email']??'—') ?></td></tr>
                <tr><td class="text-muted">Phone:</td><td><?= sanitize($u['phone']??'—') ?></td></tr>
                <tr><td class="text-muted">Role:</td><td><span class="badge bg-secondary"><?= ucfirst($u['role']) ?></span></td></tr>
                <tr><td class="text-muted">Created:</td><td><?= formatDateTime($u['created_at']) ?></td></tr>
                <tr><td class="text-muted">Last Login:</td><td><?= $u['last_login'] ? formatDateTime($u['last_login']) : '—' ?></td></tr>
            </table>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0 fw-bold">Change Password</h6></div>
        <div class="card-body">
            <?php foreach ($errors as $e): ?><div class="alert alert-danger small"><?= sanitize($e) ?></div><?php endforeach; ?>
            <form method="POST">
                <div class="mb-3">
                    <label class="form-label required-mark small">Current Password</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label required-mark small">New Password</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label required-mark small">Confirm New Password</label>
                    <input type="password" name="password_confirm" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-2"></i>Update Password</button>
            </form>
        </div></div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
