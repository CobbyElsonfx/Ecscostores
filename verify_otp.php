<?php
// Ensure no output before session_start
if (ob_get_level()) { ob_end_clean(); }
ob_start();
session_start();
require_once 'config.php';

$error_message = '';
$success_message = '';

// Check if user has a valid reset session
if (!isset($_SESSION['password_reset_token']) || !isset($_SESSION['password_reset_email']) || !isset($_SESSION['password_reset_user_id'])) {
    header('Location: forgot_password.php');
    exit();
}

$email = $_SESSION['password_reset_email'];
$user_id = $_SESSION['password_reset_user_id'];

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $otp_code = isset($_POST['otp_code']) ? trim($_POST['otp_code']) : '';
    
    if (empty($otp_code)) {
        $error_message = "Please enter the OTP code.";
    } elseif (!preg_match('/^\d{6}$/', $otp_code)) {
        $error_message = "Please enter a valid 6-digit OTP code.";
    } else {
        // Verify OTP
        $stmt = $conn->prepare("
            SELECT id, otp_code, attempts, max_attempts, expires_at, used_at 
            FROM password_reset_tokens 
            WHERE user_id = ? AND email = ? AND expires_at > NOW() AND used_at IS NULL
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->bind_param("is", $user_id, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $token_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($token_data) {
            // Check if max attempts reached
            if ($token_data['attempts'] >= $token_data['max_attempts']) {
                $error_message = "Maximum attempts reached. Please request a new OTP.";
                
                // Clean up this token
                $cleanup_stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE id = ?");
                $cleanup_stmt->bind_param("i", $token_data['id']);
                $cleanup_stmt->execute();
                $cleanup_stmt->close();
                
                // Clear session
                unset($_SESSION['password_reset_token']);
                unset($_SESSION['password_reset_email']);
                unset($_SESSION['password_reset_user_id']);
            } else {
                // Check if OTP matches
                if ($token_data['otp_code'] === $otp_code) {
                    // Mark token as used
                    $update_stmt = $conn->prepare("UPDATE password_reset_tokens SET used_at = NOW() WHERE id = ?");
                    $update_stmt->bind_param("i", $token_data['id']);
                    $update_stmt->execute();
                    $update_stmt->close();
                    
                    // Redirect to password reset form
                    header('Location: reset_password.php');
                    exit();
                } else {
                    // Increment attempts
                    $attempt_stmt = $conn->prepare("UPDATE password_reset_tokens SET attempts = attempts + 1 WHERE id = ?");
                    $attempt_stmt->bind_param("i", $token_data['id']);
                    $attempt_stmt->execute();
                    $attempt_stmt->close();
                    
                    $remaining_attempts = $token_data['max_attempts'] - ($token_data['attempts'] + 1);
                    if ($remaining_attempts > 0) {
                        $error_message = "Invalid OTP code. You have " . $remaining_attempts . " attempts remaining.";
                    } else {
                        $error_message = "Invalid OTP code. Maximum attempts reached. Please request a new OTP.";
                        
                        // Clean up this token
                        $cleanup_stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE id = ?");
                        $cleanup_stmt->bind_param("i", $token_data['id']);
                        $cleanup_stmt->execute();
                        $cleanup_stmt->close();
                        
                        // Clear session
                        unset($_SESSION['password_reset_token']);
                        unset($_SESSION['password_reset_email']);
                        unset($_SESSION['password_reset_user_id']);
                    }
                }
            }
        } else {
            $error_message = "Invalid or expired OTP. Please request a new one.";
            
            // Clear session
            unset($_SESSION['password_reset_token']);
            unset($_SESSION['password_reset_email']);
            unset($_SESSION['password_reset_user_id']);
        }
    }
}

// Get contact configuration
require_once 'app/classes/ContactConfig.php';
$contactConfig = new ContactConfig($conn);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    <title>Verify OTP | Escostores</title>
    <meta name="description" content="Verify your OTP code to reset your Escostores agent account password.">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Dark Theme CSS -->
    <link rel="stylesheet" href="assets/css/dark-theme.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        'poppins': ['Poppins', 'sans-serif'],
                        'space': ['Space Grotesk', 'sans-serif'],
                    },
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            200: '#bae6fd',
                            300: '#7dd3fc',
                            400: '#38bdf8',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            800: '#075985',
                            900: '#0c4a6e',
                        },
                        accent: {
                            50: '#fdf4ff',
                            100: '#fae8ff',
                            200: '#f5d0fe',
                            300: '#f0abfc',
                            400: '#e879f9',
                            500: '#d946ef',
                            600: '#c026d3',
                            700: '#a21caf',
                            800: '#86198f',
                            900: '#701a75',
                        },
                        dark: {
                            50: '#f8fafc',
                            100: '#f1f5f9',
                            200: '#e2e8f0',
                            300: '#cbd5e1',
                            400: '#94a3b8',
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'glow': 'glow 2s ease-in-out infinite alternate',
                        'pulse': 'pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0px)' },
                            '50%': { transform: 'translateY(-20px)' },
                        },
                        glow: {
                            '0%': { boxShadow: '0 0 20px rgba(217, 70, 239, 0.3)' },
                            '100%': { boxShadow: '0 0 30px rgba(217, 70, 239, 0.6)' },
                        }
                    }
                }
            }
        }
    </script>
</head>

