<?php
require_once 'db.php';

// Get all deposits
$stmt = $db->query("SELECT * FROM deposits ORDER BY created_at DESC");
$deposits = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Deposit History</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-primary">
        <div class="container">
            <a class="navbar-brand" href="index.php">Payment System</a>
            <div class="navbar-nav">
                <a class="nav-item nav-link active" href="deposits.php">View Deposits</a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <h2 class="mb-4">Deposit History</h2>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Name</th>
                        <th>Amount</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($deposits as $deposit): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i', strtotime($deposit['created_at'])); ?></td>
                        <td><?php echo htmlspecialchars($deposit['first_name'] . ' ' . $deposit['last_name']); ?></td>
                        <td><?php echo number_format($deposit['amount'], 2); ?> XAF</td>
                        <td>
                            <span class="badge badge-<?php echo $deposit['status'] === 'SUCCESS' ? 'success' : 'danger'; ?>">
                                <?php echo $deposit['status']; ?>
                            </span>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
