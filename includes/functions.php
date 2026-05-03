<?php
// ============================================================
// HELPER FUNCTIONS
// ============================================================

// ---- Auth ----

function isLoggedIn() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
    // Check session timeout
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
        session_unset();
        session_destroy();
        header('Location: ' . BASE_URL . '/auth/login.php?timeout=1');
        exit;
    }
    $_SESSION['last_activity'] = time();
}

function requireRole($roles) {
    requireLogin();
    if (!is_array($roles)) $roles = [$roles];
    if (!in_array($_SESSION['user_role'], $roles)) {
        header('Location: ' . BASE_URL . '/modules/dashboard/index.php?access_denied=1');
        exit;
    }
}

function currentUser() {
    return [
        'id'   => $_SESSION['user_id'] ?? null,
        'name' => $_SESSION['user_name'] ?? '',
        'role' => $_SESSION['user_role'] ?? '',
    ];
}

function hasRole($roles) {
    if (!is_array($roles)) $roles = [$roles];
    return in_array($_SESSION['user_role'] ?? '', $roles);
}

// ---- Settings ----

function getSetting($key, $default = '') {
    static $settings = null;
    if ($settings === null) {
        $pdo = getDB();
        $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
        $settings = [];
        while ($row = $stmt->fetch()) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
    }
    return $settings[$key] ?? $default;
}

// ---- Formatting ----

function formatCurrency($amount) {
    $symbol = getSetting('currency_symbol', 'GHS');
    return $symbol . number_format((float)$amount, 2);
}

function formatDate($date) {
    if (empty($date) || $date === '0000-00-00') return '—';
    return date(DISPLAY_DATE_FORMAT, strtotime($date));
}

function formatDateTime($datetime) {
    if (empty($datetime)) return '—';
    return date(DISPLAY_DATETIME_FORMAT, strtotime($datetime));
}

function sanitize($value) {
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

// ---- Number generation ----

function generateInvoiceNumber() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM sales");
    $row = $stmt->fetch();
    $nextId = ($row['max_id'] ?? 0) + 1;
    return INVOICE_PREFIX . '-' . date('Ymd') . '-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
}

function generatePONumber() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM purchase_orders");
    $row = $stmt->fetch();
    $nextId = ($row['max_id'] ?? 0) + 1;
    return PO_PREFIX . '-' . date('Ymd') . '-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
}

function generateRxNumber() {
    $pdo = getDB();
    $stmt = $pdo->query("SELECT MAX(id) AS max_id FROM prescriptions");
    $row = $stmt->fetch();
    $nextId = ($row['max_id'] ?? 0) + 1;
    return RX_PREFIX . '-' . date('Ymd') . '-' . str_pad($nextId, 5, '0', STR_PAD_LEFT);
}

// ---- Stock helpers ----

function getMedicineStock($medicine_id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT COALESCE(SUM(quantity), 0) AS stock FROM medicine_batches WHERE medicine_id = ? AND quantity > 0 AND expiry_date >= CURDATE()");
    $stmt->execute([$medicine_id]);
    return (int)$stmt->fetchColumn();
}

function getExpiringMedicines($days = null) {
    if ($days === null) $days = (int)getSetting('expiry_alert_days', EXPIRY_ALERT_DAYS);
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT mb.*, m.name AS medicine_name, m.id AS medicine_id
        FROM medicine_batches mb
        JOIN medicines m ON m.id = mb.medicine_id
        WHERE mb.expiry_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
        AND mb.quantity > 0
        ORDER BY mb.expiry_date ASC
    ");
    $stmt->execute([$days]);
    return $stmt->fetchAll();
}

function getLowStockMedicines() {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT m.*, COALESCE(SUM(mb.quantity), 0) AS current_stock
        FROM medicines m
        LEFT JOIN medicine_batches mb ON mb.medicine_id = m.id AND mb.expiry_date >= CURDATE()
        WHERE m.status = 'active'
        GROUP BY m.id
        HAVING current_stock <= m.reorder_level
        ORDER BY current_stock ASC
    ");
    return $stmt->fetchAll();
}

