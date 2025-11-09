<?php
session_start();
require_once 'config.php';

$title = 'Registration Successful';
require_once 'header.php';

$reference = $_GET['ref'] ?? '';
$success_message = '';
$error_message = '';

if (!empty($reference)) {
    // Get registration order details
    $stmt = $conn->prepare("SELECT * FROM registration_orders WHERE order_reference = ?");
    $stmt->bind_param("s", $reference);
    $stmt->execute();
    $result = $stmt->get_result();
    $order = $result->fetch_assoc();
    $stmt->close();
    
    if ($order) {
        if ($order['status'] === 'completed') {
            $success_message = "Your account has been created successfully!";
            $username = $order['username'];
            $email = $order['email'];
        } else {
            $error_message = "Payment received but account creation is still pending. Please contact support.";
        }
    } else {
        $error_message = "Registration order not found.";
    }
} else {
    $error_message = "Invalid registration reference.";
}
?>

<div class="pt-16 min-h-screen flex items-center justify-center py-8">
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto">
            <?php if (!empty($success_message)): ?>
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-8 shadow-lg text-center">
                    <div class="w-20 h-20 bg-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-check text-white text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-4">Registration Successful!</h2>
                    <p class="text-gray-300 mb-6"><?= htmlspecialchars($success_message) ?></p>
                    
                    <?php if (isset($username)): ?>
                        <div class="bg-white/5 rounded-lg p-4 mb-6">
                            <p class="text-sm text-gray-400 mb-2">Your Account Details:</p>
                            <p class="text-white font-semibold">Username: <span class="text-purple-400"><?= htmlspecialchars($username) ?></span></p>
                            <p class="text-white font-semibold mt-2">Email: <span class="text-purple-400"><?= htmlspecialchars($email) ?></span></p>
                        </div>
                    <?php endif; ?>
                    
                    <div class="space-y-3">
                        <a href="login.php" class="block w-full bg-purple-600 text-white py-3 rounded-lg font-semibold hover:bg-purple-700 transition-colors">
                            <i class="fas fa-sign-in-alt mr-2"></i>Login Now
                        </a>
                        <a href="register.php" class="block w-full bg-white/10 text-white py-3 rounded-lg font-semibold hover:bg-white/20 transition-colors">
                            <i class="fas fa-user-plus mr-2"></i>Register Another Account
                        </a>
                    </div>
                </div>
            <?php elseif (!empty($error_message)): ?>
                <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-8 shadow-lg text-center">
                    <div class="w-20 h-20 bg-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
                        <i class="fas fa-exclamation-triangle text-white text-3xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-4">Registration Issue</h2>
                    <p class="text-gray-300 mb-6"><?= htmlspecialchars($error_message) ?></p>
                    <a href="register.php" class="block w-full bg-purple-600 text-white py-3 rounded-lg font-semibold hover:bg-purple-700 transition-colors">
                        <i class="fas fa-arrow-left mr-2"></i>Back to Registration
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>









