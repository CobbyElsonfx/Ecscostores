<?php
// Ensure no output before session_start
if (ob_get_level()) { ob_end_clean(); }
ob_start();
session_start();
require_once 'config.php';
require_once 'app/classes/UserLoginTracker.php';
require_once 'app/classes/AccountStatusManager.php';

$error_message = '';
$success_message = '';

function columnExists(mysqli $conn, string $table, string $column): bool {
    $stmt = $conn->prepare("SHOW COLUMNS FROM `$table` LIKE ?");
    $stmt->bind_param("s", $column);
    $stmt->execute();
    $result = $stmt->get_result();
    $exists = $result && $result->num_rows > 0;
    $stmt->close();
    return $exists;
}

try {
    if (!columnExists($conn, 'agents', 'email')) {
        mysqli_query($conn, "ALTER TABLE agents ADD COLUMN email VARCHAR(191) NULL UNIQUE AFTER username");
    }
    if (!columnExists($conn, 'agents', 'password_hash')) {
        mysqli_query($conn, "ALTER TABLE agents ADD COLUMN password_hash VARCHAR(255) NULL AFTER email");
    }
} catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    $password = isset($_POST['password']) ? (string)$_POST['password'] : '';

    if ($email !== '' && $password !== '') {
        $stmt = $conn->prepare("SELECT id, username, role, password_hash FROM agents WHERE email = ? LIMIT 1");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();

        if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
            // Check account status
            $accountManager = new AccountStatusManager($conn);
            if (!$accountManager->canUserLogin($user['id'])) {
                // Log failed login due to account status
                try {
                    $loginTracker = new UserLoginTracker($conn);
                    $ipAddress = UserLoginTracker::getClientIP();
                    $userAgent = UserLoginTracker::getUserAgent();
                    
                    $loginTracker->logLogin(
                        $user['id'], 
                        $user['username'], 
                        $user['role'], 
                        $ipAddress, 
                        $userAgent, 
                        'failed',
                        'Account is not active'
                    );
                } catch (Exception $e) {
                    // Log the error but don't break the login process
                    error_log("Failed to log inactive account login attempt: " . $e->getMessage());
                }
                
                $error_message = "Your account is currently inactive. Please contact support.";
            } else {
                // Log successful login
                try {
                    $loginTracker = new UserLoginTracker($conn);
                    $ipAddress = UserLoginTracker::getClientIP();
                    $userAgent = UserLoginTracker::getUserAgent();
                    
                    $loginTracker->logLogin(
                        $user['id'], 
                        $user['username'], 
                        $user['role'], 
                        $ipAddress, 
                        $userAgent, 
                        'success'
                    );
                } catch (Exception $e) {
                    // Log the error but don't break the login process
                    error_log("Failed to log successful login: " . $e->getMessage());
                }
                
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['login_time'] = time();
                
                // Redirect based on role - all user roles go to user_index.php
                switch ($user['role']) {
                    case 'super_agent': 
                    case 'agent': 
                    case 'customer':
                    default: 
                        header('Location: user_index.php'); 
                        exit();
                }
            }
        } else {
            // Log failed login attempt
            try {
                $loginTracker = new UserLoginTracker($conn);
                $ipAddress = UserLoginTracker::getClientIP();
                $userAgent = UserLoginTracker::getUserAgent();
                
                $loginTracker->logLogin(
                    $user ? $user['id'] : null, 
                    $email, 
                    'unknown', 
                    $ipAddress, 
                    $userAgent, 
                    'failed',
                    'Invalid credentials'
                );
            } catch (Exception $e) {
                // Log the error but don't break the login process
                error_log("Failed to log login attempt: " . $e->getMessage());
            }
            
            $error_message = "Invalid email or password.";
        }
    } else {
        $error_message = "Please enter your email and password.";
    }
}

// Get contact configuration
require_once 'app/classes/ContactConfig.php';
$contactConfig = new ContactConfig($conn);
$title = 'Login';
require_once 'header.php';
?>

<style>
    /* Force all labels to be white - override any CSS affecting it */
    label {
        color: #ffffff !important;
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
<div class="pt-16 min-h-screen flex items-center justify-center py-8">
    <div class="container mx-auto px-4">
        <div class="max-w-md mx-auto">
            <!-- Success/Error Messages -->
            <?php if (!empty($success_message)): ?>
                <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-2.5 rounded-lg mb-4">
                    <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success_message) ?>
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
                    <div class="w-16 h-16 bg-blue-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-sign-in-alt text-white text-2xl"></i>
                    </div>
                    <h2 class="text-2xl font-bold text-white mb-1">Account Login</h2>
                    <p class="text-sm text-gray-400">Sign in to your dashboard</p>
                </div>

                <!-- Login Form -->
                <form method="POST" class="space-y-4">
                    <!-- Email Field -->
                    <div>
                        <label for="email" class="block text-white text-sm font-medium mb-1.5">
                            <i class="fas fa-envelope mr-1.5 text-blue-400"></i>Email Address
                        </label>
                        <input type="email"
                               placeholder="Enter your email"
                               id="email"
                               name="email"
                               value="<?php echo htmlspecialchars($email ?? ''); ?>"
                               class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 text-white text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500"
                               autocomplete="username"
                               required>
                    </div>

                    <!-- Password Field -->
                    <div>
                        <label for="password" class="block text-white text-sm font-medium mb-1.5">
                            <i class="fas fa-lock mr-1.5 text-blue-400"></i>Password
                        </label>
                        <div class="relative">
                            <input type="password"
                                   placeholder="Enter your password"
                                   id="password"
                                   name="password"
                                   class="w-full bg-white/10 border border-white/20 rounded-lg p-2.5 pr-10 text-white text-sm placeholder-gray-400 focus:outline-none focus:border-blue-500"
                                   autocomplete="current-password"
                                   required>
                            <button type="button" onclick="togglePassword()" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-white">
                                <i id="passwordToggle" class="fas fa-eye text-sm"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="flex items-center justify-between text-xs">
                        <label class="flex items-center text-white cursor-pointer">
                            <input type="checkbox" class="w-3.5 h-3.5 text-blue-500 border-white/20 rounded focus:ring-0 bg-white/10 cursor-pointer">
                            <span class="ml-1.5">Remember me</span>
                        </label>
                        <a href="forgot_password.php" class="text-blue-400 hover:text-blue-300">
                            Forgot password?
                        </a>
                    </div>

                    <button type="submit" class="w-full bg-blue-600 text-white py-2.5 rounded-lg text-sm font-semibold hover:bg-blue-700">
                        <i class="fas fa-sign-in-alt mr-2"></i>Sign In
                    </button>
                </form>

                <!-- Registration Link -->
                <div class="mt-4 text-center pt-4 border-t border-white/10">
                    <p class="text-xs text-gray-400 mb-1.5">Don't have an account?</p>
                    <a href="register.php" class="inline-flex items-center text-blue-400 hover:text-blue-300 text-sm font-medium">
                        <i class="fas fa-user-plus mr-1.5"></i>Create Account
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

    <script>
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

        // Interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on email field
            document.getElementById('email').focus();
            
            // Add focus effects to form inputs
            const inputs = document.querySelectorAll('input[type="email"], input[type="password"]');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('ring-2', 'ring-blue-500');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('ring-2', 'ring-blue-500');
                });
            });

            // Add loading state to submit button
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            
            form.addEventListener('submit', function() {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Signing In...';
                submitBtn.disabled = true;
            });
        });
    </script>
<?php require_once 'footer.php'; ?>