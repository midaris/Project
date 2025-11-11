<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

// if (!isset($_SESSION['user_id'])) {
//     header('Location: login.php');
//     exit;
// }

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $busId = $smartBus->sanitizeInput($_POST['bus_id']);
    $travelDate = $smartBus->sanitizeInput($_POST['travel_date']);
    $seatNumber = $smartBus->sanitizeInput($_POST['seat_number']);
    
    if ($smartBus->createBooking($_SESSION['user_id'], $busId, $seatNumber, $travelDate)) {
        $reference = generateBookingReference();
        $booking = $smartBus->getBookingByReference($reference);
        $page_title = "Booking Confirmation";
        include 'includes/header.php';
        ?>
        
        <div class="container my-5">
            <div class="row justify-content-center">
                <div class="col-lg-8">
                    <div class="card shadow-lg border-0">
                        <div class="card-header bg-success text-white text-center py-4">
                            <h3 class="mb-0"><i class="fas fa-check-circle me-2"></i> Booking Confirmed!</h3>
                        </div>
                        <div class="card-body p-5">
                            <div class="alert alert-success text-center mb-4">
                                <h4 class="mb-3">Your booking has been confirmed!</h4>
                                <p class="mb-0">Reference Number: <strong class="text-uppercase"><?php echo $reference; ?></strong></p>
                            </div>
                            
                            <div class="row">
                                <div class="col-md-6 mb-4">
                                    <h5 class="mb-3">Booking Details</h5>
                                    <p><strong>Full Name:</strong> <?php echo htmlspecialchars($_SESSION['user_name']); ?></p>
                                    <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['user_email']); ?></p>
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($_SESSION['user_phone'] ?? 'Not provided'); ?></p>
                                </div>
                                <div class="col-md-6 mb-4">
                                    <h5 class="mb-3">Trip Details</h5>
                                    <p><strong>Bus:</strong> <?php echo htmlspecialchars($booking['bus_name']); ?></p>
                                    <p><strong>Route:</strong> <?php echo htmlspecialchars($booking['from_location']); ?> → <?php echo htmlspecialchars($booking['to_location']); ?></p>
                                    <p><strong>Date:</strong> <?php echo $travelDate; ?></p>
                                    <p><strong>Time:</strong> <?php echo htmlspecialchars($booking['departure_time']); ?></p>
                                    <p><strong>Seat:</strong> <?php echo $seatNumber; ?></p>
                                    <p><strong>Fare:</strong> <span class="text-success fw-bold">UGX <?php echo number_format($booking['fare']); ?></span></p>
                                </div>
                            </div>
                            
                            <div class="text-center mt-4">
                                <a href="payment.php?ref=<?php echo $reference; ?>" class="btn btn-primary btn-lg me-3">
                                    <i class="fas fa-credit-card me-2"></i> Proceed to Payment
                                </a>
                                <a href="booking.php" class="btn btn-outline-secondary btn-lg">
                                    <i class="fas fa-plus me-2"></i> Book Another Ticket
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <?php
        include 'includes/footer.php';
        exit;
    } else {
        $error = "Failed to create booking. Please try again.";
    }
} else {
    header('Location: booking.php');
    exit;
}
?>