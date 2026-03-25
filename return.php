<?php
ob_start();
session_start();
require_once 'monetbil-php-master/monetbil.php';
require_once 'config.php';
require_once 'db.php';

// Remove or comment out the following line if receipt.php does not exist or is not needed
// require_once 'receipt.php';

$params = Monetbil::getQueryParams();
if (!Monetbil::checkSign(Monetbil::getServiceSecret(), $params)) {
    die('Invalid signature');
}

// Get both transaction IDs
$monetbil_transaction_id = Monetbil::getQuery('transaction_id');
$system_transaction_id = Monetbil::getQuery('payment_ref'); // Assuming your transaction ID is passed as payment_ref

// Verify the payment using Monetbil's transaction ID
list($payment_status) = Monetbil::checkPayment($monetbil_transaction_id);

// Use the system's transaction ID for database operations
$transaction_id = $system_transaction_id;

// Try to update payment_attempts (user payments)
try {
    $stmt = $db->prepare("UPDATE payment_attempts SET status = ?, monetbil_transaction_id = ? WHERE transaction_id = ?");
    $stmt->execute([$payment_status, $monetbil_transaction_id, $transaction_id]);
} catch (PDOException $e) {
    if ($e->getCode() == '42S22') {
        // Run the migration if column doesn't exist
        $migration = file_get_contents(__DIR__ . '/db/migrations/add_monetbil_columns.sql');
        $db->exec($migration);
        
        // Retry the update
        $stmt = $db->prepare("UPDATE payment_attempts SET status = ?, monetbil_transaction_id = ? WHERE transaction_id = ?");
        $stmt->execute([$payment_status, $monetbil_transaction_id, $transaction_id]);
    } else {
        throw $e;
    }
}

// Try to fetch payment_attempts record
$stmt = $db->prepare("SELECT * FROM payment_attempts WHERE transaction_id = ? ORDER BY attempt_date DESC LIMIT 1");
$stmt->execute([$transaction_id]);
$paymentData = $stmt->fetch(PDO::FETCH_ASSOC);

// Always register in admin dashboard (payment_transactions table)
$stmt2 = $db->prepare("INSERT INTO payment_transactions (
    transaction_id, service_id, service_name, amount, status, customer_name, customer_email, customer_phone, customer_country, description, created_at
) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
if ($paymentData) {
    $stmt2->execute([
        $transaction_id,
        $paymentData['service_id'],
        $paymentData['service_name'],
        $paymentData['amount'],
        $payment_status,
        $paymentData['customer_name'],
        $paymentData['customer_email'],
        $paymentData['customer_phone'],
        $paymentData['customer_country'],
        $paymentData['description']
    ]);
} else {
    // If not found in payment_attempts, log minimal info for admin
    $stmt2->execute([
        $transaction_id,
        null,
        null,
        null,
        $payment_status,
        null,
        null,
        null,
        null,
        null
    ]);
}

