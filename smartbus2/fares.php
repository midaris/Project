<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

$page_title = "Fares & Routes";

// Get all routes with fares
try {
    $stmt = $pdo->query("
        SELECT 
            r.id,
            r.from_city,
            r.to_city,
            r.distance,
            r.duration,
            r.fare,
            r.status,
            COUNT(DISTINCT t.id) as trip_count
        FROM routes r
        LEFT JOIN trips t ON r.id = t.route_id AND t.status = 'active'
        WHERE r.status = 'active'
        GROUP BY r.id
        ORDER BY r.from_city, r.to_city
    ");
    $routes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $routes = [];
    error_log("Database error: " . $e->getMessage());
}

// Group routes by departure city
$grouped_routes = [];
foreach ($routes as $route) {
    $grouped_routes[$route['from_city']][] = $route;
}

include 'includes/header.php';
?>

<style>
    :root {
        --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        --success-gradient: linear-gradient(135deg, #11998e 0%, #38ef7d 100%);
        --info-gradient: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
        --warning-gradient: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
        --card-shadow: 0 4px 6px rgba(0, 0, 0, 0.07);
        --card-shadow-hover: 0 20px 40px rgba(0, 0, 0, 0.12);
        --border-radius: 16px;
        --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    body {
        background: linear-gradient(135deg, #f5f7fa 0%, #c3cfe2 100%);
        min-height: 100vh;
    }
    
    .hero-section {
        background: var(--primary-gradient);
        padding: 5rem 0 3rem;
        position: relative;
        overflow: hidden;
    }
    
    .hero-section::before,
    .hero-section::after {
        content: '';
        position: absolute;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
    }
    
    .hero-section::before {
        top: -40%;
        right: -15%;
        width: 600px;
        height: 600px;
    }
    
    .hero-section::after {
        bottom: -30%;
        left: -10%;
        width: 400px;
        height: 400px;
    }
    
    .hero-content {
        position: relative;
        z-index: 2;
        color: white;
        text-align: center;
    }
    
    .hero-content h1 {
        font-size: 3.5rem;
        font-weight: 800;
        margin-bottom: 1rem;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
    }
    
    .hero-content p {
        font-size: 1.25rem;
        opacity: 0.95;
        max-width: 700px;
        margin: 0 auto;
    }
    
    .search-section {
        margin-top: -2rem;
        margin-bottom: 3rem;
        position: relative;
        z-index: 3;
    }
    
    .search-card {
        background: white;
        border-radius: var(--border-radius);
        padding: 2.5rem;
        box-shadow: var(--card-shadow-hover);
    }
    
    .search-form {
        display: grid;
        grid-template-columns: 1fr 1fr auto;
        gap: 1.5rem;
        align-items: end;
    }
    
    .form-group {
        margin: 0;
    }
    
    .form-label {
        display: block;
        font-weight: 600;
        color: #1f2937;
        margin-bottom: 0.75rem;
        font-size: 0.95rem;
    }
    
    .form-control {
        width: 100%;
        padding: 1rem 1.25rem;
        border: 2px solid #e5e7eb;
        border-radius: 12px;
        font-size: 1rem;
        transition: var(--transition);
        background: #f9fafb;
    }
    
    .form-control:focus {
        outline: none;
        border-color: #667eea;
        background: white;
        box-shadow: 0 0 0 4px rgba(102, 126, 234, 0.1);
    }
    
    .search-btn {
        background: var(--primary-gradient);
        color: white;
        padding: 1rem 2.5rem;
        border-radius: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 0.75rem;
        white-space: nowrap;
    }
    
    .search-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 28px rgba(102, 126, 234, 0.4);
    }
    
    .quick-filters {
        display: flex;
        gap: 1rem;
        margin-top: 1.5rem;
        flex-wrap: wrap;
    }
    
    .filter-btn {
        padding: 0.5rem 1.25rem;
        border-radius: 20px;
        border: 2px solid #e5e7eb;
        background: white;
        color: #6b7280;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        font-size: 0.875rem;
    }
    
    .filter-btn:hover,
    .filter-btn.active {
        background: var(--primary-gradient);
        border-color: transparent;
        color: white;
        transform: translateY(-2px);
    }
    
    .section-title {
        font-size: 2rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 1.5rem;
    }
    
    .routes-container {
        margin-bottom: 4rem;
    }
    
    .city-section {
        margin-bottom: 3rem;
    }
    
    .city-header {
        background: white;
        border-radius: 12px;
        padding: 1.5rem 2rem;
        margin-bottom: 1.5rem;
        box-shadow: var(--card-shadow);
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .city-icon {
        width: 60px;
        height: 60px;
        background: var(--primary-gradient);
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: white;
        font-size: 1.5rem;
    }
    
    .city-name {
        font-size: 1.75rem;
        font-weight: 700;
        color: #1f2937;
        margin: 0;
    }
    
    .city-subtitle {
        color: #6b7280;
        font-size: 0.95rem;
        margin: 0;
    }
    
    .routes-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
        gap: 1.5rem;
    }
    
    .route-card {
        background: white;
        border-radius: var(--border-radius);
        overflow: hidden;
        box-shadow: var(--card-shadow);
        transition: var(--transition);
        position: relative;
    }
    
    .route-card::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        height: 4px;
        background: var(--primary-gradient);
        opacity: 0;
        transition: var(--transition);
    }
    
    .route-card:hover {
        transform: translateY(-8px);
        box-shadow: var(--card-shadow-hover);
    }
    
    .route-card:hover::before {
        opacity: 1;
    }
    
    .route-header {
        padding: 1.75rem;
        background: linear-gradient(135deg, #f8f9ff 0%, #f0f4ff 100%);
    }
    
    .route-path {
        display: flex;
        align-items: center;
        gap: 1rem;
    }
    
    .location-point {
        flex: 1;
        text-align: center;
    }
    
    .location-name {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.25rem;
    }
    
    .location-label {
        font-size: 0.75rem;
        color: #6b7280;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .route-arrow {
        width: 50px;
        height: 50px;
        background: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #667eea;
        font-size: 1.25rem;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        flex-shrink: 0;
    }
    
    .route-body {
        padding: 1.75rem;
    }
    
    .route-details {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 1.25rem;
        margin-bottom: 1.5rem;
    }
    
    .detail-item {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }
    
    .detail-icon {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%);
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #667eea;
        flex-shrink: 0;
    }
    
    .detail-content small {
        display: block;
        font-size: 0.75rem;
        color: #6b7280;
        margin-bottom: 0.15rem;
    }
    
    .detail-content strong {
        font-size: 0.95rem;
        color: #1f2937;
        font-weight: 600;
    }
    
    .fare-section {
        background: linear-gradient(135deg, #fff5e6 0%, #ffe8cc 100%);
        border-radius: 12px;
        padding: 1.25rem;
        margin-bottom: 1.5rem;
        border-left: 4px solid #f59e0b;
    }
    
    .fare-label {
        font-size: 0.875rem;
        color: #92400e;
        font-weight: 600;
        margin-bottom: 0.5rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    
    .fare-amount {
        font-size: 2rem;
        font-weight: 800;
        color: #1f2937;
    }
    
    .fare-amount .currency {
        font-size: 1.25rem;
        color: #6b7280;
        font-weight: 600;
    }
    
    .trip-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
        color: #065f46;
        padding: 0.5rem 1rem;
        border-radius: 20px;
        font-size: 0.813rem;
        font-weight: 700;
        margin-top: 0.5rem;
    }
    
    .book-btn {
        width: 100%;
        background: var(--primary-gradient);
        color: white;
        padding: 1rem 1.5rem;
        border-radius: 12px;
        font-weight: 700;
        border: none;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
    }
    
    .book-btn:hover {
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(102, 126, 234, 0.4);
    }
    
    .pricing-info {
        background: white;
        border-radius: var(--border-radius);
        padding: 3rem;
        box-shadow: var(--card-shadow);
        margin-bottom: 4rem;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 2rem;
        margin-top: 2rem;
    }
    
    .info-card {
        padding: 2rem;
        border-radius: 12px;
        border: 2px solid #e5e7eb;
        transition: var(--transition);
    }
    
    .info-card:hover {
        border-color: #667eea;
        transform: translateY(-5px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }
    
    .info-icon {
        width: 60px;
        height: 60px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        margin-bottom: 1rem;
        color: white;
    }
    
    .info-card:nth-child(1) .info-icon {
        background: var(--primary-gradient);
    }
    
    .info-card:nth-child(2) .info-icon {
        background: var(--success-gradient);
    }
    
    .info-card:nth-child(3) .info-icon {
        background: var(--info-gradient);
    }
    
    .info-card:nth-child(4) .info-icon {
        background: var(--warning-gradient);
    }
    
    .info-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #1f2937;
        margin-bottom: 0.75rem;
    }
    
    .info-description {
        color: #6b7280;
        line-height: 1.6;
        font-size: 0.95rem;
    }
    
    .empty-state {
        background: white;
        border-radius: var(--border-radius);
        padding: 4rem 2rem;
        text-align: center;
        box-shadow: var(--card-shadow);
    }
    
    .empty-state-icon {
        width: 100px;
        height: 100px;
        background: linear-gradient(135deg, #f8f9ff 0%, #e8ecff 100%);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 1.5rem;
    }
    
    .empty-state-icon i {
        font-size: 3rem;
        color: #667eea;
    }
    
    @media (max-width: 768px) {
        .hero-content h1 {
            font-size: 2.5rem;
        }
        
        .search-form {
            grid-template-columns: 1fr;
        }
        
        .search-btn {
            justify-content: center;
        }
        
        .routes-grid {
            grid-template-columns: 1fr;
        }
        
        .route-details {
            grid-template-columns: 1fr;
        }
        
        .info-grid {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="hero-section">
    <div class="container">
        <div class="hero-content">
            <h1>Fares & Routes</h1>
            <p>Find the best fares for your journey. Transparent pricing with no hidden charges.</p>
        </div>
    </div>
</div>

<div class="container">
    <div class="search-section">
        <div class="search-card">
            <form class="search-form" id="searchForm">
                <div class="form-group">
                    <label class="form-label">From</label>
                    <select class="form-control" id="fromCity" name="from_city">
                        <option value="">Select departure city</option>
                        <?php
                        $cities = array_unique(array_column($routes, 'from_city'));
                        sort($cities);
                        foreach ($cities as $city): ?>
                            <option value="<?php echo htmlspecialchars($city); ?>"><?php echo htmlspecialchars($city); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">To</label>
                    <select class="form-control" id="toCity" name="to_city">
                        <option value="">Select destination</option>
                        <?php
                        $destinations = array_unique(array_column($routes, 'to_city'));
                        sort($destinations);
                        foreach ($destinations as $city): ?>
                            <option value="<?php echo htmlspecialchars($city); ?>"><?php echo htmlspecialchars($city); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <button type="submit" class="search-btn">
                    <i class="fas fa-search"></i>
                    Search
                </button>
            </form>
            
            <div class="quick-filters">
                <button class="filter-btn active" data-filter="all">All Routes</button>
                <button class="filter-btn" data-filter="popular">Popular Routes</button>
                <button class="filter-btn" data-filter="express">Express Routes</button>
                <button class="filter-btn" data-filter="economy">Economy Fares</button>
            </div>
        </div>
    </div>
    
    <div class="routes-container">
        <?php if (count($routes) > 0): ?>
            <?php foreach ($grouped_routes as $city => $city_routes): ?>
                <div class="city-section" data-city="<?php echo htmlspecialchars($city); ?>">
                    <div class="city-header">
                        <div class="city-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <h2 class="city-name">From <?php echo htmlspecialchars($city); ?></h2>
                            <p class="city-subtitle"><?php echo count($city_routes); ?> available routes</p>
                        </div>
                    </div>
                    
                    <div class="routes-grid">
                        <?php foreach ($city_routes as $route): ?>
                            <div class="route-card" data-from="<?php echo htmlspecialchars($route['from_city']); ?>" 
                                 data-to="<?php echo htmlspecialchars($route['to_city']); ?>">
                                <div class="route-header">
                                    <div class="route-path">
                                        <div class="location-point">
                                            <div class="location-name"><?php echo htmlspecialchars($route['from_city']); ?></div>
                                            <div class="location-label">Departure</div>
                                        </div>
                                        <div class="route-arrow">
                                            <i class="fas fa-arrow-right"></i>
                                        </div>
                                        <div class="location-point">
                                            <div class="location-name"><?php echo htmlspecialchars($route['to_city']); ?></div>
                                            <div class="location-label">Destination</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="route-body">
                                    <div class="route-details">
                                        <div class="detail-item">
                                            <div class="detail-icon">
                                                <i class="fas fa-road"></i>
                                            </div>
                                            <div class="detail-content">
                                                <small>Distance</small>
                                                <strong><?php echo $route['distance']; ?> km</strong>
                                            </div>
                                        </div>
                                        
                                        <div class="detail-item">
                                            <div class="detail-icon">
                                                <i class="fas fa-clock"></i>
                                            </div>
                                            <div class="detail-content">
                                                <small>Duration</small>
                                                <strong><?php echo $route['duration']; ?> hrs</strong>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="fare-section">
                                        <div class="fare-label">Starting From</div>
                                        <div class="fare-amount">
                                            <span class="currency">UGX</span> <?php echo number_format($route['fare']); ?>
                                        </div>
                                        <?php if ($route['trip_count'] > 0): ?>
                                            <div class="trip-badge">
                                                <i class="fas fa-bus"></i>
                                                <?php echo $route['trip_count']; ?> trips available
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <button class="book-btn" onclick="bookRoute(<?php echo $route['id']; ?>)">
                                        <i class="fas fa-ticket-alt"></i>
                                        Book Now
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-state-icon">
                    <i class="fas fa-route"></i>
                </div>
                <h3>No Routes Available</h3>
                <p class="text-muted">We're currently updating our route information. Please check back soon.</p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="pricing-info">
        <h2 class="section-title text-center">Why Choose Us</h2>
        <div class="info-grid">
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-tag"></i>
                </div>
                <h3 class="info-title">Best Prices</h3>
                <p class="info-description">
                    Competitive fares with no hidden charges. Get the best value for your money with transparent pricing.
                </p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h3 class="info-title">Secure Booking</h3>
                <p class="info-description">
                    Your payment information is protected with industry-standard encryption and secure payment gateways.
                </p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-undo"></i>
                </div>
                <h3 class="info-title">Flexible Cancellation</h3>
                <p class="info-description">
                    Cancel or modify your booking easily. Flexible cancellation policies to suit your travel needs.
                </p>
            </div>
            
            <div class="info-card">
                <div class="info-icon">
                    <i class="fas fa-headset"></i>
                </div>
                <h3 class="info-title">24/7 Support</h3>
                <p class="info-description">
                    Round-the-clock customer support to assist you with any queries or concerns about your booking.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
// Search functionality
document.getElementById('searchForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const fromCity = document.getElementById('fromCity').value.toLowerCase();
    const toCity = document.getElementById('toCity').value.toLowerCase();
    
    filterRoutes(fromCity, toCity);
});

function filterRoutes(fromCity, toCity) {
    const routeCards = document.querySelectorAll('.route-card');
    const citySections = document.querySelectorAll('.city-section');
    let visibleCount = 0;
    
    citySections.forEach(section => {
        const sectionCity = section.dataset.city.toLowerCase();
        let sectionHasVisible = false;
        
        section.querySelectorAll('.route-card').forEach(card => {
            const cardFrom = card.dataset.from.toLowerCase();
            const cardTo = card.dataset.to.toLowerCase();
            
            const matchFrom = !fromCity || cardFrom.includes(fromCity);
            const matchTo = !toCity || cardTo.includes(toCity);
            
            if (matchFrom && matchTo) {
                card.style.display = 'block';
                sectionHasVisible = true;
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });
        
        section.style.display = sectionHasVisible ? 'block' : 'none';
    });
    
    if (visibleCount === 0) {
        showNoResults();
    } else {
        hideNoResults();
    }
}

// Filter buttons
document.querySelectorAll('.filter-btn').forEach(btn => {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        this.classList.add('active');
        
        const filter = this.dataset.filter;
        
        if (filter === 'all') {
            document.querySelectorAll('.route-card').forEach(card => {
                card.style.display = 'block';
            });
            document.querySelectorAll('.city-section').forEach(section => {
                section.style.display = 'block';
            });
        } else {
            // Add custom filter logic here based on your requirements
            console.log('Filter:', filter);
        }
    });
});

// Book route function
function bookRoute(routeId) {
    window.location.href = 'booking.php?route_id=' + routeId;
}

// Animate cards on scroll
const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => {
        if (entry.isIntersecting) {
            entry.target.style.opacity = '1';
            entry.target.style.transform = 'translateY(0)';
        }
    });
}, {
    threshold: 0.1
});

document.querySelectorAll('.route-card').forEach((card, index) => {
    card.style.opacity = '0';
    card.style.transform = 'translateY(30px)';
    card.style.transition = `all 0.6s ease ${index * 0.05}s`;
    observer.observe(card);
});

function showNoResults() {
    const container = document.querySelector('.routes-container');
    if (!document.getElementById('noResults')) {
        const noResults = document.createElement('div');
        noResults.id = 'noResults';
        noResults.className = 'empty-state';
        noResults.innerHTML = `
            <div class="empty-state-icon">
                <i class="fas fa-search"></i>
            </div>
            <h3>No Routes Found</h3>
            <p class="text-muted">Try adjusting your search criteria to find available routes.</p>
        `;
        container.appendChild(noResults);
    }
}

function hideNoResults() {
    const noResults = document.getElementById('noResults');
    if (noResults) {
        noResults.remove();
    }
}

// Reset search
document.getElementById('fromCity').addEventListener('change', function() {
    if (!this.value && !document.getElementById('toCity').value) {
        filterRoutes('', '');
    }
});

document.getElementById('toCity').addEventListener('change', function() {
    if (!this.value && !document.getElementById('fromCity').value) {
        filterRoutes('', '');
    }
});
</script>

<?php include 'includes/footer.php'; ?>