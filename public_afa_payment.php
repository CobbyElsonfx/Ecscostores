<?php
session_start();
require_once 'config.php';

// Get registration details
$payment_ref = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$registration_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (empty($payment_ref) || $registration_id <= 0) {
    header('Location: public_afa_registration.php');
    exit();
}

// Get registration details
$stmt = $conn->prepare("SELECT * FROM public_afa_registrations WHERE id = ? AND payment_reference = ?");
$stmt->bind_param("is", $registration_id, $payment_ref);
$stmt->execute();
$result = $stmt->get_result();
$registration = $result->fetch_assoc();
$stmt->close();

if (!$registration) {
    header('Location: public_afa_registration.php');
    exit();
}

// Check if already paid
if ($registration['payment_status'] == 'paid') {
    header('Location: public_afa_success.php?ref=' . urlencode($payment_ref));
    exit();
}

$fee_amount = $registration['fee_amount'];
$amount_kobo = $fee_amount * 100; // Convert to kobo for Paystack

// Set page title
$page_title = 'AFA Payment';
?>

<?php require_once 'header.php'; ?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
</style>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-16 max-w-5xl">
        <!-- Page Title -->
        <div class="text-center mb-12">
            <h1 class="text-4xl md:text-5xl font-bold text-white mb-4">
                <span class="bg-gradient-to-r from-green-400 to-blue-400 bg-clip-text text-transparent">
                    Complete Payment
                </span>
            </h1>
            <p class="text-xl text-gray-300">
                Secure payment to finalize your AFA registration
            </p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Registration Details -->
            <div class="bg-[#111827] rounded-2xl shadow-2xl p-8 border border-gray-700">
                <h2 class="text-2xl font-bold text-white mb-6">
                    <i class="fas fa-user-check mr-3 text-green-400"></i>Registration Details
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
                    <?php if (!empty($registration['email'])): ?>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Email:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['email']); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Residence:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['residence']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Region:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['region']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">Occupation:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['occupation']); ?></span>
                    </div>
                    <div class="flex justify-between py-2 border-b border-gray-700">
                        <span class="text-gray-400">ID:</span>
                        <span class="text-white font-medium"><?php echo htmlspecialchars($registration['id_type'] . ' - ' . $registration['id_number']); ?></span>
                    </div>
                    <div class="flex justify-between py-2">
                        <span class="text-gray-400">Reference:</span>
                        <span class="text-white font-mono text-xs"><?php echo htmlspecialchars($registration['payment_reference']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="bg-[#111827] rounded-2xl shadow-2xl p-8 border border-gray-700">
                <h2 class="text-2xl font-bold text-white mb-6">
                    <i class="fas fa-credit-card mr-3 text-blue-400"></i>Payment Details
                </h2>
                
                <div class="space-y-6">
                    <!-- Fee Display -->
                    <div class="bg-yellow-900/20 border border-yellow-500/30 rounded-lg p-6">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xl font-bold text-yellow-300">Registration Fee</h3>
                                <p class="text-sm text-yellow-200">One-time payment</p>
                            </div>
                            <div class="text-right">
                                <p class="text-3xl font-bold text-yellow-300">¢<?php echo number_format($fee_amount, 2); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Button -->
                    <button onclick="startPayment()" 
                            class="w-full bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-bold py-4 px-6 rounded-lg transition-all text-lg transform hover:scale-105">
                        <i class="fas fa-credit-card mr-2"></i>Pay Now - ¢<?php echo number_format($fee_amount, 2); ?>
                    </button>

                    <!-- Payment Methods -->
                    <div class="bg-blue-900/20 border border-blue-500/30 rounded-lg p-6">
                        <h4 class="text-lg font-semibold text-blue-300 mb-4">
                            <i class="fas fa-shield-alt mr-2"></i>Secure Payment
                        </h4>
                        <div class="grid grid-cols-2 gap-4 mb-4">
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-credit-card text-blue-400"></i>
                                <span class="text-blue-200 text-sm">Credit/Debit Cards</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-mobile-alt text-blue-400"></i>
                                <span class="text-blue-200 text-sm">Mobile Money</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-university text-blue-400"></i>
                                <span class="text-blue-200 text-sm">Bank Transfer</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <i class="fas fa-wallet text-blue-400"></i>
                                <span class="text-blue-200 text-sm">Digital Wallets</span>
                            </div>
                        </div>
                        <p class="text-xs text-blue-200">
                            Powered by Paystack - Your payment information is secure and encrypted
                        </p>
                    </div>

                    <!-- What Happens Next -->
                    <div class="bg-green-900/20 border border-green-500/30 rounded-lg p-6">
                        <h4 class="text-lg font-semibold text-green-300 mb-3">
                            <i class="fas fa-clock mr-2"></i>What Happens Next?
                        </h4>
                        <div class="space-y-2 text-sm text-green-200">
                            <div class="flex items-center space-x-2">
                                <span class="w-5 h-5 bg-green-500 rounded-full flex items-center justify-center text-xs">1</span>
                                <span>Complete secure payment</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-5 h-5 bg-green-500 rounded-full flex items-center justify-center text-xs">2</span>
                                <span>Receive payment confirmation</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-5 h-5 bg-green-500 rounded-full flex items-center justify-center text-xs">3</span>
                                <span>Admin reviews your application</span>
                            </div>
                            <div class="flex items-center space-x-2">
                                <span class="w-5 h-5 bg-green-500 rounded-full flex items-center justify-center text-xs">4</span>
                                <span>Get notified of approval status</span>
                            </div>
                        </div>
                    </div>

                    <!-- Back Button -->
                    <a href="public_afa_registration.php" 
                       class="w-full bg-gray-600 hover:bg-gray-700 text-white font-medium py-3 px-6 rounded-lg transition-colors text-center block">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Registration
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        function startPayment() {
            const amount = <?php echo $amount_kobo; ?>;
            const phone = '<?php echo htmlspecialchars($registration['phone_number']); ?>';
            const ref = '<?php echo $payment_ref; ?>';
            
            if (!phone) {
                alert('Phone number is required for payment.');
                return;
            }
            
            // Show loading state
            const button = event.target;
            const originalText = button.innerHTML;
            button.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
            button.disabled = true;
            
            // Redirect to unified payment router (will route to Paystack or Moolre based on config)
            const params = new URLSearchParams({
                ref: ref,
                amount: amount.toString(),
                phone: phone,
                type: 'public_afa_registration'
            });
            
            window.location.href = 'payment_redirect.php?' + params.toString();
        }
    </script>

<?php require_once 'footer.php'; ?>
