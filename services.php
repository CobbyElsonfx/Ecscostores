<?php
// Dynamic Services Page - Enhanced Ecommerce Design
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // Redirect to user dashboard
    header('Location: user_index.php');
    exit();
}

// Set page title for header
$title = 'Our Services';
require_once 'header.php';
require_once 'config.php';
require_once 'config_moolre.php';
require_once 'app/classes/PaymentConfig.php';

// Initialize payment configuration
$paymentConfig = new PaymentConfig($conn);

// Handle form submission
$success_message = '';
$error_message = '';

// Handle payment success/error messages
if (isset($_GET['payment'])) {
    if ($_GET['payment'] === 'success') {
        $success_message = "Payment successful! Your subscription order has been received and will be processed shortly.";
        if (isset($_GET['ref'])) {
            $success_message .= " Order Reference: " . htmlspecialchars($_GET['ref']);
        }
    } elseif ($_GET['payment'] === 'error') {
        $error_message = "Payment processing failed. Please try again or contact support.";
    }
}

if ($_POST && isset($_POST['service_id']) && isset($_POST['package_id']) && isset($_POST['customer_name']) && isset($_POST['customer_phone']) && isset($_POST['amount_paid'])) {
    $service_id = intval($_POST['service_id']);
    $package_id = intval($_POST['package_id']);
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $customer_email = trim($_POST['customer_email']);
    $amount_paid = floatval($_POST['amount_paid']);
    $requirements_data = isset($_POST['requirements_data']) ? json_encode($_POST['requirements_data']) : null;
    $reference = trim(isset($_POST['reference']) ? $_POST['reference'] : '');
    
    // Validate required fields
    if (empty($customer_name) || empty($customer_phone) || $amount_paid <= 0) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Validate phone number
        $phone = preg_replace('/[^0-9]/', '', $customer_phone);
        if (strlen($phone) < 10 || strlen($phone) > 10) {
            $error_message = "Phone number must be exactly 10 digits.";
        } else {
            // Generate unique order ID if not provided
            if (empty($reference)) {
                $max_attempts = 10;
                $attempt = 0;
                $reference = '';
                
                // Keep generating until we get a unique reference
                do {
                    // Use microtime to make it more unique, add random number
                    $reference = 'SRV' . date('YmdHis') . rand(100, 999) . substr(microtime(true) * 10000, -4);
                    $attempt++;
                    
                    // Check if reference exists in either table
                    $check_stmt = $conn->prepare("SELECT COUNT(*) as count FROM (
                        SELECT order_reference FROM subscription_orders WHERE order_reference = ?
                        UNION ALL
                        SELECT order_reference FROM service_orders WHERE order_reference = ?
                    ) as combined");
                    $check_stmt->bind_param("ss", $reference, $reference);
                    $check_stmt->execute();
                    $check_result = $check_stmt->get_result();
                    $exists = $check_result->fetch_assoc()['count'] > 0;
                    $check_stmt->close();
                    
                    if ($attempt >= $max_attempts) {
                        // Fallback: use uniqid for guaranteed uniqueness
                        $reference = 'SRV' . uniqid('', true);
                        break;
                    }
                } while ($exists);
            }
            
            // Get service and package data
            $service_check = $conn->prepare("SELECT service_name, service_type FROM services WHERE id = ?");
            $service_check->bind_param("i", $service_id);
            $service_check->execute();
            $service_result = $service_check->get_result();
            $service_data = $service_result->fetch_assoc();
            $service_check->close();
            
            $package_check = $conn->prepare("SELECT package_name FROM service_packages WHERE id = ?");
            $package_check->bind_param("i", $package_id);
            $package_check->execute();
            $package_result = $package_check->get_result();
            $package_data = $package_result->fetch_assoc();
            $package_check->close();
            
            // Determine if this is a subscription service based on database field
            $is_subscription = isset($service_data['service_type']) && $service_data['service_type'] === 'subscription';
            
            if ($is_subscription) {
                // Insert into subscription_orders table
                $delivery_method = isset($_POST['delivery_method']) ? $_POST['delivery_method'] : 'both';
                $stmt = $conn->prepare("INSERT INTO subscription_orders (order_reference, service_id, package_id, customer_name, customer_email, customer_phone, amount, delivery_method, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                
                if ($stmt) {
                    $stmt->bind_param("siisssds", $reference, $service_id, $package_id, $customer_name, $customer_email, $phone, $amount_paid, $delivery_method);
                    
                    if ($stmt->execute()) {
                        $order_id = $conn->insert_id;
                        
                        // Redirect to payment gateway router
                        if (empty($customer_email)) {
                            $customer_email = 'user+' . $reference . '@escostores.com';
                        }

                        // Use payment router for gateway selection
                        echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount_paid * 100) . "&email=" . rawurlencode($customer_email) . "&phone=" . rawurlencode($phone) . "&type=subscription';</script>";
                        exit;
                    } else {
                        // Check if it's a duplicate key error
                        if (strpos($stmt->error, 'Duplicate entry') !== false || strpos($stmt->error, 'order_reference') !== false) {
                            // Reference already exists, generate a new one and retry
                            error_log("Duplicate reference detected: $reference, generating new one");
                            $reference = 'SRV' . date('YmdHis') . rand(1000, 9999) . substr(microtime(true) * 10000, -4);
                            $stmt->close();
                            
                            // Retry with new reference
                            $stmt = $conn->prepare("INSERT INTO subscription_orders (order_reference, service_id, package_id, customer_name, customer_email, customer_phone, amount, delivery_method, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                            $stmt->bind_param("siisssds", $reference, $service_id, $package_id, $customer_name, $customer_email, $phone, $amount_paid, $delivery_method);
                            
                            if ($stmt->execute()) {
                                if (empty($customer_email)) {
                                    $customer_email = 'user+' . $reference . '@escostores.com';
                                }
                                echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount_paid * 100) . "&email=" . rawurlencode($customer_email) . "&phone=" . rawurlencode($phone) . "&type=subscription';</script>";
                                exit;
                            } else {
                                $error_message = "Failed to save subscription order. Please try again.";
                                error_log("Failed to execute subscription order insert (retry): " . $stmt->error);
                            }
                        } else {
                            $error_message = "Failed to save subscription order. Please try again.";
                            error_log("Failed to execute subscription order insert: " . $stmt->error);
                        }
                    }
                    $stmt->close();
                } else {
                    $error_message = "Database error. Please try again.";
                    error_log("Failed to prepare subscription order insert statement: " . $conn->error);
                }
            } else {
                // Insert into service_orders table for regular services
                $stmt = $conn->prepare("INSERT INTO service_orders (order_reference, service_id, package_id, customer_name, customer_email, customer_phone, requirements_data, amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                
                if ($stmt) {
                    $stmt->bind_param("siissssd", $reference, $service_id, $package_id, $customer_name, $customer_email, $phone, $requirements_data, $amount_paid);
                    
                    if ($stmt->execute()) {
                        $order_id = $conn->insert_id;
                        
                        // Redirect to payment gateway router
                        if (empty($customer_email)) {
                            $customer_email = 'user+' . $reference . '@escostores.com';
                        }

                        // Use payment router for gateway selection
                        echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount_paid * 100) . "&email=" . rawurlencode($customer_email) . "&phone=" . rawurlencode($phone) . "&type=service';</script>";
                        exit;
                    } else {
                        // Check if it's a duplicate key error
                        if (strpos($stmt->error, 'Duplicate entry') !== false || strpos($stmt->error, 'order_reference') !== false) {
                            // Reference already exists, generate a new one and retry
                            error_log("Duplicate reference detected: $reference, generating new one");
                            $reference = 'SRV' . date('YmdHis') . rand(1000, 9999) . substr(microtime(true) * 10000, -4);
                            $stmt->close();
                            
                            // Retry with new reference
                            $stmt = $conn->prepare("INSERT INTO service_orders (order_reference, service_id, package_id, customer_name, customer_email, customer_phone, requirements_data, amount, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
                            $stmt->bind_param("siissssd", $reference, $service_id, $package_id, $customer_name, $customer_email, $phone, $requirements_data, $amount_paid);
                            
                            if ($stmt->execute()) {
                                if (empty($customer_email)) {
                                    $customer_email = 'user+' . $reference . '@escostores.com';
                                }
                                echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount_paid * 100) . "&email=" . rawurlencode($customer_email) . "&phone=" . rawurlencode($phone) . "&type=service';</script>";
                                exit;
                            } else {
                                $error_message = "Failed to save order. Please try again.";
                                error_log("Failed to execute service order insert (retry): " . $stmt->error);
                            }
                        } else {
                            $error_message = "Failed to save order. Please try again.";
                            error_log("Failed to execute service order insert: " . $stmt->error);
                        }
                    }
                    $stmt->close();
                } else {
                    $error_message = "Database error. Please try again.";
                    error_log("Failed to prepare service order insert statement: " . $conn->error);
                }
            }
        }
    }
}

