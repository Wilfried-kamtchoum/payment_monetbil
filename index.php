<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>WiloTech Payment Platform</title>
    <style>
        :root {
            --primary: #4a6bff;
            --secondary: #2d3748;
            --accent: #00c896;
            --light: #f8fafc;
            --dark: #1a202c;
            --warning: #ff4757;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            line-height: 1.6;
            color: var(--secondary);
            background-color: #f5f7fa;
            margin: 0;
            padding: 0;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 20px;
        }
        
        header {
            background: linear-gradient(135deg, var(--primary), #3a56e8);
            color: white;
            padding: 2rem 0;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .logo {
            font-size: 2.5rem;
            font-weight: 700;
            margin-bottom: 0.5rem;
        }
        
        .tagline {
            font-size: 1.2rem;
            opacity: 0.9;
        }
        
        .main-content {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin: 3rem 0;
        }
        
        @media (max-width: 768px) {
            .main-content {
                grid-template-columns: 1fr;
            }
        }
        
        .card {
            background: white;
            border-radius: 10px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }
        
        .card-header {
            display: flex;
            align-items: center;
            margin-bottom: 1.5rem;
            color: var(--primary);
        }
        
        .card-header i {
            font-size: 1.5rem;
            margin-right: 1rem;
        }
        
        .card-title {
            font-size: 1.5rem;
            font-weight: 600;
            margin: 0;
        }
        
        .notice-list {
            list-style-type: none;
            padding: 0;
        }
        
        .notice-list li {
            margin-bottom: 1rem;
            padding-left: 1.5rem;
            position: relative;
        }
        
        .notice-list li:before {
            content: "•";
            color: var(--accent);
            font-weight: bold;
            position: absolute;
            left: 0;
        }
        
        .warning-card {
            border-left: 4px solid var(--warning);
        }
        
        .warning-header {
            color: var(--warning);
        }
        
        .support-card {
            background: linear-gradient(135deg, var(--light), #e2e8f0);
        }
        
        .support-item {
            display: flex;
            align-items: center;
            margin-bottom: 1rem;
        }
        
        .support-icon {
            width: 40px;
            height: 40px;
            background-color: var(--primary);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 1rem;
            flex-shrink: 0;
        }
        
        footer {
            background-color: var(--dark);
            color: white;
            text-align: center;
            padding: 2rem 0;
            margin-top: 3rem;
        }
        
        .footer-text {
            opacity: 0.8;
        }
        
        .btn {
            display: inline-block;
            background-color: var(--accent);
            color: white;
            padding: 0.8rem 1.5rem;
            border-radius: 5px;
            text-decoration: none;
            font-weight: 600;
            margin-top: 1rem;
            transition: background-color 0.3s ease;
        }
        
        .btn:hover {
            background-color: #00b386;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem 0;
        }
        
        .admin-link {
            color: rgba(255, 255, 255, 0.7);
            text-decoration: none;
            font-size: 0.9rem;
            padding: 0.5rem 1rem;
            border: 1px solid rgba(255, 255, 255, 0.2);
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .admin-link:hover {
            color: white;
            background: rgba(255, 255, 255, 0.1);
            border-color: rgba(255, 255, 255, 0.3);
        }
    </style>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
</head>
<body>
    <header>
        <div class="container">
            <div class="logo">WiloTech</div>
            <div class="tagline">Secure Payment Platform</div>
        </div>
    </header>
    
    <div class="container">
        <div class="main-content">
            <div class="card">
                <div class="card-header">
                    <i class="fas fa-info-circle"></i>
                    <h2 class="card-title">Important Notice</h2>
                </div>
                <ul class="notice-list">
                    <li>All payments must be pre-approved by a WiloTech agent</li>
                    <li>Contact us to discuss your needs before making a payment</li>
                    <li>Keep your payment reference for future communication</li>
                </ul>
                <a href="+237682179594" class="btn">Contact an agent </a>
            </div>
            
            <div class="card warning-card">
                <div class="card-header warning-header">
                    <i class="fas fa-exclamation-triangle"></i>
                    <h2 class="card-title">Refund Policy</h2>
                </div>
                <ul class="notice-list">
                    <li>Unauthorized payments will not be refunded</li>
                    <li>All services are subject to availability</li>
                    <li>Refund requests must be submitted within 48 hours</li>
                </ul>
            </div>
            
            <div class="card support-card">
                <div class="card-header">
                    <i class="fas fa-headset"></i>
                    <h2 class="card-title">Support Contact</h2>
                </div>
                <div class="support-item">
                    <div class="support-icon">
                        <i class="fab fa-whatsapp"></i>
                    </div>
                    <div>WhatsApp: +237 682 17 95 94</div>
                </div>
                <div class="support-item">
                    <div class="support-icon">
                        <i class="fas fa-envelope"></i>
                    </div>
                    <div>Email: wilfriedkamtchoum@gmail.com</div>
                </div>
                <div class="support-item">
                    <div class="support-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <div>Business Hours: Monday-Friday, 8AM-6PM</div>
                </div>
            </div>
            
            <div class="card" style="background: linear-gradient(135deg, var(--primary), #3a56e8); color: white;">
                <div class="card-header" style="color: white;">
                    <i class="fas fa-lock"></i>
                    <h2 class="card-title">Secure Payments</h2>
                </div>
                <p>Our platform uses industry-standard encryption to ensure all your transactions are secure and protected.</p>
                <a href="services.php" class="btn" style="background-color: white; color: var(--primary);">Proceed to payment</a>
            </div>
        </div>
    </div>
    
    <footer>
        <div class="container">
            <div class="footer-content">
                <p class="footer-text">© 2023 WiloTech Payment Platform. All rights reserved.</p>
                <div class="admin-access">
                    <a href="admin/login.php" class="admin-link">
                        <i class="fas fa-user-shield"></i> Admin Access
                    </a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>