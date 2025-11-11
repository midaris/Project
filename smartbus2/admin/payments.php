<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle filter and search
$filter_status = $_GET['status'] ?? '';
$search = $_GET['search'] ?? '';
$date_from = $_GET['date_from'] ?? '';
$date_to = $_GET['date_to'] ?? '';

// Build query with filters
$query = "SELECT p.*, u.full_name as user_name, b.booking_ref, b.total_amount 
          FROM payments p 
          JOIN users u ON p.user_id = u.id 
          JOIN bookings b ON p.booking_id = b.id 
          WHERE 1=1";

$params = [];

if (!empty($filter_status)) {
    $query .= " AND p.payment_status = ?";
    $params[] = $filter_status;
}

if (!empty($search)) {
    $query .= " AND (p.payment_ref LIKE ? OR u.full_name LIKE ? OR b.booking_ref LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($date_from)) {
    $query .= " AND DATE(p.payment_date) >= ?";
    $params[] = $date_from;
}

if (!empty($date_to)) {
    $query .= " AND DATE(p.payment_date) <= ?";
    $params[] = $date_to;
}

$query .= " ORDER BY p.payment_date DESC";

// Get payments
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $payments = $stmt->fetchAll();
    
    // Get payment statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_payments FROM payments");
    $totalPayments = $stmt->fetch()['total_payments'];
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as total_revenue FROM payments WHERE payment_status = 'completed'");
    $totalRevenue = $stmt->fetch()['total_revenue'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as pending_payments FROM payments WHERE payment_status = 'pending'");
    $pendingPayments = $stmt->fetch()['pending_payments'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as failed_payments FROM payments WHERE payment_status = 'failed'");
    $failedPayments = $stmt->fetch()['failed_payments'];
    
    $stmt = $pdo->query("SELECT COALESCE(SUM(amount), 0) as today_revenue FROM payments WHERE payment_status = 'completed' AND DATE(payment_date) = CURDATE()");
    $todayRevenue = $stmt->fetch()['today_revenue'];
    
    // Monthly revenue data for chart
    $stmt = $pdo->query("
        SELECT DATE_FORMAT(payment_date, '%Y-%m') as month, 
               COALESCE(SUM(amount), 0) as revenue 
        FROM payments 
        WHERE payment_status = 'completed' 
        AND payment_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY DATE_FORMAT(payment_date, '%Y-%m') 
        ORDER BY month
    ");
    $monthlyRevenue = $stmt->fetchAll();
    
    // Payment methods distribution
    $stmt = $pdo->query("
        SELECT payment_method, COUNT(*) as count 
        FROM payments 
        WHERE payment_status = 'completed' 
        GROUP BY payment_method
    ");
    $paymentMethods = $stmt->fetchAll();
    
} catch (PDOException $e) {
    error_log("Payments page error: " . $e->getMessage());
    $payments = [];
    $totalPayments = $totalRevenue = $pendingPayments = $failedPayments = $todayRevenue = 0;
    $monthlyRevenue = $paymentMethods = [];
}

$page_title = "Payment Management";
include 'includes/header.php';
?>

<style>
    .payment-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .payment-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }
    
    .payment-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }
    
    .payment-ref {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
        letter-spacing: 0.5px;
    }
    
    .payment-amount {
        font-size: 2rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
    }
    
    .payment-details {
        padding: 1.5rem;
    }
    
    .detail-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border);
    }
    
    .detail-row:last-child {
        margin-bottom: 0;
        padding-bottom: 0;
        border-bottom: none;
    }
    
    .detail-label {
        color: var(--gray);
        font-weight: 500;
        font-size: 0.875rem;
    }
    
    .detail-value {
        font-weight: 600;
        color: var(--dark);
    }
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-completed { background: rgba(14, 159, 110, 0.1); color: var(--secondary); border: 1px solid rgba(14, 159, 110, 0.3); }
    .status-pending { background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.3); }
    .status-failed { background: rgba(220, 38, 38, 0.1); color: var(--danger); border: 1px solid rgba(220, 38, 38, 0.3); }
    .status-refunded { background: rgba(107, 114, 128, 0.1); color: var(--gray); border: 1px solid rgba(107, 114, 128, 0.3); }
    
    .method-badge {
        background: linear-gradient(135deg, var(--info) 0%, #2563eb 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.75rem;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 1.5rem;
        margin-bottom: 2rem;
    }
    
    .stat-item {
        background: white;
        border-radius: 16px;
        padding: 1.5rem;
        text-align: center;
        border: 1px solid var(--border);
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        position: relative;
        overflow: hidden;
    }
    
    .stat-item::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: linear-gradient(90deg, var(--primary), var(--secondary));
    }
    
    .stat-value {
        font-size: 2.5rem;
        font-weight: 800;
        margin-bottom: 0.5rem;
        background: linear-gradient(135deg, var(--primary), var(--secondary));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }
    
    .stat-label {
        color: var(--gray);
        font-weight: 600;
        font-size: 0.9rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .filter-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .form-control, .form-select {
        border: 2px solid var(--border);
        border-radius: 12px;
        padding: 0.75rem 1rem;
        font-size: 0.9rem;
        transition: all 0.3s ease;
    }
    
    .form-control:focus, .form-select:focus {
        border-color: var(--primary);
        box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.1);
    }
    
    .chart-container {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        padding: 1.5rem;
        height: 100%;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .chart-placeholder {
        height: 300px;
        display: flex;
        align-items: center;
        justify-content: center;
    }
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
    }
    
    .empty-state-icon {
        font-size: 4rem;
        color: var(--border);
        margin-bottom: 1.5rem;
    }
    
    .table-responsive {
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .table {
        margin: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    
    .table thead th {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        border: none;
        padding: 1.25rem 1rem;
        font-weight: 600;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .table tbody td {
        padding: 1.25rem 1rem;
        border-bottom: 1px solid var(--border);
        vertical-align: middle;
    }
    
    .table tbody tr:last-child td {
        border-bottom: none;
    }
    
    .table tbody tr:hover {
        background: linear-gradient(90deg, rgba(26, 86, 219, 0.03), transparent);
    }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
    }
    
    .action-btn {
        padding: 0.5rem;
        border: none;
        border-radius: 8px;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        width: 32px;
        height: 32px;
    }
    
    .btn-view { background: rgba(59, 130, 246, 0.1); color: var(--info); }
    .btn-view:hover { background: var(--info); color: white; }
    
    .btn-refund { background: rgba(245, 158, 11, 0.1); color: var(--warning); }
    .btn-refund:hover { background: var(--warning); color: white; }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-credit-card text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Payment Management</h1>
                        <p class="text-muted mb-0">Monitor and manage all payment transactions</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#exportModal">
                    <i class="fas fa-download me-2"></i>Export Report
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
    <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-lg-10">
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($totalPayments); ?></div>
                    <div class="stat-label">Total Payments</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">UGX <?php echo number_format($totalRevenue); ?></div>
                    <div class="stat-label">Total Revenue</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value">UGX <?php echo number_format($todayRevenue); ?></div>
                    <div class="stat-label">Today's Revenue</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo number_format($pendingPayments); ?></div>
                    <div class="stat-label">Pending Payments</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                            <option value="failed" <?php echo $filter_status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                            <option value="refunded" <?php echo $filter_status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                        </select>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date From</label>
                        <input type="date" name="date_from" class="form-control" value="<?php echo $date_from; ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Date To</label>
                        <input type="date" name="date_to" class="form-control" value="<?php echo $date_to; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Search</label>
                        <input type="text" name="search" class="form-control" placeholder="Reference, User, Booking..." value="<?php echo htmlspecialchars($search); ?>">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                            <i class="fas fa-filter me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="row mb-4">
                <!-- Revenue Chart -->
                <div class="col-lg-8 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">Revenue Trend (Last 6 Months)</h5>
                        <div class="chart-placeholder">
                            <canvas id="revenueChart"></canvas>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Methods -->
                <div class="col-lg-4 mb-4">
                    <div class="chart-container">
                        <h5 class="fw-bold mb-3">Payment Methods</h5>
                        <div class="chart-placeholder">
                            <canvas id="methodsChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Payments Table -->
            <div class="dashboard-card">
                <div class="card-header bg-transparent border-bottom py-3 d-flex justify-content-between align-items-center">
                    <div>
                        <h5 class="mb-0 fw-bold">Payment Transactions</h5>
                        <p class="text-muted mb-0 small">All payment records</p>
                    </div>
                    <div class="text-muted small">
                        Showing <?php echo count($payments); ?> payments
                    </div>
                </div>
                <div class="card-body p-0">
                    <?php if (count($payments) > 0): ?>
                        <div class="table-responsive">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Payment Ref</th>
                                        <th>User</th>
                                        <th>Booking Ref</th>
                                        <th>Amount</th>
                                        <th>Method</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $payment): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-bold text-primary">#<?php echo $payment['payment_ref']; ?></div>
                                            </td>
                                            <td><?php echo htmlspecialchars($payment['user_name']); ?></td>
                                            <td>
                                                <span class="badge bg-light text-dark">#<?php echo $payment['booking_ref']; ?></span>
                                            </td>
                                            <td>
                                                <span class="fw-bold text-success">UGX <?php echo number_format($payment['amount']); ?></span>
                                            </td>
                                            <td>
                                                <span class="method-badge"><?php echo ucfirst($payment['payment_method']); ?></span>
                                            </td>
                                            <td>
                                                <span class="status-badge status-<?php echo $payment['payment_status']; ?>">
                                                    <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($payment['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <small class="text-muted"><?php echo date('M j, Y g:i A', strtotime($payment['payment_date'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="action-buttons">
                                                    <button class="action-btn btn-view" title="View Details">
                                                        <i class="fas fa-eye"></i>
                                                    </button>
                                                    <?php if ($payment['payment_status'] === 'completed'): ?>
                                                        <button class="action-btn btn-refund" title="Process Refund">
                                                            <i class="fas fa-undo"></i>
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <h5 class="mb-2">No Payments Found</h5>
                            <p class="text-muted mb-4">No payment records match your current filters.</p>
                            <a href="payments.php" class="btn btn-primary px-4 py-2 rounded-pill">
                                <i class="fas fa-refresh me-2"></i>Clear Filters
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Export Modal -->
<div class="modal fade" id="exportModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-download me-2"></i>Export Payments Report</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="export_payments.php">
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label class="form-label">Date Range</label>
                        <div class="row g-2">
                            <div class="col-6">
                                <input type="date" name="export_date_from" class="form-control" value="<?php echo date('Y-m-01'); ?>">
                            </div>
                            <div class="col-6">
                                <input type="date" name="export_date_to" class="form-control" value="<?php echo date('Y-m-d'); ?>">
                            </div>
                        </div>
                    </div>
                    <div class="form-group mb-3">
                        <label class="form-label">Format</label>
                        <select name="export_format" class="form-select">
                            <option value="csv">CSV</option>
                            <option value="excel">Excel</option>
                            <option value="pdf">PDF</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Status</label>
                        <select name="export_status" class="form-select">
                            <option value="all">All Payments</option>
                            <option value="completed">Completed Only</option>
                            <option value="pending">Pending Only</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4">Export Report</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Revenue Chart
    const revenueCtx = document.getElementById('revenueChart').getContext('2d');
    
    const revenueData = {
        labels: [
            <?php 
            $labels = [];
            $dataPoints = [];
            foreach ($monthlyRevenue as $data) {
                $labels[] = "'" . date('M Y', strtotime($data['month'] . '-01')) . "'";
                $dataPoints[] = $data['revenue'];
            }
            // If no data, show empty chart
            if (empty($labels)) {
                for ($i = 5; $i >= 0; $i--) {
                    $date = date('M Y', strtotime("-$i months"));
                    $labels[] = "'$date'";
                    $dataPoints[] = 0;
                }
            }
            echo implode(', ', $labels);
            ?>
        ],
        datasets: [{
            label: 'Monthly Revenue (UGX)',
            data: [<?php echo implode(', ', $dataPoints); ?>],
            backgroundColor: 'rgba(26, 86, 219, 0.1)',
            borderColor: '#1a56db',
            borderWidth: 3,
            tension: 0.4,
            fill: true
        }]
    };

    const revenueChart = new Chart(revenueCtx, {
        type: 'line',
        data: revenueData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    display: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return 'UGX ' + value.toLocaleString();
                        }
                    }
                }
            }
        }
    });

    // Payment Methods Chart
    const methodsCtx = document.getElementById('methodsChart').getContext('2d');
    
    const methodsData = {
        labels: [
            <?php 
            $methodLabels = [];
            $methodCounts = [];
            foreach ($paymentMethods as $method) {
                $methodLabels[] = "'" . ucfirst($method['payment_method']) . "'";
                $methodCounts[] = $method['count'];
            }
            // If no data, show empty chart
            if (empty($methodLabels)) {
                $methodLabels = ["'Mobile Money'", "'Credit Card'", "'Bank Transfer'"];
                $methodCounts = [0, 0, 0];
            }
            echo implode(', ', $methodLabels);
            ?>
        ],
        datasets: [{
            data: [<?php echo implode(', ', $methodCounts); ?>],
            backgroundColor: [
                'rgba(26, 86, 219, 0.8)',
                'rgba(14, 159, 110, 0.8)',
                'rgba(245, 158, 11, 0.8)',
                'rgba(220, 38, 38, 0.8)',
                'rgba(139, 92, 246, 0.8)'
            ],
            borderColor: [
                '#1a56db',
                '#0e9f6e',
                '#f59e0b',
                '#dc2626',
                '#8b5cf6'
            ],
            borderWidth: 2
        }]
    };

    const methodsChart = new Chart(methodsCtx, {
        type: 'doughnut',
        data: methodsData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom'
                }
            }
        }
    });

    // Auto-refresh data every 60 seconds
    setInterval(() => {
        console.log('Refreshing payment data...');
        // Implement AJAX refresh here if needed
    }, 60000);
});
</script>

<?php include 'includes/footer.php'; ?>