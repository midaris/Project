<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle actions
$action = isset($_GET['action']) ? $smartBus->sanitizeInput($_GET['action']) : 'list';
$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['update_booking'])) {
        $booking_id = (int)$_POST['booking_id'];
        $status = $smartBus->sanitizeInput($_POST['status']);
        $payment_status = $smartBus->sanitizeInput($_POST['payment_status']);
        $seat_number = $smartBus->sanitizeInput($_POST['seat_number']);
        
        try {
            $stmt = $pdo->prepare("UPDATE bookings SET status = ?, payment_status = ?, seat_number = ? WHERE id = ?");
            $stmt->execute([$status, $payment_status, $seat_number, $booking_id]);
            
            $_SESSION['success_message'] = 'Booking updated successfully!';
            header('Location: bookings.php?action=view&id=' . $booking_id);
            exit;
        } catch (PDOException $e) {
            $error = 'Error updating booking: ' . $e->getMessage();
        }
    }
    
    if (isset($_POST['create_booking'])) {
        $user_id = (int)$_POST['user_id'];
        $trip_id = (int)$_POST['trip_id'];
        $passenger_name = $smartBus->sanitizeInput($_POST['passenger_name']);
        $passenger_phone = $smartBus->sanitizeInput($_POST['passenger_phone']);
        $passenger_email = $smartBus->sanitizeInput($_POST['passenger_email']);
        $seat_number = $smartBus->sanitizeInput($_POST['seat_number']);
        $total_amount = (float)$_POST['total_amount'];
        
        try {
            // Generate unique booking reference
            $booking_ref = 'SB' . strtoupper(uniqid());
            
            $stmt = $pdo->prepare("INSERT INTO bookings (user_id, trip_id, booking_ref, passenger_name, passenger_phone, passenger_email, seat_number, total_amount, status, payment_status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'confirmed', 'paid')");
            $stmt->execute([$user_id, $trip_id, $booking_ref, $passenger_name, $passenger_phone, $passenger_email, $seat_number, $total_amount]);
            
            $_SESSION['success_message'] = 'Booking created successfully!';
            header('Location: bookings.php');
            exit;
        } catch (PDOException $e) {
            $error = 'Error creating booking: ' . $e->getMessage();
        }
    }
}

// Get filter parameters
$status_filter = isset($_GET['status']) ? $smartBus->sanitizeInput($_GET['status']) : '';
$date_filter = isset($_GET['date']) ? $smartBus->sanitizeInput($_GET['date']) : '';
$search = isset($_GET['search']) ? $smartBus->sanitizeInput($_GET['search']) : '';

// Build query for bookings list - FIXED COLUMN NAMES
$query = "
    SELECT b.*, u.full_name as user_name, u.email as user_email, 
           t.departure_date, t.departure_time, t.arrival_time,
           r.from_city, r.to_city, bus.bus_number,
           t.price as trip_price
    FROM bookings b
    JOIN users u ON b.user_id = u.id
    JOIN trips t ON b.trip_id = t.id
    JOIN routes r ON t.route_id = r.id
    JOIN buses bus ON t.bus_id = bus.id
    WHERE 1=1
";

$params = [];

if ($status_filter) {
    $query .= " AND b.status = ?";
    $params[] = $status_filter;
}

if ($date_filter) {
    $query .= " AND DATE(b.booking_date) = ?";
    $params[] = $date_filter;
}

