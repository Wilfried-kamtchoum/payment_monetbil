<?php
session_start();
if (!isset($_SESSION['admin'])) {
    header('Location: login.php');
    exit;
}

require_once '../db.php';

// Get detailed statistics with proper calculations
$stats = $db->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'SUCCESS' THEN 1 ELSE 0 END) as successful_orders,
    SUM(CASE WHEN status = 'CANCELLED' THEN 1 ELSE 0 END) as cancelled_orders,
    SUM(CASE WHEN status = 'FAILED' THEN 1 ELSE 0 END) as failed_orders,
    COALESCE(SUM(CASE WHEN status = 'SUCCESS' THEN amount ELSE 0 END), 0) as total_revenue,
    COALESCE(SUM(CASE WHEN status = 'CANCELLED' THEN amount ELSE 0 END), 0) as cancelled_amount,
    COALESCE(SUM(amount), 0) as total_amount_attempted
FROM payment_attempts")->fetch(PDO::FETCH_ASSOC);

// Add default values if null
$stats['total_orders'] = $stats['total_orders'] ?? 0;
$stats['successful_orders'] = $stats['successful_orders'] ?? 0;
$stats['cancelled_orders'] = $stats['cancelled_orders'] ?? 0;
$stats['failed_orders'] = $stats['failed_orders'] ?? 0;
$stats['total_revenue'] = $stats['total_revenue'] ?? 0;
$stats['cancelled_amount'] = $stats['cancelled_amount'] ?? 0;
$stats['total_amount_attempted'] = $stats['total_amount_attempted'] ?? 0;