if ($paymentData) {
    if (strtolower($payment_status) === 'success' || $payment_status === Monetbil::STATUS_SUCCESS) {
        ob_clean();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payment Successful - WiloTech</title>
            <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
            <style>
                body { background: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
                .status-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 3rem; text-align: center; max-width: 500px; width: 90%; }
                .status-icon { font-size: 4rem; margin-bottom: 1.5rem; color: #2ecc71; }
                .transaction-id { background: #f8f9fa; padding: 0.5rem 1rem; border-radius: 5px; font-family: monospace; margin: 1rem 0; }
                .btn-return { background: #4a6bff; color: white; padding: 0.8rem 2rem; border-radius: 50px; text-decoration: none; transition: transform 0.3s ease; display: inline-block; margin-top: 1.5rem; }
                .btn-return:hover { transform: translateY(-2px); color: white; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class="status-card">
                <i class="fas fa-check-circle status-icon"></i>
                <h2 class="mb-4 text-success">Payment Successful</h2>
                <p class="text-muted">
                    Thank you! Your payment was successful.<br>
                    <strong>Reference:</strong>
                </p>
                <div class="transaction-id">
                    <strong><?php echo htmlspecialchars($transaction_id); ?></strong>
                </div>
                <p class="text-muted mb-4">A receipt has been registered and your transaction is now visible in the admin dashboard.</p>
                <a href="services.php" class="btn-return">
                    <i class="fas fa-arrow-left mr-2"></i>Return to Services
                </a>
            </div>
        </body>
        </html>
        <?php
        exit;
    } else {
        // Payment found but not successful (cancelled or failed)
        ob_clean();
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Payment Failed - WiloTech</title>
            <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
            <style>
                body { background: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
                .status-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 3rem; text-align: center; max-width: 500px; width: 90%; }
                .status-icon { font-size: 4rem; margin-bottom: 1.5rem; color: #ff4757; }
                .transaction-id { background: #f8f9fa; padding: 0.5rem 1rem; border-radius: 5px; font-family: monospace; margin: 1rem 0; }
                .btn-return { background: #4a6bff; color: white; padding: 0.8rem 2rem; border-radius: 50px; text-decoration: none; transition: transform 0.3s ease; display: inline-block; margin-top: 1.5rem; }
                .btn-return:hover { transform: translateY(-2px); color: white; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class="status-card">
                <i class="fas fa-exclamation-circle status-icon"></i>
                <h2 class="mb-4 text-danger">Payment Not Completed</h2>
                <p class="text-muted">
                    Your payment was not completed or was cancelled.<br>
                    <strong>Reference:</strong>
                </p>
                <div class="transaction-id">
                    <strong><?php echo htmlspecialchars($transaction_id); ?></strong>
                </div>
                <p class="text-muted mb-4">If you think this is an error, please contact support with your reference number.</p>
                <a href="services.php" class="btn-return">
                    <i class="fas fa-arrow-left mr-2"></i>Return to Services
                </a>
            </div>
        </body>
        </html>
        <?php
        exit;
    }
} else {
    // Not found in payment_attempts, but still log in payment_transactions for admin
    ob_clean();
    $isSuccess = ($payment_status === Monetbil::STATUS_SUCCESS || strtolower($payment_status) === 'success');
    ?>
    <!DOCTYPE html>
    <html>
    <head>
        <title>Payment <?php echo $isSuccess ? 'Successful' : 'Verification Failed'; ?> - WiloTech</title>
        <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
        <style>
            body { background: #f8f9fa; min-height: 100vh; display: flex; align-items: center; justify-content: center; font-family: 'Segoe UI', sans-serif; }
            .status-card { background: white; border-radius: 15px; box-shadow: 0 10px 30px rgba(0,0,0,0.1); padding: 3rem; text-align: center; max-width: 500px; width: 90%; }
            .status-icon { font-size: 4rem; margin-bottom: 1.5rem; }
            .status-success { color: #2ecc71; }
            .status-fail { color: #ff4757; }
            .transaction-id { background: #f8f9fa; padding: 0.5rem 1rem; border-radius: 5px; font-family: monospace; margin: 1rem 0; }
            .btn-return { background: #4a6bff; color: white; padding: 0.8rem 2rem; border-radius: 50px; text-decoration: none; transition: transform 0.3s ease; display: inline-block; margin-top: 1.5rem; }
            .btn-return:hover { transform: translateY(-2px); color: white; text-decoration: none; }
        </style>
    </head>
    <body>
        <div class="status-card">
            <?php if ($isSuccess): ?>
                <i class="fas fa-check-circle status-icon status-success"></i>
                <h2 class="mb-4 text-success">Payment Successful</h2>
                <p class="text-muted">
                    Thank you! Your payment was successful.<br>
                    <strong>Reference:</strong>
                </p>
            <?php else: ?>
                <i class="fas fa-exclamation-circle status-icon status-fail"></i>
                <h2 class="mb-4 text-danger">Payment Verification Failed</h2>
                <p class="text-muted">We couldn't verify your payment. Please contact our support team with the reference number below:</p>
            <?php endif; ?>
            <div class="transaction-id">
                <strong><?php echo htmlspecialchars($transaction_id); ?></strong>
            </div>
            <p class="text-muted mb-4">Our team will assist you as soon as possible.</p>
            <a href="services.php" class="btn-return">
                <i class="fas fa-arrow-left mr-2"></i>Return to Services
            </a>
        </div>
    </body>
    </html>
    <?php
    exit;
}
