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
    $new_password = isset($_POST['new_password']) ? trim($_POST['new_password']) : '';
    $confirm_password = isset($_POST['confirm_password']) ? trim($_POST['confirm_password']) : '';
    
    // Validation
    if (empty($new_password)) {
        $error_message = "Please enter a new password.";
    } elseif (strlen($new_password) < 8) {
        $error_message = "Password must be at least 8 characters long.";
    } elseif (!preg_match('/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)/', $new_password)) {
        $error_message = "Password must contain at least one lowercase letter, one uppercase letter, and one number.";
    } elseif ($new_password !== $confirm_password) {
        $error_message = "Passwords do not match.";
    } else {
        // Verify the token is still valid and not used
        $stmt = $conn->prepare("
            SELECT id, used_at 
            FROM password_reset_tokens 
            WHERE user_id = ? AND email = ? AND expires_at > NOW() AND used_at IS NOT NULL
            ORDER BY created_at DESC 
            LIMIT 1
        ");
        $stmt->bind_param("is", $user_id, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $token_data = $result->fetch_assoc();
        $stmt->close();
        
        if ($token_data) {
            // Hash the new password
            $password_hash = password_hash($new_password, PASSWORD_DEFAULT);
            
            // Update user's password
            $update_stmt = $conn->prepare("UPDATE agents SET password_hash = ? WHERE id = ?");
            $update_stmt->bind_param("si", $password_hash, $user_id);
            
            if ($update_stmt->execute()) {
                // Clean up all reset tokens for this user
                $cleanup_stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE user_id = ?");
                $cleanup_stmt->bind_param("i", $user_id);
                $cleanup_stmt->execute();
                $cleanup_stmt->close();
                
                // Clear session
                unset($_SESSION['password_reset_token']);
                unset($_SESSION['password_reset_email']);
                unset($_SESSION['password_reset_user_id']);
                
                $success_message = "Password has been reset successfully! You can now login with your new password.";
            } else {
                $error_message = "Failed to update password. Please try again.";
            }
            $update_stmt->close();
        } else {
            $error_message = "Invalid or expired reset session. Please request a new password reset.";
            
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
    
    <title>Reset Password | Escostores</title>
    <meta name="description" content="Set your new password for your Escostores agent account.">
    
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
    
    <style>
        /* Force all labels to be white - override any CSS affecting it */
        label {
            color: #ffffff !important;
        }
    </style>
</head>

<body class="min-h-screen bg-gradient-to-br from-gray-900 to-gray-800 font-poppins">
    <!-- Compact Main Container -->
    <div class="min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-sm">
            <!-- Compact Logo & Brand -->
            <div class="text-center mb-6">
                <div class="inline-flex items-center justify-center w-16 h-16 bg-gradient-to-br from-blue-500 to-purple-600 rounded-2xl shadow-xl mb-4">
                    <i class="fas fa-lock text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-white mb-1">Escostores</h1>
                <p class="text-gray-400 text-xs">Password Reset</p>
            </div>

            <!-- Compact Password Reset Card -->
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl border border-gray-700 p-6 relative overflow-hidden">
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/20 to-purple-500/20 rounded-full -translate-y-10 translate-x-10"></div>
                <div class="absolute bottom-0 left-0 w-16 h-16 bg-gradient-to-tr from-purple-500/20 to-blue-500/20 rounded-full translate-y-8 -translate-x-8"></div>
                
                <div class="relative z-10">
                    <!-- Compact Header -->
                    <div class="text-center mb-6">
                        <h2 class="text-xl font-bold text-white mb-1">Set New Password</h2>
                        <p class="text-gray-400 text-xs">Create a strong password for your account</p>
                    </div>

                    <!-- Compact Password Reset Form -->
                    <form method="POST" class="space-y-4">
                        <!-- Compact Error/Success Messages -->
                        <?php if (!empty($error_message)): ?>
                        <div class="bg-red-500/20 border border-red-500/30 text-red-300 px-3 py-2 rounded-lg flex items-center text-xs">
                            <i class="fas fa-exclamation-triangle mr-2 text-red-400"></i>
                            <span><?php echo htmlspecialchars($error_message); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($success_message)): ?>
                        <div class="bg-green-500/20 border border-green-500/30 text-green-300 px-3 py-2 rounded-lg flex items-center text-xs">
                            <i class="fas fa-check-circle mr-2 text-green-400"></i>
                            <div>
                                <span><?php echo htmlspecialchars($success_message); ?></span>
                                <div class="mt-2">
                                    <a href="login.php" class="inline-flex items-center px-3 py-1.5 bg-green-500 text-white text-xs font-medium rounded-lg hover:bg-green-600 transition-colors">
                                        <i class="fas fa-sign-in-alt mr-1"></i>
                                        Login Now
                                    </a>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- Compact New Password Field -->
                        <div class="space-y-1">
                            <label for="new_password" class="block text-xs font-medium text-gray-300">New Password</label>
                            <div class="relative">
                                <input 
                                    id="new_password" 
                                    name="new_password" 
                                    type="password" 
                                    required 
                                    class="w-full px-3 py-2.5 pl-10 pr-10 bg-gray-700 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 placeholder-gray-400 text-white text-sm"
                                    placeholder="Enter new password"
                                    autocomplete="new-password"
                                >
                                <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                                <button type="button" onclick="togglePassword('new_password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-300 transition-colors">
                                    <i id="new_passwordToggle" class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Compact Confirm Password Field -->
                        <div class="space-y-1">
                            <label for="confirm_password" class="block text-xs font-medium text-gray-300">Confirm Password</label>
                            <div class="relative">
                                <input 
                                    id="confirm_password" 
                                    name="confirm_password" 
                                    type="password" 
                                    required 
                                    class="w-full px-3 py-2.5 pl-10 pr-10 bg-gray-700 border border-gray-600 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 placeholder-gray-400 text-white text-sm"
                                    placeholder="Confirm new password"
                                    autocomplete="new-password"
                                >
                                <i class="fas fa-lock absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                                <button type="button" onclick="togglePassword('confirm_password')" class="absolute right-3 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-300 transition-colors">
                                    <i id="confirm_passwordToggle" class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Compact Password Strength Indicator -->
                        <div id="passwordStrength" class="hidden">
                            <div class="text-xs text-gray-300 mb-1">Password Strength:</div>
                            <div class="flex space-x-1">
                                <div class="h-1.5 bg-gray-600 rounded flex-1"></div>
                                <div class="h-1.5 bg-gray-600 rounded flex-1"></div>
                                <div class="h-1.5 bg-gray-600 rounded flex-1"></div>
                                <div class="h-1.5 bg-gray-600 rounded flex-1"></div>
                            </div>
                            <div id="strengthText" class="text-xs mt-1"></div>
                        </div>

                        <!-- Compact Submit Button -->
                        <button 
                            type="submit" 
                            class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white py-2.5 px-4 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all duration-200 transform hover:scale-[1.02] shadow-lg text-sm"
                        >
                            <i class="fas fa-save mr-2"></i>
                            Reset Password
                        </button>
                    </form>

                    <!-- Compact Back to Login -->
                    <div class="mt-4 text-center">
                        <a href="login.php" class="text-blue-400 hover:text-blue-300 font-medium text-xs transition-colors">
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
        function togglePassword(fieldId) {
            const passwordField = document.getElementById(fieldId);
            const toggleIcon = document.getElementById(fieldId + 'Toggle');
            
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

        // Compact password strength checker
        function checkPasswordStrength(password) {
            let strength = 0;
            const strengthIndicator = document.getElementById('passwordStrength');
            const strengthBars = strengthIndicator.querySelectorAll('.h-1.5');
            const strengthText = document.getElementById('strengthText');
            
            if (password.length >= 8) strength++;
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/\d/.test(password)) strength++;
            if (/[^A-Za-z0-9]/.test(password)) strength++;
            
            // Update visual indicator
            strengthBars.forEach((bar, index) => {
                bar.className = 'h-1.5 rounded flex-1 ' + (index < strength ? 
                    (strength < 2 ? 'bg-red-400' : strength < 4 ? 'bg-yellow-400' : 'bg-green-400') : 
                    'bg-gray-600');
            });
            
            // Update text
            const strengthLevels = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'];
            strengthText.textContent = strengthLevels[Math.min(strength - 1, 4)] || 'Very Weak';
            strengthText.className = 'text-xs mt-1 ' + (strength < 2 ? 'text-red-400' : strength < 4 ? 'text-yellow-400' : 'text-green-400');
        }

        // Compact interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            const newPasswordField = document.getElementById('new_password');
            const confirmPasswordField = document.getElementById('confirm_password');
            const strengthIndicator = document.getElementById('passwordStrength');
            
            // Auto-focus on new password field
            newPasswordField.focus();
            
            // Show/hide password strength indicator
            newPasswordField.addEventListener('input', function() {
                if (this.value.length > 0) {
                    strengthIndicator.classList.remove('hidden');
                    checkPasswordStrength(this.value);
                } else {
                    strengthIndicator.classList.add('hidden');
                }
            });
            
            // Real-time password confirmation
            confirmPasswordField.addEventListener('input', function() {
                const newPassword = newPasswordField.value;
                const confirmPassword = this.value;
                
                if (confirmPassword.length > 0) {
                    if (newPassword === confirmPassword) {
                        this.classList.remove('border-red-500');
                        this.classList.add('border-green-500');
                    } else {
                        this.classList.remove('border-green-500');
                        this.classList.add('border-red-500');
                    }
                } else {
                    this.classList.remove('border-red-500', 'border-green-500');
                }
            });
            
            // Add focus effects to form inputs
            const inputs = document.querySelectorAll('input[type="password"]');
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
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Resetting Password...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>