// Fetch all active services with their packages
$services_query = "SELECT s.*, 
    (SELECT COUNT(*) FROM service_packages sp WHERE sp.service_id = s.id AND sp.is_active = 1) as package_count,
    (SELECT MIN(price) FROM service_packages sp WHERE sp.service_id = s.id AND sp.is_active = 1) as min_price
    FROM services s 
    WHERE s.is_active = 1
    ORDER BY s.sort_order, s.service_name";
$services_result = mysqli_query($conn, $services_query);
?>

<style>
    .service-card {
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }
    
    .service-card:hover {
        transform: translateY(-2px);
    }
    
    .service-card:active {
        transform: translateY(0);
    }
    
    /* Professional card styling */
    .service-card {
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
    }
    
    .service-card:hover {
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.3), 0 10px 10px -5px rgba(0, 0, 0, 0.2);
    }
    
    .badge-popular {
        background: linear-gradient(135deg, #f59e0b, #ef4444);
    }
    
    .modal-backdrop {
        backdrop-filter: blur(8px);
    }
    
    /* Mobile optimizations for service cards */
    @media (max-width: 640px) {
        .service-card {
            min-height: auto;
        }
        
        .service-card button {
            min-height: 44px;
        }
    }
    
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
    
    /* Select option styling - make options visible */
    select {
        background-color: rgb(51, 65, 85) !important;
    }
    
    select option {
        background-color: rgb(51, 65, 85) !important;
        color: #ffffff !important;
    }
    
    select option:checked {
        background-color: #3b82f6 !important;
        color: #ffffff !important;
    }
    
    select option:hover {
        background-color: rgb(71, 85, 105) !important;
        color: #ffffff !important;
    }
    
    /* Mobile-optimized modal styles */
    @media (max-width: 640px) {
        #serviceModal .modal-backdrop {
            padding: 0.5rem;
        }
        
        #serviceModal button {
            min-height: 44px; /* Better touch target */
        }
        
        /* Ensure packages are scrollable on small screens */
        #modalContent {
            max-height: calc(95vh - 100px);
        }
    }
    
    /* Touch-friendly buttons */
    .touch-manipulation {
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    
    /* Compact package card on mobile */
    @media (max-width: 640px) {
        #modalContent > div > div {
            padding: 0.75rem;
        }
    }
