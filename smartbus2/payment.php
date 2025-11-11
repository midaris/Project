<?php
require_once 'includes/config.php';
require_once 'includes/functions.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

$reference = isset($_GET['ref']) ? $smartBus->sanitizeInput($_GET['ref']) : '';
$booking = $smartBus->getBookingByReference($reference);

if (!$booking) {
    header('Location: booking.php');
    exit;
}

$page_title = "Payment";
include 'includes/header.php';
?>

<div class="container my-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card shadow-lg border-0">
                <div class="card-header bg-gradient-primary text-white text-center py-4">
                    <h3 class="mb-0"><i class="fas fa-credit-card me-2"></i> Payment for Booking #<?php echo $reference; ?></h3>
                </div>
                <div class="card-body p-5">
                    <div class="row">
                        <div class="col-md-6 mb-4">
                            <h5 class="mb-3">Booking Details</h5>
                            <p><strong>Bus:</strong> <?php echo htmlspecialchars($booking['bus_name']); ?></p>
                            <p><strong>Route:</strong> <?php echo htmlspecialchars($booking['from_location']); ?> → <?php echo htmlspecialchars($booking['to_location']); ?></p>
                            <p><strong>Date:</strong> <?php echo $booking['travel_date']; ?></p>
                            <p><strong>Time:</strong> <?php echo htmlspecialchars($booking['departure_time']); ?></p>
                            <p><strong>Seat:</strong> <?php echo $booking['seat_number']; ?></p>
                            <p><strong>Total Amount:</strong> <span class="text-success fw-bold">UGX <?php echo number_format($booking['fare']); ?></span></p>
                        </div>
                        <div class="col-md-6 mb-4">
                            <h5 class="mb-3">Select Payment Method</h5>
                            <div class="payment-options">
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="payment_method" id="mtn" value="mtn">
                                    <label class="form-check-label" for="mtn">
                                        <i class="fas fa-mobile-alt me-2"></i> MTN Mobile Money
                                    </label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="payment_method" id="airtel" value="airtel">
                                    <label class="form-check-label" for="airtel">
                                        <i class="fas fa-mobile-alt me-2"></i> Airtel Money
                                    </label>
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal">
                                    <label class="form-check-label" for="paypal">
                                        <i class="fab fa-paypal me-2"></i> PayPal
                                    </label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="payment_method" id="cash" value="cash">
                                    <label class="form-check-label" for="cash">
                                        <i class="fas fa-money-bill-wave me-2"></i> Cash at Terminal
                                    </label>
                                </div>
                            </div>
                            
                            <form method="POST" action="payment.php?ref=<?php echo $reference; ?>" class="mt-4">
                                <input type="hidden" name="reference" value="<?php echo $reference; ?>">
                                <div class="mb-3" id="payment_details" style="display: none;">
                                    <label class="form-label fw-bold">Phone Number (for mobile money)</label>
                                    <input type="tel" class="form-control" name="phone" placeholder="Enter your phone number">
                                </div>
                                
                                <button type="submit" class="btn btn-success btn-lg w-100" id="pay_btn" disabled>
                                    <i class="fas fa-check me-2"></i> Confirm Payment
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const paymentRadios = document.querySelectorAll('input[name="payment_method"]');
    const paymentDetails = document.getElementById('payment_details');
    const payBtn = document.getElementById('pay_btn');
    
    paymentRadios.forEach(radio => {
        radio.addEventListener('change', function() {
            if (this.value === 'mtn' || this.value === 'airtel') {
                paymentDetails.style.display = 'block';
                payBtn.disabled = false;
            } else {
                paymentDetails.style.display = 'none';
                payBtn.disabled = false;
            }
        });
    });
});
</script>

<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $reference = $smartBus->sanitizeInput($_POST['reference']);
    $paymentMethod = $smartBus->sanitizeInput($_POST['payment_method']);
    
    if ($smartBus->updatePaymentStatus($reference, 'Paid')) {
        echo '<div class="modal fade show" id="paymentSuccess" tabindex="-1" style="display: block; padding-right: 17px; background: rgba(0,0,0,0.5);">';
        echo '<div class="modal-dialog modal-dialog-centered">';
        echo '<div class="modal-content">';
        echo '<div class="modal-header bg-success text-white">';
        echo '<h5 class="modal-title">Payment Successful!</h5>';
        echo '</div>';
        echo '<div class="modal-body text-center">';
        echo '<i class="fas fa-check-circle text-success fa-3x mb-3"></i>';
        echo '<h4>Your payment has been processed successfully.</h4>';
        echo '<p class="mb-0">Booking Reference: <strong>' . $reference . '</strong></p>';
        echo '</div>';
        echo '<div class="modal-footer justify-content-center">';
        echo '<a href="index.php" class="btn btn-primary">Continue</a>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
        echo '</div>';
    }
}

include 'includes/footer.php';
?>