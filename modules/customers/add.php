<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Add Customer';
$currentModule = 'customers';
$pdo = getDB();
$errors = [];
$data = ['name'=>'','phone'=>'','email'=>'','address'=>'','date_of_birth'=>'','gender'=>'','insurance_provider_id'=>'','insurance_number'=>'','discount_percentage'=>0,'notes'=>'','status'=>'active'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = array_map('trim', $_POST);
    if (empty($data['name'])) $errors[] = 'Customer name is required.';
    if (!empty($data['email']) && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Invalid email address.';

    if (empty($errors)) {
        $pdo->prepare("INSERT INTO customers (name,phone,email,address,date_of_birth,gender,insurance_provider_id,insurance_number,discount_percentage,notes,status) VALUES (?,?,?,?,?,?,?,?,?,?,?)")
            ->execute([$data['name'],$data['phone'],$data['email'],$data['address'],$data['date_of_birth']?:null,$data['gender'],$data['insurance_provider_id']?:null,$data['insurance_number'],(float)$data['discount_percentage'],$data['notes'],$data['status']]);
        logActivity('Add Customer','customers',$pdo->lastInsertId(),'Added: '.$data['name']);
        setFlash('success','Customer added successfully.');
        header('Location: '.BASE_URL.'/modules/customers/index.php');
        exit;
    }
}

$insurers = $pdo->query("SELECT * FROM insurance_providers WHERE status='active' ORDER BY name")->fetchAll();
include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-user-plus me-2 text-primary"></i>Add Customer</h4>
    <a href="<?= BASE_URL ?>/modules/customers/index.php" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i>Back</a>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>
<form method="POST" class="needs-validation" novalidate>
    <div class="row g-3">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Customer Information</h6></div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label required-mark">Full Name</label>
                            <input type="text" name="name" class="form-control" value="<?= sanitize($data['name']) ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control" value="<?= sanitize($data['phone']) ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?= sanitize($data['email']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Date of Birth</label>
                            <input type="date" name="date_of_birth" class="form-control" value="<?= sanitize($data['date_of_birth']) ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Gender</label>
                            <select name="gender" class="form-select">
                                <option value="">—</option>
                                <option value="male" <?= $data['gender']==='male'?'selected':'' ?>>Male</option>
                                <option value="female" <?= $data['gender']==='female'?'selected':'' ?>>Female</option>
                                <option value="other" <?= $data['gender']==='other'?'selected':'' ?>>Other</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control" rows="2"><?= sanitize($data['address']) ?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Notes</label>
                            <textarea name="notes" class="form-control" rows="2"><?= sanitize($data['notes']) ?></textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-header bg-white"><h6 class="mb-0 fw-bold">Insurance & Discount</h6></div>
                <div class="card-body">
                    <div class="mb-3">
                        <label class="form-label">Insurance Provider</label>
                        <select name="insurance_provider_id" class="form-select">
                            <option value="">— None —</option>
                            <?php foreach ($insurers as $ins): ?>
                            <option value="<?= $ins['id'] ?>" <?= $data['insurance_provider_id']==$ins['id']?'selected':'' ?>>
                                <?= sanitize($ins['name']) ?> (<?= $ins['coverage_percentage'] ?>%)
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Insurance Number</label>
                        <input type="text" name="insurance_number" class="form-control" value="<?= sanitize($data['insurance_number']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Personal Discount (%)</label>
                        <input type="number" name="discount_percentage" class="form-control" value="<?= (float)$data['discount_percentage'] ?>" min="0" max="100" step="0.01">
                        <div class="form-text">Auto-applied on POS for this customer</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="fas fa-save me-2"></i>Save Customer</button>
        </div>
    </div>
</form>
<?php include BASE_PATH . '/includes/footer.php'; ?>