// Get recent payment attempts
$attempts = $db->query("
    SELECT * FROM payment_attempts 
    ORDER BY attempt_date DESC 
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

// Get recent orders including cancelled ones
$orders = $db->query("SELECT * FROM orders ORDER BY created_at DESC LIMIT 15")->fetchAll(PDO::FETCH_ASSOC);

// Get cancelled orders specifically
$cancelled = $db->query("SELECT * FROM orders WHERE status = 'CANCELLED' ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Admin Dashboard - Wilfried Tech</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        .sidebar { min-height: 100vh; background: #343a40; }
        .sidebar .nav-link { color: #fff; }
        .sidebar .nav-link:hover { background: rgba(255,255,255,0.1); }
        .sidebar .nav-link.active { background: #007bff; }
        .stat-card { transition: transform 0.2s; }
        .stat-card:hover { transform: translateY(-5px); }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-2 px-0 sidebar">
                <div class="py-4 px-3 mb-4 text-center">
                    <h5 class="text-white">Admin Panel</h5>
                </div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#dashboard" data-toggle="tab">
                            <i class="fas fa-tachometer-alt mr-2"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#orders" data-toggle="tab">
                            <i class="fas fa-shopping-cart mr-2"></i> Orders
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#cancelled" data-toggle="tab">
                            <i class="fas fa-ban mr-2"></i> Cancelled Payments
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#settings" data-toggle="tab">
                            <i class="fas fa-cog mr-2"></i> Settings
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php">
                            <i class="fas fa-sign-out-alt mr-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Main Content -->
            <div class="col-md-10 p-4">
                <div class="tab-content">
                    <!-- Dashboard Tab -->
                    <div class="tab-pane fade show active" id="dashboard">
                        <h2 class="mb-4">Dashboard Overview</h2>
                        <div class="row">
                            <div class="col-md-3 mb-4">
                                <div class="card stat-card bg-primary text-white">
                                    <div class="card-body">
                                        <h6 class="card-title">Total Revenue</h6>
                                        <h3><?php echo number_format($stats['total_revenue']); ?> XAF</h3>
                                        <p class="mb-0"><?php echo $stats['successful_orders']; ?> successful payments</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="card stat-card bg-warning text-white">
                                    <div class="card-body">
                                        <h6 class="card-title">Cancelled Payments</h6>
                                        <h3><?php echo number_format($stats['cancelled_amount']); ?> XAF</h3>
                                        <p class="mb-0"><?php echo $stats['cancelled_orders']; ?> cancelled orders</p>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3 mb-4">
                                <div class="card stat-card bg-info text-white">
                                    <div class="card-body">
                                        <h6 class="card-title">Success Rate</h6>
                                        <h3>
                                            <?php 
                                            if ($stats['total_orders'] > 0) {
                                                echo number_format(($stats['successful_orders'] / $stats['total_orders']) * 100, 1);
                                            } else {
                                                echo '0.0';
                                            }
                                            ?>%
                                        </h3>
                                        <p class="mb-0">of total attempts</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Recent Orders</h5>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Service</th>
                                                <th>Customer</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($orders as $order): ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                                                <td><?php echo htmlspecialchars($order['service_id']); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?><br>
                                                    <small class="text-muted"><?php echo htmlspecialchars($order['email']); ?></small>
                                                </td>
                                                <td><?php echo number_format($order['amount']); ?> XAF</td>
                                                <td>
                                                    <span class="badge badge-<?php echo $order['status'] === 'SUCCESS' ? 'success' : 'warning'; ?>">
                                                        <?php echo $order['status']; ?>
                                                    </span>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card mt-4">
                            <div class="card-body">
                                <h5 class="card-title">Price Analysis</h5>
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Service</th>
                                                <th>Suggested Price</th>
                                                <th>Avg. Paid Price</th>
                                                <th>Min Price</th>
                                                <th>Max Price</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php
                                            $stmt = $db->query("
                                                SELECT 
                                                    s.name,
                                                    s.price as suggested_price,
                                                    AVG(o.amount) as avg_price,
                                                    MIN(o.amount) as min_price,
                                                    MAX(o.amount) as max_price
                                                FROM services s
                                                LEFT JOIN orders o ON s.id = o.service_id
                                                WHERE o.status = 'SUCCESS'
                                                GROUP BY s.id
                                            ");
                                            while($row = $stmt->fetch()): ?>
                                            <tr>
                                                <td><?php echo htmlspecialchars($row['name']); ?></td>
                                                <td><?php echo number_format($row['suggested_price']); ?> XAF</td>
                                                <td><?php echo number_format($row['avg_price']); ?> XAF</td>
                                                <td><?php echo number_format($row['min_price']); ?> XAF</td>
                                                <td><?php echo number_format($row['max_price']); ?> XAF</td>
                                            </tr>
                                            <?php endwhile; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="card mb-4">
                            <div class="card-header">
                                <h5>Recent Payment Attempts</h5>
                            </div>
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Service</th>
                                                <th>Amount</th>
                                                <th>Status</th>
                                                <th>Customer</th>
                                                <th>Contact</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($attempts as $attempt): ?>
                                                <tr>
                                                    <td><?php echo date('Y-m-d H:i', strtotime($attempt['attempt_date'])); ?></td>
                                                    <td><?php echo htmlspecialchars($attempt['service_name']); ?></td>
                                                    <td><?php echo number_format($attempt['amount']); ?> XAF</td>
                                                    <td>
                                                        <span class="badge badge-<?php 
                                                            echo $attempt['status'] === 'SUCCESS' ? 'success' : 
                                                                ($attempt['status'] === 'CANCELLED' ? 'warning' : 'danger'); 
                                                        ?>">
                                                            <?php echo htmlspecialchars($attempt['status']); ?>
                                                        </span>
                                                    </td>
                                                    <td><?php echo htmlspecialchars($attempt['customer_name']); ?></td>
                                                    <td>
                                                        <a href="mailto:<?php echo $attempt['customer_email']; ?>" class="btn btn-sm btn-outline-primary">
                                                            <i class="fas fa-envelope"></i>
                                                        </a>
                                                        <a href="tel:<?php echo $attempt['customer_phone']; ?>" class="btn btn-sm btn-outline-success">
                                                            <i class="fas fa-phone"></i>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Cancelled Payments Tab -->
                    <div class="tab-pane fade" id="cancelled">
                        <h2 class="mb-4">Cancelled Payments</h2>
                        <div class="card">
                            <div class="card-body">
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Date</th>
                                                <th>Service</th>
                                                <th>Customer</th>
                                                <th>Amount</th>
                                                <th>Contact</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($cancelled as $order): ?>
                                            <tr>
                                                <td><?php echo date('Y-m-d H:i', strtotime($order['created_at'])); ?></td>
                                                <td><?php echo htmlspecialchars($order['service_id']); ?></td>
                                                <td>
                                                    <?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?>
                                                </td>
                                                <td><?php echo number_format($order['amount']); ?> XAF</td>
                                                <td>
                                                    <a href="mailto:<?php echo $order['email']; ?>" class="btn btn-sm btn-outline-primary">
                                                        <i class="fas fa-envelope"></i>
                                                    </a>
                                                    <a href="tel:<?php echo $order['phone']; ?>" class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-phone"></i>
                                                    </a>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Orders Tab -->
                    <div class="tab-pane fade" id="orders">
                        <h2 class="mb-4">All Orders</h2>
                        <!-- Add full order listing here -->
                    </div>

                    <!-- Settings Tab -->
                    <div class="tab-pane fade" id="settings">
                        <h2 class="mb-4">Settings</h2>
                        <div class="card">
                            <div class="card-body">
                                <h5 class="card-title">Change Password</h5>
                                <?php if (isset($success_msg)): ?>
                                    <div class="alert alert-success"><?php echo $success_msg; ?></div>
                                <?php endif; ?>
                                <?php if (isset($error_msg)): ?>
                                    <div class="alert alert-danger"><?php echo $error_msg; ?></div>
                                <?php endif; ?>
                                <form method="POST">
                                    <div class="form-group">
                                        <label>New Password</label>
                                        <input type="password" name="new_password" class="form-control" required>
                                    </div>
                                    <div class="form-group">
                                        <label>Confirm Password</label>
                                        <input type="password" name="confirm_password" class="form-control" required>
                                    </div>
                                    <button type="submit" name="change_password" class="btn btn-primary">Update Password</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
