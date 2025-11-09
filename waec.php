<?php
// WAEC Result Checker Voucher Purchase Page
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // Redirect to user dashboard
    header('Location: user_index.php');
    exit();
}

// Set page title for header
$title = 'WAEC Result Checker';
require_once 'header.php';
require_once 'config.php';
require_once 'config_paystack.php';
require_once 'app/classes/PaymentConfig.php';

// Initialize payment configuration
$paymentConfig = new PaymentConfig($conn);

// Get current pricing from database
$pricing_query = "SELECT exam_type, price FROM waec_pricing WHERE is_active = 1";
$pricing_result = mysqli_query($conn, $pricing_query);
$pricing = [];
while ($row = mysqli_fetch_assoc($pricing_result)) {
    $pricing[$row['exam_type']] = $row['price'];
}

// Handle form submission
$success_message = '';
$error_message = '';

// Handle payment success/error messages
if (isset($_GET['payment'])) {
    if ($_GET['payment'] === 'success') {
        $success_message = "Payment successful! Your WAEC order has been received and will be processed shortly.";
        if (isset($_GET['ref'])) {
            $success_message .= " Order Reference: " . htmlspecialchars($_GET['ref']);
        }
    } elseif ($_GET['payment'] === 'error') {
        $error_message = "Payment processing failed. Please try again or contact support.";
    }
}

