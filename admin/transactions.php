<?php
require_once '../config.php';
require_once '../db.php';
require_once 'auth.php';

// Get all transactions
$stmt = $db->query("SELECT * FROM payment_transactions ORDER BY created_at DESC");
$transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html>
<head>
    <title>Payment Transactions - Admin Dashboard</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.10.22/css/dataTables.bootstrap4.min.css">
</head>
<body>
    <div class="container-fluid py-4">
        <h2>Payment Transactions</h2>
        <div class="table-responsive">
            <table class="table table-striped" id="transactionsTable">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Transaction ID</th>
                        <th>Service</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Customer</th>
                        <th>Contact</th>
                        <th>Country</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($transactions as $t): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($t['created_at']); ?></td>
                            <td><?php echo htmlspecialchars($t['transaction_id']); ?></td>
                            <td><?php echo htmlspecialchars($t['service_name']); ?></td>
                            <td><?php echo number_format($t['amount']); ?> XAF</td>
                            <td>
                                <span class="badge badge-<?php 
                                    echo $t['status'] === 'SUCCESS' ? 'success' : 
                                        ($t['status'] === 'CANCELLED' ? 'warning' : 'danger'); 
                                ?>">
                                    <?php echo htmlspecialchars($t['status']); ?>
                                </span>
                            </td>
                            <td><?php echo htmlspecialchars($t['customer_name']); ?></td>
                            <td>
                                <?php echo htmlspecialchars($t['customer_email']); ?><br>
                                <?php echo htmlspecialchars($t['customer_phone']); ?>
                            </td>
                            <td><?php echo htmlspecialchars($t['customer_country']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.22/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.10.22/js/dataTables.bootstrap4.min.js"></script>
    <script>
        $(document).ready(function() {
            $('#transactionsTable').DataTable({
                order: [[0, 'desc']]
            });
        });
    </script>
</body>
</html>
