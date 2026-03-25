-- Create the database
CREATE DATABASE IF NOT EXISTS payment_db;
USE payment_db;

-- Create admin users table
CREATE TABLE IF NOT EXISTS admin_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    last_login TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Create orders table
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    service_id VARCHAR(50) NOT NULL,
    first_name VARCHAR(255) NOT NULL,
    last_name VARCHAR(255) NOT NULL,
    email VARCHAR(255) NOT NULL,
    phone VARCHAR(50) NOT NULL,
    country VARCHAR(2) DEFAULT 'CM',
    amount DECIMAL(10,2) NOT NULL,
    transaction_id VARCHAR(255) UNIQUE,
    payment_ref VARCHAR(255),
    status VARCHAR(50) NOT NULL,
    payment_method VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
);

-- Create services table
CREATE TABLE IF NOT EXISTS services (
    id VARCHAR(50) PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    description TEXT,
    active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert default admin user
INSERT INTO admin_users (username, password, email) VALUES 
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@wilotech.com');
-- Password is 'wilfried123'

-- Insert default services
INSERT INTO services (id, name, price, description) VALUES
('graphic_design', 'Graphic Design', 15000, 'Professional logo, flyer, and banner design services'),
('paypal_setup', 'PayPal Business Setup', 25000, 'Complete PayPal business account setup and verification'),
('tiktok_monetization', 'TikTok Account Monetization', 20000, 'Setup and optimize TikTok account for monetization'),
-- Add more services
('web_development', 'Website Development', 100000, 'Custom website development with modern technologies'),
('app_development', 'Mobile App Development', 150000, 'Android and iOS app development'),
('social_management', 'Social Media Management', 30000, 'Professional social media account management'),
('seo_optimization', 'SEO Optimization', 40000, 'Search engine optimization for better visibility'),
('digital_marketing', 'Digital Marketing', 50000, 'Complete digital marketing strategy and execution'),
('content_creation', 'Content Creation', 25000, 'Professional content writing and creation'),
('video_editing', 'Video Editing', 35000, 'Professional video editing and post-production'),
('consultation', 'Tech Consultation', 0, 'Technical consultation and advisory (price varies)');

-- Add more digital marketing and other services
INSERT INTO services (id, name, price, description) VALUES
('facebook_ads', 'Facebook Ads Management', 45000, 'Professional Facebook advertising campaign management'),
('google_ads', 'Google Ads Management', 50000, 'Google Ads campaign setup and optimization'),
('instagram_growth', 'Instagram Growth Service', 35000, 'Organic Instagram follower growth and engagement'),
('youtube_optimization', 'YouTube Channel Optimization', 40000, 'YouTube channel setup and optimization for growth'),
('email_marketing', 'Email Marketing', 30000, 'Email campaign design and management'),
('whatsapp_business', 'WhatsApp Business Setup', 25000, 'Professional WhatsApp Business account setup and automation'),
('chatbot_setup', 'Chatbot Development', 60000, 'Custom chatbot development for customer service'),
('other_service', 'Other Service', 0, 'Request any other service not listed - Custom price based on requirements');

-- Create index for common queries
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_date ON orders(created_at);
CREATE INDEX idx_orders_email ON orders(email);

ALTER TABLE orders 
ADD COLUMN custom_description TEXT AFTER payment_method;

CREATE TABLE payment_transactions (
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