if ($search) {
    $query .= " AND (b.booking_ref LIKE ? OR b.passenger_name LIKE ? OR u.full_name LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY b.booking_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$bookings = $stmt->fetchAll();

// Get booking details for view/edit - FIXED COLUMN NAMES
$booking = null;
if ($booking_id > 0) {
    $stmt = $pdo->prepare("
        SELECT b.*, u.full_name as user_name, u.email as user_email, u.phone as user_phone,
               t.*, r.from_city, r.to_city, r.distance_km, r.estimated_duration_minutes,
               bus.bus_number, bus.bus_type
        FROM bookings b
        JOIN users u ON b.user_id = u.id
        JOIN trips t ON b.trip_id = t.id
        JOIN routes r ON t.route_id = r.id
        JOIN buses bus ON t.bus_id = bus.id
        WHERE b.id = ?
    ");
    $stmt->execute([$booking_id]);
    $booking = $stmt->fetch();
}

// Get users and trips for create form - FIXED COLUMN NAMES
$users = $pdo->query("SELECT id, full_name, email FROM users ORDER BY full_name")->fetchAll();
$trips = $pdo->query("
    SELECT t.id, r.from_city, r.to_city, t.departure_date, t.departure_time, bus.bus_number, t.price
    FROM trips t
    JOIN routes r ON t.route_id = r.id
    JOIN buses bus ON t.bus_id = bus.id
    WHERE t.departure_date >= CURDATE()
    ORDER BY t.departure_date, t.departure_time
")->fetchAll();

$page_title = "Bookings Management";
include 'includes/header.php';
?>

<style>
    .bookings-table {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .table th {
        background: #f8fafc;
        border-bottom: 2px solid #e5e7eb;
        font-weight: 600;
        color: #374151;
        padding: 1rem;
    }
    
    .table td {
        padding: 1rem;
        vertical-align: middle;
    }
    
    .status-badge {
        font-size: 0.75rem;
        padding: 0.4rem 0.8rem;
        border-radius: 20px;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .booking-details-card {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .detail-item {
        display: flex;
        justify-content: between;
        align-items: center;
        padding: 1rem 0;
        border-bottom: 1px solid #f3f4f6;
    }
    
    .detail-item:last-child {
        border-bottom: none;
    }
    
    .detail-label {
        font-weight: 600;
        color: #374151;
        min-width: 150px;
    }
    
    .detail-value {
        color: #6b7280;
        flex: 1;
    }
    
    .filter-card {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        margin-bottom: 2rem;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .action-btn {
        padding: 0.4rem 0.8rem;
        font-size: 0.875rem;
        border-radius: 8px;
        margin-right: 0.5rem;
    }
    
    .route-badge {
        background: #f0f4ff;
        color: #1a56db;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.875rem;
        font-weight: 500;
    }
    
    .stats-card {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 1.5rem;
        text-align: center;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
    }
    
    .stats-number {
        font-size: 2rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .stats-label {
        color: #6b7280;
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .form-card {
        background: white;
        border-radius: 12px;
        border: 1px solid #e5e7eb;
        padding: 2rem;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-ticket-alt text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">
                            <?php 
                            switch($action) {
                                case 'create': echo 'Create Booking'; break;
                                case 'view': echo 'Booking Details'; break;
                                case 'edit': echo 'Edit Booking'; break;
                                default: echo 'Bookings Management';
                            }
                            ?>
                        </h1>
                        <p class="text-muted mb-0">
                            <?php 
                            switch($action) {
                                case 'create': echo 'Create a new booking manually'; break;
                                case 'view': echo 'View booking details and information'; break;
                                case 'edit': echo 'Update booking information'; break;
                                default: echo 'Manage all bus ticket bookings';
                            }
                            ?>
                        </p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <?php if ($action == 'list'): ?>
                    <a href="bookings.php?action=create" class="btn btn-primary px-4">
                        <i class="fas fa-plus-circle me-2"></i>Create Booking
                    </a>
                <?php else: ?>
                    <a href="bookings.php" class="btn btn-outline-primary px-4">
                        <i class="fas fa-arrow-left me-2"></i>Back to List
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <div class="col-lg-2 mb-4">
            <?php include 'includes/sidebar.php'; ?>
        </div>
        
        <!-- Main Content -->
        <div class="col-lg-10">
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="fas fa-check-circle me-2"></i><?php echo $_SESSION['success_message']; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="fas fa-exclamation-triangle me-2"></i><?php echo $error; ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if ($action == 'list'): ?>
                <!-- Bookings List -->
                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number text-primary"><?php echo count($bookings); ?></div>
                            <div class="stats-label">Total Bookings</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number text-success">
                                <?php echo count(array_filter($bookings, fn($b) => $b['status'] == 'confirmed')); ?>
                            </div>
                            <div class="stats-label">Confirmed</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number text-warning">
                                <?php echo count(array_filter($bookings, fn($b) => $b['status'] == 'pending')); ?>
                            </div>
                            <div class="stats-label">Pending</div>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="stats-card">
                            <div class="stats-number text-danger">
                                <?php echo count(array_filter($bookings, fn($b) => $b['status'] == 'cancelled')); ?>
                            </div>
                            <div class="stats-label">Cancelled</div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-card">
                    <form method="GET" class="row g-3">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Status</label>
                            <select class="form-select" name="status">
                                <option value="">All Statuses</option>
                                <option value="pending" <?php echo $status_filter == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                <option value="confirmed" <?php echo $status_filter == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                <option value="cancelled" <?php echo $status_filter == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>Completed</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Booking Date</label>
                            <input type="date" class="form-control" name="date" value="<?php echo $date_filter; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Search</label>
                            <input type="text" class="form-control" name="search" value="<?php echo $search; ?>" placeholder="Search by reference, passenger name...">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100">
                                <i class="fas fa-search me-2"></i>Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Bookings Table -->
                <div class="bookings-table">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead>
                                <tr>
                                    <th>Booking Ref</th>
                                    <th>Passenger</th>
                                    <th>Route</th>
                                    <th>Date & Time</th>
                                    <th>Bus</th>
                                    <th>Amount</th>
                                    <th>Status</th>
                                    <th>Payment</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($bookings) > 0): ?>
                                    <?php foreach ($bookings as $booking): ?>
                                        <tr>
                                            <td>
                                                <strong class="text-primary">#<?php echo $booking['booking_ref']; ?></strong>
                                            </td>
                                            <td>
                                                <div class="fw-semibold"><?php echo htmlspecialchars($booking['passenger_name']); ?></div>
                                                <small class="text-muted"><?php echo htmlspecialchars($booking['user_name']); ?></small>
                                            </td>
                                            <td>
                                                <span class="route-badge">
                                                    <?php echo htmlspecialchars($booking['from_city']); ?> → <?php echo htmlspecialchars($booking['to_city']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div><?php echo date('M j, Y', strtotime($booking['departure_date'])); ?></div>
                                                <small class="text-muted"><?php echo date('g:i A', strtotime($booking['departure_time'])); ?></small>
                                            </td>
                                            <td>
                                                <div>Bus <?php echo htmlspecialchars($booking['bus_number']); ?></div>
                                            </td>
                                            <td>
                                                <strong class="text-success">UGX <?php echo number_format($booking['total_amount']); ?></strong>
                                            </td>
                                            <td>
                                                <span class="status-badge bg-<?php 
                                                    echo $booking['status'] == 'confirmed' ? 'success' : 
                                                         ($booking['status'] == 'pending' ? 'warning' : 
                                                         ($booking['status'] == 'cancelled' ? 'danger' : 'secondary')); 
                                                ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="status-badge bg-<?php 
                                                    echo $booking['payment_status'] == 'paid' ? 'success' : 
                                                         ($booking['payment_status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($booking['payment_status']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex">
                                                    <a href="bookings.php?action=view&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-primary action-btn">
                                                        <i class="fas fa-eye"></i>
                                                    </a>
                                                    <a href="bookings.php?action=edit&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-warning action-btn">
                                                        <i class="fas fa-edit"></i>
                                                    </a>
                                                    <a href="bookings.php?action=print&id=<?php echo $booking['id']; ?>" class="btn btn-sm btn-outline-info action-btn" target="_blank">
                                                        <i class="fas fa-print"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="9" class="text-center py-5">
                                            <i class="fas fa-ticket-alt fa-4x text-muted mb-3 opacity-50"></i>
                                            <h6 class="text-muted mb-2">No Bookings Found</h6>
                                            <p class="text-muted small mb-0">No bookings match your current filters</p>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

            <?php elseif ($action == 'view' && $booking): ?>
                <!-- Booking Details -->
                <div class="row">
                    <div class="col-lg-8">
                        <div class="booking-details-card">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <div class="d-flex justify-content-between align-items-center">
                                    <h5 class="mb-0 fw-bold">Booking Information</h5>
                                    <div class="d-flex gap-2">
                                        <a href="bookings.php?action=edit&id=<?php echo $booking['id']; ?>" class="btn btn-warning btn-sm">
                                            <i class="fas fa-edit me-2"></i>Edit
                                        </a>
                                        <a href="bookings.php?action=print&id=<?php echo $booking['id']; ?>" class="btn btn-info btn-sm" target="_blank">
                                            <i class="fas fa-print me-2"></i>Print
                                        </a>
                                    </div>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Booking Reference:</span>
                                            <span class="detail-value fw-bold text-primary">#<?php echo $booking['booking_ref']; ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Passenger Name:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_name']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Passenger Email:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_email']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Passenger Phone:</span>
                                            <span class="detail-value"><?php echo htmlspecialchars($booking['passenger_phone']); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Booking Status:</span>
                                            <span class="detail-value">
                                                <span class="status-badge bg-<?php 
                                                    echo $booking['status'] == 'confirmed' ? 'success' : 
                                                         ($booking['status'] == 'pending' ? 'warning' : 
                                                         ($booking['status'] == 'cancelled' ? 'danger' : 'secondary')); 
                                                ?>">
                                                    <?php echo ucfirst($booking['status']); ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Payment Status:</span>
                                            <span class="detail-value">
                                                <span class="status-badge bg-<?php 
                                                    echo $booking['payment_status'] == 'paid' ? 'success' : 
                                                         ($booking['payment_status'] == 'pending' ? 'warning' : 'danger'); 
                                                ?>">
                                                    <?php echo ucfirst($booking['payment_status']); ?>
                                                </span>
                                            </span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Seat Number:</span>
                                            <span class="detail-value fw-bold"><?php echo $booking['seat_number'] ?: 'Not assigned'; ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Booking Date:</span>
                                            <span class="detail-value"><?php echo date('F j, Y g:i A', strtotime($booking['booking_date'])); ?></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Trip Information -->
                        <div class="booking-details-card mt-4">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h5 class="mb-0 fw-bold">Trip Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Route:</span>
                                            <span class="detail-value fw-bold">
                                                <?php echo htmlspecialchars($booking['from_city']); ?> → <?php echo htmlspecialchars($booking['to_city']); ?>
                                            </span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Departure Date:</span>
                                            <span class="detail-value"><?php echo date('F j, Y', strtotime($booking['departure_date'])); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Departure Time:</span>
                                            <span class="detail-value"><?php echo date('g:i A', strtotime($booking['departure_time'])); ?></span>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="detail-item">
                                            <span class="detail-label">Bus:</span>
                                            <span class="detail-value">Bus <?php echo htmlspecialchars($booking['bus_number']); ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Bus Type:</span>
                                            <span class="detail-value text-capitalize"><?php echo $booking['bus_type']; ?></span>
                                        </div>
                                        <div class="detail-item">
                                            <span class="detail-label">Distance:</span>
                                            <span class="detail-value"><?php echo $booking['distance_km']; ?> km</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="col-lg-4">
                        <!-- Payment Information -->
                        <div class="booking-details-card">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h5 class="mb-0 fw-bold">Payment Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-item">
                                    <span class="detail-label">Total Amount:</span>
                                    <span class="detail-value fw-bold text-success fs-5">UGX <?php echo number_format($booking['total_amount']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Trip Price:</span>
                                    <span class="detail-value">UGX <?php echo number_format($booking['price']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Booking Fee:</span>
                                    <span class="detail-value">UGX 0</span>
                                </div>
                            </div>
                        </div>

                        <!-- User Information -->
                        <div class="booking-details-card mt-4">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h5 class="mb-0 fw-bold">User Information</h5>
                            </div>
                            <div class="card-body">
                                <div class="detail-item">
                                    <span class="detail-label">Full Name:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['user_name']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Email:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['user_email']); ?></span>
                                </div>
                                <div class="detail-item">
                                    <span class="detail-label">Phone:</span>
                                    <span class="detail-value"><?php echo htmlspecialchars($booking['user_phone']); ?></span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            <?php elseif (($action == 'edit' || $action == 'create') && ($action != 'edit' || $booking)): ?>
                <!-- Create/Edit Booking Form -->
                <div class="row justify-content-center">
                    <div class="col-lg-8">
                        <div class="form-card">
                            <div class="card-header bg-transparent border-bottom py-3">
                                <h5 class="mb-0 fw-bold">
                                    <?php echo $action == 'create' ? 'Create New Booking' : 'Edit Booking #' . $booking['booking_ref']; ?>
                                </h5>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <?php if ($action == 'edit'): ?>
                                        <input type="hidden" name="booking_id" value="<?php echo $booking['id']; ?>">
                                        <input type="hidden" name="update_booking" value="1">
                                    <?php else: ?>
                                        <input type="hidden" name="create_booking" value="1">
                                    <?php endif; ?>

                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">User</label>
                                            <select class="form-select" name="user_id" required <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                                                <option value="">Select User</option>
                                                <?php foreach ($users as $user): ?>
                                                    <option value="<?php echo $user['id']; ?>" 
                                                        <?php echo ($action == 'edit' && $booking['user_id'] == $user['id']) || 
                                                                ($action == 'create' && $_POST['user_id'] == $user['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($user['full_name']); ?> (<?php echo $user['email']; ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-semibold">Trip</label>
                                            <select class="form-select" name="trip_id" required <?php echo $action == 'edit' ? 'disabled' : ''; ?>>
                                                <option value="">Select Trip</option>
                                                <?php foreach ($trips as $trip): ?>
                                                    <option value="<?php echo $trip['id']; ?>" 
                                                        data-price="<?php echo $trip['price']; ?>"
                                                        <?php echo ($action == 'edit' && $booking['trip_id'] == $trip['id']) || 
                                                                ($action == 'create' && $_POST['trip_id'] == $trip['id']) ? 'selected' : ''; ?>>
                                                        <?php echo htmlspecialchars($trip['from_city']); ?> → <?php echo htmlspecialchars($trip['to_city']); ?> 
                                                        (<?php echo date('M j, g:i A', strtotime($trip['departure_date'] . ' ' . $trip['departure_time'])); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Passenger Name</label>
                                            <input type="text" class="form-control" name="passenger_name" 
                                                   value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_name']) : ($_POST['passenger_name'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Passenger Phone</label>
                                            <input type="tel" class="form-control" name="passenger_phone" 
                                                   value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_phone']) : ($_POST['passenger_phone'] ?? ''); ?>" required>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Passenger Email</label>
                                            <input type="email" class="form-control" name="passenger_email" 
                                                   value="<?php echo $action == 'edit' ? htmlspecialchars($booking['passenger_email']) : ($_POST['passenger_email'] ?? ''); ?>" required>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Seat Number</label>
                                            <input type="text" class="form-control" name="seat_number" 
                                                   value="<?php echo $action == 'edit' ? htmlspecialchars($booking['seat_number']) : ($_POST['seat_number'] ?? ''); ?>">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label fw-semibold">Total Amount (UGX)</label>
                                            <input type="number" class="form-control" name="total_amount" 
                                                   value="<?php echo $action == 'edit' ? $booking['total_amount'] : ($_POST['total_amount'] ?? ''); ?>" required step="0.01">
                                        </div>
                                        <?php if ($action == 'edit'): ?>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Status</label>
                                                <select class="form-select" name="status" required>
                                                    <option value="pending" <?php echo $booking['status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="confirmed" <?php echo $booking['status'] == 'confirmed' ? 'selected' : ''; ?>>Confirmed</option>
                                                    <option value="cancelled" <?php echo $booking['status'] == 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                    <option value="completed" <?php echo $booking['status'] == 'completed' ? 'selected' : ''; ?>>Completed</option>
                                                </select>
                                            </div>
                                            <div class="col-md-4 mb-3">
                                                <label class="form-label fw-semibold">Payment Status</label>
                                                <select class="form-select" name="payment_status" required>
                                                    <option value="pending" <?php echo $booking['payment_status'] == 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="paid" <?php echo $booking['payment_status'] == 'paid' ? 'selected' : ''; ?>>Paid</option>
                                                    <option value="failed" <?php echo $booking['payment_status'] == 'failed' ? 'selected' : ''; ?>>Failed</option>
                                                    <option value="refunded" <?php echo $booking['payment_status'] == 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                                                </select>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <a href="bookings.php" class="btn btn-outline-secondary px-4">
                                            <i class="fas fa-arrow-left me-2"></i>Cancel
                                        </a>
                                        <button type="submit" class="btn btn-primary px-4">
                                            <i class="fas fa-save me-2"></i>
                                            <?php echo $action == 'create' ? 'Create Booking' : 'Update Booking'; ?>
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-fill total amount when trip is selected
    const tripSelect = document.querySelector('select[name="trip_id"]');
    const amountInput = document.querySelector('input[name="total_amount"]');
    
    if (tripSelect && amountInput) {
        tripSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            if (price) {
                amountInput.value = price;
            }
        });
    }
});
</script>

<?php include 'includes/footer.php'; ?>