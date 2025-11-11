<?php
require_once 'db_connect.php';

class SmartBusFunctions {
    private $pdo;
    
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }
    
    public function sanitizeInput($data) {
        return htmlspecialchars(strip_tags(trim($data)));
    }
    
    public function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL);
    }
    
    public function validatePhone($phone) {
        return preg_match('/^[\+]?[0-9]{10,15}$/', $phone);
    }
    
    public function sendEmail($to, $subject, $body) {
        // Email sending functionality
        // In production, integrate with PHPMailer
        return true; // Placeholder
    }
    
    public function getUserBookings($userId) {
        $stmt = $this->pdo->prepare("
            SELECT b.*, bu.bus_name, bu.from_location, bu.to_location, bu.departure_time, bu.arrival_time, bu.fare,
                   r.route_name
            FROM bookings b 
            JOIN buses bu ON b.bus_id = bu.id 
            JOIN routes r ON bu.from_location = r.from_location AND bu.to_location = r.to_location
            WHERE b.user_id = ? 
            ORDER BY b.created_at DESC
        ");
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }
    
    public function getAvailableBuses($from, $to, $date) {
        $stmt = $this->pdo->prepare("
            SELECT b.*, r.route_name, r.distance, r.estimated_time,
                   (SELECT COUNT(*) FROM bookings bo WHERE bo.bus_id = b.id AND bo.travel_date = ? AND bo.payment_status != 'Cancelled') as booked_seats
            FROM buses b 
            JOIN routes r ON b.from_location = r.from_location AND b.to_location = r.to_location
            WHERE b.from_location = ? AND b.to_location = ? AND b.status = 'Active'
            AND b.capacity > (SELECT COUNT(*) FROM bookings bo WHERE bo.bus_id = b.id AND bo.travel_date = ? AND bo.payment_status != 'Cancelled')
        ");
        $stmt->execute([$date, $from, $to, $date]);
        return $stmt->fetchAll();
    }
    
    public function getAvailableSeats($busId, $travelDate) {
        $stmt = $this->pdo->prepare("
            SELECT seat_number FROM bookings 
            WHERE bus_id = ? AND travel_date = ? AND payment_status != 'Cancelled'
        ");
        $stmt->execute([$busId, $travelDate]);
        $bookedSeats = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        $bus = $this->pdo->prepare("SELECT capacity FROM buses WHERE id = ?");
        $bus->execute([$busId]);
        $capacity = $bus->fetchColumn();
        
        $allSeats = range(1, $capacity);
        return array_diff($allSeats, $bookedSeats);
    }
    
    public function createBooking($userId, $busId, $seatNumber, $travelDate) {
        $reference = generateBookingReference();
        $qrCode = generateQRCode($reference);
        
        // Get bus fare
        $bus = $this->pdo->prepare("SELECT fare FROM buses WHERE id = ?");
        $bus->execute([$busId]);
        $fare = $bus->fetchColumn();
        
        $stmt = $this->pdo->prepare("
            INSERT INTO bookings (user_id, bus_id, seat_number, travel_date, booking_reference, qr_code, total_amount) 
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        return $stmt->execute([$userId, $busId, $seatNumber, $travelDate, $reference, $qrCode, $fare]);
    }
    
    public function getBookingByReference($reference) {
        $stmt = $this->pdo->prepare("
            SELECT b.*, u.full_name, u.email, bu.bus_name, bu.from_location, bu.to_location, bu.departure_time, bu.arrival_time, bu.fare
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN buses bu ON b.bus_id = bu.id 
            WHERE b.booking_reference = ?
        ");
        $stmt->execute([$reference]);
        return $stmt->fetch();
    }
    
    public function updatePaymentStatus($reference, $status) {
        $stmt = $this->pdo->prepare("UPDATE bookings SET payment_status = ? WHERE booking_reference = ?");
        return $stmt->execute([$status, $reference]);
    }
    
    public function getDashboardStats() {
        $stats = [];
        
        // Total bookings
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM bookings WHERE payment_status = 'Paid'");
        $stats['total_bookings'] = $stmt->fetch()['total'];
        
        // Total revenue
        $stmt = $this->pdo->query("SELECT SUM(total_amount) as revenue FROM bookings WHERE payment_status = 'Paid'");
        $stats['total_revenue'] = $stmt->fetch()['revenue'] ?? 0;
        
        // Active buses
        $stmt = $this->pdo->query("SELECT COUNT(*) as active FROM buses WHERE status = 'Active'");
        $stats['active_buses'] = $stmt->fetch()['active'];
        
        // Today's bookings
        $stmt = $this->pdo->prepare("SELECT COUNT(*) as today FROM bookings WHERE DATE(created_at) = CURDATE() AND payment_status = 'Paid'");
        $stmt->execute();
        $stats['today_bookings'] = $stmt->fetch()['today'];
        
        // Total users
        $stmt = $this->pdo->query("SELECT COUNT(*) as total FROM users");
        $stats['total_users'] = $stmt->fetch()['total'];
        
        return $stats;
    }
    
    public function getRecentBookings($limit = 10) {
        $stmt = $this->pdo->prepare("
            SELECT b.*, u.full_name, bu.bus_name, bu.from_location, bu.to_location, bu.fare
            FROM bookings b 
            JOIN users u ON b.user_id = u.id 
            JOIN buses bu ON b.bus_id = bu.id 
            ORDER BY b.created_at DESC 
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll();
    }
}

$smartBus = new SmartBusFunctions($pdo);
?>