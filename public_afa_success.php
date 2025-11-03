<?php
session_start();
require_once 'config.php';

// Get registration details
$payment_ref = isset($_GET['ref']) ? trim($_GET['ref']) : '';

if (empty($payment_ref)) {
    header('Location: public_afa_registration.php');
    exit();
}

// Get registration details
$stmt = $conn->prepare("SELECT * FROM public_afa_registrations WHERE payment_reference = ?");
$stmt->bind_param("s", $payment_ref);
$stmt->execute();
$result = $stmt->get_result();
$registration = $result->fetch_assoc();
$stmt->close();

if (!$registration) {
    header('Location: public_afa_registration.php');
    exit();
}

// Set page title
$page_title = 'Registration Successful';
?>

<?php require_once 'header.php'; ?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
</style>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-16 max-w-4xl">
        <!-- Success Message -->
        <div class="text-center mb-12">
            <div class="w-24 h-24 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
                <i class="fas fa-check text-white text-3xl"></i>
            </div>
            <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                <span class="bg-gradient-to-r from-green-400 to-blue-400 bg-clip-text text-transparent">
                    Registration Successful!
                </span>
            </h1>
            <p class="text-xl text-gray-300 max-w-2xl mx-auto">
                Thank you for registering as an AFA. Your application is now under review.
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Registration Summary -->
            <div class="bg-[#111827] rounded-2xl shadow-2xl p-8 border border-gray-700">
                <h2 class="text-2xl font-bold text-white mb-6">
                    <i class="fas fa-user-check mr-3 text-green-400"></i>Registration Summary
                </h2>
                
                <div class="space-y-4 text-sm">
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Full Name:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['fullname']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Phone:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['phone_number']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Region:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['region']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Payment Status:</span>
                        <span class="px-3 py-1 bg-green-900/30 text-green-300 border border-green-500/30 rounded-full text-xs">
                            <?php echo ucfirst($registration['payment_status']); ?>
                        </span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Application Status:</span>
                        <span class="px-3 py-1 bg-yellow-900/30 text-yellow-300 border border-yellow-500/30 rounded-full text-xs">
                            <?php echo ucfirst($registration['status']); ?>
                        </span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="text-gray-400">Reference:</span>
                        <span class="text-white font-mono text-xs"><?php echo htmlspecialchars($registration['payment_reference']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Next Steps -->
            <div class="space-y-6">
                <!-- What Happens Next -->
                <div class="bg-[#111827] rounded-2xl shadow-2xl p-8 border border-gray-700">
                    <h3 class="text-xl font-bold text-white mb-6">
                        <i class="fas fa-clock mr-2 text-blue-400"></i>What Happens Next?
                    </h3>
                    <div class="space-y-4">
                        <div class="flex items-start space-x-4">
                            <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-sm font-bold">1</span>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-1">Application Review</h4>
                                <p class="text-gray-400 text-sm">Our admin team will review your application within 24-48 hours</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4">
                            <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-sm font-bold">2</span>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-1">Status Notification</h4>
                                <p class="text-gray-400 text-sm">You'll be notified of your application status</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4">
                            <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-sm font-bold">3</span>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-1">Agent Account</h4>
                                <p class="text-gray-400 text-sm">If approved, you'll receive login credentials to access your agent dashboard</p>
                            </div>
                        </div>
                        <div class="flex items-start space-x-4">
                            <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center flex-shrink-0">
                                <span class="text-white text-sm font-bold">4</span>
                            </div>
                            <div>
                                <h4 class="text-white font-medium mb-1">Start Earning</h4>
                                <p class="text-gray-400 text-sm">Begin selling data bundles and earning commissions</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Contact Support -->
                <div class="bg-[#111827] rounded-2xl shadow-2xl p-8 border border-gray-700">
                    <h3 class="text-xl font-bold text-white mb-4">
                        <i class="fas fa-headset mr-2 text-green-400"></i>Need Help?
                    </h3>
                    <p class="text-gray-400 text-sm mb-4">
                        Have questions about your application or the AFA program?
                    </p>
                    <div class="space-y-3">
                        <a href="contact.php" class="inline-flex items-center text-yellow-400 hover:text-yellow-300 font-medium">
                            <i class="fas fa-envelope mr-2"></i>Contact Support
                        </a>
                        <div class="text-gray-400 text-sm">
                            <p>Reference: <span class="font-mono text-yellow-400"><?php echo htmlspecialchars($registration['payment_reference']); ?></span></p>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="space-y-4">
                    <a href="index.php" 
                       class="w-full bg-gradient-to-r from-yellow-500 to-orange-500 hover:from-yellow-600 hover:to-orange-600 text-black font-bold py-3 px-6 rounded-lg transition-all text-center block">
                        <i class="fas fa-home mr-2"></i>Back to Home
                    </a>
                    <a href="bundle.php" 
                       class="w-full bg-gradient-to-r from-blue-500 to-purple-500 hover:from-blue-600 hover:to-purple-600 text-white font-bold py-3 px-6 rounded-lg transition-all text-center block">
                        <i class="fas fa-bolt mr-2"></i>Buy Data Bundle
                    </a>
                </div>
            </div>
        </div>
    </div>

<?php require_once 'footer.php'; ?>
