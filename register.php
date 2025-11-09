<?php
// Ensure no output before session_start
if (ob_get_level()) { ob_end_clean(); }
ob_start();
session_start();
require_once 'config.php';

$error_message = '';
$success_message = '';

// Check if user is already logged in
if (isset($_SESSION['login-success']) && $_SESSION['login-success'] === true) {
    header('Location: user_index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $role = $_POST['role'] ?? 'agent';
    
    // Validation
    if (empty($username) || empty($email) || empty($password) || empty($confirm_password)) {
        $error_message = 'All fields are required.';
    } elseif (strlen($username) < 3) {
        $error_message = 'Username must be at least 3 characters long.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } elseif (strlen($password) < 6) {
        $error_message = 'Password must be at least 6 characters long.';
    } elseif ($password !== $confirm_password) {
        $error_message = 'Passwords do not match.';
    } else {
        // For public registration, only allow 'agent' and 'customer' roles
        // 'super_agent' role should be assigned by administrators only
        if (!in_array($role, ['agent', 'customer'])) {
            $error_message = 'Invalid role selected. Public registration only allows "agent" or "customer" accounts. Other account types must be assigned by administrators.';
        }
    }
    
    if (empty($error_message)) {
        try {
            // Check if username already exists
            $check_username_stmt = $conn->prepare("SELECT id FROM agents WHERE username = ?");
            $check_username_stmt->bind_param("s", $username);
            $check_username_stmt->execute();
            $username_result = $check_username_stmt->get_result();
            
            if ($username_result->num_rows > 0) {
                $check_username_stmt->close();
                $error_message = 'Username already exists. Please choose a different username.';
            } else {
                $check_username_stmt->close();
                
                // Check if email already exists in agents table
                $check_email_stmt = $conn->prepare("SELECT id FROM agents WHERE email = ?");
                $check_email_stmt->bind_param("s", $email);
                $check_email_stmt->execute();
                $email_result = $check_email_stmt->get_result();
                
                if ($email_result->num_rows > 0) {
                    $check_email_stmt->close();
                    $error_message = 'Email already exists. Please use a different email address.';
                } else {
                    $check_email_stmt->close();
                    
                    // Check if email exists in pending registration orders
                    $check_pending_stmt = $conn->prepare("SELECT id FROM registration_orders WHERE email = ? AND status = 'pending'");
                    $check_pending_stmt->bind_param("s", $email);
                    $check_pending_stmt->execute();
                    $pending_result = $check_pending_stmt->get_result();
                    
                    if ($pending_result->num_rows > 0) {
                        $check_pending_stmt->close();
                        $error_message = 'A registration with this email is already pending. Please check your email or contact support.';
                    } else {
                        $check_pending_stmt->close();
                        
                        // Get registration fee for the selected role
                        $fee_stmt = $conn->prepare("SELECT fee_amount, is_active FROM registration_fees WHERE role = ?");
                        $fee_stmt->bind_param("s", $role);
                        $fee_stmt->execute();
                        $fee_result = $fee_stmt->get_result();
                        $fee_data = $fee_result->fetch_assoc();
                        $fee_stmt->close();
                        
                        $registration_fee = 0;
                        $fees_enabled = false;
                        
                        if ($fee_data) {
                            $registration_fee = floatval($fee_data['fee_amount']);
                            $fees_enabled = (intval($fee_data['is_active']) == 1 && $registration_fee > 0);
                        }
                    
                    // Hash the password
                    $password_hash = password_hash($password, PASSWORD_BCRYPT);
                    
                        // If registration fee is required, create pending registration order
                        if ($fees_enabled && $registration_fee > 0) {
                            // Generate order reference
                            $order_reference = 'REG' . date('Ymd') . strtoupper(substr(uniqid(), -6));
                            
                            // Insert into registration_orders table
                            $reg_stmt = $conn->prepare("INSERT INTO registration_orders (order_reference, username, email, password_hash, role, fee_amount, status) VALUES (?, ?, ?, ?, ?, ?, 'pending')");
                            $reg_stmt->bind_param("sssssd", $order_reference, $username, $email, $password_hash, $role, $registration_fee);
                            
                            if ($reg_stmt->execute()) {
                                $reg_stmt->close();
                                
                                // Calculate amount in kobo (pesewas) - ensure it's at least 1
                                $amount_in_kobo = intval(round($registration_fee * 100));
                                
                                // Validate amount before redirect
                                if ($amount_in_kobo <= 0) {
                                    $error_message = 'Invalid registration fee amount. Please contact support.';
                                    error_log("Registration error: Invalid fee amount - Fee: $registration_fee, Kobo: $amount_in_kobo");
                                } elseif (empty($order_reference)) {
                                    $error_message = 'Failed to generate order reference. Please try again.';
                                    error_log("Registration error: Empty order reference");
                                } else {
                                    // Double-check values before redirect
                                    if (empty($order_reference) || $amount_in_kobo <= 0 || empty($email)) {
                                        $error_message = 'Payment initialization failed. Please try again.';
                                        error_log("Registration redirect validation failed - OrderRef: '$order_reference', Amount: $amount_in_kobo, Email: '$email'");
                                    } else {
                                        // Redirect to unified payment router (will route to Paystack or Moolre based on config)
                                        // Using JavaScript redirect for consistency with other services (DSTV, WAEC, etc.)
                                        error_log("Registration payment redirect: OrderRef=$order_reference, Amount=$amount_in_kobo, Email=$email");
                                        echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($order_reference) . "&amount=" . intval($amount_in_kobo) . "&email=" . rawurlencode($email) . "&type=registration';</script>";
                                        exit;
                                    }
                                }
                            } else {
                                $error_message = 'Failed to create registration order. Please try again.';
                                error_log("Registration order creation error: " . $reg_stmt->error);
                                $reg_stmt->close();
                            }
                        } else {
                            // Free registration - create account directly
                    $initial_balance = 0.00;
                    
                    // Insert new agent
                    $stmt = $conn->prepare("INSERT INTO agents (username, email, password_hash, balance, role, created_at) VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->bind_param("sssds", $username, $email, $password_hash, $initial_balance, $role);
                    
                    if ($stmt->execute()) {
                        $success_message = 'Account created successfully! You can now login with your credentials.';
                        // Clear form data
                        $username = $email = $password = $confirm_password = '';
                        $role = 'agent';
                    } else {
                        // Get detailed error information
                        $error_code = $stmt->errno;
                        $error_text = $stmt->error;
                        error_log("Registration database error - Code: $error_code, Message: $error_text, Role attempted: $role");
                        
                        // Check if it's an enum validation error
                        if ($error_code == 1265 || $error_code == 1366) {
                            // Query database to get valid enum values
                            $enum_query = "SHOW COLUMNS FROM agents WHERE Field = 'role'";
                            $enum_result = mysqli_query($conn, $enum_query);
                            $valid_roles = ['agent', 'customer', 'super_agent'];
                            
                            if ($enum_result && $enum_row = mysqli_fetch_assoc($enum_result)) {
                                $type = $enum_row['Type'];
                                if (preg_match("/enum\('(.+)'\)/", $type, $matches)) {
                                    $valid_roles = explode("','", $matches[1]);
                                }
                            }
                            
                            $error_message = "Invalid role selected. The role '$role' is not allowed. Valid roles are: " . implode(', ', $valid_roles);
                        } else {
                            $error_message = 'Database error occurred. Please try again. Error: ' . htmlspecialchars($error_text);
                        }
                    }
                    
                    $stmt->close();
                        }
                    }
                }
            }
        } catch (Exception $e) {
            $error_message = 'An error occurred. Please try again.';
            error_log("Registration exception: " . $e->getMessage());
            error_log("Registration exception trace: " . $e->getTraceAsString());
        }
    }
}

$title = 'Register';
require_once 'header.php';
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
<div class="pt-16 min-h-screen flex items-center justify-center py-8">
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto">
            <!-- Success/Error Messages -->
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-2.5 rounded-lg mb-4">
                    <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success_message) ?>
                    <div class="mt-2">
                        <a href="login.php" class="inline-flex items-center bg-green-600 text-white px-3 py-1.5 rounded-lg text-xs font-medium hover:bg-green-700">
                            <i class="fas fa-sign-in-alt mr-1.5"></i>Login Now
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
                <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-2.5 rounded-lg mb-4">
                    <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error_message) ?>
                </div>
            <?php endif; ?>

            <!-- Form Section -->
            <div class="bg-white/5 backdrop-blur-lg border border-white/10 rounded-xl p-6 shadow-lg">
                <div class="text-center mb-5">
                    <div class="w-16 h-16 bg-purple-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-user-plus text-white text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-1">Create Account</h2>
                    <p class="text-sm text-gray-400">Join our platform today</p>
                </div>

            <!-- Registration Form -->
            <form method="POST" class="space-y-4">
                <!-- Username Field -->
                <div>
                    <label for="username" class="block text-gray-200 text-sm font-medium mb-1.5">
                        <i class="fas fa-user mr-1.5 text-purple-400"></i>Username
                    </label>
                    <input type="text"
                           placeholder="Choose a username"
                           id="username"
                           name="username"
                           value="<?php echo htmlspecialchars($username ?? ''); ?>"
                           class="w-full bg-white/10  rounded-lg p-2.5 text-white text-sm placeholder-gray-400"
                           autocomplete="username"
                           required>
                </div>

                <!-- Email Field -->
                <div>
                    <label for="email" class="block text-gray-200 text-sm font-medium mb-1.5">
                        <i class="fas fa-envelope mr-1.5 text-purple-400"></i>Email Address
                    </label>
                    <input type="email"
                           placeholder="Enter your email"
                           id="email"
                           name="email"
                           value="<?php echo htmlspecialchars($email ?? ''); ?>"
                           class="w-full bg-white/10 rounded-lg p-2.5 text-white text-sm placeholder-gray-400 "
                           autocomplete="email"
                           required>
                </div>

                <!-- Password Field -->
                <div>
                    <label for="password" class="block text-gray-200 text-sm font-medium mb-1.5">
                        <i class="fas fa-lock mr-1.5 text-purple-400"></i>Password
                    </label>
                    <div class="relative">
                        <input type="password"
                               placeholder="Min 6 characters"
                               id="password"
                               name="password"
                               class="w-full bg-white/10  rounded-lg p-2.5 pr-10 text-white text-sm placeholder-gray-400 "
                               autocomplete="new-password"
                               required>
                        <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                            <i id="passwordToggle" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <!-- Confirm Password Field -->
                <div>
                    <label for="confirm_password" class="block text-gray-200 text-sm font-medium mb-1.5">
                        <i class="fas fa-check-circle mr-1.5 text-purple-400"></i>Confirm Password
                    </label>
                    <div class="relative">
                        <input type="password"
                               placeholder="Confirm password"
                               id="confirm_password"
                               name="confirm_password"
                               class="w-full bg-white/10  rounded-lg p-2.5 pr-10 text-white text-sm placeholder-gray-400 focus:outline-none focus:border-purple-500"
                               autocomplete="new-password"
                               required>
                        <button type="button" onclick="toggleConfirmPassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                            <i id="confirmPasswordToggle" class="fas fa-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <!-- Role Selection -->
                <div>
                    <label for="role" class="block text-gray-200 text-sm font-medium mb-1.5">
                        <i class="fas fa-user-tag mr-1.5 text-purple-400"></i>Account Type
                    </label>
                    <select name="role" 
                            id="role"
                            class="w-full bg-white/10 rounded-lg p-2.5 text-white text-sm focus:ring-2 focus:ring-purple-500 focus:outline-none dark-select"
                            required>
                        <option value="">Select account type</option>
                        <option value="agent" <?php echo (!isset($role) || $role === 'agent') ? 'selected' : ''; ?>>Agent </option>
                        <option value="customer" <?php echo (isset($role) && $role === 'customer') ? 'selected' : ''; ?>>Customer</option>
                    </select>
                    <p class="text-xs text-gray-400 mt-1.5">
                        <i class="fas fa-info-circle mr-1"></i>Super agent accounts can be assigned by administrators
                    </p>
                </div>

                <!-- Registration Fee Display -->
                <div id="registration-fee-display" class="hidden bg-white/5 border border-white/10 rounded-lg p-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm text-gray-300">Registration Fee</p>
                            <p class="text-xs text-gray-400">Required for account creation</p>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-bold text-green-400" id="fee-amount">GHC 0.00</p>
                            <p class="text-xs text-gray-400" id="fee-status">Free Registration</p>
                        </div>
                    </div>
                </div>

                <button type="submit" class="w-full bg-purple-600 text-white py-2.5 rounded-lg text-sm font-semibold hover:bg-purple-700">
                    <i class="fas fa-user-plus mr-2"></i><span id="submit-text">Create Account</span>
                </button>
            </form>

            <!-- Back to Login -->
            <div class="mt-4 text-center pt-4 border-t border-white/10">
                <p class="text-xs text-gray-400 mb-1.5">Already have an account?</p>
                <a href="login.php" class="inline-flex items-center text-purple-400 hover:text-purple-300 text-sm font-medium">
                    <i class="fas fa-sign-in-alt mr-1.5"></i>Sign In
                </a>
            </div>

            <!-- Terms -->
            <div class="mt-3 text-center">
                <p class="text-xs text-gray-500">
                    By creating an account, you agree to our 
                    <a href="#" class="text-purple-400 hover:text-purple-300">Terms</a> & 
                    <a href="#" class="text-purple-400 hover:text-purple-300">Privacy</a>
                </p>
            </div>
        </div>
        </div>
    </div>
