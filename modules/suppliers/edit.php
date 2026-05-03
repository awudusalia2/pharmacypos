<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin','pharmacist']);
$pdo = getDB();
$id = (int)($_GET['id'] ?? 0);
$s = $pdo->prepare("SELECT * FROM suppliers WHERE id=?"); $s->execute([$id]); $s = $s->fetch();
if (!$s) { setFlash('error','Not found.'); header('Location: '.BASE_URL.'/modules/suppliers/index.php'); exit; }
$pageTitle = 'Edit: '.$s['name']; $currentModule = 'suppliers';
$errors = []; $data = $s;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['name'])) $errors[] = 'Name required.';
    if (empty($errors)) {
        $pdo->prepare("UPDATE suppliers SET name=?,contact_person=?,phone=?,email=?,address=?,tax_number=?,status=? WHERE id=?")
            ->execute([$data['name'],$data['contact_person'],$data['phone'],$data['email'],$data['address'],$data['tax_number'],$data['status'],$id]);
        setFlash('success','Supplier updated.'); header('Location: '.BASE_URL.'/modules/suppliers/index.php'); exit;
    }
}
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-edit me-2"></i>Edit Supplier</h4>
    <a href="<?= BASE_URL ?>/modules/suppliers/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>
<div class="row justify-content-center"><div class="col-md-8">
<div class="card border-0 shadow-sm"><div class="card-body">
<form method="POST" class="needs-validation" novalidate>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label required-mark">Company Name</label><input type="text" name="name" class="form-control" value="<?= sanitize($data['name']) ?>" required></div>
        <div class="col-md-6"><label class="form-label">Contact Person</label><input type="text" name="contact_person" class="form-control" value="<?= sanitize($data['contact_person']??'') ?>"></div>
        <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="phone" class="form-control" value="<?= sanitize($data['phone']??'') ?>"></div>
        <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" class="form-control" value="<?= sanitize($data['email']??'') ?>"></div>
        <div class="col-md-6"><label class="form-label">Tax/VAT Number</label><input type="text" name="tax_number" class="form-control" value="<?= sanitize($data['tax_number']??'') ?>"></div>
        <div class="col-md-6"><label class="form-label">Status</label><select name="status" class="form-select"><option value="active" <?= $data['status']==='active'?'selected':'' ?>>Active</option><option value="inactive" <?= $data['status']==='inactive'?'selected':'' ?>>Inactive</option></select></div>
        <div class="col-12"><label class="form-label">Address</label><textarea name="address" class="form-control" rows="2"><?= sanitize($data['address']??'') ?></textarea></div>
        <div class="col-12"><button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Update</button></div>
    </div>
</form>
</div></div>
</div></div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