<body class="min-h-screen bg-gradient-to-br from-gray-900 to-gray-800 font-poppins">
    <!-- Compact Main Container -->
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <!-- Compact Logo & Brand -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl shadow-xl mb-4">
                            <i class="fas fa-shield-check text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-white mb-1">Escostores</h1>
                <p class="text-gray-400 text-xs">OTP Verification</p>
            </div>

            <!-- Compact OTP Verification Card -->
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl border border-gray-700 p-6 relative overflow-hidden">
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/20 to-purple-500/20 rounded-full -translate-y-10 translate-x-10"></div>
                <div class="absolute bottom-0 left-0 w-16 h-16 bg-gradient-to-tr from-purple-500/20 to-blue-500/20 rounded-full translate-y-8 -translate-x-8"></div>
                
                <div class="relative z-10">
                    <!-- Compact Header -->
                    <div class="text-center mb-6">
                        <h2 class="text-xl font-bold text-white mb-1">Verify OTP</h2>
                        <p class="text-gray-400 text-xs">Enter the 6-digit code sent to</p>
                        <p class="text-blue-400 font-semibold text-sm"><?= htmlspecialchars($email) ?></p>
                    </div>

                    <!-- Compact OTP Verification Form -->
                    <form method="POST" class="space-y-4">
                        <!-- Compact Error/Success Messages -->
                            <?php if (!empty($error_message)): ?>
                        <div class="bg-red-500/20 border border-red-500/30 text-red-300 px-3 py-2 rounded-lg flex items-center text-xs">
                            <i class="fas fa-exclamation-triangle mr-2 text-red-400"></i>
                                <div>
                                <span><?php echo htmlspecialchars($error_message); ?></span>
                                    <?php if (strpos($error_message, 'Maximum attempts') !== false || strpos($error_message, 'Invalid or expired') !== false): ?>
                                <div class="mt-2">
                                    <a href="forgot_password.php" class="inline-flex items-center px-3 py-1.5 bg-blue-500 text-white text-xs font-medium rounded-lg hover:bg-blue-600 transition-colors">
                                        <i class="fas fa-arrow-left mr-1"></i>
                                            Request New OTP
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                        <!-- Compact OTP Input Field -->
                        <div class="space-y-1">
                            <label for="otp_code" class="block text-xs font-medium text-gray-300">Enter 6-Digit OTP Code</label>
                                <div class="relative">
                                    <input 
                                        id="otp_code" 
                                        name="otp_code" 
                                        type="text" 
                                        maxlength="6"
                                        required 
                                    class="w-full px-3 py-2.5 pl-10 bg-gray-700 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 placeholder-gray-400 text-center text-lg font-mono tracking-widest text-white"
                                        placeholder="000000"
                                        autocomplete="one-time-code"
                                        pattern="[0-9]{6}"
                                        inputmode="numeric"
                                    >
                                <i class="fas fa-key absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                                    </div>
                            <p class="text-xs text-gray-400 text-center">
                                    <i class="fas fa-clock mr-1"></i>
                                    Code expires in 15 minutes
                                </p>
                            </div>

                        <!-- Compact Submit Button -->
                            <button 
                                type="submit" 
                            class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white py-2.5 px-4 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all duration-200 transform hover:scale-[1.02] shadow-lg text-sm"
                            >
                                <i class="fas fa-check mr-2"></i>
                                Verify OTP
                            </button>
                        </form>

                    <!-- Compact Resend OTP -->
                    <div class="mt-4 text-center">
                        <p class="text-xs text-gray-300 mb-2">Didn't receive the code?</p>
                        <a href="forgot_password.php" class="text-blue-400 hover:text-blue-300 font-medium text-xs transition-colors">
                            <i class="fas fa-redo mr-1"></i>
                                Resend OTP
                            </a>
                        </div>

                    <!-- Compact Back to Login -->
                    <div class="mt-3 text-center">
                        <a href="login.php" class="text-gray-400 hover:text-gray-300 font-medium text-xs transition-colors">
                            <i class="fas fa-arrow-left mr-1"></i>
                                Back to Login
                            </a>
                        </div>

                    <!-- Compact Security Notice -->
                    <div class="mt-4 text-center">
                        <div class="flex justify-center items-center space-x-4 text-xs text-gray-500">
                                <div class="flex items-center">
                                    <i class="fas fa-shield-check mr-1 text-green-500"></i>
                                    <span class="font-medium">Secure</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-lock mr-1 text-green-500"></i>
                                    <span class="font-medium">Encrypted</span>
                                </div>
                                <div class="flex items-center">
                                    <i class="fas fa-user-shield mr-1 text-green-500"></i>
                                    <span class="font-medium">Protected</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Compact OTP functionality
        document.addEventListener('DOMContentLoaded', function() {
            const otpInput = document.getElementById('otp_code');
            otpInput.focus();
            
            // Auto-format OTP input
            otpInput.addEventListener('input', function(e) {
                // Remove non-numeric characters
                this.value = this.value.replace(/[^0-9]/g, '');
                
                // Limit to 6 digits
                if (this.value.length > 6) {
                    this.value = this.value.slice(0, 6);
                }
                
                // Auto-submit when 6 digits are entered
                if (this.value.length === 6) {
                    setTimeout(() => {
                        this.form.submit();
                    }, 500);
                }
            });
            
            // Add focus effects
            otpInput.addEventListener('focus', function() {
                this.parentElement.classList.add('ring-2', 'ring-blue-500');
            });
            
            otpInput.addEventListener('blur', function() {
                this.parentElement.classList.remove('ring-2', 'ring-blue-500');
            });

            // Add loading state to submit button
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            
            form.addEventListener('submit', function() {
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Verifying...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>