</div>

    <style>
        /* Dark theme styling for select dropdown options */
        select.dark-select {
            background-color: rgba(255, 255, 255, 0.1) !important;
            color: #ffffff !important;
        }
        
        select.dark-select option {
            background-color: #1e293b !important;
            color: #ffffff !important;
            padding: 8px 12px !important;
        }
        
        select.dark-select option:checked {
            background-color: #3b82f6 !important;
            color: #ffffff !important;
        }
        
        select.dark-select option:hover {
            background-color: #334155 !important;
            color: #ffffff !important;
        }
        
        /* For browsers that support it */
        select.dark-select::-ms-expand {
            display: none;
        }
        
        /* Ensure the select itself has proper styling */
        select.dark-select:focus {
            background-color: rgba(255, 255, 255, 0.15) !important;
        }
    </style>

    <script>
        // Password toggle functionality
        function togglePassword() {
            const passwordField = document.getElementById('password');
            const toggleIcon = document.getElementById('passwordToggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }
        
        function toggleConfirmPassword() {
            const passwordField = document.getElementById('confirm_password');
            const toggleIcon = document.getElementById('confirmPasswordToggle');
            
            if (passwordField.type === 'password') {
                passwordField.type = 'text';
                toggleIcon.classList.remove('fa-eye');
                toggleIcon.classList.add('fa-eye-slash');
            } else {
                passwordField.type = 'password';
                toggleIcon.classList.remove('fa-eye-slash');
                toggleIcon.classList.add('fa-eye');
            }
        }

        // Load registration fee when role is selected
        function loadRegistrationFee(role) {
            if (!role) {
                document.getElementById('registration-fee-display').classList.add('hidden');
                document.getElementById('submit-text').textContent = 'Create Account';
                return;
            }
            
            fetch(`api/get_registration_fee.php?role=${encodeURIComponent(role)}`)
                .then(response => response.json())
                .then(data => {
                    const feeDisplay = document.getElementById('registration-fee-display');
                    const feeAmount = document.getElementById('fee-amount');
                    const feeStatus = document.getElementById('fee-status');
                    const submitText = document.getElementById('submit-text');
                    
                    if (data.success) {
                        if (data.is_free) {
                            feeDisplay.classList.add('hidden');
                            submitText.textContent = 'Create Account';
                        } else {
                            feeDisplay.classList.remove('hidden');
                            feeAmount.textContent = 'GHC ' + parseFloat(data.fee_amount).toFixed(2);
                            feeStatus.textContent = 'Payment Required';
                            submitText.textContent = 'Continue to Payment';
                        }
                    }
                })
                .catch(error => {
                    console.error('Error loading registration fee:', error);
                });
        }

        // Interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on username field
            document.getElementById('username').focus();
            
            // Role selection change handler
            const roleSelect = document.getElementById('role');
            roleSelect.addEventListener('change', function() {
                loadRegistrationFee(this.value);
            });
            
            // Load fee for initially selected role
            if (roleSelect.value) {
                loadRegistrationFee(roleSelect.value);
            }

            // Add loading state to submit button
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            
            form.addEventListener('submit', function(e) {
                const role = roleSelect.value;
                if (role) {
                    // Check if payment is required
                    fetch(`api/get_registration_fee.php?role=${encodeURIComponent(role)}`)
                        .then(response => response.json())
                        .then(data => {
                            if (data.success && !data.is_free) {
                                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Processing...';
                                submitBtn.disabled = true;
                            } else {
                                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Account...';
                                submitBtn.disabled = true;
                            }
                        });
                } else {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Creating Account...';
                submitBtn.disabled = true;
                }
            });
        });
    </script>
<?php require_once 'footer.php'; ?>
