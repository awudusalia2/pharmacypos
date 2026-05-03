<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$u = $pdo->prepare("SELECT * FROM users WHERE id=?"); $u->execute([$id]); $u = $u->fetch();
if (!$u) { setFlash('error','User not found.'); header('Location: '.BASE_URL.'/modules/users/index.php'); exit; }
$pageTitle = 'Edit: '.$u['full_name']; $currentModule = 'users';
$errors = [];
$data = ['full_name'=>$u['full_name'],'email'=>$u['email'],'phone'=>$u['phone'],'role'=>$u['role'],'status'=>$u['status'],'password'=>'','password_confirm'=>''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['full_name'])) $errors[] = 'Full name required.';
    if (!in_array($data['role'], ['admin','pharmacist','cashier'])) $errors[] = 'Invalid role.';
    if ($data['password']) {
        if (strlen($data['password']) < 6) $errors[] = 'Password must be 6+ chars.';
        if ($data['password'] !== $data['password_confirm']) $errors[] = 'Passwords do not match.';
    }
    if (empty($errors)) {
        if ($data['password']) {
            $hash = password_hash($data['password'], PASSWORD_BCRYPT);
            $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=?, status=?, password_hash=? WHERE id=?")
                ->execute([$data['full_name'], $data['email']?:null, $data['phone']?:null, $data['role'], $data['status'], $hash, $id]);
        } else {
            $pdo->prepare("UPDATE users SET full_name=?, email=?, phone=?, role=?, status=? WHERE id=?")
                ->execute([$data['full_name'], $data['email']?:null, $data['phone']?:null, $data['role'], $data['status'], $id]);
        }
        setFlash('success','User updated.'); header('Location: '.BASE_URL.'/modules/users/index.php'); exit;
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-user-edit me-2 text-primary"></i>Edit User</h4>
    <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST">
    <div class="mb-3">
        <label class="form-label">Username (read-only)</label>
        <input type="text" class="form-control" value="<?= sanitize($u['username']) ?>" disabled>
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Full Name</label>
        <input type="text" name="full_name" class="form-control" value="<?= sanitize($data['full_name']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= sanitize($data['email']??'') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="tel" name="phone" class="form-control" value="<?= sanitize($data['phone']??'') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Role</label>
        <select name="role" class="form-select" required>
            <option value="cashier" <?= $data['role']==='cashier'?'selected':'' ?>>Cashier</option>
            <option value="pharmacist" <?= $data['role']==='pharmacist'?'selected':'' ?>>Pharmacist</option>
            <option value="admin" <?= $data['role']==='admin'?'selected':'' ?>>Administrator</option>
        </select>
    </div>
    <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active" <?= $data['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $data['status']==='inactive'?'selected':'' ?>>Inactive</option>
        </select>
    </div>
    <hr>
    <div class="mb-3">
        <label class="form-label">New Password (leave blank to keep current)</label>
        <input type="password" name="password" class="form-control">
    </div>
    <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password_confirm" class="form-control">
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-2"></i>Update User</button>
</form>
</div></div>
</div></div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
