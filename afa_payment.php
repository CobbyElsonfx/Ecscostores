<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$sessionRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Role-based access control
if ($sessionRole && !in_array($sessionRole, ['agent', 'super_agent'])) {
    header('Location: index.php');
    exit();
}

// Get user info
$result = mysqli_query($conn, "SELECT username, email, balance, role FROM agents WHERE id = $user_id");
$user = mysqli_fetch_assoc($result);
$username = isset($user['username']) ? $user['username'] : 'Unknown';
$user_email = isset($user['email']) ? $user['email'] : '';
$role = isset($user['role']) ? $user['role'] : 'agent';
$balance = isset($user['balance']) ? $user['balance'] : 0;

// Get registration details
$payment_ref = isset($_GET['ref']) ? trim($_GET['ref']) : '';
$registration_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

if (empty($payment_ref) || $registration_id <= 0) {
    header('Location: afa_registration.php');
    exit();
}

// Get registration details
$stmt = $conn->prepare("SELECT * FROM afa_registrations WHERE id = ? AND user_id = ? AND payment_reference = ?");
$stmt->bind_param("iis", $registration_id, $user_id, $payment_ref);
$stmt->execute();
$result = $stmt->get_result();
$registration = $result->fetch_assoc();
$stmt->close();

if (!$registration) {
    header('Location: afa_registration.php');
    exit();
}

// Check if already paid
if ($registration['payment_status'] == 'paid') {
    header('Location: afa_registration.php?paid=1');
    exit();
}

$fee_amount = $registration['fee_amount'];
$amount_kobo = $fee_amount * 100; // Convert to kobo for Paystack

// Include header
include 'includes/user_header.php';
?>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <!-- Page Title -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-200 mb-2">AFA Registration Payment</h1>
            <p class="text-gray-400">Complete your AFA registration by making payment</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Registration Details -->
            <div class="bg-[#111827] rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-semibold text-gray-200 mb-6">
                    <i class="fas fa-user-check mr-2 text-green-400"></i>Registration Details
                </h2>
                
                <div class="space-y-3 text-sm">
                    <div class="flex justify-between">
                        <span class="text-gray-400">Full Name:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['fullname']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Phone:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['phone_number']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Residence:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['residence']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Region:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['region']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Occupation:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['occupation']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">ID:</span>
                        <span class="text-gray-200"><?php echo htmlspecialchars($registration['id_type'] . ' - ' . $registration['id_number']); ?></span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-gray-400">Reference:</span>
                        <span class="text-gray-200 font-mono text-xs"><?php echo htmlspecialchars($registration['payment_reference']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Payment Section -->
            <div class="bg-[#111827] rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-semibold text-gray-200 mb-6">
                    <i class="fas fa-credit-card mr-2 text-blue-400"></i>Payment Details
                </h2>
                
                <div class="space-y-6">
                    <!-- Fee Display -->
                    <div class="bg-yellow-900/20 border border-yellow-500/30 rounded-lg p-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-lg font-semibold text-yellow-300">Registration Fee</h3>
                                <p class="text-sm text-yellow-200">One-time payment</p>
                            </div>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-yellow-300">¢<?php echo number_format($fee_amount, 2); ?></p>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Button -->
                    <button onclick="startPayment()" 
                            class="w-full bg-gradient-to-r from-green-500 to-green-600 hover:from-green-600 hover:to-green-700 text-white font-semibold py-4 px-6 rounded-lg transition-all text-lg">
                        <i class="fas fa-credit-card mr-2"></i>Pay Now - ¢<?php echo number_format($fee_amount, 2); ?>
                    </button>

                    <!-- Payment Info -->
                    <div class="bg-blue-900/20 border border-blue-500/30 rounded-lg p-4">
                        <h4 class="text-sm font-semibold text-blue-300 mb-2">
                            <i class="fas fa-info-circle mr-2"></i>Payment Information
                        </h4>
                        <ul class="text-xs text-blue-200 space-y-1">
                            <li>• Secure payment via Paystack</li>
                            <li>• Accepts all major cards and mobile money</li>
                            <li>• Payment confirmation will be sent via email</li>
                            <li>• Registration will be processed after payment</li>
                        </ul>
                    </div>

                    <!-- Back Button -->
                    <a href="afa_registration.php" 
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
            const email = '<?php echo $user_email; ?>';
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
            
            // Redirect to payment gateway router
            const params = new URLSearchParams({
                ref: ref,
                amount: amount.toString(),
                email: email,
                phone: phone,
                type: 'afa_registration'
            });
            
            window.location.href = 'payment_redirect.php?' + params.toString();
        }
    </script>

<?php
// Include footer
include 'includes/user_footer.php';
?>
