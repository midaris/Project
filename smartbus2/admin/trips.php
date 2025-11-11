<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isset($_SESSION['admin_id'])) {
    header('Location: login.php');
    exit;
}

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_trip'])) {
        // Add new trip
        $route_id = $_POST['route_id'];
        $bus_id = $_POST['bus_id'];
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $price = $_POST['price'];
        $available_seats = $_POST['available_seats'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO trips (route_id, bus_id, departure_time, arrival_time, price, available_seats, status) VALUES (?, ?, ?, ?, ?, ?, 'scheduled')");
            $stmt->execute([$route_id, $bus_id, $departure_time, $arrival_time, $price, $available_seats]);
            $_SESSION['success_message'] = "Trip added successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error adding trip: " . $e->getMessage();
        }
    } elseif (isset($_POST['update_trip'])) {
        // Update trip
        $trip_id = $_POST['trip_id'];
        $route_id = $_POST['route_id'];
        $bus_id = $_POST['bus_id'];
        $departure_time = $_POST['departure_time'];
        $arrival_time = $_POST['arrival_time'];
        $price = $_POST['price'];
        $available_seats = $_POST['available_seats'];
        $status = $_POST['status'];
        
        try {
            $stmt = $pdo->prepare("UPDATE trips SET route_id = ?, bus_id = ?, departure_time = ?, arrival_time = ?, price = ?, available_seats = ?, status = ? WHERE id = ?");
            $stmt->execute([$route_id, $bus_id, $departure_time, $arrival_time, $price, $available_seats, $status, $trip_id]);
            $_SESSION['success_message'] = "Trip updated successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error updating trip: " . $e->getMessage();
        }
    } elseif (isset($_POST['delete_trip'])) {
        // Delete trip
        $trip_id = $_POST['trip_id'];
        
        try {
            // Check if trip has bookings
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE trip_id = ?");
            $stmt->execute([$trip_id]);
            $bookings_count = $stmt->fetchColumn();
            
            if ($bookings_count > 0) {
                $_SESSION['error_message'] = "Cannot delete trip with existing bookings!";
            } else {
                $stmt = $pdo->prepare("DELETE FROM trips WHERE id = ?");
                $stmt->execute([$trip_id]);
                $_SESSION['success_message'] = "Trip deleted successfully!";
            }
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error deleting trip: " . $e->getMessage();
        }
    } elseif (isset($_POST['cancel_trip'])) {
        // Cancel trip
        $trip_id = $_POST['trip_id'];
        
        try {
            $stmt = $pdo->prepare("UPDATE trips SET status = 'cancelled' WHERE id = ?");
            $stmt->execute([$trip_id]);
            $_SESSION['success_message'] = "Trip cancelled successfully!";
        } catch (PDOException $e) {
            $_SESSION['error_message'] = "Error cancelling trip: " . $e->getMessage();
        }
    }
    
    header('Location: trips.php');
    exit;
}

// Handle filters
$filter_status = $_GET['status'] ?? '';
$filter_date = $_GET['date'] ?? '';
$filter_route = $_GET['route'] ?? '';

// Build query with filters
$query = "SELECT t.*, r.from_city, r.to_city, r.distance, b.plate_number, b.bus_type, b.capacity 
          FROM trips t 
          JOIN routes r ON t.route_id = r.id 
          JOIN buses b ON t.bus_id = b.id 
          WHERE 1=1";

$params = [];

if (!empty($filter_status)) {
    $query .= " AND t.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_date)) {
    $query .= " AND DATE(t.departure_time) = ?";
    $params[] = $filter_date;
}

if (!empty($filter_route)) {
    $query .= " AND t.route_id = ?";
    $params[] = $filter_route;
}

$query .= " ORDER BY t.departure_time DESC";

