<?php
// =============================================
// SECURITY & CONFIGURATION
// =============================================
$rootPath = realpath(__DIR__ . '/../../server');
require_once $rootPath . '/core/Config.php';
require_once $rootPath . '/models/Database.php';
require_once $rootPath . '/services/EmailService.php';

// Get parameters
$status = $_GET['status'] ?? 'success'; // 'success' or 'failed'
$email = $_GET['email'] ?? '';
$amount = $_GET['amount'] ?? '';
$payment_id = 'PM-' . uniqid();

// Process payment result
if ($email && $amount) {
    $database = new Database();
    $conn = $database->getConnection();
    
    try {
        if ($status === 'success') {
            // Send receipt for successful payment
            EmailService::sendReceipt($email, 'Customer', $amount, 'Payment', $payment_id);
            
            // Update payment status to paid
            $query = "UPDATE payments SET payment_status='paid' WHERE email=? AND amount=? AND payment_status='pending'";
        } else {
            // Update payment status to failed
            $query = "UPDATE payments SET payment_status='failed' WHERE email=? AND amount=? AND payment_status='pending'";
        }
        
        $stmt = $conn->prepare($query);
        $stmt->bind_param("sd", $email, $amount);
        $stmt->execute();
        
    } catch (Exception $e) {
        error_log("Payment update error: " . $e->getMessage());
    }
}

// Set page variables based on status
if ($status === 'success') {
    $page_title = "Payment Successful - UCART";
    $icon = "fa-check-circle";
    $icon_color = "#48bb78";
    $title = "Payment Successful!";
    $message = "Thank you for your payment. Your transaction has been completed successfully.";
} else {
    $page_title = "Payment Failed - UCART";
    $icon = "fa-times-circle";
    $icon_color = "#e53e3e";
    $title = "Payment Failed";
    $message = "We couldn't process your payment. Please try again.";
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .payment-container {
            max-width: 500px;
            margin: 100px auto;
            padding: 40px;
            text-align: center;
            background: white;
            border-radius: 10px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .payment-icon {
            font-size: 4em;
            margin-bottom: 20px;
        }
        .payment-details {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .troubleshoot {
            background: #fed7d7;
            padding: 15px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: left;
        }
        .success-bg { background: #f0fff4; }
        .failed-bg { background: #fff5f5; }
    </style>
</head>
<body class="<?php echo $status === 'success' ? 'success-bg' : 'failed-bg'; ?>">
    <div class="container">
        <div class="payment-container">
            <i class="fas <?php echo $icon; ?> payment-icon" style="color: <?php echo $icon_color; ?>"></i>
            <h1><?php echo $title; ?></h1>
            <p><?php echo $message; ?></p>
            
            <?php if ($email && $amount): ?>
                <div class="payment-details">
                    <p><strong>Amount:</strong> ₱<?php echo htmlspecialchars($amount); ?></p>
                    <p><strong>Email:</strong> <?php echo htmlspecialchars($email); ?></p>
                    <?php if ($status === 'success'): ?>
                        <p><strong>Transaction ID:</strong> <?php echo $payment_id; ?></p>
                    <?php endif; ?>
                    <p><strong>Date:</strong> <?php echo date('F j, Y g:i A'); ?></p>
                </div>
            <?php endif; ?>

            <?php if ($status === 'success'): ?>
                <p><i class="fas fa-envelope"></i> A receipt has been sent to your email.</p>
            <?php else: ?>
                <div class="troubleshoot">
                    <h3><i class="fas fa-lightbulb"></i> Troubleshooting Tips:</h3>
                    <ul>
                        <li>Check your card details</li>
                        <li>Ensure sufficient funds</li>
                        <li>Try a different payment method</li>
                        <li>Contact your bank if issues persist</li>
                    </ul>
                </div>
            <?php endif; ?>
            
            <div style="margin-top: 30px;">
                <a href="mainpage.php" class="btn btn-primary">
                    <i class="fas fa-home"></i> Return to Home
                </a>
                
                <?php if ($status === 'success'): ?>
                    <a href="#" class="btn btn-secondary" onclick="window.print()">
                        <i class="fas fa-print"></i> Print Receipt
                    </a>
                <?php else: ?>
                    <button class="btn btn-secondary" onclick="history.back()">
                        <i class="fas fa-arrow-left"></i> Try Again
                    </button>
                <?php endif; ?>
            </div>

            <?php if ($status === 'failed'): ?>
                <p style="margin-top: 20px; font-size: 0.9em; color: #718096;">
                    Need help? <a href="contact.php">Contact support</a>
                </p>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>