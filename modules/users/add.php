<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pageTitle = 'Add User'; $currentModule = 'users';
$pdo = getDB();
$errors = [];
$data = ['full_name'=>'','username'=>'','password'=>'','password_confirm'=>'','email'=>'','phone'=>'','role'=>'cashier','status'=>'active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['full_name'])) $errors[] = 'Full name required.';
    if (empty($data['username'])) $errors[] = 'Username required.';
    if (strlen($data['username']) < 3) $errors[] = 'Username must be 3+ chars.';
    if (empty($data['password'])) $errors[] = 'Password required.';
    if (strlen($data['password']) < 6) $errors[] = 'Password must be 6+ chars.';
    if ($data['password'] !== $data['password_confirm']) $errors[] = 'Passwords do not match.';
    if (!in_array($data['role'], ['admin','pharmacist','cashier'])) $errors[] = 'Invalid role.';

    $existing = $pdo->prepare("SELECT id FROM users WHERE username=?"); $existing->execute([$data['username']]); 
    if ($existing->fetch()) $errors[] = 'Username already exists.';

    if (empty($errors)) {
        $hash = password_hash($data['password'], PASSWORD_BCRYPT);
        $pdo->prepare("INSERT INTO users (full_name, username, password_hash, email, phone, role, status) VALUES (?,?,?,?,?,?,?)")
            ->execute([$data['full_name'], $data['username'], $hash, $data['email']?:null, $data['phone']?:null, $data['role'], $data['status']]);
        $uid = $pdo->lastInsertId();
        logActivity('Add User','users',$uid,"User: {$data['username']}");
        setFlash('success','User created.'); header('Location: '.BASE_URL.'/modules/users/index.php'); exit;
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-user-plus me-2 text-primary"></i>Add User</h4>
    <a href="<?= BASE_URL ?>/modules/users/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" class="needs-validation" novalidate>
    <div class="mb-3">
        <label class="form-label required-mark">Full Name</label>
        <input type="text" name="full_name" class="form-control" value="<?= sanitize($data['full_name']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Username</label>
        <input type="text" name="username" class="form-control" value="<?= sanitize($data['username']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Password</label>
        <input type="password" name="password" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Confirm Password</label>
        <input type="password" name="password_confirm" class="form-control" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= sanitize($data['email']) ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="tel" name="phone" class="form-control" value="<?= sanitize($data['phone']) ?>">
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
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-2"></i>Create User</button>
</form>
</div></div>
</div></div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
