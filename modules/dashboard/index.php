<?php
require_once dirname(dirname(__DIR__)) . '/config/config.php';
requireLogin();
$pageTitle = 'Dashboard';
$currentModule = 'dashboard';

$stats = getDashboardStats();

// Sales chart data - last 7 days
$pdo = getDB();
$stmt = $pdo->query("
    SELECT DATE(sale_date) AS day, COUNT(*) AS cnt, COALESCE(SUM(total),0) AS total
    FROM sales
    WHERE sale_date >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) AND status='completed'
    GROUP BY DATE(sale_date)
    ORDER BY day ASC
");
$salesChart = $stmt->fetchAll();
$chartLabels = [];
$chartData = [];
for ($i = 6; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[] = date('M d', strtotime($date));
    $found = array_filter($salesChart, fn($r) => $r['day'] === $date);
    $chartData[] = $found ? (float)array_values($found)[0]['total'] : 0;
}

// Recent sales
$recentSales = $pdo->query("
    SELECT s.*, c.name AS customer_name, u.full_name AS cashier
    FROM sales s
    LEFT JOIN customers c ON c.id = s.customer_id
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.status = 'completed'
    ORDER BY s.created_at DESC LIMIT 8
")->fetchAll();

// Top selling medicines this month
$topMeds = $pdo->query("
    SELECT m.name, SUM(si.quantity) AS qty_sold, SUM(si.total) AS revenue
    FROM sale_items si
    JOIN medicines m ON m.id = si.medicine_id
    JOIN sales s ON s.id = si.sale_id
    WHERE MONTH(s.sale_date)=MONTH(CURDATE()) AND YEAR(s.sale_date)=YEAR(CURDATE()) AND s.status='completed'
    GROUP BY si.medicine_id
    ORDER BY qty_sold DESC LIMIT 5
")->fetchAll();

include BASE_PATH . '/includes/header.php';
?>

<div class="page-header">
    <h4><i class="fas fa-tachometer-alt me-2 text-primary"></i>Dashboard</h4>
    <span class="text-muted small"><i class="fas fa-calendar me-1"></i><?= date('l, F j, Y') ?></span>
</div>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-primary bg-opacity-10 text-primary"><i class="fas fa-receipt"></i></div>
                <div>
                    <div class="text-muted small">Today's Sales</div>
                    <div class="fs-5 fw-bold"><?= formatCurrency($stats['today_sales_total']) ?></div>
                    <div class="text-muted small"><?= $stats['today_sales_count'] ?> transactions</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-success bg-opacity-10 text-success"><i class="fas fa-chart-line"></i></div>
                <div>
                    <div class="text-muted small">Month Revenue</div>
                    <div class="fs-5 fw-bold"><?= formatCurrency($stats['month_sales_total']) ?></div>
                    <div class="text-muted small"><?= date('F Y') ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-info bg-opacity-10 text-info"><i class="fas fa-pills"></i></div>
                <div>
                    <div class="text-muted small">Medicines</div>
                    <div class="fs-5 fw-bold"><?= $stats['total_medicines'] ?></div>
                    <div class="text-muted small">Active products</div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="card stat-card shadow-sm h-100">
            <div class="card-body d-flex align-items-center gap-3">
                <div class="stat-icon bg-warning bg-opacity-10 text-warning"><i class="fas fa-users"></i></div>
                <div>
                    <div class="text-muted small">Customers</div>
                    <div class="fs-5 fw-bold"><?= $stats['total_customers'] ?></div>
                    <div class="text-muted small">Registered</div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Alert Cards -->
<?php if ($stats['low_stock'] > 0 || $stats['expiring_soon'] > 0 || $stats['expired'] > 0): ?>
<div class="row g-3 mb-4">
    <?php if ($stats['low_stock'] > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-warning d-flex align-items-center mb-0">
            <i class="fas fa-box-open fa-lg me-3"></i>
            <div>
                <strong><?= $stats['low_stock'] ?> items</strong> low in stock
                <br><a href="<?= BASE_URL ?>/modules/inventory/index.php?filter=low_stock" class="alert-link small">View items →</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($stats['expiring_soon'] > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-warning d-flex align-items-center mb-0">
            <i class="fas fa-clock fa-lg me-3"></i>
            <div>
                <strong><?= $stats['expiring_soon'] ?> batches</strong> expiring soon
                <br><a href="<?= BASE_URL ?>/modules/reports/expiry.php" class="alert-link small">View report →</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
    <?php if ($stats['expired'] > 0): ?>
    <div class="col-md-4">
        <div class="alert alert-danger d-flex align-items-center mb-0">
            <i class="fas fa-exclamation-triangle fa-lg me-3"></i>
            <div>
                <strong><?= $stats['expired'] ?> batches</strong> already expired
                <br><a href="<?= BASE_URL ?>/modules/reports/expiry.php?tab=expired" class="alert-link small">View report →</a>
            </div>
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Sales Chart -->
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-chart-bar me-2 text-primary"></i>Sales - Last 7 Days</h6>
                <a href="<?= BASE_URL ?>/modules/reports/sales.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="salesChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Top Medicines -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-bottom py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-star me-2 text-warning"></i>Top Selling This Month</h6>
            </div>
            <div class="card-body p-0">
                <?php if (empty($topMeds)): ?>
                <p class="text-muted text-center py-4 small">No sales this month yet.</p>
                <?php else: ?>
                <ul class="list-group list-group-flush">
                    <?php foreach ($topMeds as $i => $med): ?>
                    <li class="list-group-item d-flex align-items-center gap-2 py-2">
                        <span class="badge bg-primary rounded-pill"><?= $i+1 ?></span>
                        <div class="flex-grow-1 small">
                            <div class="fw-semibold"><?= sanitize($med['name']) ?></div>
                            <div class="text-muted"><?= $med['qty_sold'] ?> units · <?= formatCurrency($med['revenue']) ?></div>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Recent Sales -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white border-bottom d-flex justify-content-between align-items-center py-3">
                <h6 class="mb-0 fw-bold"><i class="fas fa-receipt me-2 text-primary"></i>Recent Transactions</h6>
                <a href="<?= BASE_URL ?>/modules/sales/history.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Invoice</th>
                                <th>Customer</th>
                                <th>Cashier</th>
                                <th>Payment</th>
                                <th>Total</th>
                                <th>Date & Time</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentSales)): ?>
                            <tr><td colspan="7" class="text-center text-muted py-3">No transactions yet today.</td></tr>
                            <?php else: ?>
                            <?php foreach ($recentSales as $sale): ?>
                            <tr>
                                <td><code class="text-primary"><?= sanitize($sale['invoice_number']) ?></code></td>
                                <td><?= $sale['customer_name'] ? sanitize($sale['customer_name']) : '<span class="text-muted">Walk-in</span>' ?></td>
                                <td><?= sanitize($sale['cashier']) ?></td>
                                <td><span class="badge bg-light text-dark border"><?= ucfirst(sanitize($sale['payment_method'])) ?></span></td>
                                <td class="fw-bold"><?= formatCurrency($sale['total']) ?></td>
                                <td class="text-muted small"><?= formatDateTime($sale['created_at']) ?></td>
                                <td>
                                    <a href="<?= BASE_URL ?>/modules/sales/invoice.php?id=<?= $sale['id'] ?>" class="btn btn-sm btn-outline-secondary py-0" target="_blank">
                                        <i class="fas fa-print"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body py-3">
                <h6 class="fw-bold mb-3"><i class="fas fa-bolt me-2 text-warning"></i>Quick Actions</h6>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/modules/sales/pos.php" class="btn btn-primary"><i class="fas fa-cash-register me-2"></i>New Sale</a>
                    <a href="<?= BASE_URL ?>/modules/prescriptions/add.php" class="btn btn-outline-primary"><i class="fas fa-file-medical me-2"></i>New Prescription</a>
                    <a href="<?= BASE_URL ?>/modules/customers/add.php" class="btn btn-outline-secondary"><i class="fas fa-user-plus me-2"></i>Add Customer</a>
                    <a href="<?= BASE_URL ?>/modules/inventory/add.php" class="btn btn-outline-secondary"><i class="fas fa-plus me-2"></i>Add Medicine</a>
                    <a href="<?= BASE_URL ?>/modules/purchases/add.php" class="btn btn-outline-secondary"><i class="fas fa-file-invoice me-2"></i>Purchase Order</a>
                    <a href="<?= BASE_URL ?>/modules/reports/sales.php" class="btn btn-outline-info"><i class="fas fa-chart-bar me-2"></i>Sales Report</a>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('salesChart').getContext('2d');
new Chart(ctx, {
    type: 'bar',
    data: {
        labels: <?= json_encode($chartLabels) ?>,
        datasets: [{
            label: 'Sales (GHS)',
            data: <?= json_encode($chartData) ?>,
            backgroundColor: 'rgba(13,110,253,0.7)',
            borderColor: 'rgba(13,110,253,1)',
            borderWidth: 1,
            borderRadius: 6,
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            y: {
                beginAtZero: true,
                ticks: {
                    callback: v => 'GHS' + v.toLocaleString()
                }
            }
        }
    }
});
</script>

<?php include BASE_PATH . '/includes/footer.php'; ?>
