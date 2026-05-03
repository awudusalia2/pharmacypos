<?php
// ============================================================
// APPLICATION CONFIGURATION
// ============================================================

define('APP_NAME', 'PharmaCare POS');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/pharmacypos');
define('BASE_PATH', dirname(__DIR__));

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour in seconds

// Date/time
define('DATE_FORMAT', 'Y-m-d');
define('DATETIME_FORMAT', 'Y-m-d H:i:s');
define('DISPLAY_DATE_FORMAT', 'M d, Y');
define('DISPLAY_DATETIME_FORMAT', 'M d, Y h:i A');

// Invoice/PO number prefix
define('INVOICE_PREFIX', 'INV');
define('PO_PREFIX', 'PO');
define('RX_PREFIX', 'RX');

// Alerts
define('EXPIRY_ALERT_DAYS', 90);
define('LOW_STOCK_ALERT', 10);

// Pagination
define('RECORDS_PER_PAGE', 20);

// Timezone
date_default_timezone_set('Asia/Manila');

// Start session if not started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once BASE_PATH . '/config/database.php';
require_once BASE_PATH . '/includes/functions.php';
