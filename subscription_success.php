<?php
// Digital Subscription Order Success Page
session_start();

// Set page title for header
$title = 'Subscription Order Success';
require_once 'header.php';
require_once 'config.php';

// Get contact configuration
require_once 'app/classes/ContactConfig.php';
$contactConfig = new ContactConfig($conn);
?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
    
    /* Success Animation */
    @keyframes checkmark {
        0% {
            transform: scale(0);
            opacity: 0;
        }
        50% {
            transform: scale(1.2);
        }
        100% {
            transform: scale(1);
            opacity: 1;
        }
    }
    
    @keyframes fadeInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse {
        0%, 100% {
            opacity: 1;
        }
        50% {
            opacity: 0.7;
        }
    }
    
    .success-icon {
        animation: checkmark 0.6s ease-out;
    }
    
    .fade-in-up {
        animation: fadeInUp 0.6s ease-out;
    }
    
    .pulse-animation {
        animation: pulse 2s ease-in-out infinite;
    }
    
    /* Mobile Optimizations */
    @media (max-width: 640px) {
        .success-card {
            padding: 1.5rem !important;
        }
        
        .detail-item {
            padding: 0.875rem !important;
        }
        
        .action-button {
            font-size: 0.9375rem !important;
            padding: 0.875rem 1.5rem !important;
        }
    }
    
    /* Touch-friendly buttons */
    .action-button {
        min-height: 48px;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    
    /* Gradient Background */
    .success-section {
        background: linear-gradient(135deg, #0f172a 0%, #1e293b 50%, #0f172a 100%);
        position: relative;
        overflow: hidden;
    }
    
    .success-section::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: radial-gradient(circle at 20% 50%, rgba(34, 197, 94, 0.1) 0%, transparent 50%),
                    radial-gradient(circle at 80% 80%, rgba(59, 130, 246, 0.1) 0%, transparent 50%);
        pointer-events: none;
    }
    
    /* Card Hover Effects */
    .info-card {
        transition: all 0.3s ease;
    }
    
    .info-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
    }
    
    /* Status Badge */
    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        padding: 0.5rem 1rem;
        border-radius: 9999px;
        font-size: 0.875rem;
        font-weight: 600;
    }
    
    /* Order Reference Highlight */
    .order-ref {
        font-family: 'Courier New', monospace;
        background: rgba(59, 130, 246, 0.1);
        padding: 0.5rem 1rem;
        border-radius: 0.5rem;
        border: 1px solid rgba(59, 130, 246, 0.3);
        display: inline-block;
        word-break: break-all;
    }
</style>

<?php

// Get order reference from URL
$order_reference = isset($_GET['ref']) ? htmlspecialchars($_GET['ref']) : '';
$order_details = null;