function getExpiredMedicines() {
    $pdo = getDB();
    $stmt = $pdo->query("
        SELECT mb.*, m.name AS medicine_name
        FROM medicine_batches mb
        JOIN medicines m ON m.id = mb.medicine_id
        WHERE mb.expiry_date < CURDATE() AND mb.quantity > 0
        ORDER BY mb.expiry_date ASC
    ");
    return $stmt->fetchAll();
}

// ---- Dashboard stats ----

function getDashboardStats() {
    $pdo = getDB();
    $stats = [];

    // Today's sales
    $stmt = $pdo->query("SELECT COUNT(*) AS count, COALESCE(SUM(total),0) AS total FROM sales WHERE DATE(sale_date) = CURDATE() AND status = 'completed'");
    $row = $stmt->fetch();
    $stats['today_sales_count'] = $row['count'];
    $stats['today_sales_total'] = $row['total'];

    // This month
    $stmt = $pdo->query("SELECT COALESCE(SUM(total),0) AS total FROM sales WHERE MONTH(sale_date)=MONTH(CURDATE()) AND YEAR(sale_date)=YEAR(CURDATE()) AND status='completed'");
    $stats['month_sales_total'] = $stmt->fetchColumn();

    // Total medicines
    $stats['total_medicines'] = $pdo->query("SELECT COUNT(*) FROM medicines WHERE status='active'")->fetchColumn();

    // Low stock
    $stats['low_stock'] = count(getLowStockMedicines());

    // Expiring soon
    $stats['expiring_soon'] = count(getExpiringMedicines());

    // Expired
    $stats['expired'] = count(getExpiredMedicines());

    // Total customers
    $stats['total_customers'] = $pdo->query("SELECT COUNT(*) FROM customers WHERE status='active'")->fetchColumn();

    // Pending prescriptions
    $stats['pending_prescriptions'] = $pdo->query("SELECT COUNT(*) FROM prescriptions WHERE status='pending'")->fetchColumn();

    return $stats;
}

// ---- Activity log ----

function logActivity($action, $module = '', $reference_id = null, $description = '') {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        INSERT INTO activity_logs (user_id, action, module, reference_id, description, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $_SESSION['user_id'] ?? null,
        $action,
        $module,
        $reference_id,
        $description,
        $_SERVER['REMOTE_ADDR'] ?? ''
    ]);
}

// ---- Flash messages ----

function setFlash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function getFlash() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function showFlash() {
    $flash = getFlash();
    if ($flash) {
        $type = $flash['type'] === 'success' ? 'success' : ($flash['type'] === 'error' ? 'danger' : $flash['type']);
        echo '<div class="alert alert-' . sanitize($type) . ' alert-dismissible fade show" role="alert">';
        echo sanitize($flash['message']);
        echo '<button type="button" class="btn-close" data-bs-dismiss="alert"></button>';
        echo '</div>';
    }
}

// ---- Pagination ----

function paginate($total, $page, $perPage = RECORDS_PER_PAGE) {
    $totalPages = (int)ceil($total / $perPage);
    $page = max(1, min($page, $totalPages));
    return [
        'total'       => $total,
        'per_page'    => $perPage,
        'current'     => $page,
        'total_pages' => $totalPages,
        'offset'      => ($page - 1) * $perPage,
    ];
}

function renderPagination($pagination, $baseUrl) {
    if ($pagination['total_pages'] <= 1) return '';
    $html = '<nav><ul class="pagination pagination-sm mb-0">';
    $html .= '<li class="page-item' . ($pagination['current'] <= 1 ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $baseUrl . '&page=' . ($pagination['current'] - 1) . '">«</a></li>';
    for ($i = 1; $i <= $pagination['total_pages']; $i++) {
        $html .= '<li class="page-item' . ($i === $pagination['current'] ? ' active' : '') . '">';
        $html .= '<a class="page-link" href="' . $baseUrl . '&page=' . $i . '">' . $i . '</a></li>';
    }
    $html .= '<li class="page-item' . ($pagination['current'] >= $pagination['total_pages'] ? ' disabled' : '') . '">';
    $html .= '<a class="page-link" href="' . $baseUrl . '&page=' . ($pagination['current'] + 1) . '">»</a></li>';
    $html .= '</ul></nav>';
    return $html;
}

// ---- Batch deduction (FEFO - First Expire First Out) ----

function deductBatchStock($medicine_id, $quantity_needed) {
    $pdo = getDB();
    $stmt = $pdo->prepare("
        SELECT id, quantity FROM medicine_batches
        WHERE medicine_id = ? AND quantity > 0 AND expiry_date >= CURDATE()
        ORDER BY expiry_date ASC
    ");
    $stmt->execute([$medicine_id]);
    $batches = $stmt->fetchAll();

    $deductions = [];
    foreach ($batches as $batch) {
        if ($quantity_needed <= 0) break;
        $deduct = min($batch['quantity'], $quantity_needed);
        $deductions[] = ['batch_id' => $batch['id'], 'deduct' => $deduct];
        $quantity_needed -= $deduct;
    }

    if ($quantity_needed > 0) return false; // Not enough stock

    foreach ($deductions as $d) {
        $pdo->prepare("UPDATE medicine_batches SET quantity = quantity - ? WHERE id = ?")->execute([$d['deduct'], $d['batch_id']]);
    }
    return $deductions;
}