if ($_POST && isset($_POST['customer_name']) && isset($_POST['phone_number']) && isset($_POST['exam_type']) && isset($_POST['quantity'])) {
    $customer_name = trim($_POST['customer_name']);
    $phone_number = trim($_POST['phone_number']);
    $customer_email = trim($_POST['customer_email']);
    $exam_type = trim($_POST['exam_type']);
    $quantity = intval($_POST['quantity']);
    $delivery_method = trim($_POST['delivery_method']);
    $reference = trim(isset($_POST['reference']) ? $_POST['reference'] : '');
    
    // Validate required fields
    if (empty($customer_name) || empty($phone_number) || empty($exam_type) || $quantity <= 0) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Validate phone number
        $phone = preg_replace('/[^0-9]/', '', $phone_number);
        if (strlen($phone) < 10 || strlen($phone) > 10) {
            $error_message = "Phone number must be exactly 10 digits.";
        } else {
            // Get price from database
            $price_per_pin = isset($pricing[$exam_type]) ? $pricing[$exam_type] : 0;
            if ($price_per_pin <= 0) {
                $error_message = "Invalid exam type or pricing not configured.";
            } else {
                $total_amount = $price_per_pin * $quantity;
                
                // Generate order ID if not provided
                if (empty($reference)) {
                    $reference = 'WAEC' . date('Ymd') . rand(1000, 9999);
                }
                
                // Insert into WAEC orders table
                $stmt = $conn->prepare("INSERT INTO waec_orders (order_reference, customer_name, customer_email, customer_phone, exam_type, quantity, amount, delivery_method, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending')");
                
                if ($stmt) {
                    $stmt->bind_param("sssssids", $reference, $customer_name, $customer_email, $phone, $exam_type, $quantity, $total_amount, $delivery_method);
                    
                    if ($stmt->execute()) {
                        $order_id = $conn->insert_id;
                        
                        // Redirect to payment router
                        if ($customer_email === '') {
                            $customer_email = 'user+' . $reference . '@escostores.com';
                        }

                        // Use payment router for gateway selection
                        echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($total_amount * 100) . "&email=" . rawurlencode($customer_email) . "&phone=" . rawurlencode($phone) . "&type=waec';</script>";
                        exit;
                    } else {
                        $error_message = "Failed to save order. Please try again.";
                        error_log("Failed to execute WAEC order insert: " . $stmt->error);
                    }
                    $stmt->close();
                } else {
                    $error_message = "Database error. Please try again.";
                    error_log("Failed to prepare WAEC order insert statement: " . $conn->error);
                }
            }
        }
    }
}
?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
    
    /* Style select dropdown options with dark background */
    select option {
        background-color: rgba(17, 24, 39, 0.95) !important;
        color: #ffffff !important;
    }
    
    /* Style select element when open */
    select {
        background-color: rgba(17, 24, 39, 0.95) !important;
        color: #ffffff !important;
    }
    
    .waec-gradient {
        background: linear-gradient(135deg, #10b981 0%, #059669 100%);
    }
    
    .instruction-card {
        transition: transform 0.3s ease, box-shadow 0.3s ease;
    }
    
    .instruction-card:hover {
        transform: translateY(-5px);
    }
</style>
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
<div class="pt-20 pb-16 min-h-screen">
    <div class="container mx-auto px-4">
        <!-- Page Header with Logo -->
        <div class="text-center mb-12">
            <!-- WAEC Logo -->
            <div class="mb-6">
                <img src="./uploads/waec.jpeg" alt="WAEC Logo" class="mx-auto rounded-2xl shadow-2xl" style="max-width: 150px; height: auto;">
            </div>
            
            <h1 class="text-4xl sm:text-5xl md:text-6xl font-bold text-white mb-4 leading-tight">
                WAEC Result <span class="text-green-400">Checker</span>
            </h1>
            <p class="text-lg sm:text-xl text-gray-300 max-w-3xl mx-auto leading-relaxed">
                Purchase official WAEC result checker vouchers for <strong>BECE</strong> and <strong>WASSCE</strong> examinations. 
                <br class="hidden sm:block">Fast, secure, and instant delivery!
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-8 max-w-3xl mx-auto flex items-center">
                <i class="fas fa-check-circle mr-3 text-2xl"></i>
                <span><?= htmlspecialchars($success_message) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-8 max-w-3xl mx-auto flex items-center">
                <i class="fas fa-exclamation-circle mr-3 text-2xl"></i>
                <span><?= htmlspecialchars($error_message) ?></span>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 max-w-7xl mx-auto">
            <!-- Order Form -->
            <div class="lg:col-span-2">
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 sm:p-8 shadow-xl">
                    <div class="flex items-center mb-6">
                        <div class="w-12 h-12 waec-gradient rounded-xl flex items-center justify-center mr-4">
                            <i class="fas fa-shopping-cart text-white text-xl"></i>
                        </div>
                        <div>
                            <h2 class="text-2xl font-bold text-white">Purchase Vouchers</h2>
                            <p class="text-gray-400 text-sm">Fill in your details below</p>
                        </div>
                    </div>

                    <!-- Secure Payment Notice -->
                    <div class="bg-green-500/10 border border-green-500/30 rounded-xl p-4 mb-6">
                        <div class="flex items-start">
                            <i class="fas fa-shield-alt text-green-400 text-xl mr-3 mt-1"></i>
                            <div>
                                <h5 class="font-semibold text-white mb-1">🔒 Secure Payment</h5>
                                <p class="text-gray-300 text-sm">Your payment is processed securely through trusted payment gateways. We never store your payment information.</p>
                            </div>
                        </div>
                    </div>

                    <!-- Order Form -->
                    <form id="waec-form" class="space-y-5" action="" method="POST">
                        <div>
                            <label for="customer_name" class="block text-white font-medium mb-2">
                                <i class="fas fa-user mr-2 text-green-400"></i>Full Name *
                            </label>
                            <input type="text"
                                   maxlength="50"
                                   placeholder="Enter your full name"
                                   id="customer_name"
                                   name="customer_name"
                                   class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                   pattern="[a-zA-Z\s]+"
                                   title="Please enter only alphabets and spaces"
                                   required>
                        </div>

                        <div>
                            <label for="phone_number" class="block text-white font-medium mb-2">
                                <i class="fas fa-phone mr-2 text-green-400"></i>Phone Number *
                            </label>
                            <input type="text"
                                   maxlength="10"
                                   placeholder="0XXXXXXXXX"
                                   id="phone_number"
                                   name="phone_number"
                                   class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                   pattern="[0-9]+"
                                   title="Please enter only numbers"
                                   required>
                            <p class="text-gray-400 text-xs mt-1">
                                <i class="fas fa-info-circle mr-1"></i>10 digits (e.g., 0241234567)
                            </p>
                        </div>

                        <div>
                            <label for="customer_email" class="block text-white font-medium mb-2">
                                <i class="fas fa-envelope mr-2 text-green-400"></i>Email Address *
                            </label>
                            <input type="email"
                                   placeholder="your@email.com"
                                   id="customer_email"
                                   name="customer_email"
                                   class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                   required>
                            <p class="text-gray-400 text-xs mt-1">
                                <i class="fas fa-info-circle mr-1"></i>Voucher codes will be sent to this email
                            </p>
                        </div>

                        <div>
                            <label for="exam_type" class="block text-white font-medium mb-2">
                                <i class="fas fa-graduation-cap mr-2 text-green-400"></i>Exam Type *
                            </label>
                            <select id="exam_type"
                                    name="exam_type"
                                    class="w-full bg-gray-900/90 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    style="background-color: rgba(17, 24, 39, 0.95);"
                                    required>
                                <option value="" style="background-color: rgba(17, 24, 39, 0.95); color: #ffffff;">Select Exam Type</option>
                                <?php foreach ($pricing as $exam_type => $price): ?>
                                    <option value="<?= $exam_type ?>" data-price="<?= $price ?>" style="background-color: rgba(17, 24, 39, 0.95); color: #ffffff;">
                                        <?= $exam_type ?> - GHC <?= number_format($price, 2) ?> per voucher
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div>
                            <label for="quantity" class="block text-white font-medium mb-2">
                                <i class="fas fa-hashtag mr-2 text-green-400"></i>Quantity *
                            </label>
                            <input type="number"
                                   min="1"
                                   max="10"
                                   value="1"
                                   placeholder="Number of vouchers"
                                   id="quantity"
                                   name="quantity"
                                   class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                   required>
                            <p class="text-gray-400 text-xs mt-1">
                                <i class="fas fa-info-circle mr-1"></i>Maximum 10 vouchers per order
                            </p>
                        </div>

                        <div>
                            <label for="delivery_method" class="block text-white font-medium mb-2">
                                <i class="fas fa-paper-plane mr-2 text-green-400"></i>Delivery Method *
                            </label>
                            <select id="delivery_method"
                                    name="delivery_method"
                                    class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white focus:outline-none focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all"
                                    required>
                                <option value="">Select Delivery Method</option>
                                <option value="email">Email</option>
                                <option value="sms">SMS</option>
                                <option value="both" selected>Both (Email & SMS)</option>
                            </select>
                        </div>

                        <div>
                            <label for="amount_paid" class="block text-white font-medium mb-2">
                                <i class="fas fa-money-bill-wave mr-2 text-green-400"></i>Total Amount
                            </label>
                            <div class="relative">
                                <input type="text"
                                       id="amount_paid"
                                       name="amount_paid"
                                       class="w-full bg-green-500/10 border border-green-500/30 rounded-lg p-3 text-green-400 font-bold text-xl focus:outline-none"
                                       readonly>
                                <span class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400">GHC</span>
                            </div>
                        </div>

                        <!-- Hidden input fields -->
                        <input type="hidden" id="reference" name="reference">

                        <button type="submit" class="w-full waec-gradient text-white py-4 rounded-xl font-bold text-lg hover:shadow-xl transition-all transform hover:scale-105">
                            <i class="fas fa-lock mr-2"></i>Proceed to Secure Payment
                        </button>
                    </form>
                </div>
            </div>

            <!-- Instructions & Info Sidebar -->
            <div class="lg:col-span-1 space-y-6">
                <!-- How It Works -->
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 shadow-xl">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-question-circle text-green-400 mr-2"></i>How It Works
                    </h3>
                    <div class="space-y-4">
                        <div class="flex items-start">
                            <div class="w-8 h-8 waec-gradient rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                <span class="text-white font-bold">1</span>
                            </div>
                            <div>
                                <h5 class="text-white font-semibold text-sm mb-1">Select & Fill</h5>
                                <p class="text-gray-400 text-xs">Choose exam type and enter your details</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="w-8 h-8 waec-gradient rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                <span class="text-white font-bold">2</span>
                            </div>
                            <div>
                                <h5 class="text-white font-semibold text-sm mb-1">Make Payment</h5>
                                <p class="text-gray-400 text-xs">Pay securely via Mobile Money or Card</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="w-8 h-8 waec-gradient rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                <span class="text-white font-bold">3</span>
                            </div>
                            <div>
                                <h5 class="text-white font-semibold text-sm mb-1">Get Voucher</h5>
                                <p class="text-gray-400 text-xs">Receive your code instantly via SMS/Email</p>
                            </div>
                        </div>

                        <div class="flex items-start">
                            <div class="w-8 h-8 waec-gradient rounded-lg flex items-center justify-center mr-3 flex-shrink-0">
                                <span class="text-white font-bold">4</span>
                            </div>
                            <div>
                                <h5 class="text-white font-semibold text-sm mb-1">Check Results</h5>
                                <p class="text-gray-400 text-xs">Visit WAEC portal to check your results</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pricing Info -->
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 shadow-xl">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-tags text-green-400 mr-2"></i>Pricing
                    </h3>
                    <div class="space-y-3">
                        <?php foreach ($pricing as $exam_type => $price): ?>
                        <div class="bg-white/5 border border-white/10 rounded-lg p-4">
                            <div class="flex justify-between items-center">
                                <div>
                                    <h5 class="text-white font-semibold"><?= $exam_type ?></h5>
                                    <p class="text-gray-400 text-xs">Result Checker</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-green-400 font-bold text-xl">GHC <?= number_format($price, 2) ?></p>
                                    <p class="text-gray-400 text-xs">per voucher</p>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Features -->
                <div class="bg-gradient-to-br from-green-500/10 to-green-600/10 border border-green-500/30 rounded-2xl p-6 shadow-xl">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-check-double text-green-400 mr-2"></i>Why Choose Us?
                    </h3>
                    <div class="space-y-3">
                        <div class="flex items-center text-sm">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span class="text-white">Official WAEC vouchers</span>
                        </div>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span class="text-white">Instant delivery</span>
                        </div>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span class="text-white">100% valid codes</span>
                        </div>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span class="text-white">24/7 customer support</span>
                        </div>
                        <div class="flex items-center text-sm">
                            <i class="fas fa-check-circle text-green-400 mr-3"></i>
                            <span class="text-white">Secure payment</span>
                        </div>
                    </div>
                </div>

                <!-- Support Info -->
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-2xl p-6 shadow-xl">
                    <h3 class="text-xl font-bold text-white mb-4 flex items-center">
                        <i class="fas fa-headset text-green-400 mr-2"></i>Need Help?
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">Our support team is here to assist you</p>
                    <div class="space-y-2">
                        <a href="tel:+233123456789" class="flex items-center text-green-400 hover:text-green-300 text-sm">
                            <i class="fas fa-phone mr-2"></i>
                            +233 123 456 789
                        </a>
                        <a href="mailto:support@escostores.com" class="flex items-center text-green-400 hover:text-green-300 text-sm">
                            <i class="fas fa-envelope mr-2"></i>
                            support@escostores.com
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<!-- Form submission script -->
<script>
    function generateReference() {
        const characters = '0123456789ABCDEFGHIJKLMNPQRSTUVWXYZ';
        let reference = 'WAEC';
        for (let i = 0; i < 8; i++) {
            reference += characters.charAt(Math.floor(Math.random() * characters.length));
        }
        return reference;
    }

    // Generate reference when form loads
    document.addEventListener('DOMContentLoaded', function() {
        const reference = generateReference();
        document.getElementById('reference').value = reference;
    });

    // Update amount when exam type or quantity changes
    document.addEventListener('DOMContentLoaded', function() {
        const examTypeSelect = document.getElementById('exam_type');
        const quantityInput = document.getElementById('quantity');
        const amountInput = document.getElementById('amount_paid');

        function updateAmount() {
            const selectedOption = examTypeSelect.options[examTypeSelect.selectedIndex];
            const pricePerVoucher = selectedOption.getAttribute('data-price');
            const quantity = parseInt(quantityInput.value) || 0;
            
            if (pricePerVoucher && quantity > 0) {
                const totalAmount = parseFloat(pricePerVoucher) * quantity;
                amountInput.value = totalAmount.toFixed(2);
            } else {
                amountInput.value = '0.00';
            }
        }

        examTypeSelect.addEventListener('change', updateAmount);
        quantityInput.addEventListener('input', updateAmount);
        
        // Initial update
        updateAmount();
    });

    // Phone number formatting
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.getElementById('phone_number');
        
        phoneInput.addEventListener('input', function() {
            // Remove non-numeric characters
            this.value = this.value.replace(/[^0-9]/g, '');
            
            // Limit to 10 characters
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10);
            }
        });
    });

    // Quantity validation
    document.addEventListener('DOMContentLoaded', function() {
        const quantityInput = document.getElementById('quantity');
        
        quantityInput.addEventListener('input', function() {
            const value = parseInt(this.value);
            if (value < 1) {
                this.value = 1;
            } else if (value > 10) {
                this.value = 10;
            }
        });
    });
</script>