</style>

<!-- Main Content -->
<div class="pt-20 pb-16 min-h-screen">
    <div class="container mx-auto px-4">
        <!-- Hero Header -->
        <div class="text-center mb-12">
            <h1 class="text-4xl sm:text-5xl font-bold text-white mb-4 leading-tight">
                Subscribe to Your <span class="text-blue-400">Favorite Services</span>
            </h1>
            <p class="text-lg text-gray-300 max-w-2xl mx-auto">
                Get instant access to premium subscriptions. Secure payments and instant delivery.
            </p>
        </div>

        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500/20 border border-green-500/50 text-white px-4 py-3 rounded-lg mb-6 max-w-2xl mx-auto">
                <div class="flex items-center">
                    <i class="fas fa-check-circle text-green-400 mr-3"></i>
                    <p class="text-sm"><?= htmlspecialchars($success_message) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500/20 border border-red-500/50 text-white px-4 py-3 rounded-lg mb-6 max-w-2xl mx-auto">
                <div class="flex items-center">
                    <i class="fas fa-exclamation-circle text-red-400 mr-3"></i>
                    <p class="text-sm"><?= htmlspecialchars($error_message) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <!-- Services Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4 sm:gap-5 max-w-7xl mx-auto">
            <?php while ($service = mysqli_fetch_assoc($services_result)): ?>
                <div class="service-card group relative bg-gradient-to-br from-slate-800/90 to-slate-900/90 backdrop-blur-sm border border-slate-700/50 rounded-xl overflow-hidden hover:border-slate-600/70 hover:shadow-2xl transition-all duration-300 flex flex-col">
                    <!-- Popular Badge -->
                    <?php if($service['package_count'] > 3): ?>
                    <div class="absolute top-3 right-3 z-10">
                        <span class="bg-gradient-to-r from-orange-500 to-red-500 text-white text-xs font-semibold px-2.5 py-1 rounded-md shadow-md">
                            Popular
                        </span>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Service Icon & Header -->
                    <div class="relative p-5 sm:p-6 pb-4">
                        <div class="flex items-center justify-between mb-4">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-xl flex items-center justify-center flex-shrink-0 shadow-lg" style="background: linear-gradient(135deg, <?= $service['service_color'] ?? '#3b82f6' ?>, <?= $service['service_color'] ?? '#3b82f6' ?>dd);">
                                <i class="<?= $service['service_icon'] ?? 'fas fa-star' ?> text-white text-xl sm:text-2xl"></i>
                            </div>
                            
                            <!-- Price Range -->
                            <?php if($service['min_price']): ?>
                            <div class="text-right">
                                <div class="text-green-400 font-bold text-lg sm:text-xl">GHS <?= number_format($service['min_price'], 2) ?></div>
                                <span class="text-gray-400 text-xs">from</span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Service Name -->
                        <h3 class="text-lg sm:text-xl font-bold text-white mb-2 leading-tight"><?= htmlspecialchars($service['service_name'] ?? '') ?></h3>
                        
                        <!-- Package Count -->
                        <div class="flex items-center text-xs sm:text-sm text-gray-400">
                            <i class="fas fa-layer-group mr-1.5 text-blue-400"></i>
                            <span><?= $service['package_count'] ?? 0 ?> <?= ($service['package_count'] ?? 0) == 1 ? 'plan' : 'plans' ?> available</span>
                        </div>
                    </div>
                    
                    <!-- Service Description -->
                    <?php if(!empty($service['service_description'])): ?>
                    <div class="px-5 sm:px-6 pb-4 flex-1">
                        <p class="text-gray-400 text-xs sm:text-sm leading-relaxed line-clamp-2">
                            <?= htmlspecialchars($service['service_description']) ?>
                        </p>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Features List -->
                    <div class="px-5 sm:px-6 pb-4 space-y-1.5">
                        <div class="flex items-center text-xs text-gray-400">
                            <i class="fas fa-check-circle text-green-400 mr-2 w-3"></i>
                            <span>Instant activation</span>
                        </div>
                        <div class="flex items-center text-xs text-gray-400">
                            <i class="fas fa-shield-alt text-blue-400 mr-2 w-3"></i>
                            <span>Secure payment</span>
                        </div>
                    </div>
                    
                    <!-- CTA Button -->
                    <div class="px-5 sm:px-6 pb-5 sm:pb-6 pt-2">
                        <button onclick="openServiceModal(<?= $service['id'] ?>, '<?= addslashes(htmlspecialchars($service['service_name'] ?? '')) ?>', '<?= $service['service_color'] ?? '#3b82f6' ?>')" class="block w-full py-2.5 sm:py-3 px-4 rounded-lg font-semibold text-sm sm:text-base text-center transition-all duration-200 text-white shadow-md hover:shadow-lg active:scale-[0.98] touch-manipulation" style="background: linear-gradient(135deg, <?= $service['service_color'] ?? '#3b82f6' ?>, <?= $service['service_color'] ?? '#3b82f6' ?>dd);">
                            <i class="fas fa-arrow-right mr-2"></i>View Plans
                        </button>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>

        <!-- Trust Badges Section -->
        <div class="mt-20">
            <div class="bg-gradient-to-r from-blue-500/10 via-purple-500/10 to-pink-500/10 backdrop-blur-lg border border-white/20 rounded-3xl p-10 max-w-6xl mx-auto">
                <h3 class="text-3xl font-bold text-white mb-8 text-center">Why Choose Us?</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                    <div class="text-center group">
                        <div class="w-16 h-16 bg-gradient-to-br from-blue-500 to-blue-600 rounded-2xl flex items-center justify-center mx-auto mb-4 transform group-hover:scale-110 transition-transform duration-300 shadow-lg">
                            <i class="fas fa-lock text-white text-2xl"></i>
                        </div>
                        <h4 class="text-white font-bold text-lg mb-2">100% Secure</h4>
                        <p class="text-gray-300 text-sm">Bank-level encryption for all transactions</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-16 h-16 bg-gradient-to-br from-green-500 to-emerald-600 rounded-2xl flex items-center justify-center mx-auto mb-4 transform group-hover:scale-110 transition-transform duration-300 shadow-lg">
                            <i class="fas fa-zap text-white text-2xl"></i>
                        </div>
                        <h4 class="text-white font-bold text-lg mb-2">Instant Delivery</h4>
                        <p class="text-gray-300 text-sm">Get access immediately after payment</p>
                    </div>
                    <div class="text-center group">
                        <div class="w-16 h-16 bg-gradient-to-br from-purple-500 to-pink-600 rounded-2xl flex items-center justify-center mx-auto mb-4 transform group-hover:scale-110 transition-transform duration-300 shadow-lg">
                            <i class="fas fa-headset text-white text-2xl"></i>
                        </div>
                        <h4 class="text-white font-bold text-lg mb-2">24/7 Support</h4>
                        <p class="text-gray-300 text-sm">Always here to help you</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Service Modal -->
