<?php
require_once 'monetbil-php-master/monetbil.php';
require_once 'config.php';
require_once 'db.php';

$params = Monetbil::getQueryParams();
$service_secret = Monetbil::getServiceSecret();

if (!Monetbil::checkSign($service_secret, $params)) {
    exit('Invalid signature');
}

$transaction_id = Monetbil::getQuery('transaction_id');
$amount = Monetbil::getQuery('amount');
list($payment_status) = Monetbil::checkPayment($transaction_id);

// Update payment record
$stmt = $db->prepare("UPDATE payment_attempts SET status = ?, amount = ? WHERE transaction_id = ?");
$stmt->execute([$payment_status, $amount, $transaction_id]);
