CREATE TABLE payment_attempts (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id VARCHAR(100),
    service_id VARCHAR(100),
    service_name VARCHAR(255),
    amount DECIMAL(10,2),
    status VARCHAR(50),
    customer_name VARCHAR(255),
    customer_email VARCHAR(255),
    customer_phone VARCHAR(50),
    customer_country VARCHAR(10),
    description TEXT,
    attempt_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