// If we have an order reference, fetch order details
// Try subscription_orders first, then service_orders
if (!empty($order_reference)) {
    // Check subscription_orders first
    $stmt = $conn->prepare("SELECT so.*, ds.service_name, dsp.package_name, dsp.duration, 'subscription' as order_type
                           FROM subscription_orders so 
                           LEFT JOIN services ds ON so.service_id = ds.id 
                           LEFT JOIN service_packages dsp ON so.package_id = dsp.id 
                           WHERE so.order_reference = ?");
    $stmt->bind_param("s", $order_reference);
    $stmt->execute();
    $result = $stmt->get_result();
    $order_details = $result->fetch_assoc();
    $stmt->close();
    
    // If not found in subscription_orders, check service_orders
    if (!$order_details) {
        $stmt = $conn->prepare("SELECT so.*, ds.service_name, dsp.package_name, dsp.duration, 'service' as order_type
                               FROM service_orders so 
                               LEFT JOIN services ds ON so.service_id = ds.id 
                               LEFT JOIN service_packages dsp ON so.package_id = dsp.id 
                               WHERE so.order_reference = ?");
        $stmt->bind_param("s", $order_reference);
        $stmt->execute();
        $result = $stmt->get_result();
        $order_details = $result->fetch_assoc();
        $stmt->close();
    }
}

// Get contact information
$contactPhone = $contactConfig->getContactPhone();
$contactEmail = $contactConfig->getContactEmail();
$whatsappLink = $contactConfig->getWhatsAppLink();
?>

<!-- Success Page Content -->
<section class="success-section min-h-screen flex items-center justify-center py-8 px-4">
    <div class="container mx-auto max-w-4xl relative z-10">
        <div class="max-w-3xl mx-auto fade-in-up">
            
            <!-- Success Icon with Animation -->
            <div class="text-center mb-8">
                <div class="success-icon w-28 h-28 sm:w-32 sm:h-32 bg-gradient-to-br from-green-500/20 to-emerald-500/20 rounded-full flex items-center justify-center mx-auto mb-6 shadow-lg shadow-green-500/20">
                    <div class="relative">
                        <i class="fas fa-check-circle text-green-400 text-5xl sm:text-6xl"></i>
                        <div class="absolute inset-0 bg-green-400 rounded-full blur-xl opacity-30 pulse-animation"></div>
                    </div>
                </div>
                
                <!-- Success Message -->
                <h1 class="text-3xl sm:text-4xl md:text-5xl font-bold text-white mb-4 leading-tight">
                    Payment Successful!
                </h1>
                
                <p class="text-lg sm:text-xl text-gray-300 max-w-2xl mx-auto leading-relaxed">
                    Your subscription order has been received and will be processed shortly.
                </p>
            </div>
            
            <!-- Order Details Card -->
            <?php if ($order_details): ?>
            <div class="success-card bg-slate-800/80 backdrop-blur-xl border border-slate-700/50 rounded-2xl p-6 sm:p-8 mb-6 shadow-2xl info-card">
                <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-700">
                    <h2 class="text-xl sm:text-2xl font-bold text-white flex items-center">
                        <i class="fas fa-receipt mr-3 text-purple-400"></i>
                        Order Details
                    </h2>
                    <span class="status-badge bg-yellow-500/20 text-yellow-400 border border-yellow-500/30">
                        <i class="fas fa-clock text-xs"></i>
                        Processing
                    </span>
                </div>
                
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                    <!-- Order Reference -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Order Reference</label>
                        <p class="order-ref text-blue-300 font-semibold text-base sm:text-lg break-all">
                            <?= htmlspecialchars($order_details['order_reference'] ?? 'N/A') ?>
                        </p>
                    </div>
                    
                    <!-- Service -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Service</label>
                        <p class="text-white text-base sm:text-lg font-semibold">
                            <span class="inline-flex items-center px-3 py-1.5 rounded-lg text-sm font-medium bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                <i class="fas fa-tv mr-2"></i>
                                <?= htmlspecialchars($order_details['service_name'] ?? 'N/A') ?>
                            </span>
                        </p>
                    </div>
                    
                    <!-- Package -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Package</label>
                        <p class="text-gray-200 text-base sm:text-lg font-medium">
                            <i class="fas fa-box mr-2 text-gray-400"></i>
                            <?= htmlspecialchars($order_details['package_name'] ?? 'N/A') ?>
                        </p>
                    </div>
                    
                    <!-- Duration -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Duration</label>
                        <p class="text-gray-200 text-base sm:text-lg font-medium">
                            <i class="fas fa-calendar-alt mr-2 text-gray-400"></i>
                            <?= htmlspecialchars($order_details['duration'] ?? '1 Month') ?>
                        </p>
                    </div>
                    
                    <!-- Customer Name -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Customer Name</label>
                        <p class="text-gray-200 text-base sm:text-lg font-medium">
                            <i class="fas fa-user mr-2 text-gray-400"></i>
                            <?= htmlspecialchars($order_details['customer_name'] ?? 'N/A') ?>
                        </p>
                    </div>
                    
                    <!-- Phone Number -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Phone Number</label>
                        <p class="text-gray-200 text-base sm:text-lg font-medium">
                            <i class="fas fa-phone mr-2 text-gray-400"></i>
                            <a href="tel:<?= htmlspecialchars($order_details['customer_phone'] ?? '') ?>" class="hover:text-blue-400 transition-colors">
                                <?= htmlspecialchars($order_details['customer_phone'] ?? 'N/A') ?>
                            </a>
                        </p>
                    </div>
                    
                    <!-- Amount Paid -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50 sm:col-span-2">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Amount Paid</label>
                        <p class="text-green-400 text-2xl sm:text-3xl font-bold flex items-center">
                            <i class="fas fa-money-bill-wave mr-3"></i>
                            GHC <?= number_format($order_details['amount'] ?? 0, 2) ?>
                        </p>
                    </div>
                    
                    <!-- Order Date -->
                    <div class="detail-item bg-slate-900/50 rounded-xl p-4 border border-slate-700/50 sm:col-span-2">
                        <label class="text-gray-400 text-xs font-medium uppercase tracking-wide mb-2 block">Order Date</label>
                        <p class="text-gray-200 text-base sm:text-lg font-medium">
                            <i class="fas fa-clock mr-2 text-gray-400"></i>
                            <?= date('F j, Y \a\t g:i A', strtotime($order_details['created_at'] ?? 'now')) ?>
                        </p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Next Steps Card -->
            <div class="bg-gradient-to-br from-blue-500/10 via-indigo-500/10 to-purple-500/10 border border-blue-500/30 rounded-2xl p-6 sm:p-8 mb-6 shadow-xl info-card">
                <h3 class="text-lg sm:text-xl font-bold text-blue-300 mb-6 flex items-center">
                    <div class="w-10 h-10 bg-blue-500/20 rounded-lg flex items-center justify-center mr-3">
                        <i class="fas fa-info-circle text-blue-400"></i>
                    </div>
                    What happens next?
                </h3>
                <div class="space-y-4">
                    <div class="flex items-start bg-slate-900/40 rounded-lg p-4 border border-slate-700/50">
                        <div class="flex-shrink-0 w-8 h-8 bg-green-500/20 rounded-full flex items-center justify-center mr-4 mt-0.5">
                            <i class="fas fa-check text-green-400 text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-white font-medium mb-1">Payment Confirmed</p>
                            <p class="text-gray-400 text-sm">Your payment has been successfully processed</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start bg-slate-900/40 rounded-lg p-4 border border-slate-700/50">
                        <div class="flex-shrink-0 w-8 h-8 bg-yellow-500/20 rounded-full flex items-center justify-center mr-4 mt-0.5">
                            <i class="fas fa-clock text-yellow-400 text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-white font-medium mb-1">Processing</p>
                            <p class="text-gray-400 text-sm">Your subscription will be activated within 5-10 minutes</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start bg-slate-900/40 rounded-lg p-4 border border-slate-700/50">
                        <div class="flex-shrink-0 w-8 h-8 bg-purple-500/20 rounded-full flex items-center justify-center mr-4 mt-0.5">
                            <i class="fas fa-key text-purple-400 text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-white font-medium mb-1">Credentials Generated</p>
                            <p class="text-gray-400 text-sm">Login credentials will be created for your account</p>
                        </div>
                    </div>
                    
                    <div class="flex items-start bg-slate-900/40 rounded-lg p-4 border border-slate-700/50">
                        <div class="flex-shrink-0 w-8 h-8 bg-blue-500/20 rounded-full flex items-center justify-center mr-4 mt-0.5">
                            <i class="fas fa-paper-plane text-blue-400 text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-white font-medium mb-1">Delivery</p>
                            <p class="text-gray-400 text-sm">
                                Credentials will be sent via <?= $order_details ? ucfirst($order_details['delivery_method'] ?? 'SMS') : 'SMS' ?>
                            </p>
                        </div>
                    </div>
                    
                    <div class="flex items-start bg-slate-900/40 rounded-lg p-4 border border-slate-700/50">
                        <div class="flex-shrink-0 w-8 h-8 bg-orange-500/20 rounded-full flex items-center justify-center mr-4 mt-0.5">
                            <i class="fas fa-headset text-orange-400 text-sm"></i>
                        </div>
                        <div class="flex-1">
                            <p class="text-white font-medium mb-1">Need Help?</p>
                            <p class="text-gray-400 text-sm">Contact us if you don't receive credentials within 15 minutes</p>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 sm:gap-4 justify-center mb-8">
                <a href="services.php" class="action-button inline-flex items-center justify-center bg-gradient-to-r from-purple-600 to-indigo-600 text-white px-6 sm:px-8 py-4 rounded-xl font-semibold text-base sm:text-lg hover:from-purple-700 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                    <i class="fas fa-plus mr-2 sm:mr-3"></i>
                    <span>Order Another</span>
                </a>
                
                <a href="index.php" class="action-button inline-flex items-center justify-center bg-slate-700 text-white px-6 sm:px-8 py-4 rounded-xl font-semibold text-base sm:text-lg hover:bg-slate-600 transition-all duration-200 border border-slate-600 hover:border-slate-500">
                    <i class="fas fa-home mr-2 sm:mr-3"></i>
                    <span>Back to Home</span>
                </a>
                
                <a href="complaint.php" class="action-button inline-flex items-center justify-center bg-gradient-to-r from-orange-600 to-red-600 text-white px-6 sm:px-8 py-4 rounded-xl font-semibold text-base sm:text-lg hover:from-orange-700 hover:to-red-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                    <i class="fas fa-headset mr-2 sm:mr-3"></i>
                    <span>Support</span>
                </a>
            </div>
            
            <!-- Contact Information -->
            <div class="bg-slate-800/50 backdrop-blur-lg border border-slate-700/50 rounded-2xl p-6 sm:p-8 text-center">
                <h3 class="text-lg sm:text-xl font-semibold text-white mb-4">Need Assistance?</h3>
                <p class="text-gray-400 text-sm sm:text-base mb-6">Our support team is available 24/7 to help you</p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                    <?php if ($contactPhone): ?>
                    <a href="tel:<?= htmlspecialchars($contactPhone) ?>" class="inline-flex items-center bg-blue-600/20 hover:bg-blue-600/30 text-blue-300 px-4 sm:px-6 py-3 rounded-lg font-medium transition-all duration-200 border border-blue-500/30 hover:border-blue-500/50">
                        <i class="fas fa-phone mr-2"></i>
                        <span class="text-sm sm:text-base"><?= htmlspecialchars($contactPhone) ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($contactEmail): ?>
                    <a href="mailto:<?= htmlspecialchars($contactEmail) ?>" class="inline-flex items-center bg-blue-600/20 hover:bg-blue-600/30 text-blue-300 px-4 sm:px-6 py-3 rounded-lg font-medium transition-all duration-200 border border-blue-500/30 hover:border-blue-500/50">
                        <i class="fas fa-envelope mr-2"></i>
                        <span class="text-sm sm:text-base"><?= htmlspecialchars($contactEmail) ?></span>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($whatsappLink): ?>
                    <a href="<?= htmlspecialchars($whatsappLink) ?>" target="_blank" class="inline-flex items-center bg-green-600/20 hover:bg-green-600/30 text-green-300 px-4 sm:px-6 py-3 rounded-lg font-medium transition-all duration-200 border border-green-500/30 hover:border-green-500/50">
                        <i class="fab fa-whatsapp mr-2 text-lg"></i>
                        <span class="text-sm sm:text-base">WhatsApp</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>