<div id="serviceModal" class="fixed inset-0 bg-black/70 modal-backdrop z-50 hidden">
    <div class="flex items-center justify-center min-h-screen p-2 sm:p-4">
        <div class="bg-gradient-to-br from-gray-900/95 to-gray-800/95 backdrop-blur-2xl border border-white/20 rounded-xl sm:rounded-2xl p-4 sm:p-6 max-w-2xl w-full max-h-[95vh] overflow-y-auto shadow-2xl">
            <div class="flex justify-between items-center mb-4 sm:mb-6">
                <div>
                    <h3 id="modalServiceName" class="text-xl sm:text-2xl font-bold text-white"></h3>
                </div>
                <button onclick="closeServiceModal()" class="text-gray-400 hover:text-white text-2xl sm:text-3xl transition-colors p-1 sm:p-2 flex-shrink-0">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <div id="modalContent" class="space-y-3">
                <!-- Loading spinner -->
                <div class="text-center py-8 sm:py-12">
                    <div class="inline-block animate-spin rounded-full h-8 w-8 sm:h-12 sm:w-12 border-4 border-blue-500 border-t-transparent"></div>
                    <p class="text-gray-400 mt-3 text-sm sm:text-base">Loading packages...</p>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<script>
let currentServiceColor = '#3b82f6';

