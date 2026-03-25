<?php
require_once 'monetbil-php-master/monetbil.php';
require_once 'config.php';
require_once 'db.php';

// Debug JSON loading
$jsonFile = __DIR__ . '/data/services.json';
if (!file_exists($jsonFile)) {
    die('Services file not found at: ' . $jsonFile);
}

$services = json_decode(file_get_contents($jsonFile), true);
if (json_last_error() !== JSON_ERROR_NONE) {
    die('JSON Error: ' . json_last_error_msg());
}

// Define supported countries with proper codes and formats
$countries = [
    'CM' => [
        'name' => 'CAMEROON',
        'code' => '237',
        'pattern' => '^(?:237|\\+237)?[6789][0-9]{8}$',
        'example' => '6XXXXXXXX',
        'currency' => 'XAF'
    ],
    'CD' => [
        'name' => 'CONGO THE DEMOCRATIC REPUBLIC',
        'code' => '243',
        'pattern' => '^(?:243|\\+243)?[89][0-9]{8}$',
        'example' => '8XXXXXXXX',
        'currency' => 'XAF'  // Changed back to XAF as Monetbil might only support certain currencies
    ],
    'MG' => [
        'name' => 'MADAGASCAR',
        'code' => '261',
        'pattern' => '^(?:261|\\+261)?[32][0-9]{8}$',
        'example' => '3XXXXXXXX',
        'currency' => 'XAF'  // Changed back to XAF
    ],
    'SN' => [
        'name' => 'SENEGAL',
        'code' => '221',
        'pattern' => '^(?:221|\\+221)?[7][0-9]{8}$',
        'example' => '7XXXXXXXX',
        'currency' => 'XOF'
    ],
    'LR' => [
        'name' => 'LIBERIA',
        'code' => '231',
        'pattern' => '^(?:231|\\+231)?[4-5][0-9]{7}$',
        'example' => '4XXXXXXX',
        'currency' => 'XAF'  // Changed back to XAF
    ],
    'BJ' => [
        'name' => 'BENIN',
        'code' => '229',
        'pattern' => '^(?:229|\\+229)?[5-9][0-9]{7}$',
        'example' => '9XXXXXXX',
        'currency' => 'XOF'
    ],
    'CG' => [
        'name' => 'CONGO BRAZZAVILLE',
        'code' => '242',
        'pattern' => '^(?:242|\\+242)?[0568][0-9]{7}$',
        'example' => '0XXXXXXX',
        'currency' => 'XAF'
    ],
    'UG' => [
        'name' => 'UGANDA',
        'code' => '256',
        'pattern' => '^(?:256|\\+256)?[7][0-9]{8}$',
        'example' => '7XXXXXXXX',
        'currency' => 'XAF'  // Changed back to XAF
    ],
    'GA' => [
        'name' => 'GABON',
        'code' => '241',
        'pattern' => '^(?:241|\\+241)?[0-9]{7}$',
        'example' => 'XXXXXXX',
        'currency' => 'XAF'
    ],
    'ML' => [
        'name' => 'MALI',
        'code' => '223',
        'pattern' => '^(?:223|\\+223)?[67][0-9]{7}$',
        'example' => '6XXXXXXX',
        'currency' => 'XOF'
    ]
];

