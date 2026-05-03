<?php
$currentModule = $currentModule ?? '';
function navLink($label, $href, $icon, $module, $current) {
    $active = $module === $current ? 'active' : '';
    return '<li class="nav-item"><a class="nav-link ' . $active . '" href="' . $href . '"><i class="' . $icon . ' me-2 nav-icon"></i>' . $label . '</a></li>';
}
?>
<div id="sidebar-wrapper" class="sidebar-nav bg-dark text-white">
    <!-- Brand -->
    <div class="sidebar-brand d-flex align-items-center px-3 py-3 border-bottom border-secondary">
        <i class="fas fa-prescription-bottle-medical me-2 text-primary fs-5"></i>
        <span class="fw-bold text-white fs-6">PharmaCare POS</span>
    </div>

    <ul class="nav flex-column px-2 py-2">
        <?= navLink('Dashboard', BASE_URL . '/modules/dashboard/index.php', 'fas fa-tachometer-alt', 'dashboard', $currentModule) ?>

        <li class="nav-section-label mt-2">Sales</li>
        <?= navLink('POS Terminal', BASE_URL . '/modules/sales/pos.php', 'fas fa-cash-register', 'pos', $currentModule) ?>
        <?= navLink('Sales History', BASE_URL . '/modules/sales/history.php', 'fas fa-receipt', 'sales', $currentModule) ?>
        <?= navLink('Prescriptions', BASE_URL . '/modules/prescriptions/index.php', 'fas fa-file-medical', 'prescriptions', $currentModule) ?>

        <li class="nav-section-label mt-2">Inventory</li>
        <?= navLink('Medicines', BASE_URL . '/modules/inventory/index.php', 'fas fa-pills', 'inventory', $currentModule) ?>
        <?= navLink('Expiry Tracking', BASE_URL . '/modules/reports/expiry.php', 'fas fa-calendar-times', 'expiry', $currentModule) ?>

        <li class="nav-section-label mt-2">Procurement</li>
        <?= navLink('Suppliers', BASE_URL . '/modules/suppliers/index.php', 'fas fa-truck', 'suppliers', $currentModule) ?>
        <?= navLink('Purchase Orders', BASE_URL . '/modules/purchases/index.php', 'fas fa-file-invoice', 'purchases', $currentModule) ?>

        <li class="nav-section-label mt-2">Customers</li>
        <?= navLink('Customers', BASE_URL . '/modules/customers/index.php', 'fas fa-users', 'customers', $currentModule) ?>
        <?= navLink('Insurance', BASE_URL . '/modules/insurance/index.php', 'fas fa-shield-alt', 'insurance', $currentModule) ?>

        <li class="nav-section-label mt-2">Reports</li>
        <?= navLink('Sales Report', BASE_URL . '/modules/reports/sales.php', 'fas fa-chart-line', 'report_sales', $currentModule) ?>
        <?= navLink('Inventory Report', BASE_URL . '/modules/reports/inventory.php', 'fas fa-boxes', 'report_inventory', $currentModule) ?>
        <?= navLink('Expiry Report', BASE_URL . '/modules/reports/expiry.php', 'fas fa-exclamation-triangle', 'report_expiry', $currentModule) ?>

        <?php if (hasRole(['admin'])): ?>
        <li class="nav-section-label mt-2">Administration</li>
        <?= navLink('Users', BASE_URL . '/modules/users/index.php', 'fas fa-user-cog', 'users', $currentModule) ?>
        <?= navLink('Settings', BASE_URL . '/modules/settings/index.php', 'fas fa-cog', 'settings', $currentModule) ?>
        <?php endif; ?>
    </ul>

    <div class="px-3 py-2 mt-auto border-top border-secondary sidebar-footer">
        <small class="text-muted">v<?= APP_VERSION ?> · <?= date('D, M j') ?></small>
    </div>
</div>