function openServiceModal(serviceId, serviceName, serviceColor) {
    currentServiceColor = serviceColor;
    
    // Check if modal elements exist before accessing them
    const modalServiceName = document.getElementById('modalServiceName');
    const serviceModal = document.getElementById('serviceModal');
    
    if (!modalServiceName || !serviceModal) {
        console.error('Modal elements not found. Make sure the DOM is fully loaded.');
        return;
    }
    
    modalServiceName.textContent = serviceName;
    serviceModal.classList.remove('hidden');
    document.body.style.overflow = 'hidden';
    
    // Show loading state
    const modalContent = document.getElementById('modalContent');
    if (!modalContent) {
        console.error('Modal content element not found.');
        return;
    }
    
    modalContent.innerHTML = `
        <div class="text-center py-8 sm:py-12">
            <div class="inline-block animate-spin rounded-full h-8 w-8 sm:h-12 sm:w-12 border-4 border-blue-500 border-t-transparent"></div>
            <p class="text-gray-400 mt-3 text-sm sm:text-base">Loading packages...</p>
        </div>
    `;
    
    // Load packages for this service
    fetch('get_service_packages.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'service_id=' + serviceId
    })
    .then(response => response.json())
    .then(data => {
        const modalContent = document.getElementById('modalContent');
        if (!modalContent) {
            console.error('Modal content element not found.');
            return;
        }
        
        if (data.success && data.packages.length > 0) {
            let content = '<div class="space-y-2.5 sm:space-y-3">';
            data.packages.forEach((package, index) => {
                const isPopular = index === Math.floor(data.packages.length / 2);
                content += `
                    <div class="relative bg-gradient-to-br from-white/10 to-white/5 border ${isPopular ? 'border-yellow-500/50' : 'border-white/20'} rounded-lg sm:rounded-xl p-3 sm:p-4 transition-all duration-200 active:bg-white/15">
                        ${isPopular ? '<div class="absolute -top-2 left-1/2 transform -translate-x-1/2"><span class="bg-gradient-to-r from-yellow-500 to-orange-500 text-white text-xs font-bold px-2.5 py-0.5 rounded-full shadow-md"><i class="fas fa-crown text-xs mr-1"></i>Popular</span></div>' : ''}
                        
                        <div class="flex items-start justify-between mb-2.5 sm:mb-3">
                            <div class="flex-1 min-w-0 pr-2">
                                <h4 class="text-white font-bold text-base sm:text-lg mb-0.5 truncate">${package.package_name}</h4>
                                ${package.duration ? `<p class="text-gray-400 text-xs sm:text-sm">${package.duration}</p>` : ''}
                            </div>
                            <div class="flex-shrink-0 text-right">
                                <div class="flex items-baseline">
                                    <span class="text-green-400 font-bold text-xl sm:text-2xl">GHS ${parseFloat(package.price).toFixed(2)}</span>
                                </div>
                            </div>
                        </div>
                        
                        ${package.requirements ? `
                            <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-md p-2 mb-2.5 sm:mb-3">
                                <p class="text-yellow-400 text-xs leading-tight"><i class="fas fa-info-circle mr-1"></i><strong>Note:</strong> ${package.requirements}</p>
                            </div>
                        ` : ''}
                        
                        <button onclick='selectPackage(${serviceId}, ${package.id}, "${package.package_name.replace(/'/g, "\\\'")}", ${package.price}, "${(package.requirements || '').replace(/'/g, "\\\'")}")' class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 active:from-blue-700 active:to-blue-800 text-white py-2.5 sm:py-3 px-4 rounded-lg font-semibold text-sm sm:text-base transition-all duration-200 shadow-md active:shadow-lg touch-manipulation">
                            <i class="fas fa-shopping-cart mr-1.5"></i>Select
                        </button>
                    </div>
                `;
            });
            content += '</div>';
            modalContent.innerHTML = content;
        } else {
            const modalContent = document.getElementById('modalContent');
            if (modalContent) {
                modalContent.innerHTML = `
                    <div class="text-center py-8 sm:py-12">
                        <i class="fas fa-box-open text-gray-500 text-4xl sm:text-6xl mb-3 sm:mb-4"></i>
                        <p class="text-gray-400 text-sm sm:text-base">No packages available for this service yet.</p>
                    </div>
                `;
            }
        }
    })
    .catch(error => {
        console.error('Error loading packages:', error);
        const modalContent = document.getElementById('modalContent');
        if (modalContent) {
            modalContent.innerHTML = `
                <div class="text-center py-8 sm:py-12">
                    <i class="fas fa-exclamation-triangle text-red-500 text-4xl sm:text-6xl mb-3 sm:mb-4"></i>
                    <p class="text-red-400 text-sm sm:text-base">Error loading packages. Please try again.</p>
                </div>
            `;
        }
    });
}

