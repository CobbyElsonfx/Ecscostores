<?php
// DSTV Subscription Page
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // Redirect to user dashboard
    header('Location: user_index.php');
    exit();
}

// Set page title for header
$title = 'DSTV Subscription';
require_once 'header.php';
require_once 'config.php';
require_once 'config_paystack.php';
require_once 'app/classes/PaymentConfig.php';

// Initialize payment configuration
$paymentConfig = new PaymentConfig($conn);

// Handle form submission
$success_message = '';
$error_message = '';

// Handle payment success/error messages
if (isset($_GET['payment'])) {
    if ($_GET['payment'] === 'success') {
        $success_message = "Payment successful! Your DSTV subscription order has been received and will be processed shortly.";
        if (isset($_GET['ref'])) {
            $success_message .= " Order Reference: " . htmlspecialchars($_GET['ref']);
        }
    } elseif ($_GET['payment'] === 'error') {
        $error_message = "Payment processing failed. Please try again or contact support.";
    }
}

if ($_POST && isset($_POST['customer_name']) && isset($_POST['iuc_number']) && isset($_POST['confirm_iuc_number']) && isset($_POST['package']) && isset($_POST['amount_paid'])) {
    $customer_name = trim($_POST['customer_name']);
    $iuc_number = trim($_POST['iuc_number']);
    $confirm_iuc_number = trim($_POST['confirm_iuc_number']);
    $phone_number = trim(isset($_POST['phone_number']) ? $_POST['phone_number'] : '');
    $package = trim($_POST['package']);
    $amount_paid = trim($_POST['amount_paid']);
    $reference = trim(isset($_POST['reference']) ? $_POST['reference'] : '');
    
    // Validate required fields
    if (empty($customer_name) || empty($iuc_number) || empty($confirm_iuc_number) || empty($package) || empty($amount_paid)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Validate IUC number confirmation
        $iuc_clean = preg_replace('/[^0-9]/', '', $iuc_number);
        $confirm_clean = preg_replace('/[^0-9]/', '', $confirm_iuc_number);
        
        if ($iuc_clean !== $confirm_clean) {
            $error_message = "IUC numbers do not match. Please check and try again.";
        } else if (strlen($iuc_clean) < 10 || strlen($iuc_clean) > 16) {
            $error_message = "IUC number must be 10-16 digits.";
        } else {
            // Validate amount
            $amount = floatval($amount_paid);
            if ($amount <= 0) {
                $error_message = "Invalid amount.";
            } else {
                // Generate order ID if not provided
                if (empty($reference)) {
                    $reference = 'DSTV' . date('Ymd') . rand(1000, 9999);
                }
                
                // Insert into dstv_orders table
                $stmt = $conn->prepare("INSERT INTO dstv_orders (order_reference, customer_name, customer_email, customer_phone, dstv_package, smartcard_number, amount, delivery_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'sms', 'pending')");
                
                if ($stmt) {
                    $customer_email = isset($_POST['email']) ? trim($_POST['email']) : '';
                    $stmt->bind_param("ssssssd", $reference, $customer_name, $customer_email, $phone_number, $package, $iuc_clean, $amount);
                    
                    if ($stmt->execute()) {
                        $order_id = $conn->insert_id;
                        
                        // Redirect to Paystack checkout
                        $email = isset($_POST['email']) ? trim($_POST['email']) : '';
                        if ($email === '') {
                            // Fallback email if not collected
                            $email = 'user+' . $reference . '@alphatechnologies.com';
                        }

                        // Redirect to unified payment router (will route to Paystack or Moolre based on config)
                        echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount * 100) . "&email=" . rawurlencode($email) . "&type=dstv';</script>";
                        exit;
                    } else {
                        $error_message = "Failed to save order. Please try again.";
                        error_log("Failed to execute DSTV order insert: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    $error_message = "Database error. Please try again.";
                    error_log("Failed to prepare DSTV order insert statement: " . $conn->error);
                }
            }
        }
    }
}
?>

  <!-- Enhanced Glass Background -->
  <div class="fixed inset-0 overflow-hidden pointer-events-none z-0">
        <div class="absolute inset-0 bg-gradient-to-br from-blue-900/30 via-purple-900/20 to-orange-900/30"></div>
        <div class="absolute inset-0 bg-gradient-to-tr from-cyan-500/10 via-transparent to-pink-500/10"></div>
        <div class="particles-container absolute inset-0"></div>
        
        <!-- Floating Glass Orbs -->
        <div class="absolute top-20 left-10 w-96 h-96 bg-gradient-to-br from-blue-500/20 to-cyan-500/10 rounded-full blur-3xl animate-pulse"></div>
        <div class="absolute bottom-20 right-10 w-[500px] h-[500px] bg-gradient-to-br from-orange-500/15 to-pink-500/10 rounded-full blur-3xl animate-pulse" style="animation-delay: 2s;"></div>
        <div class="absolute top-1/2 left-1/2 transform -translate-x-1/2 -translate-y-1/2 w-[700px] h-[700px] bg-gradient-to-br from-purple-500/10 to-indigo-500/5 rounded-full blur-3xl animate-pulse" style="animation-delay: 4s;"></div>
    </div>


<!-- Main Content -->
<div class="pt-16">
    <div class="container mx-auto px-4">
        <!-- Page Header -->
        <div class="text-center mb-12">
            <div class="w-20 h-20 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-tv text-white text-3xl"></i>
            </div>
            <h1 class="text-4xl sm:text-5xl font-bold text-white mb-4">
                DSTV <span class="text-red-400">Subscription</span>
            </h1>
            <p class="text-lg text-gray-300 max-w-2xl mx-auto">
                Subscribe to your favorite DSTV packages at affordable rates. Get instant activation and enjoy premium entertainment.
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-6 max-w-2xl mx-auto">
                <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-6 max-w-2xl mx-auto">
                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <!-- Form Section -->
        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-8 shadow-lg max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold text-white mb-6 text-center">
                <i class="fas fa-credit-card mr-2 text-red-400"></i>DSTV Subscription Form
            </h2>

            <!-- Payment via Paystack notice -->
            <div class="bg-white/5 border border-white/10 rounded-xl p-4 mb-6">
                <h5 class="font-semibold text-white mb-1">
                    <i class="fas fa-lock mr-2"></i>Secure Checkout
                </h5>
                <p class="text-gray-300 text-sm">You'll be redirected to Paystack to complete payment securely.</p>
            </div>

            <!-- Order Form -->
            <form id="dstv-form" class="space-y-6" action="" method="POST">
                <!-- Package Selection -->
                <div>
                    <label for="package" class="block text-white font-medium mb-2">
                        <i class="fas fa-tv mr-2 text-red-400"></i>Package
                    </label>
                    <select id="package"
                            name="package"
                            class="w-full bg-slate-700 border border-white/20 rounded-lg p-3 text-white focus:outline-none"
                            required>
                        <option value="">Select DSTV Package</option>
                        <?php
                        // Load packages from database
                        $packages_query = "SELECT package_name, price, package_description FROM dstv_packages WHERE is_active = 1 ORDER BY sort_order, package_name";
                        $packages_result = mysqli_query($conn, $packages_query);
                        
                        if ($packages_result && mysqli_num_rows($packages_result) > 0) {
                            while ($pkg = mysqli_fetch_assoc($packages_result)) {
                                $display_name = str_replace('DSTV ', '', $pkg['package_name']);
                                echo '<option value="' . htmlspecialchars($pkg['package_name']) . '" data-price="' . number_format($pkg['price'], 2, '.', '') . '">' . htmlspecialchars($display_name) . '</option>';
                            }
                        } else {
                            // Fallback to hardcoded packages if database is empty
                            echo '<option value="DSTV Compact" data-price="99">Compact</option>';
                            echo '<option value="DSTV Compact Plus" data-price="149">Compact +</option>';
                            echo '<option value="DSTV Confam" data-price="79">Confam</option>';
                            echo '<option value="DSTV Yanga" data-price="49">Yanga</option>';
                            echo '<option value="DSTV Padi" data-price="29">Padi</option>';
                            echo '<option value="DSTV Premium" data-price="299">Premium</option>';
                            echo '<option value="DSTV Access" data-price="39">Access</option>';
                            echo '<option value="DSTV Family" data-price="69">Family</option>';
                        }
                        ?>
                    </select>
                </div>

                <!-- Amount Display -->
                <div class="bg-white/5 border border-white/10 rounded-xl p-4">
                    <div class="flex justify-between items-center mb-2">
                        <span class="text-gray-300">Amount:</span>
                        <span class="text-white font-semibold" id="amount-display">GHS 0</span>
                    </div>
                    <div class="flex justify-between items-center">
                        <span class="text-gray-300">Total:</span>
                        <span class="text-white font-bold text-lg" id="total-display">GHS 0</span>
                    </div>
                </div>

                <!-- IUC Number -->
                <div>
                    <label for="iuc_number" class="block text-white font-medium mb-2">
                        <i class="fas fa-credit-card mr-2 text-red-400"></i>IUC Number
                    </label>
                    <input type="text"
                           maxlength="16"
                           placeholder="1234 5678 9012 3456"
                           id="iuc_number"
                           name="iuc_number"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none text-center text-lg tracking-widest"
                           pattern="[0-9\s]+"
                           title="Please enter only numbers"
                           required>
                </div>

                <!-- Confirm IUC Number -->
                <div>
                    <label for="confirm_iuc_number" class="block text-white font-medium mb-2">
                        <i class="fas fa-check-circle mr-2 text-red-400"></i>Confirm IUC Number
                    </label>
                    <input type="text"
                           maxlength="16"
                           placeholder="1234 5678 9012 3456"
                           id="confirm_iuc_number"
                           name="confirm_iuc_number"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none text-center text-lg tracking-widest"
                           pattern="[0-9\s]+"
                           title="Please enter only numbers"
                           required>
                </div>

                <!-- Phone Number -->
                <div>
                    <label for="phone_number" class="block text-white font-medium mb-2">
                        <i class="fas fa-phone mr-2 text-red-400"></i>Phone Number
                    </label>
                    <input type="tel"
                           maxlength="15"
                           placeholder="123-456-7890"
                           id="phone_number"
                           name="phone_number"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none"
                           pattern="[0-9\-\(\)\s]+"
                           title="Please enter a valid phone number"
                           required>
                </div>

                <!-- Name on Account -->
                <div>
                    <label for="customer_name" class="block text-white font-medium mb-2">
                        <i class="fas fa-user mr-2 text-red-400"></i>Name on Account
                    </label>
                    <input type="text"
                           maxlength="50"
                           placeholder="John Doe"
                           id="customer_name"
                           name="customer_name"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none"
                           pattern="[a-zA-Z\s]+"
                           title="Please enter only alphabets and spaces"
                           required>
                </div>

                <!-- Email (Optional) -->
                <div>
                    <label for="email" class="block text-white font-medium mb-2">
                        <i class="fas fa-envelope mr-2 text-red-400"></i>Email Address (Optional)
                    </label>
                    <input type="email"
                           placeholder="Enter your email for receipt"
                           id="email"
                           name="email"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none">
                </div>

                <!-- Hidden input fields -->
                <input type="hidden" id="reference" name="reference">
                <input type="hidden" id="amount_paid" name="amount_paid">
                <input type="hidden" id="smart_card_number" name="smart_card_number">

                <button type="submit" class="w-full bg-gradient-to-r from-red-500 to-red-600 text-white py-4 rounded-xl font-semibold hover:from-red-600 hover:to-red-700 transition-all transform hover:scale-105">
                    <i class="fas fa-credit-card mr-2"></i>Pay Now
                </button>
            </form>
        </div>

        <!-- DSTV Packages Info -->
        <div class="mt-12 max-w-4xl mx-auto">
            <h3 class="text-2xl font-bold text-white mb-8 text-center">Available DSTV Packages</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php
                // Load packages from database for display
                $display_packages_query = "SELECT package_name, price, package_description FROM dstv_packages WHERE is_active = 1 ORDER BY sort_order, package_name";
                $display_packages_result = mysqli_query($conn, $display_packages_query);
                
                if ($display_packages_result && mysqli_num_rows($display_packages_result) > 0) {
                    while ($pkg = mysqli_fetch_assoc($display_packages_result)) {
                        $display_name = str_replace('DSTV ', '', $pkg['package_name']);
                        ?>
                        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all">
                            <div class="text-center">
                                <h4 class="text-white font-semibold text-lg mb-2"><?= htmlspecialchars($pkg['package_name']) ?></h4>
                                <p class="text-red-400 font-bold text-2xl mb-3">GHC <?= number_format($pkg['price'], 2) ?></p>
                                <p class="text-gray-300 text-sm"><?= htmlspecialchars($pkg['package_description'] ?: 'DSTV package') ?></p>
                            </div>
                        </div>
                        <?php
                    }
                } else {
                    // Fallback to hardcoded display if database is empty
                    $fallback_packages = [
                        ['DSTV Premium', 299, 'Premium entertainment with all channels'],
                        ['DSTV Compact Plus', 149, 'Great variety of channels'],
                        ['DSTV Compact', 99, 'Popular choice for families'],
                        ['DSTV Confam', 79, 'Family entertainment package'],
                        ['DSTV Yanga', 49, 'Sports and entertainment'],
                        ['DSTV Padi', 29, 'Basic entertainment package']
                    ];
                    foreach ($fallback_packages as $pkg) {
                        ?>
                        <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6 hover:bg-white/10 transition-all">
                            <div class="text-center">
                                <h4 class="text-white font-semibold text-lg mb-2"><?= htmlspecialchars($pkg[0]) ?></h4>
                                <p class="text-red-400 font-bold text-2xl mb-3">GHC <?= number_format($pkg[1], 2) ?></p>
                                <p class="text-gray-300 text-sm"><?= htmlspecialchars($pkg[2]) ?></p>
                            </div>
                        </div>
                        <?php
                    }
                }
                ?>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<!-- Form submission script -->
<script>
    function generateReference() {
        const characters = '0123456789ABCDEFGHIJKLMNPQRSTUVWXYZ';
        let reference = '';
        for (let i = 0; i < 6; i++) {
            reference += characters.charAt(Math.floor(Math.random() * characters.length));
        }
        return reference;
    }

    // Generate reference when form loads
    document.addEventListener('DOMContentLoaded', function() {
        const reference = generateReference();
        document.getElementById('reference').value = reference;
    });

    // Update amount when package is selected
    document.addEventListener('DOMContentLoaded', function() {
        const packageSelect = document.getElementById('package');
        const amountInput = document.getElementById('amount_paid');
        const amountDisplay = document.getElementById('amount-display');
        const totalDisplay = document.getElementById('total-display');

        packageSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const price = selectedOption.getAttribute('data-price');
            
            if (price) {
                amountInput.value = price;
                amountDisplay.textContent = 'GHS ' + price;
                totalDisplay.textContent = 'GHS ' + price;
            } else {
                amountInput.value = '';
                amountDisplay.textContent = 'GHS 0';
                totalDisplay.textContent = 'GHS 0';
            }
        });
    });

    // IUC number formatting
    document.addEventListener('DOMContentLoaded', function() {
        const iucInput = document.getElementById('iuc_number');
        const confirmIucInput = document.getElementById('confirm_iuc_number');
        
        function formatIucNumber(input) {
            // Remove all non-numeric characters
            let value = input.value.replace(/[^0-9]/g, '');
            
            // Limit to 16 characters
            if (value.length > 16) {
                value = value.slice(0, 16);
            }
            
            // Add spaces every 4 digits
            let formatted = value.replace(/(\d{4})(?=\d)/g, '$1 ');
            
            input.value = formatted;
        }
        
        iucInput.addEventListener('input', function() {
            formatIucNumber(this);
        });
        
        confirmIucInput.addEventListener('input', function() {
            formatIucNumber(this);
        });
    });

    // IUC number confirmation validation
    document.addEventListener('DOMContentLoaded', function() {
        const iucInput = document.getElementById('iuc_number');
        const confirmIucInput = document.getElementById('confirm_iuc_number');
        const form = document.getElementById('dstv-form');
        
        function validateIucMatch() {
            const iucValue = iucInput.value.replace(/[^0-9]/g, '');
            const confirmValue = confirmIucInput.value.replace(/[^0-9]/g, '');
            
            if (confirmValue && iucValue !== confirmValue) {
                confirmIucInput.setCustomValidity('IUC numbers do not match');
                confirmIucInput.style.borderColor = '#ef4444';
            } else {
                confirmIucInput.setCustomValidity('');
                confirmIucInput.style.borderColor = '';
            }
        }
        
        iucInput.addEventListener('input', validateIucMatch);
        confirmIucInput.addEventListener('input', validateIucMatch);
        
        // Form submission validation
        form.addEventListener('submit', function(e) {
            const iucValue = iucInput.value.replace(/[^0-9]/g, '');
            const confirmValue = confirmIucInput.value.replace(/[^0-9]/g, '');
            
            if (iucValue !== confirmValue) {
                e.preventDefault();
                alert('IUC numbers do not match. Please check and try again.');
                return false;
            }
            
            // Set the smart card number for backend processing
            document.getElementById('smart_card_number').value = iucValue;
        });
    });

    // Phone number formatting
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.getElementById('phone_number');
        
        phoneInput.addEventListener('input', function() {
            // Remove all non-numeric characters
            let value = this.value.replace(/[^0-9]/g, '');
            
            // Limit to 10 characters
            if (value.length > 10) {
                value = value.slice(0, 10);
            }
            
            // Format as XXX-XXX-XXXX
            if (value.length >= 6) {
                value = value.slice(0, 3) + '-' + value.slice(3, 6) + '-' + value.slice(6);
            } else if (value.length >= 3) {
                value = value.slice(0, 3) + '-' + value.slice(3);
            }
            
            this.value = value;
        });
    });
</script>
