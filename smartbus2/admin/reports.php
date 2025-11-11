<?php


session_start();

// Check authentication
if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit();
}

// Include configurations
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Date range handling
$start_date = $_GET['start_date'] ?? date('Y-m-01'); // First day of current month
$end_date = $_GET['end_date'] ?? date('Y-m-t'); // Last day of current month
$report_type = $_GET['report_type'] ?? 'financial';

// Validate dates
if (!strtotime($start_date) || !strtotime($end_date)) {
    $start_date = date('Y-m-01');
    $end_date = date('Y-m-t');
}

// Fetch report data
$reports = new Reports($pdo);
$report_data = $s->generateReport($report_type, $start_date, $end_date);
$summary = $reports->getSummary($start_date, $end_date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports & Analytics - Admin Dashboard</title>
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <!-- Date Range Picker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.css">
    
    <link rel="stylesheet" href="assets/css/reports.css">
</head>
<style>
    /* Reports Specific Styles */
.card.border-left-primary { border-left: 4px solid #4e73df !important; }
.card.border-left-success { border-left: 4px solid #1cc88a !important; }
.card.border-left-info { border-left: 4px solid #36b9cc !important; }
.card.border-left-warning { border-left: 4px solid #f6c23e !important; }

.chart-container {
    position: relative;
    height: 300px;
    width: 100%;
}

/* Timeline Styles */
.timeline {
    position: relative;
    padding-left: 2rem;
}

.timeline-item {
    position: relative;
    padding-bottom: 1rem;
}

.timeline-marker {
    position: absolute;
    left: -2rem;
    top: 0.25rem;
    width: 12px;
    height: 12px;
    border-radius: 50%;
}

.timeline-content {
    background: var(--light);
    padding: 1rem;
    border-radius: 8px;
    border-left: 3px solid var(--primary);
}

/* Table Styles */
#reportTable th {
    font-weight: 600;
    text-transform: uppercase;
    font-size: 0.8rem;
    letter-spacing: 0.5px;
}

/* Print Styles */
@media print {
    .btn-toolbar,
    .card-header .btn {
        display: none !important;
    }
    
    .sidebar {
        display: none !important;
    }
    
    .col-lg-9 {
        flex: 0 0 100% !important;
        max-width: 100% !important;
    }
}

/* Loading States */
.loading {
    opacity: 0.6;
    pointer-events: none;
}

/* Chart Tooltips */
.chart-tooltip {
    background: rgba(0, 0, 0, 0.8);
    color: white;
    padding: 0.5rem;
    border-radius: 4px;
    font-size: 0.875rem;
}

/* Responsive Adjustments */
@media (max-width: 768px) {
    .chart-container {
        height: 250px;
    }
    
    .timeline {
        padding-left: 1.5rem;
    }
    
    .timeline-marker {
        left: -1.5rem;
    }
}
</style>
<body>
    <div class="container-fluid">
        <!-- Header -->
        <?php include 'includes/header.php'; ?>

        <div class="row">
            <!-- Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <main class="col-lg-9 col-xl-10 ms-sm-auto p-4">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-4 border-bottom">
                    <h1 class="h2">
                        <i class="fas fa-chart-bar me-2"></i>Reports & Analytics
                    </h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <button class="btn btn-outline-secondary me-2" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>Print
                        </button>
                        <button class="btn btn-primary" onclick="exportToExcel()">
                            <i class="fas fa-file-excel me-1"></i>Export
                        </button>
                    </div>
                </div>

                <!-- Filters Card -->
                <div class="card dashboard-card mb-4">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0">
                            <i class="fas fa-filter me-2"></i>Report Filters
                        </h5>
                    </div>
                    <div class="card-body">
                        <form id="reportFilters" class="row g-3">
                            <div class="col-md-3">
                                <label for="report_type" class="form-label">Report Type</label>
                                <select class="form-select" id="report_type" name="report_type">
                                    <option value="financial" <?= $report_type === 'financial' ? 'selected' : '' ?>>Financial Summary</option>
                                    <option value="bookings" <?= $report_type === 'bookings' ? 'selected' : '' ?>>Bookings Analysis</option>
                                    <option value="routes" <?= $report_type === 'routes' ? 'selected' : '' ?>>Route Performance</option>
                                    <option value="buses" <?= $report_type === 'buses' ? 'selected' : '' ?>>Bus Utilization</option>
                                    <option value="users" <?= $report_type === 'users' ? 'selected' : '' ?>>User Analytics</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label for="date_range" class="form-label">Date Range</label>
                                <input type="text" class="form-control" id="date_range" name="date_range" 
                                       value="<?= date('M j, Y', strtotime($start_date)) ?> - <?= date('M j, Y', strtotime($end_date)) ?>">
                                <input type="hidden" id="start_date" name="start_date" value="<?= $start_date ?>">
                                <input type="hidden" id="end_date" name="end_date" value="<?= $end_date ?>">
                            </div>
                            <div class="col-md-3">
                                <label for="group_by" class="form-label">Group By</label>
                                <select class="form-select" id="group_by" name="group_by">
                                    <option value="daily">Daily</option>
                                    <option value="weekly">Weekly</option>
                                    <option value="monthly">Monthly</option>
                                    <option value="yearly">Yearly</option>
                                </select>
                            </div>
                            <div class="col-md-2 d-flex align-items-end">
                                <button type="submit" class="btn btn-primary w-100">
                                    <i class="fas fa-sync-alt me-1"></i>Generate
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Summary Cards -->
                <div class="row mb-4">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card dashboard-card border-left-primary h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            Total Revenue
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            ₹<?= number_format($summary['total_revenue'], 2) ?>
                                        </div>
                                        <div class="mt-2 mb-0 text-muted text-xs">
                                            <span class="text-success me-2">
                                                <i class="fas fa-arrow-up me-1"></i>12%
                                            </span>
                                            <span>Since last month</span>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card dashboard-card border-left-success h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            Total Bookings
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= number_format($summary['total_bookings']) ?>
                                        </div>
                                        <div class="mt-2 mb-0 text-muted text-xs">
                                            <span class="text-success me-2">
                                                <i class="fas fa-arrow-up me-1"></i>8%
                                            </span>
                                            <span>Since last month</span>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-ticket-alt fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card dashboard-card border-left-info h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            Occupancy Rate
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            <?= number_format($summary['occupancy_rate'], 1) ?>%
                                        </div>
                                        <div class="mt-2 mb-0 text-muted text-xs">
                                            <span class="text-success me-2">
                                                <i class="fas fa-arrow-up me-1"></i>5%
                                            </span>
                                            <span>Since last month</span>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-percentage fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card dashboard-card border-left-warning h-100">
                            <div class="card-body">
                                <div class="row align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            Avg. Ticket Price
                                        </div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">
                                            ₹<?= number_format($summary['avg_ticket_price'], 2) ?>
                                        </div>
                                        <div class="mt-2 mb-0 text-muted text-xs">
                                            <span class="text-danger me-2">
                                                <i class="fas fa-arrow-down me-1"></i>2%
                                            </span>
                                            <span>Since last month</span>
                                        </div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-tag fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Charts Section -->
                <div class="row mb-4">
                    <!-- Revenue Chart -->
                    <div class="col-xl-8 mb-4">
                        <div class="card dashboard-card h-100">
                            <div class="card-header bg-transparent">
                                <h5 class="card-title mb-0">Revenue Overview</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="revenueChart" height="300"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Booking Sources -->
                    <div class="col-xl-4 mb-4">
                        <div class="card dashboard-card h-100">
                            <div class="card-header bg-transparent">
                                <h5 class="card-title mb-0">Booking Sources</h5>
                            </div>
                            <div class="card-body">
                                <div class="chart-container">
                                    <canvas id="sourcesChart" height="300"></canvas>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Detailed Reports -->
                <div class="row">
                    <!-- Top Routes -->
                    <div class="col-xl-6 mb-4">
                        <div class="card dashboard-card h-100">
                            <div class="card-header bg-transparent d-flex justify-content-between align-items-center">
                                <h5 class="card-title mb-0">Top Performing Routes</h5>
                                <span class="badge bg-primary">Last 30 Days</span>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Route</th>
                                                <th>Bookings</th>
                                                <th>Revenue</th>
                                                <th>Occupancy</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($report_data['top_routes'] as $route): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <i class="fas fa-route text-primary me-2"></i>
                                                        <strong><?= $route['route_name'] ?></strong>
                                                    </div>
                                                </td>
                                                <td><?= number_format($route['bookings']) ?></td>
                                                <td>₹<?= number_format($route['revenue'], 2) ?></td>
                                                <td>
                                                    <div class="d-flex align-items-center">
                                                        <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                                            <div class="progress-bar bg-success" 
                                                                 style="width: <?= $route['occupancy'] ?>%">
                                                            </div>
                                                        </div>
                                                        <span class="text-muted small"><?= $route['occupancy'] ?>%</span>
                                                    </div>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Activity -->
                    <div class="col-xl-6 mb-4">
                        <div class="card dashboard-card h-100">
                            <div class="card-header bg-transparent">
                                <h5 class="card-title mb-0">Recent Activity</h5>
                            </div>
                            <div class="card-body">
                                <div class="timeline">
                                    <?php foreach ($report_data['recent_activity'] as $activity): ?>
                                    <div class="timeline-item mb-3">
                                        <div class="timeline-marker bg-<?= $activity['type_color'] ?>"></div>
                                        <div class="timeline-content">
                                            <div class="d-flex justify-content-between">
                                                <strong class="text-dark"><?= $activity['title'] ?></strong>
                                                <small class="text-muted"><?= $activity['time'] ?></small>
                                            </div>
                                            <p class="text-muted mb-0 small"><?= $activity['description'] ?></p>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Tables -->
                <div class="card dashboard-card">
                    <div class="card-header bg-transparent">
                        <h5 class="card-title mb-0">Detailed Report Data</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" id="reportTable">
                                <thead class="table-light">
                                    <tr>
                                        <th>Date</th>
                                        <th>Bookings</th>
                                        <th>Revenue</th>
                                        <th>Passengers</th>
                                        <th>Occupancy Rate</th>
                                        <th>Avg. Ticket Price</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($report_data['daily_data'] as $data): ?>
                                    <tr>
                                        <td><?= date('M j, Y', strtotime($data['date'])) ?></td>
                                        <td><?= number_format($data['bookings']) ?></td>
                                        <td>₹<?= number_format($data['revenue'], 2) ?></td>
                                        <td><?= number_format($data['passengers']) ?></td>
                                        <td>
                                            <span class="badge bg-<?= $data['occupancy_rate'] > 70 ? 'success' : ($data['occupancy_rate'] > 40 ? 'warning' : 'danger') ?>">
                                                <?= number_format($data['occupancy_rate'], 1) ?>%
                                            </span>
                                        </td>
                                        <td>₹<?= number_format($data['avg_ticket_price'], 2) ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/jquery@3.6.0/dist/jquery.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/moment@2.29.1/min/moment.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/daterangepicker/daterangepicker.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    
    <script src="../assets/js/reports.js"></script>
</body>
</html>

<?php include '../includes/footer.php'; ?>