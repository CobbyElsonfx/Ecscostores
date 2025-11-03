<?php
// Digital Subscription Order Success Page
session_start();

// Set page title for header
$title = 'Subscription Order Success';
require_once 'header.php';
require_once 'config.php';
?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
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
?>

<!-- Success Page Content -->
<section class="min-h-screen bg-slate-900 flex items-center justify-center py-12">
    <div class="container mx-auto px-4">
        <div class="max-w-2xl mx-auto text-center">
            <!-- Success Icon -->
            <div class="w-24 h-24 bg-green-500/20 rounded-full flex items-center justify-center mx-auto mb-8">
                <i class="fas fa-check-circle text-green-400 text-4xl"></i>
            </div>
            
            <!-- Success Message -->
            <h1 class="text-4xl font-bold text-white mb-6">
                Payment Successful!
            </h1>
            
            <p class="text-xl text-gray-300 mb-8">
                Your digital subscription order has been received and will be processed shortly.
            </p>
            
            <!-- Order Details Card -->
            <?php if ($order_details): ?>
            <div class="bg-slate-800/50 backdrop-blur-lg border border-slate-600 rounded-2xl p-8 mb-8">
                <h2 class="text-2xl font-semibold text-white mb-6">Order Details</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-left">
                    <div>
                        <label class="text-white text-sm font-medium">Order Reference</label>
                        <p class="text-gray-300 font-mono text-lg"><?= htmlspecialchars($order_details['order_reference'] ?? 'N/A') ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Service</label>
                        <p class="text-white text-lg">
                            <span class="px-3 py-1 rounded-full text-sm font-medium bg-purple-500/20 text-purple-400">
                                <?= htmlspecialchars($order_details['service_name'] ?? 'N/A') ?>
                            </span>
                        </p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Package</label>
                        <p class="text-gray-300 text-lg"><?= htmlspecialchars($order_details['package_name'] ?? 'N/A') ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Duration</label>
                        <p class="text-gray-300 text-lg"><?= htmlspecialchars($order_details['duration'] ?? '1 Month') ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Customer Name</label>
                        <p class="text-gray-300 text-lg"><?= htmlspecialchars($order_details['customer_name'] ?? 'N/A') ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Phone Number</label>
                        <p class="text-gray-300 text-lg"><?= htmlspecialchars($order_details['customer_phone'] ?? 'N/A') ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Amount Paid</label>
                        <p class="text-green-400 text-lg font-semibold">GHC <?= number_format($order_details['amount'] ?? 0, 2) ?></p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Order Status</label>
                        <p class="text-yellow-400 text-lg font-semibold">Processing</p>
                    </div>
                    
                    <div>
                        <label class="text-white text-sm font-medium">Order Date</label>
                        <p class="text-gray-300 text-lg"><?= date('M j, Y H:i', strtotime($order_details['created_at'] ?? 'now')) ?></p>
                    </div>
                </div>
            </div>
            <?php endif; ?>
            
            <!-- Next Steps -->
            <div class="bg-blue-500/10 border border-blue-500/30 rounded-xl p-6 mb-8">
                <h3 class="text-lg font-semibold text-blue-400 mb-4">
                    <i class="fas fa-info-circle mr-2"></i>What happens next?
                </h3>
                <ul class="text-gray-300 space-y-2 text-left">
                    <li class="flex items-center">
                        <i class="fas fa-check text-green-400 mr-3"></i>
                        Your payment has been confirmed
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-clock text-yellow-400 mr-3"></i>
                        Our team will process your subscription within 5-10 minutes
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-key text-purple-400 mr-3"></i>
                        Login credentials will be generated for your account
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-paper-plane text-blue-400 mr-3"></i>
                        Credentials will be delivered via <?= $order_details ? ucfirst($order_details['delivery_method']) : 'SMS' ?>
                    </li>
                    <li class="flex items-center">
                        <i class="fas fa-phone text-green-400 mr-3"></i>
                        Contact us if you don't receive credentials within 15 minutes
                    </li>
                </ul>
            </div>
            
            <!-- Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center">
                <a href="services.php" class="inline-flex items-center bg-purple-600 text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-purple-700 transition-colors duration-200">
                    <i class="fas fa-plus mr-3"></i>
                    Order Another Service
                </a>
                
                <a href="index.php" class="inline-flex items-center bg-slate-700 text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-slate-600 transition-colors duration-200">
                    <i class="fas fa-home mr-3"></i>
                    Back to Home
                </a>
                
                <a href="complaint.php" class="inline-flex items-center bg-orange-600 text-white px-8 py-4 rounded-lg font-semibold text-lg hover:bg-orange-700 transition-colors duration-200">
                    <i class="fas fa-headset mr-3"></i>
                    Contact Support
                </a>
            </div>
            
            <!-- Contact Information -->
            <div class="mt-12 text-center">
                <p class="text-gray-400 mb-4">Need help? Contact our support team</p>
                <div class="flex flex-col sm:flex-row gap-6 justify-center items-center text-sm">
                    <a href="tel:+233123456789" class="text-blue-400 hover:text-blue-300 flex items-center">
                        <i class="fas fa-phone mr-2"></i>
                        +233 123 456 789
                    </a>
                    <a href="mailto:support@escostores.com" class="text-blue-400 hover:text-blue-300 flex items-center">
                        <i class="fas fa-envelope mr-2"></i>
                        support@escostores.com
                    </a>
                    <a href="https://wa.me/233123456789" class="text-green-400 hover:text-green-300 flex items-center">
                        <i class="fab fa-whatsapp mr-2"></i>
                        WhatsApp
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>




