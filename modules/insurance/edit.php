<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$i = $pdo->prepare("SELECT * FROM insurance_providers WHERE id=?"); $i->execute([$id]); $i = $i->fetch();
if (!$i) { setFlash('error','Provider not found.'); header('Location: '.BASE_URL.'/modules/insurance/index.php'); exit; }
$pageTitle = 'Edit: '.$i['name']; $currentModule = 'insurance';
$errors = [];
$data = $i;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['name'])) $errors[] = 'Name required.';
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL) && !empty($data['email'])) $errors[] = 'Invalid email.';
    $cov = (int)$data['coverage_percentage'];
    if ($cov < 0 || $cov > 100) $errors[] = 'Coverage must be 0-100%.';
    if (empty($errors)) {
        $pdo->prepare("UPDATE insurance_providers SET name=?, contact_person=?, phone=?, email=?, coverage_percentage=?, status=? WHERE id=?")
            ->execute([$data['name'], $data['contact_person']?:null, $data['phone']?:null, $data['email']?:null, $cov, $data['status'], $id]);
        setFlash('success','Provider updated.'); header('Location: '.BASE_URL.'/modules/insurance/index.php'); exit;
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-edit me-2 text-primary"></i>Edit Insurance Provider</h4>
    <a href="<?= BASE_URL ?>/modules/insurance/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<div class="row justify-content-center"><div class="col-md-6">
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST">
    <div class="mb-3">
        <label class="form-label required-mark">Provider Name</label>
        <input type="text" name="name" class="form-control" value="<?= sanitize($data['name']) ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Contact Person</label>
        <input type="text" name="contact_person" class="form-control" value="<?= sanitize($data['contact_person']??'') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Phone</label>
        <input type="tel" name="phone" class="form-control" value="<?= sanitize($data['phone']??'') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" value="<?= sanitize($data['email']??'') ?>">
    </div>
    <div class="mb-3">
        <label class="form-label required-mark">Coverage %</label>
        <input type="number" name="coverage_percentage" class="form-control" min="0" max="100" value="<?= $data['coverage_percentage'] ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Status</label>
        <select name="status" class="form-select">
            <option value="active" <?= $data['status']==='active'?'selected':'' ?>>Active</option>
            <option value="inactive" <?= $data['status']==='inactive'?'selected':'' ?>>Inactive</option>
        </select>
    </div>
    <button type="submit" class="btn btn-primary w-100"><i class="fas fa-save me-2"></i>Update</button>
</form>
</div></div>
</div></div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
