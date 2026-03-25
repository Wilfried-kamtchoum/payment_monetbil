<?php
try {
    $db = new PDO('mysql:host=localhost;dbname=payment_db', 'root', '');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Drop existing table to update structure
    $db->exec("DROP TABLE IF EXISTS payment_attempts");
    
    // Create payment_attempts table with updated structure
    $db->exec("CREATE TABLE IF NOT EXISTS payment_attempts (
        id INT AUTO_INCREMENT PRIMARY KEY,
        transaction_id VARCHAR(100),
        service_id VARCHAR(100),
        service_name VARCHAR(255),
        amount DECIMAL(10,2),
        status VARCHAR(50) DEFAULT 'PENDING',
        customer_name VARCHAR(255),
        customer_email VARCHAR(255),
        customer_phone VARCHAR(50),
        customer_country VARCHAR(10),
        description TEXT,
        attempt_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    )");
} catch(PDOException $e) {
    die("Connection failed: " . $e->getMessage());
}