// Process payment
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        session_start();
        
        // Validate amount
        $amount = (float)$_POST['amount'];
        if ($amount < 5) {
            throw new Exception('Minimum amount is 5');
        }
        
        // Generate unique payment reference
        $payment_ref = md5(uniqid());

        // Get the currency based on the selected country
        $country_code = $_POST['country'];
        $currency = isset($countries[$country_code]['currency']) ? $countries[$country_code]['currency'] : 'XAF';

        // Check if the table has a currency column, if not, adjust the query
        try {
            $stmt = $db->prepare("INSERT INTO payment_attempts (
                transaction_id, service_id, service_name, amount, 
                customer_name, customer_email, customer_phone, 
                customer_country, currency, description, status
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')");
            
            $stmt->execute([
                $payment_ref,
                $_POST['service'],
                $_POST['serviceName'] ?? '',
                $_POST['amount'],
                $_POST['first_name'] . ' ' . $_POST['last_name'],
                $_POST['email'],
                $_POST['phone'],
                $_POST['country'],
                $currency,
                $_POST['custom_description'] ?? null
            ]);
        } catch (PDOException $e) {
            // If currency column doesn't exist, try without it
            if (strpos($e->getMessage(), 'Unknown column') !== false) {
                $stmt = $db->prepare("INSERT INTO payment_attempts (
                    transaction_id, service_id, service_name, amount, 
                    customer_name, customer_email, customer_phone, 
                    customer_country, description, status
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'PENDING')");
                
                $stmt->execute([
                    $payment_ref,
                    $_POST['service'],
                    $_POST['serviceName'] ?? '',
                    $_POST['amount'],
                    $_POST['first_name'] . ' ' . $_POST['last_name'],
                    $_POST['email'],
                    $_POST['phone'],
                    $_POST['country'],
                    $_POST['custom_description'] ?? null
                ]);
            } else {
                // For other database errors, rethrow
                throw $e;
            }
        }

        // Store payment reference in session
        $_SESSION['payment_ref'] = $payment_ref;

        // Common payment setup - make sure these match exactly with Monetbil's expectations
        Monetbil::setAmount($amount);
        Monetbil::setPhone($_POST['phone']);
        Monetbil::setCountry($_POST['country']);
        Monetbil::setCurrency($currency);
        Monetbil::setItem_ref($_POST['service']);
        Monetbil::setPayment_ref($payment_ref);
        Monetbil::setUser($_POST['first_name'] . ' ' . $_POST['last_name']); // Use user instead of first_name/last_name
        Monetbil::setFirst_name($_POST['first_name']);
        Monetbil::setLast_name($_POST['last_name']);
        Monetbil::setEmail($_POST['email']);
        Monetbil::setLocale('fr');
        Monetbil::setReturn_url('http://localhost/payment/return.php');
        Monetbil::setNotify_url('http://localhost/payment/notify.php');

        // Start payment
        Monetbil::startPayment();
    } catch (Exception $e) {
        echo "<script>alert('Error: " . addslashes($e->getMessage()) . "');</script>";
    }
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>WiloTech - Secure Payment Platform</title>
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        :root {
            --primary: #4a6bff;
            --secondary: #2d3748;
            --accent: #00c896;
            --light: #f8fafc;
            --dark: #1a202c;
            --warning: #ff4757;
            --success: #2ecc71;
        }
        
        body { 
            background-color: #f5f7fa;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            color: var(--secondary);
        }
        
        .navbar {
            background: linear-gradient(135deg, var(--primary), #3a56e8);
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
        }
        
        .navbar-brand {
            font-weight: 700;
            font-size: 1.5rem;
        }
        
        .service-select-container { 
            max-width: 800px; 
            margin: 50px auto;
            padding: 0 15px;
        }
        
        .card {
            border: none;
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.08);
            overflow: hidden;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.12);
        }
        
        .card-body {
            padding: 2.5rem;
        }
        
        .modal-content {
            border: none;
            border-radius: 12px;
            overflow: hidden;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary), #3a56e8);
            color: white;
            border-bottom: none;
        }
        
        .modal-title {
            font-weight: 600;
        }
        
        .close {
            color: white;
            text-shadow: none;
            opacity: 0.8;
        }
        
        .form-control {
            height: 50px;
            border: 2px solid #e0e0e0;
            border-radius: 8px;
            padding: 0.75rem 1rem;
            font-size: 1rem;
        }
        
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 0.2rem rgba(74, 107, 255, 0.25);
        }
        
        textarea.form-control {
            height: auto;
            min-height: 120px;
        }
        
        .btn-primary {
            background-color: var(--primary);
            border-color: var(--primary);
            padding: 0.75rem 1.5rem;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .btn-primary:hover {
            background-color: #3a56e8;
            border-color: #3a56e8;
            transform: translateY(-2px);
        }
        
        .btn-lg {
            padding: 1rem 2rem;
            font-size: 1.1rem;
        }
        
        .input-group-text {
            background-color: #f8f9fa;
            border: 2px solid #e0e0e0;
            border-right: none;
            font-weight: 500;
            color: var(--secondary);
        }
        
        /* Select2 Customization */
        .select2-container--default .select2-selection--single {
            height: 60px;
            padding: 15px;
            font-size: 1.1rem;
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            background-color: white;
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 58px;
            width: 40px;
        }
        
        .select2-container--default .select2-selection--single .select2-selection__arrow b {
            border-width: 8px 6px 0;
        }
        
        .select2-dropdown {
            border: 2px solid #e0e0e0;
            border-radius: 10px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        }
        
        .select2-container--default .select2-results>.select2-results__options {
            max-height: 600px;
            overflow-y: auto;
        }
        
        .select2-container--open .select2-dropdown {
            max-height: 600px;
            overflow-y: auto;
        }

        .select2-container--default .select2-results__option {
            padding: 15px 20px;
            border-bottom: 1px solid #eee;
        }

        .select2-container--default .select2-results__group {
            padding: 15px 20px;
            font-size: 1.2rem;
            background: #f8f9fa;
            color: var(--primary);
            border-bottom: 2px solid #e9ecef;
            font-weight: 600;
        }

        .select2-container--default .select2-results__option--highlighted[aria-selected] {
            background-color: #e7f1ff !important;
            color: var(--primary) !important;
        }
        
        .select2-results__option[aria-selected=true] {
            background-color: var(--primary) !important;
            color: white !important;
        }
        
        /* Custom Elements */
        .service-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .service-header h3 {
            font-weight: 700;
            color: var(--secondary);
            position: relative;
            display: inline-block;
        }
        
        .service-header h3:after {
            content: '';
            position: absolute;
            width: 50px;
            height: 3px;
            background: var(--accent);
            bottom: -10px;
            left: 50%;
            transform: translateX(-50%);
        }
        
        .price-note {
            color: var(--primary);
            font-weight: 500;
        }
        
        .phone-hint {
            color: var(--primary);
            font-size: 0.9rem;
        }
        
        .currency-display {
            font-weight: 500;
            color: var(--primary);
            margin-left: 10px;
        }
        
        /* Responsive Adjustments */
        @media (max-width: 768px) {
            .service-select-container {
                margin: 30px auto;
            }
            
            .card-body {
                padding: 1.5rem;
            }
            
            .select2-container--default .select2-selection--single {
                height: 50px;
                padding: 10px;
                font-size: 1rem;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">
                <i class="fas fa-shield-alt mr-2"></i>WiloTech
            </a>
        </div>
    </nav>

    <div class="container">
        <div class="service-select-container">
            <div class="card">
                <div class="card-body">
                    <div class="service-header">
                        <h3>Select a Service</h3>
                        <p class="text-muted">Choose from our services or request a custom payment</p>
                    </div>
                    <div class="form-group">
                        <select class="form-control form-control-lg" id="serviceSelect" onchange="selectService(this)">
                            <option value="">-- Select a Service --</option>
                            <optgroup label="Custom Service">
                                <option value='{"id":"custom_service","name":"Custom Service","price":0}'>
                                    Pay for Unlisted Service - Set Your Price
                                </option>
                            </optgroup>
                            <?php 
                            if (isset($services['categories'])) {
                                foreach($services['categories'] as $category => $categoryData): 
                                    if (isset($categoryData['services'])): ?>
                                        <optgroup label="<?php echo htmlspecialchars($category); ?>">
                                            <?php foreach($categoryData['services'] as $id => $service): ?>
                                                <option value='<?php echo json_encode([
                                                    "id" => $id,
                                                    "name" => $service["name"]
                                                ]); ?>'>
                                                    <?php echo htmlspecialchars($service['name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endif;
                                endforeach;
                            } else {
                                echo '<option value="" disabled>No services found</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade" id="paymentModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-credit-card mr-2"></i>Payment Details</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form method="POST" id="paymentForm">
                        <input type="hidden" name="service" id="serviceId">
                        <input type="hidden" name="serviceName" id="serviceNameHidden">
                        <div class="form-group">
                            <label>Selected Service</label>
                            <input type="text" id="serviceName" class="form-control" readonly>
                        </div>
                        
                        <div class="form-group" id="serviceDescriptionGroup" style="display:none;">
                            <label><i class="fas fa-info-circle mr-2"></i>Service Description</label>
                            <textarea name="custom_description" id="serviceDescription" 
                                class="form-control" rows="3" required
                                placeholder="Please provide detailed description of the service you want to pay for..."></textarea>
                            <small class="text-muted">This helps us better understand your needs</small>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-money-bill-wave mr-2"></i>Amount <span id="currencyCode">XAF</span></label>
                            <input type="number" name="amount" id="amount" class="form-control" required>
                            <small class="priceNote" id="priceNote"></small>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-user mr-2"></i>First Name</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="form-group col-md-6">
                                <label><i class="fas fa-user mr-2"></i>Last Name</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-envelope mr-2"></i>Email</label>
                            <input type="email" name="email" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="fas fa-globe mr-2"></i>Country</label>
                            <select name="country" id="country" class="form-control select2" required>
                                <option value="">Select your country</option>
                                <?php foreach($countries as $code => $data): ?>
                                    <option value="<?php echo $code; ?>" 
                                            data-code="<?php echo $data['code']; ?>"
                                            data-pattern="<?php echo $data['pattern']; ?>"
                                            data-example="<?php echo $data['example']; ?>"
                                            data-currency="<?php echo $data['currency']; ?>">
                                        <?php echo $data['name']; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-phone mr-2"></i>Phone Number</label>
                            <div class="input-group">
                                <div class="input-group-prepend">
                                    <span class="input-group-text" id="phone-prefix">+xxx</span>
                                </div>
                                <input type="tel" name="phone" id="phone" class="form-control" required
                                       placeholder="Enter your phone number">
                            </div>
                            <small class="text-muted" id="phone-hint"></small>
                        </div>
                        
                        <div class="form-group mt-4">
                            <button type="submit" class="btn btn-primary btn-lg btn-block">
                                <i class="fas fa-lock mr-2"></i>Proceed to Secure Payment
                            </button>
                        </div>
                        
                        <div class="alert alert-info mt-3">
                            <i class="fas fa-shield-alt mr-2"></i>
                            <small>Your payment is secured with 256-bit encryption. We never store your payment details.</small>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.5.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
    <script src="https://fr.monetbil.com/widget/v2/monetbil.min.js"></script>
    <script>
    $(document).ready(function() {
        // Initialize Select2 for country dropdown
        $('#country').select2({
            placeholder: "Select your country",
            width: '100%',
            theme: "classic"
        });

        // Update phone field when country changes
        $('#country').on('change', function() {
            const option = $(this).find('option:selected');
            if (!option.val()) return;

            const phoneCode = option.data('code');
            const pattern = option.data('pattern');
            const example = option.data('example');
            const currency = option.data('currency') || 'XAF';
            
            $('#phone-prefix').text('+' + phoneCode);
            $('#phone-hint').html(`Format: ${example}`);
            $('#currencyCode').text(currency);
            
            const phoneInput = document.getElementById('phone');
            phoneInput.value = '';
            phoneInput.pattern = pattern;
        });
    });

    // Add form validation
    document.getElementById('paymentForm').addEventListener('submit', function(e) {
        const phone = document.getElementById('phone');
        const country = document.getElementById('country');
        const amount = document.getElementById('amount');
        
        if (!country.value) {
            e.preventDefault();
            alert('Please select your country');
            return;
        }
        
        if (!amount.value || amount.value < 5) {
            e.preventDefault();
            alert('Please enter a valid amount (minimum 5)');
            return;
        }

        const pattern = new RegExp(phone.pattern);
        if (!pattern.test(phone.value)) {
            e.preventDefault();
            alert('Please enter a valid phone number for the selected country');
            return;
        }
        
        // Ensure the form is properly submitting by calling the action directly
        // This is just for debugging - you can remove this part in production
        try {
            console.log('Form submission starting...');
        } catch (error) {
            console.error('Error in form submission:', error);
        }
    });

    function selectService(select) {
        if (!select.value) return;
        
        const service = JSON.parse(select.value);
        document.getElementById('serviceId').value = service.id;
        document.getElementById('serviceName').value = service.name;
        document.getElementById('serviceNameHidden').value = service.name;
        document.getElementById('amount').value = ''; // Clear amount field
        
        const isCustom = service.id === 'custom_service';
        const descriptionGroup = document.getElementById('serviceDescriptionGroup');
        const descriptionField = document.getElementById('serviceDescription');
        const amountField = document.getElementById('amount');
        
        // Show/hide description field for custom service only
        descriptionGroup.style.display = isCustom ? 'block' : 'none';
        descriptionField.required = isCustom;
        
        // Make amount field always editable
        amountField.readOnly = false;
        amountField.min = "5";
        amountField.max = "1000000";
        
        document.getElementById('priceNote').textContent = 'Enter the amount you wish to pay (minimum 5)';
        document.getElementById('priceNote').className = 'price-note';
        
        // Default currency code
        $('#currencyCode').text('XAF');
        
        // Reset country selection
        $('#country').val('').trigger('change');
        
        // Show modal
        $('#paymentModal').modal('show');
    }
    </script>
</body>
</html>