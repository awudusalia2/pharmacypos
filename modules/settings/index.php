<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin(); requireRole(['admin']);
$pageTitle = 'Settings'; $currentModule = 'settings';
$pdo = getDB();

$settings = [];
$rows = $pdo->query("SELECT * FROM settings")->fetchAll();
foreach ($rows as $r) {
    if (isset($r['setting_key'])) {
        $settings[$r['setting_key']] = $r['setting_value'] ?? '';
    }
}

$logoFile = BASE_PATH . '/assets/images/logo.png';
$logoWebPath = BASE_URL . '/assets/images/logo.png';
$logoExists = file_exists($logoFile);
$logoVersion = $logoExists ? filemtime($logoFile) : time();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_FILES['logo_file']) && (($_FILES['logo_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE)) {
        if (($_FILES['logo_file']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
            $errors[] = 'Logo upload failed. Please try again.';
        } else {
            $ext = strtolower(pathinfo($_FILES['logo_file']['name'] ?? '', PATHINFO_EXTENSION));
            $allowed = ['png', 'jpg', 'jpeg', 'gif', 'webp'];
            if (!in_array($ext, $allowed, true)) {
                $errors[] = 'Invalid logo file type. Allowed: png, jpg, jpeg, gif, webp.';
            } else {
                $imagesDir = dirname($logoFile);
                if (!is_dir($imagesDir)) {
                    mkdir($imagesDir, 0755, true);
                }
                if (!move_uploaded_file($_FILES['logo_file']['tmp_name'], $logoFile)) {
                    $errors[] = 'Unable to save uploaded logo file.';
                } else {
                    $logoExists = true;
                    $logoVersion = filemtime($logoFile);
                }
            }
        }
    }

    $updates = [
        'pharmacy_name'=>$_POST['pharmacy_name']??'',
        'pharmacy_address'=>$_POST['pharmacy_address']??'',
        'pharmacy_phone'=>$_POST['pharmacy_phone']??'',
        'pharmacy_email'=>$_POST['pharmacy_email']??'',
        'tax_percentage'=>(float)($_POST['tax_percentage']??0),
        'receipt_footer'=>$_POST['receipt_footer']??'',
    ];
    if (empty($errors)) {
        foreach ($updates as $k=>$v) {
            $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value=?")->execute([$k,$v,$v]);
        }
        logActivity('Settings Update','settings',0,'Settings saved');
        setFlash('success','Settings saved.');
        header('Location: ?'); exit;
    }
}

include BASE_PATH . '/includes/header.php';
?>
<div class="page-header">
    <h4><i class="fas fa-cog me-2 text-primary"></i>Settings</h4>
</div>
<?php foreach ($errors as $e): ?><div class="alert alert-danger"><?= sanitize($e) ?></div><?php endforeach; ?>

<div class="row">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0 fw-bold">Pharmacy Information</h6></div>
        <div class="card-body">
<form method="POST" enctype="multipart/form-data">
    <div class="mb-3">
        <label class="form-label required-mark">Pharmacy Name</label>
        <input type="text" name="pharmacy_name" class="form-control" value="<?= sanitize($settings['pharmacy_name']??'') ?>" required>
    </div>
    <div class="mb-3">
        <label class="form-label">Address</label>
        <textarea name="pharmacy_address" class="form-control" rows="2"><?= sanitize($settings['pharmacy_address']??'') ?></textarea>
    </div>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label">Phone</label>
            <input type="tel" name="pharmacy_phone" class="form-control" value="<?= sanitize($settings['pharmacy_phone']??'') ?>">
        </div>
        <div class="col-md-6">
            <label class="form-label">Email</label>
            <input type="email" name="pharmacy_email" class="form-control" value="<?= sanitize($settings['pharmacy_email']??'') ?>">
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Logo Upload</label>
        <input type="file" name="logo_file" class="form-control" accept=".png,.jpg,.jpeg,.gif,.webp">
        <small class="text-muted">Upload an image file. It will replace the login logo and favicon.</small>
        <?php if ($logoExists): ?><br><small class="text-muted">Preview: <img src="<?= sanitize($logoWebPath) ?>?v=<?= (int)$logoVersion ?>" height="40" alt="Logo"></small><?php endif; ?>
    </div>
    <hr>
    <div class="row g-3 mb-3">
        <div class="col-md-6">
            <label class="form-label required-mark">Tax Percentage</label>
            <div class="input-group">
                <input type="number" name="tax_percentage" class="form-control" step="0.01" min="0" max="100" value="<?= (float)($settings['tax_percentage']??0) ?>" required>
                <span class="input-group-text">%</span>
            </div>
        </div>
    </div>
    <div class="mb-3">
        <label class="form-label">Receipt Footer Text</label>
        <textarea name="receipt_footer" class="form-control" rows="3" placeholder="Thank you for your purchase. We appreciate your business."><?= sanitize($settings['receipt_footer']??'') ?></textarea>
    </div>
    <button type="submit" class="btn btn-primary"><i class="fas fa-save me-2"></i>Save Settings</button>
</form>
        </div></div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm"><div class="card-header bg-white"><h6 class="mb-0 fw-bold">System Info</h6></div>
        <div class="card-body small">
            <table class="table table-sm table-borderless">
                <tr><td class="text-muted">App Name:</td><td class="fw-semibold">Pharmacy POS</td></tr>
                <tr><td class="text-muted">Version:</td><td>1.0.0</td></tr>
                <tr><td class="text-muted">Base URL:</td><td><code><?= BASE_URL ?></code></td></tr>
                <tr><td class="text-muted">PHP Version:</td><td><?= phpversion() ?></td></tr>
                <tr><td class="text-muted">MySQL:</td><td><?php $v = $pdo->query("SELECT VERSION()")->fetchColumn(); echo sanitize($v); ?></td></tr>
            </table>
        </div></div>
    </div>
</div>
<?php include BASE_PATH . '/includes/footer.php'; ?>
