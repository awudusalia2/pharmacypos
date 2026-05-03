<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? sanitize($pageTitle) . ' — ' : '' ?><?= sanitize(getSetting('pharmacy_name', APP_NAME)) ?></title>
    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="<?= BASE_URL ?>/assets/css/style.css" rel="stylesheet">
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <!-- Custom JS -->
    <script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</head>
<body class="bg-light">
<div class="d-flex" id="wrapper">
    <!-- Sidebar -->
    <?php include BASE_PATH . '/includes/sidebar.php'; ?>

    <!-- Page Content -->
    <div id="page-content-wrapper" class="flex-grow-1">
        <!-- Top Navbar -->
        <nav class="navbar navbar-expand-lg navbar-dark bg-primary px-3 py-2 shadow-sm">
            <button class="btn btn-sm btn-outline-light me-3" id="sidebarToggle">
                <i class="fas fa-bars"></i>
            </button>
            <span class="navbar-brand mb-0 h6 fw-bold">
                <i class="fas fa-pills me-2"></i><?= sanitize(getSetting('pharmacy_name', APP_NAME)) ?>
            </span>
            <div class="ms-auto d-flex align-items-center gap-3">
                <!-- Alerts dropdown -->
                <?php
                $expiringCount = count(getExpiringMedicines());
                $lowStockCount = count(getLowStockMedicines());
                $alertTotal = $expiringCount + $lowStockCount;
                ?>
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-light position-relative" data-bs-toggle="dropdown">
                        <i class="fas fa-bell"></i>
                        <?php if ($alertTotal > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger"><?= $alertTotal ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="dropdown-menu dropdown-menu-end" style="min-width:280px">
                        <h6 class="dropdown-header">Alerts</h6>
                        <?php if ($expiringCount > 0): ?>
                        <a class="dropdown-item text-warning" href="<?= BASE_URL ?>/modules/reports/expiry.php">
                            <i class="fas fa-clock me-2"></i><?= $expiringCount ?> medicine(s) expiring soon
                        </a>
                        <?php endif; ?>
                        <?php if ($lowStockCount > 0): ?>
                        <a class="dropdown-item text-danger" href="<?= BASE_URL ?>/modules/inventory/index.php?filter=low_stock">
                            <i class="fas fa-box-open me-2"></i><?= $lowStockCount ?> item(s) low in stock
                        </a>
                        <?php endif; ?>
                        <?php if ($alertTotal === 0): ?>
                        <span class="dropdown-item text-muted">No alerts</span>
                        <?php endif; ?>
                    </div>
                </div>
                <!-- User menu -->
                <div class="dropdown">
                    <button class="btn btn-sm btn-outline-light dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="fas fa-user-circle me-1"></i><?= sanitize($_SESSION['user_name'] ?? 'User') ?>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><span class="dropdown-item-text text-muted small"><?= sanitize(ucfirst($_SESSION['user_role'] ?? '')) ?></span></li>
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="<?= BASE_URL ?>/modules/users/profile.php"><i class="fas fa-user me-2"></i>My Profile</a></li>
                        <li><a class="dropdown-item text-danger" href="<?= BASE_URL ?>/auth/logout.php"><i class="fas fa-sign-out-alt me-2"></i>Logout</a></li>
                    </ul>
                </div>
            </div>
        </nav>

        <!-- Flash Messages -->
        <div class="px-4 pt-3">
            <?php showFlash(); ?>
        </div>

        <!-- Main content area -->
        <div class="container-fluid px-4 py-3">