// Get trips
try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $trips = $stmt->fetchAll();
    
    // Get trip statistics
    $stmt = $pdo->query("SELECT COUNT(*) as total_trips FROM trips");
    $totalTrips = $stmt->fetch()['total_trips'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as scheduled_trips FROM trips WHERE status = 'scheduled'");
    $scheduledTrips = $stmt->fetch()['scheduled_trips'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as active_trips FROM trips WHERE status = 'active'");
    $activeTrips = $stmt->fetch()['active_trips'];
    
    $stmt = $pdo->query("SELECT COUNT(*) as completed_trips FROM trips WHERE status = 'completed'");
    $completedTrips = $stmt->fetch()['completed_trips'];
    
    // Get routes for filter dropdown
    $stmt = $pdo->query("SELECT id, from_city, to_city FROM routes ORDER BY from_city, to_city");
    $routes = $stmt->fetchAll();
    
    // Get buses for form dropdown
    $stmt = $pdo->query("SELECT id, plate_number, bus_type, capacity FROM buses WHERE status = 'active' ORDER BY plate_number");
    $buses = $stmt->fetchAll();
    
    // Today's trips
    $stmt = $pdo->query("SELECT COUNT(*) as today_trips FROM trips WHERE DATE(departure_time) = CURDATE()");
    $todayTrips = $stmt->fetch()['today_trips'];
    
} catch (PDOException $e) {
    error_log("Trips page error: " . $e->getMessage());
    $trips = $routes = $buses = [];
    $totalTrips = $scheduledTrips = $activeTrips = $completedTrips = $todayTrips = 0;
}

$page_title = "Trip Management";
include 'includes/header.php';
?>

<style>
    .trip-card {
        background: white;
        border-radius: 16px;
        border: 1px solid var(--border);
        transition: all 0.3s ease;
        overflow: hidden;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
    }
    
    .trip-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
    }
    
    .trip-header {
        background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
        color: white;
        padding: 1.5rem;
        position: relative;
        overflow: hidden;
    }
    
    .trip-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: url('data:image/svg+xml,<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0,0 L100,0 L100,100 Z" fill="rgba(255,255,255,0.1)"/></svg>');
        background-size: cover;
    }
    
    .trip-route {
        font-size: 1.25rem;
        font-weight: 700;
        margin-bottom: 0.5rem;
    }
    
    .trip-distance {
        font-size: 0.9rem;
        opacity: 0.9;
    }
    
    .trip-details {
        padding: 1.5rem;
    }
    
    .detail-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid var(--border);
    }
    
    .detail-item:last-child {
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
    
    .time-badge {
        background: linear-gradient(135deg, var(--info) 0%, #2563eb 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
    }
    
    .price-badge {
        background: linear-gradient(135deg, var(--secondary) 0%, #0d8a5f 100%);
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.875rem;
    }
    
    .seats-badge {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning);
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 600;
        font-size: 0.875rem;
        border: 1px solid rgba(245, 158, 11, 0.3);
    }
    
    .status-badge {
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .status-scheduled { background: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.3); }
    .status-active { background: rgba(14, 159, 110, 0.1); color: var(--secondary); border: 1px solid rgba(14, 159, 110, 0.3); }
    .status-completed { background: rgba(107, 114, 128, 0.1); color: var(--gray); border: 1px solid rgba(107, 114, 128, 0.3); }
    .status-cancelled { background: rgba(220, 38, 38, 0.1); color: var(--danger); border: 1px solid rgba(220, 38, 38, 0.3); }
    
    .action-buttons {
        display: flex;
        gap: 0.5rem;
        margin-top: 1rem;
    }
    
    .action-btn {
        flex: 1;
        padding: 0.75rem;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.875rem;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }
    
    .action-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }
    
    .btn-edit { background: rgba(59, 130, 246, 0.1); color: var(--info); border: 1px solid rgba(59, 130, 246, 0.3); }
    .btn-edit:hover { background: var(--info); color: white; }
    
    .btn-delete { background: rgba(220, 38, 38, 0.1); color: var(--danger); border: 1px solid rgba(220, 38, 38, 0.3); }
    .btn-delete:hover { background: var(--danger); color: white; }
    
    .btn-cancel { background: rgba(245, 158, 11, 0.1); color: var(--warning); border: 1px solid rgba(245, 158, 11, 0.3); }
    .btn-cancel:hover { background: var(--warning); color: white; }
    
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
    
    .empty-state {
        text-align: center;
        padding: 3rem 2rem;
    }
    
    .empty-state-icon {
        font-size: 4rem;
        color: var(--border);
        margin-bottom: 1.5rem;
    }
    
    .progress-bar {
        height: 8px;
        background: var(--border);
        border-radius: 4px;
        overflow: hidden;
        margin-top: 0.5rem;
    }
    
    .progress-fill {
        height: 100%;
        background: linear-gradient(90deg, var(--secondary), var(--primary));
        border-radius: 4px;
        transition: width 0.3s ease;
    }
    
    .urgent-trip {
        border-left: 4px solid var(--danger);
        animation: pulse 2s infinite;
    }
    
    @keyframes pulse {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
        70% { box-shadow: 0 0 0 10px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }
</style>

<div class="admin-header">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-6">
                <div class="d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 50px; height: 50px;">
                            <i class="fas fa-calendar-alt text-white"></i>
                        </div>
                    </div>
                    <div>
                        <h1 class="h3 mb-1 fw-bold text-dark">Trip Schedule Management</h1>
                        <p class="text-muted mb-0">Manage and monitor all bus trips</p>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-end">
                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addTripModal">
                    <i class="fas fa-plus-circle me-2"></i>Schedule New Trip
                </button>
            </div>
        </div>
    </div>
</div>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar -->
        <?php include 'includes/sidebar.php'; ?>
        
        <!-- Main Content -->
        <div class="col-lg-10">
            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-item">
                    <div class="stat-value"><?php echo $totalTrips; ?></div>
                    <div class="stat-label">Total Trips</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $scheduledTrips; ?></div>
                    <div class="stat-label">Scheduled</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $activeTrips; ?></div>
                    <div class="stat-label">Active Now</div>
                </div>
                <div class="stat-item">
                    <div class="stat-value"><?php echo $completedTrips; ?></div>
                    <div class="stat-label">Completed</div>
                </div>
            </div>
            
            <!-- Filters -->
            <div class="filter-card">
                <form method="GET" class="row g-3 align-items-end">
                    <div class="col-md-3">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="">All Statuses</option>
                            <option value="scheduled" <?php echo $filter_status === 'scheduled' ? 'selected' : ''; ?>>Scheduled</option>
                            <option value="active" <?php echo $filter_status === 'active' ? 'selected' : ''; ?>>Active</option>
                            <option value="completed" <?php echo $filter_status === 'completed' ? 'selected' : ''; ?>>Completed</option>
                            <option value="cancelled" <?php echo $filter_status === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Date</label>
                        <input type="date" name="date" class="form-control" value="<?php echo $filter_date; ?>">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Route</label>
                        <select name="route" class="form-select">
                            <option value="">All Routes</option>
                            <?php foreach ($routes as $route): ?>
                                <option value="<?php echo $route['id']; ?>" <?php echo $filter_route == $route['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <button type="submit" class="btn btn-primary w-100 rounded-pill">
                            <i class="fas fa-filter me-2"></i>Filter
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Trips Grid -->
            <div class="row">
                <?php if (count($trips) > 0): ?>
                    <?php foreach ($trips as $trip): 
                        $is_urgent = strtotime($trip['departure_time']) - time() < 3600 && $trip['status'] == 'scheduled';
                        $seats_percentage = ($trip['available_seats'] / $trip['capacity']) * 100;
                    ?>
                        <div class="col-lg-4 col-md-6 mb-4">
                            <div class="trip-card <?php echo $is_urgent ? 'urgent-trip' : ''; ?>">
                                <div class="trip-header">
                                    <div class="trip-route">
                                        <?php echo htmlspecialchars($trip['from_city']); ?> → <?php echo htmlspecialchars($trip['to_city']); ?>
                                    </div>
                                    <div class="trip-distance"><?php echo $trip['distance']; ?> km</div>
                                </div>
                                <div class="trip-details">
                                    <div class="detail-item">
                                        <span class="detail-label">Departure</span>
                                        <span class="time-badge">
                                            <i class="fas fa-clock me-1"></i>
                                            <?php echo date('M j, g:i A', strtotime($trip['departure_time'])); ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Arrival</span>
                                        <span class="time-badge">
                                            <i class="fas fa-flag-checkered me-1"></i>
                                            <?php echo date('M j, g:i A', strtotime($trip['arrival_time'])); ?>
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Bus</span>
                                        <span class="detail-value">
                                            <?php echo htmlspecialchars($trip['plate_number']); ?> (<?php echo htmlspecialchars($trip['bus_type']); ?>)
                                        </span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Price</span>
                                        <span class="price-badge">UGX <?php echo number_format($trip['price']); ?></span>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Available Seats</span>
                                        <span class="seats-badge"><?php echo $trip['available_seats']; ?>/<?php echo $trip['capacity']; ?></span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill" style="width: <?php echo $seats_percentage; ?>%"></div>
                                    </div>
                                    <div class="detail-item">
                                        <span class="detail-label">Status</span>
                                        <span class="status-badge status-<?php echo $trip['status']; ?>">
                                            <i class="fas fa-circle me-1 small"></i><?php echo ucfirst($trip['status']); ?>
                                        </span>
                                    </div>
                                    
                                    <div class="action-buttons">
                                        <button class="action-btn btn-edit" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#editTripModal"
                                                data-trip-id="<?php echo $trip['id']; ?>"
                                                data-route-id="<?php echo $trip['route_id']; ?>"
                                                data-bus-id="<?php echo $trip['bus_id']; ?>"
                                                data-departure-time="<?php echo date('Y-m-d\TH:i', strtotime($trip['departure_time'])); ?>"
                                                data-arrival-time="<?php echo date('Y-m-d\TH:i', strtotime($trip['arrival_time'])); ?>"
                                                data-price="<?php echo $trip['price']; ?>"
                                                data-available-seats="<?php echo $trip['available_seats']; ?>"
                                                data-status="<?php echo $trip['status']; ?>">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if ($trip['status'] == 'scheduled'): ?>
                                            <button class="action-btn btn-cancel" 
                                                    data-bs-toggle="modal" 
                                                    data-bs-target="#cancelTripModal"
                                                    data-trip-id="<?php echo $trip['id']; ?>"
                                                    data-route="<?php echo htmlspecialchars($trip['from_city']); ?> → <?php echo htmlspecialchars($trip['to_city']); ?>">
                                                <i class="fas fa-times"></i> Cancel
                                            </button>
                                        <?php endif; ?>
                                        <button class="action-btn btn-delete" 
                                                data-bs-toggle="modal" 
                                                data-bs-target="#deleteTripModal"
                                                data-trip-id="<?php echo $trip['id']; ?>"
                                                data-route="<?php echo htmlspecialchars($trip['from_city']); ?> → <?php echo htmlspecialchars($trip['to_city']); ?>">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="col-12">
                        <div class="dashboard-card">
                            <div class="empty-state">
                                <div class="empty-state-icon">
                                    <i class="fas fa-calendar-alt"></i>
                                </div>
                                <h5 class="mb-2">No Trips Found</h5>
                                <p class="text-muted mb-4">Schedule your first trip to get started.</p>
                                <button class="btn btn-primary px-4 py-2 rounded-pill" data-bs-toggle="modal" data-bs-target="#addTripModal">
                                    <i class="fas fa-plus-circle me-2"></i>Schedule First Trip
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Add Trip Modal -->
<div class="modal fade" id="addTripModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-plus-circle me-2"></i>Schedule New Trip</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="route_id">Route</label>
                                <select class="form-select" id="route_id" name="route_id" required>
                                    <option value="">Select Route</option>
                                    <?php foreach ($routes as $route): ?>
                                        <option value="<?php echo $route['id']; ?>">
                                            <?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="bus_id">Bus</label>
                                <select class="form-select" id="bus_id" name="bus_id" required>
                                    <option value="">Select Bus</option>
                                    <?php foreach ($buses as $bus): ?>
                                        <option value="<?php echo $bus['id']; ?>" data-capacity="<?php echo $bus['capacity']; ?>">
                                            <?php echo htmlspecialchars($bus['plate_number']); ?> (<?php echo htmlspecialchars($bus['bus_type']); ?> - <?php echo $bus['capacity']; ?> seats)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="departure_time">Departure Time</label>
                                <input type="datetime-local" class="form-control" id="departure_time" name="departure_time" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="arrival_time">Arrival Time</label>
                                <input type="datetime-local" class="form-control" id="arrival_time" name="arrival_time" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="price">Price per Seat (UGX)</label>
                                <input type="number" class="form-control" id="price" name="price" required min="1000" step="1000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="available_seats">Available Seats</label>
                                <input type="number" class="form-control" id="available_seats" name="available_seats" required min="1" max="100">
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="add_trip" class="btn btn-primary rounded-pill px-4">Schedule Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Edit Trip Modal -->
<div class="modal fade" id="editTripModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-edit me-2"></i>Edit Trip</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="edit_trip_id" name="trip_id">
                <div class="modal-body">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_route_id">Route</label>
                                <select class="form-select" id="edit_route_id" name="route_id" required>
                                    <?php foreach ($routes as $route): ?>
                                        <option value="<?php echo $route['id']; ?>">
                                            <?php echo htmlspecialchars($route['from_city']); ?> → <?php echo htmlspecialchars($route['to_city']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_bus_id">Bus</label>
                                <select class="form-select" id="edit_bus_id" name="bus_id" required>
                                    <?php foreach ($buses as $bus): ?>
                                        <option value="<?php echo $bus['id']; ?>">
                                            <?php echo htmlspecialchars($bus['plate_number']); ?> (<?php echo htmlspecialchars($bus['bus_type']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_departure_time">Departure Time</label>
                                <input type="datetime-local" class="form-control" id="edit_departure_time" name="departure_time" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_arrival_time">Arrival Time</label>
                                <input type="datetime-local" class="form-control" id="edit_arrival_time" name="arrival_time" required>
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_price">Price per Seat (UGX)</label>
                                <input type="number" class="form-control" id="edit_price" name="price" required min="1000" step="1000">
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_available_seats">Available Seats</label>
                                <input type="number" class="form-control" id="edit_available_seats" name="available_seats" required min="0" max="100">
                            </div>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label class="form-label" for="edit_status">Status</label>
                                <select class="form-select" id="edit_status" name="status" required>
                                    <option value="scheduled">Scheduled</option>
                                    <option value="active">Active</option>
                                    <option value="completed">Completed</option>
                                    <option value="cancelled">Cancelled</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="update_trip" class="btn btn-primary rounded-pill px-4">Update Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Cancel Trip Modal -->
<div class="modal fade" id="cancelTripModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-times me-2"></i>Cancel Trip</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="cancel_trip_id" name="trip_id">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="bg-warning bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-exclamation-triangle fa-2x text-warning"></i>
                        </div>
                        <h5 class="fw-bold">Cancel Trip</h5>
                        <p class="text-muted">Are you sure you want to cancel trip <span id="cancel_trip_route" class="fw-bold text-dark"></span>?</p>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Keep Scheduled</button>
                    <button type="submit" name="cancel_trip" class="btn btn-warning rounded-pill px-4">Cancel Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Delete Trip Modal -->
<div class="modal fade" id="deleteTripModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-white"><i class="fas fa-trash me-2"></i>Delete Trip</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST">
                <input type="hidden" id="delete_trip_id" name="trip_id">
                <div class="modal-body">
                    <div class="text-center mb-4">
                        <div class="bg-danger bg-opacity-10 rounded-circle d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px;">
                            <i class="fas fa-exclamation-triangle fa-2x text-danger"></i>
                        </div>
                        <h5 class="fw-bold">Confirm Deletion</h5>
                        <p class="text-muted">Are you sure you want to delete trip <span id="delete_trip_route" class="fw-bold text-dark"></span>? This action cannot be undone.</p>
                    </div>
                </div>
                <div class="modal-footer border-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" name="delete_trip" class="btn btn-danger rounded-pill px-4">Delete Trip</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Edit trip modal handler
    const editTripModal = document.getElementById('editTripModal');
    if (editTripModal) {
        editTripModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('edit_trip_id').value = button.getAttribute('data-trip-id');
            document.getElementById('edit_route_id').value = button.getAttribute('data-route-id');
            document.getElementById('edit_bus_id').value = button.getAttribute('data-bus-id');
            document.getElementById('edit_departure_time').value = button.getAttribute('data-departure-time');
            document.getElementById('edit_arrival_time').value = button.getAttribute('data-arrival-time');
            document.getElementById('edit_price').value = button.getAttribute('data-price');
            document.getElementById('edit_available_seats').value = button.getAttribute('data-available-seats');
            document.getElementById('edit_status').value = button.getAttribute('data-status');
        });
    }
    
    // Cancel trip modal handler
    const cancelTripModal = document.getElementById('cancelTripModal');
    if (cancelTripModal) {
        cancelTripModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('cancel_trip_id').value = button.getAttribute('data-trip-id');
            document.getElementById('cancel_trip_route').textContent = button.getAttribute('data-route');
        });
    }
    
    // Delete trip modal handler
    const deleteTripModal = document.getElementById('deleteTripModal');
    if (deleteTripModal) {
        deleteTripModal.addEventListener('show.bs.modal', function(event) {
            const button = event.relatedTarget;
            document.getElementById('delete_trip_id').value = button.getAttribute('data-trip-id');
            document.getElementById('delete_trip_route').textContent = button.getAttribute('data-route');
        });
    }
    
    // Auto-set available seats based on bus capacity
    const busSelect = document.getElementById('bus_id');
    const seatsInput = document.getElementById('available_seats');
    if (busSelect && seatsInput) {
        busSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const capacity = selectedOption.getAttribute('data-capacity');
            if (capacity) {
                seatsInput.value = capacity;
                seatsInput.max = capacity;
            }
        });
    }
    
    // Show success/error messages
    <?php if (isset($_SESSION['success_message'])): ?>
        showNotification('<?php echo $_SESSION['success_message']; ?>', 'success');
        <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['error_message'])): ?>
        showNotification('<?php echo $_SESSION['error_message']; ?>', 'error');
        <?php unset($_SESSION['error_message']); ?>
    <?php endif; ?>
});

function showNotification(message, type) {
    const notification = document.createElement('div');
    notification.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show position-fixed`;
    notification.style.cssText = 'top: 20px; right: 20px; z-index: 9999; min-width: 300px;';
    notification.innerHTML = `
        <div class="d-flex align-items-center">
            <i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-triangle'} me-2"></i>
            <span>${message}</span>
            <button type="button" class="btn-close ms-auto" data-bs-dismiss="alert"></button>
        </div>
    `;
    
    document.body.appendChild(notification);
    
    setTimeout(() => {
        if (notification.parentNode) {
            notification.parentNode.removeChild(notification);
        }
    }, 5000);
}

// Auto-refresh for active trips
setInterval(() => {
    const activeTrips = document.querySelectorAll('.status-badge.status-active, .status-badge.status-scheduled');
    if (activeTrips.length > 0) {
        console.log('Refreshing trip status...');
        // Implement AJAX refresh here if needed
    }
}, 30000);
</script>

<?php include 'includes/footer.php'; ?>