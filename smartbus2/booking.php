<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$page_title = "Book Tickets";
include 'includes/header.php';

// Get search parameters
$from = isset($_GET['from']) ? $smartBus->sanitizeInput($_GET['from']) : '';
$to = isset($_GET['to']) ? $smartBus->sanitizeInput($_GET['to']) : '';
$date = isset($_GET['date']) ? $smartBus->sanitizeInput($_GET['date']) : '';

$buses = [];
if ($from && $to && $date) {
    $buses = $smartBus->getAvailableBuses($from, $to, $date);
}
?>

<style>
    .search-card {
        background: linear-gradient(135deg, #ffffff 0%, #f8fafc 100%);
        border: 1px solid #e5e7eb;
        border-radius: 16px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.05);
    }
    
    .bus-card {
        border: 1px solid #e5e7eb;
        border-radius: 12px;
        transition: all 0.3s ease;
        overflow: hidden;
    }
    
    .bus-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
        border-color: #1a56db;
    }
    
    .bus-header {
        background: linear-gradient(135deg, #1a56db, #1e3a8a);
        color: white;
        padding: 1.5rem;
    }
    
    .route-display {
        display: flex;
        align-items: center;
        justify-content: space-between;
        background: #f8fafc;
        border-radius: 10px;
        padding: 1rem;
        margin: 1rem 0;
    }
    
    .route-point {
        text-align: center;
        flex: 1;
    }
    
    .route-arrow {
        color: #6b7280;
        margin: 0 1rem;
    }
    
    .time-badge {
        background: #1a56db;
        color: white;
        padding: 0.5rem 1rem;
        border-radius: 25px;
        font-weight: 600;
        font-size: 0.9rem;
    }
    
    .amenities-list {
        display: flex;
        flex-wrap: wrap;
        gap: 0.5rem;
        margin-top: 0.5rem;
    }
    
    .amenity-tag {
        background: #f0f4ff;
        color: #1a56db;
        padding: 0.25rem 0.75rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 500;
    }
    
    .seat-layout {
        display: grid;
        grid-template-columns: repeat(4, 1fr);
        gap: 0.75rem;
        padding: 1.5rem;
        background: #f8fafc;
        border-radius: 12px;
        margin: 1.5rem 0;
    }
    
    .seat-btn {
        width: 60px;
        height: 60px;
        border: 2px solid #e5e7eb;
        border-radius: 10px;
        background: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .seat-btn:hover {
        border-color: #1a56db;
        background: #f0f4ff;
    }
    
    .seat-btn.selected {
        background: #1a56db;
        color: white;
        border-color: #1a56db;
    }
    
    .seat-btn.occupied {
        background: #ef4444;
        color: white;
        border-color: #dc2626;
        cursor: not-allowed;
    }
    
    .summary-card {
        background: linear-gradient(135deg, #f8fafc 0%, #e5e7eb 100%);
        border-radius: 12px;
        border: 1px solid #e5e7eb;
    }
    
    .empty-state {
        text-align: center;
        padding: 4rem 2rem;
        background: white;
        border-radius: 12px;
        border: 2px dashed #e5e7eb;
    }
    
    .empty-state i {
        font-size: 4rem;
        color: #9ca3af;
        margin-bottom: 1.5rem;
    }
    
    .fade-in {
        animation: fadeIn 0.6s ease-in;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    .price-tag {
        font-size: 1.5rem;
        font-weight: 700;
        color: #0e9f6e;
    }
    
    .bus-type-badge {
        background: #0e9f6e;
        color: white;
        padding: 0.3rem 0.8rem;
        border-radius: 15px;
        font-size: 0.8rem;
        font-weight: 600;
    }
</style>

<div class="container my-5">
    <!-- Header Section -->
    <div class="row mb-5">
        <div class="col-12 text-center">
            <h1 class="display-5 fw-bold text-primary mb-3">Book Your Journey</h1>
            <p class="lead text-muted">Find and book the perfect bus for your trip across Uganda</p>
        </div>
    </div>
    
    <!-- Search Card -->
    <div class="row justify-content-center mb-5">
        <div class="col-lg-10">
            <div class="search-card p-4">
                <h4 class="mb-4 text-center"><i class="fas fa-search me-2 text-primary"></i>Find Your Trip</h4>
                <form method="GET" class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-dark">From City</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="fas fa-map-marker-alt text-primary"></i>
                            </span>
                            <select class="form-select border-start-0" name="from" required>
                                <option value="">Select departure city</option>
                                <option value="Kampala" <?php echo $from == 'Kampala' ? 'selected' : ''; ?>>Kampala</option>
                                <option value="Mbarara" <?php echo $from == 'Mbarara' ? 'selected' : ''; ?>>Mbarara</option>
                                <option value="Gulu" <?php echo $from == 'Gulu' ? 'selected' : ''; ?>>Gulu</option>
                                <option value="Jinja" <?php echo $from == 'Jinja' ? 'selected' : ''; ?>>Jinja</option>
                                <option value="Arua" <?php echo $from == 'Arua' ? 'selected' : ''; ?>>Arua</option>
                                <option value="Fort Portal" <?php echo $from == 'Fort Portal' ? 'selected' : ''; ?>>Fort Portal</option>
                                <option value="Masaka" <?php echo $from == 'Masaka' ? 'selected' : ''; ?>>Masaka</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold text-dark">To City</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="fas fa-map-marker-alt text-success"></i>
                            </span>
                            <select class="form-select border-start-0" name="to" required>
                                <option value="">Select destination city</option>
                                <option value="Kampala" <?php echo $to == 'Kampala' ? 'selected' : ''; ?>>Kampala</option>
                                <option value="Mbarara" <?php echo $to == 'Mbarara' ? 'selected' : ''; ?>>Mbarara</option>
                                <option value="Gulu" <?php echo $to == 'Gulu' ? 'selected' : ''; ?>>Gulu</option>
                                <option value="Jinja" <?php echo $to == 'Jinja' ? 'selected' : ''; ?>>Jinja</option>
                                <option value="Arua" <?php echo $to == 'Arua' ? 'selected' : ''; ?>>Arua</option>
                                <option value="Fort Portal" <?php echo $to == 'Fort Portal' ? 'selected' : ''; ?>>Fort Portal</option>
                                <option value="Masaka" <?php echo $to == 'Masaka' ? 'selected' : ''; ?>>Masaka</option>
                            </select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold text-dark">Travel Date</label>
                        <div class="input-group">
                            <span class="input-group-text bg-light border-end-0">
                                <i class="fas fa-calendar-alt text-warning"></i>
                            </span>
                            <input type="date" class="form-control border-start-0" name="date" 
                                   value="<?php echo $date; ?>" 
                                   min="<?php echo date('Y-m-d'); ?>" required>
                        </div>
                    </div>
                    <div class="col-md-1 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100 py-2">
                            <i class="fas fa-search"></i>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <?php if ($from && $to && $date): ?>
        <!-- Results Header -->
        <div class="row mb-4">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-1">Available Buses</h3>
                        <p class="text-muted mb-0">
                            <?php echo htmlspecialchars($from); ?> → <?php echo htmlspecialchars($to); ?> 
                            on <?php echo date('F j, Y', strtotime($date)); ?>
                        </p>
                    </div>
                    <span class="badge bg-primary fs-6"><?php echo count($buses); ?> buses found</span>
                </div>
            </div>
        </div>
        
        <?php if (count($buses) > 0): ?>
            <!-- Bus List -->
            <div class="row">
                <?php foreach ($buses as $bus): ?>
                    <div class="col-lg-6 mb-4 fade-in">
                        <div class="bus-card">
                            <div class="bus-header">
                                <div class="d-flex justify-content-between align-items-start">
                                    <div>
                                        <h5 class="mb-1">
                                            <i class="fas fa-bus me-2"></i><?php echo htmlspecialchars($bus['bus_name']); ?>
                                        </h5>
                                        <span class="bus-type-badge"><?php echo ucfirst($bus['bus_type']); ?> Class</span>
                                    </div>
                                    <div class="text-end">
                                        <div class="price-tag">UGX <?php echo number_format($bus['fare']); ?></div>
                                        <small class="opacity-90">per person</small>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="card-body p-4">
                                <!-- Route Display -->
                                <div class="route-display">
                                    <div class="route-point">
                                        <div class="fw-bold text-primary fs-5"><?php echo htmlspecialchars($bus['from_location']); ?></div>
                                        <div class="time-badge"><?php echo date('g:i A', strtotime($bus['departure_time'])); ?></div>
                                    </div>
                                    <div class="route-arrow">
                                        <i class="fas fa-arrow-right fa-2x"></i>
                                    </div>
                                    <div class="route-point">
                                        <div class="fw-bold text-primary fs-5"><?php echo htmlspecialchars($bus['to_location']); ?></div>
                                        <div class="time-badge"><?php echo date('g:i A', strtotime($bus['arrival_time'])); ?></div>
                                    </div>
                                </div>
                                
                                <!-- Bus Details -->
                                <div class="row mb-3">
                                    <div class="col-6">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-hashtag text-muted me-2"></i>
                                            <span><strong>Bus No:</strong> <?php echo htmlspecialchars($bus['bus_number']); ?></span>
                                        </div>
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-users text-muted me-2"></i>
                                            <span><strong>Capacity:</strong> <?php echo $bus['capacity']; ?> seats</span>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-clock text-muted me-2"></i>
                                            <span><strong>Duration:</strong> <?php echo $bus['duration']; ?> hours</span>
                                        </div>
                                        <div class="d-flex align-items-center mb-2">
                                            <i class="fas fa-chair text-muted me-2"></i>
                                            <?php 
                                            $availableSeats = $smartBus->getAvailableSeats($bus['id'], $date);
                                            $availableCount = count($availableSeats);
                                            ?>
                                            <span><strong>Available:</strong> 
                                                <span class="<?php echo $availableCount < 10 ? 'text-warning' : 'text-success'; ?> fw-bold">
                                                    <?php echo $availableCount; ?> seats
                                                </span>
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                
                                <!-- Amenities -->
                                <div class="amenities-list">
                                    <?php if ($bus['wifi']): ?>
                                        <span class="amenity-tag"><i class="fas fa-wifi me-1"></i>WiFi</span>
                                    <?php endif; ?>
                                    <?php if ($bus['ac']): ?>
                                        <span class="amenity-tag"><i class="fas fa-snowflake me-1"></i>AC</span>
                                    <?php endif; ?>
                                    <?php if ($bus['charging_ports']): ?>
                                        <span class="amenity-tag"><i class="fas fa-plug me-1"></i>Charging</span>
                                    <?php endif; ?>
                                    <?php if ($bus['entertainment']): ?>
                                        <span class="amenity-tag"><i class="fas fa-tv me-1"></i>Entertainment</span>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Button -->
                                <div class="text-center mt-4">
                                    <a href="booking.php?bus_id=<?php echo $bus['id']; ?>&date=<?php echo $date; ?>&from=<?php echo $from; ?>&to=<?php echo $to; ?>" 
                                       class="btn btn-primary btn-lg px-5">
                                        <i class="fas fa-ticket-alt me-2"></i>Select Seats
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- No Buses Found -->
            <div class="empty-state">
                <i class="fas fa-bus-slash"></i>
                <h4 class="text-gray-600 mb-3">No Buses Available</h4>
                <p class="text-muted mb-4">We couldn't find any buses for your selected route and date. Please try different dates or routes.</p>
                <a href="booking.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-search me-2"></i> Search Again
                </a>
            </div>
        <?php endif; ?>
    <?php else: ?>
        <!-- Initial State -->
        <div class="empty-state">
            <i class="fas fa-route"></i>
            <h4 class="text-gray-600 mb-3">Find Your Perfect Bus</h4>
            <p class="text-muted mb-4">Enter your travel details above to see available buses and prices</p>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Set minimum date to today
    const dateInput = document.querySelector('input[name="date"]');
    const today = new Date().toISOString().split('T')[0];
    dateInput.min = today;
    
    // Filter destination options based on departure selection
    const fromSelect = document.querySelector('select[name="from"]');
    const toSelect = document.querySelector('select[name="to"]');
    
    fromSelect.addEventListener('change', function() {
        const selectedFrom = this.value;
        
        // Enable all options first
        Array.from(toSelect.options).forEach(option => {
            option.disabled = false;
        });
        
        // Disable the selected "from" option in "to" dropdown
        if (selectedFrom) {
            Array.from(toSelect.options).forEach(option => {
                if (option.value === selectedFrom) {
                    option.disabled = true;
                }
            });
            
            // If current "to" value is the same as "from", clear it
            if (toSelect.value === selectedFrom) {
                toSelect.value = '';
            }
        }
    });
    
    // Trigger change event on page load if "from" has a value
    if (fromSelect.value) {
        fromSelect.dispatchEvent(new Event('change'));
    }
});
</script>

<?php include 'includes/footer.php'; ?>