function closeServiceModal() {
    const serviceModal = document.getElementById('serviceModal');
    if (serviceModal) {
        serviceModal.classList.add('hidden');
        document.body.style.overflow = '';
    }
}

function selectPackage(serviceId, packageId, packageName, price, requirements) {
    closeServiceModal();
    setTimeout(() => showOrderForm(serviceId, packageId, packageName, price, requirements), 300);
}

function showOrderForm(serviceId, packageId, packageName, price, requirements) {
    // Generate a more unique reference using timestamp and random
    const reference = 'SRV' + Date.now() + Math.floor(Math.random() * 10000);
    
    const formHtml = `
        <div class="fixed inset-0 bg-black/70 modal-backdrop z-50 flex items-center justify-center p-4">
            <div class="bg-gradient-to-br from-gray-900/95 to-gray-800/95 backdrop-blur-xl border border-white/20 rounded-2xl p-6 max-w-md w-full max-h-[90vh] overflow-y-auto">
                <div class="flex justify-between items-center mb-4">
                    <div>
                        <h3 class="text-xl font-bold text-white">${packageName}</h3>
                        <p class="text-gray-400 text-xs">Complete your order</p>
                    </div>
                    <button onclick="closeOrderForm()" class="text-gray-400 hover:text-white text-xl">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <form id="orderForm" method="POST" class="space-y-3" onsubmit="return validateOrderForm()">
                    <input type="hidden" name="service_id" value="${serviceId}">
                    <input type="hidden" name="package_id" value="${packageId}">
                    <input type="hidden" name="amount_paid" value="${price}">
                    <input type="hidden" name="reference" value="${reference}">
                    
                    <div>
                        <label class="block text-white font-medium mb-1.5 text-sm">
                            Full Name *
                        </label>
                        <input type="text" name="customer_name" placeholder="Enter your name" class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 text-white placeholder-gray-500 focus:outline-none" required>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-1.5 text-sm">
                            Phone Number *
                        </label>
                        <input type="tel" name="customer_phone" placeholder="0XXXXXXXXX" maxlength="10" class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 text-white placeholder-gray-500 focus:outline-none" required>
                        <p class="text-gray-500 text-xs mt-0.5">10 digits (e.g. 0241234567)</p>
                    </div>
                    
                    <div>
                        <label class="block text-white font-medium mb-1.5 text-sm">
                            Email (Optional)
                        </label>
                        <input type="email" name="customer_email" placeholder="your@email.com" class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 text-white placeholder-gray-500 focus:outline-none">
                    </div>
                    
                    ${requirements ? `
                        <div>
                            <label class="block text-white font-medium mb-1.5 text-sm">
                                Required Information
                            </label>
                            <div class="bg-yellow-500/10 border border-yellow-500/30 rounded-lg p-2 mb-1.5">
                                <p class="text-yellow-400 text-xs">${requirements}</p>
                            </div>
                            <textarea name="requirements_data[requirements]" class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 text-white placeholder-gray-500 focus:outline-none" rows="2" placeholder="Enter details here"></textarea>
                        </div>
                    ` : ''}
                    
                    <!-- Delivery Method -->
                    <div>
                        <label class="block text-white font-medium mb-2 text-sm">
                            Delivery Method
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center bg-white/5 border border-white/20 rounded-lg p-2.5 cursor-pointer hover:bg-white/10">
                                <input type="radio" name="delivery_method" value="email" class="mr-2">
                                <span class="text-white text-sm">Email</span>
                            </label>
                            <label class="flex items-center bg-white/5 border border-white/20 rounded-lg p-2.5 cursor-pointer hover:bg-white/10">
                                <input type="radio" name="delivery_method" value="sms" class="mr-2">
                                <span class="text-white text-sm">SMS</span>
                            </label>
                            <label class="flex items-center bg-white/5 border border-white/20 rounded-lg p-2.5 cursor-pointer hover:bg-white/10">
                                <input type="radio" name="delivery_method" value="both" checked class="mr-2">
                                <span class="text-white text-sm">Both (Email & SMS)</span>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Order Summary -->
                    <div class="bg-white/5 border border-white/20 rounded-lg p-3">
                        <div class="flex justify-between items-center mb-2">
                            <span class="text-gray-400 text-sm">Package:</span>
                            <span class="text-white text-sm font-medium">${packageName}</span>
                        </div>
                        <div class="flex justify-between items-center pt-2 border-t border-white/20">
                            <span class="text-white font-bold text-sm">Total:</span>
                            <span class="text-green-400 font-bold text-xl">GHS ${parseFloat(price).toFixed(2)}</span>
                        </div>
                    </div>
                    
                    <button type="submit" class="w-full bg-gradient-to-r from-blue-500 to-blue-600 hover:from-blue-600 hover:to-blue-700 text-white py-3 px-6 rounded-lg font-bold">
                        <i class="fas fa-lock mr-2"></i>Proceed to Payment
                    </button>
                </form>
            </div>
        </div>
    `;
    
    document.body.insertAdjacentHTML('beforeend', formHtml);
    document.body.style.overflow = 'hidden';
}

function closeOrderForm() {
    const orderForm = document.querySelector('.modal-backdrop');
    if (orderForm) {
        orderForm.remove();
        document.body.style.overflow = '';
    }
}

function validateOrderForm() {
    const phone = document.querySelector('input[name="customer_phone"]').value;
    const phoneDigits = phone.replace(/[^0-9]/g, '');
    
    if (phoneDigits.length !== 10) {
        alert('Please enter a valid 10-digit phone number');
        return false;
    }
    
    return true;
}

// Phone number formatting and validation
    document.addEventListener('input', function(e) {
        if (e.target.name === 'customer_phone') {
            e.target.value = e.target.value.replace(/[^0-9]/g, '');
            if (e.target.value.length > 10) {
                e.target.value = e.target.value.slice(0, 10);
            }
        }
    });

// Close modal on escape key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeServiceModal();
        closeOrderForm();
    }
});

// Close modal on backdrop click
document.addEventListener('click', function(e) {
    if (e.target.id === 'serviceModal') {
        closeServiceModal();
    }
});
</script>
