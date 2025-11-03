<?php
// Ensure no output before session_start
if (ob_get_level()) { ob_end_clean(); }
ob_start();
session_start();
require_once 'config.php';

$error_message = '';
$success_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = isset($_POST['email']) ? trim($_POST['email']) : '';
    
    if (empty($email)) {
        $error_message = "Please enter your email address.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Please enter a valid email address.";
    } else {
        // Check if user exists
        $stmt = $conn->prepare("SELECT id, username, email, role, account_status FROM agents WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        $stmt->close();
        
        if ($user) {
            // Check if user account is active (not blocked)
            if ($user['role'] == 'blocked' || $user['account_status'] == 'inactive') {
                $error_message = "Your account is currently inactive. Please contact support.";
            } else {
                // Generate OTP and token
                $otp_code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                $token = bin2hex(random_bytes(32));
                $token_hash = password_hash($token, PASSWORD_DEFAULT);
                $expires_at = date('Y-m-d H:i:s', time() + 900); // 15 minutes from now
                
                // Get user's IP and user agent
                $ip_address = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
                $user_agent = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
                
                // Clean up any existing tokens for this user
                $cleanup_stmt = $conn->prepare("DELETE FROM password_reset_tokens WHERE user_id = ? OR email = ?");
                $cleanup_stmt->bind_param("is", $user['id'], $email);
                $cleanup_stmt->execute();
                $cleanup_stmt->close();
                
                // Insert new token
                $insert_stmt = $conn->prepare("
                    INSERT INTO password_reset_tokens (user_id, email, otp_code, token_hash, expires_at, ip_address, user_agent) 
                    VALUES (?, ?, ?, ?, ?, ?, ?)
                ");
                $insert_stmt->bind_param("issssss", $user['id'], $email, $otp_code, $token_hash, $expires_at, $ip_address, $user_agent);
                
                if ($insert_stmt->execute()) {
                // Send OTP email using NotificationManager
                require_once 'app/classes/NotificationManager.php';
                $notificationManager = new NotificationManager($conn);
                
                $subject = "Password Reset OTP - MegabyteHub";
                $message = "
                <html>
                <head>
                    <title>Password Reset OTP</title>
                </head>
                <body style='font-family: Arial, sans-serif; line-height: 1.6; color: #333;'>
                    <div style='max-width: 600px; margin: 0 auto; padding: 20px;'>
                        <div style='text-align: center; margin-bottom: 30px;'>
                            <h1 style='color: #0ea5e9; margin: 0;'>MegabyteHub</h1>
                            <p style='color: #666; margin: 5px 0;'>Agent Portal</p>
                        </div>
                        
                        <div style='background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 30px; margin-bottom: 20px;'>
                            <h2 style='color: #1e293b; margin-top: 0;'>Password Reset Request</h2>
                            <p>Hello <strong>" . htmlspecialchars($user['username']) . "</strong>,</p>
                            <p>You have requested to reset your password. Use the OTP code below to verify your identity:</p>
                            
                            <div style='background: #0ea5e9; color: white; padding: 20px; border-radius: 8px; text-align: center; margin: 20px 0;'>
                                <h3 style='margin: 0; font-size: 32px; letter-spacing: 5px; font-family: monospace;'>" . $otp_code . "</h3>
                            </div>
                            
                            <p><strong>Important:</strong></p>
                            <ul style='color: #64748b;'>
                                <li>This OTP is valid for 15 minutes only</li>
                                <li>You have 3 attempts to enter the correct OTP</li>
                                <li>Do not share this code with anyone</li>
                                <li>If you didn't request this, please ignore this email</li>
                            </ul>
                        </div>
                        
                        <div style='text-align: center; color: #64748b; font-size: 14px;'>
                            <p>This is an automated message from MegabyteHub Agent Portal.</p>
                            <p>If you have any questions, please contact our support team.</p>
                        </div>
                    </div>
                </body>
                </html>
                ";
                
                // Try to send email using NotificationManager
                $emailSent = false;
                try {
                    // Use the correct method signature for NotificationManager
                    $emailSent = $notificationManager->sendEmail($email, $subject, $message);
                } catch (Exception $e) {
                    error_log("Failed to send OTP email via NotificationManager: " . $e->getMessage());
                }
                
                // Fallback to basic mail() if NotificationManager fails
                if (!$emailSent) {
                    $headers = [
                        'MIME-Version: 1.0',
                        'Content-type: text/html; charset=UTF-8',
                        'From: MegabyteHub <noreply@megabytehub.com>',
                        'Reply-To: support@megabytehub.com',
                        'X-Mailer: PHP/' . phpversion()
                    ];
                    $emailSent = mail($email, $subject, $message, implode("\r\n", $headers));
                }
                
                    if ($emailSent) {
                        // Store token in session for verification
                        $_SESSION['password_reset_token'] = $token;
                        $_SESSION['password_reset_email'] = $email;
                        $_SESSION['password_reset_user_id'] = $user['id'];
                        
                        $success_message = "OTP has been sent to your email address. Please check your inbox and enter the 6-digit code.";
                    } else {
                        $error_message = "Failed to send OTP email. Please try again later.";
                    }
                } else {
                    $error_message = "Failed to generate reset token. Please try again.";
                }
                $insert_stmt->close();
            }
        } else {
            // Don't reveal if email exists or not for security
            $success_message = "If an account with this email exists, an OTP has been sent to your email address.";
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
    
    <title>Forgot Password | Escostores</title>
    <meta name="description" content="Reset your Escostores agent account password - secure OTP verification process.">
    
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
                            <i class="fas fa-key text-white text-2xl"></i>
                </div>
                <h1 class="text-2xl font-bold text-white mb-1">Escostores</h1>
                <p class="text-gray-400 text-xs">Password Reset</p>
            </div>

            <!-- Compact Forgot Password Card -->
            <div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl shadow-2xl border border-gray-700 p-6 relative overflow-hidden">
                    <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-blue-500/20 to-purple-500/20 rounded-full -translate-y-10 translate-x-10"></div>
                <div class="absolute bottom-0 left-0 w-16 h-16 bg-gradient-to-tr from-purple-500/20 to-blue-500/20 rounded-full translate-y-8 -translate-x-8"></div>
                    
                    <div class="relative z-10">
                    <!-- Compact Header -->
                    <div class="text-center mb-6">
                        <h2 class="text-xl font-bold text-white mb-1">Forgot Password?</h2>
                        <p class="text-gray-400 text-xs">Enter your email to receive a reset OTP</p>
                        </div>

                    <!-- Compact Forgot Password Form -->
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
                                    <?php if (isset($_SESSION['password_reset_token'])): ?>
                                <div class="mt-2">
                                    <a href="verify_otp.php" class="inline-flex items-center px-3 py-1.5 bg-blue-500 text-white text-xs font-medium rounded-lg hover:bg-blue-600 transition-colors">
                                        <i class="fas fa-arrow-right mr-1"></i>
                                            Verify OTP
                                        </a>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                        <!-- Compact Email Field -->
                        <div class="space-y-1">
                            <label for="email" class="block text-xs font-medium text-gray-300">Email Address</label>
                                <div class="relative">
                                    <input 
                                        id="email" 
                                        name="email" 
                                        type="email" 
                                        required 
                                    class="w-full px-3 py-2.5 pl-10 bg-gray-700 border border-gray-600 rounded-lg text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all duration-200 text-sm"
                                        placeholder="Enter your registered email"
                                        value="<?php echo htmlspecialchars($email ?? ''); ?>"
                                        autocomplete="email"
                                    >
                                <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400 text-sm"></i>
                            </div>
                            </div>

                        <!-- Compact Submit Button -->
                            <button 
                                type="submit" 
                            class="w-full bg-gradient-to-r from-blue-500 to-purple-600 text-white py-2.5 px-4 rounded-lg font-semibold hover:from-blue-600 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-blue-500 transition-all duration-200 transform hover:scale-[1.02] shadow-lg text-sm"
                            >
                                <i class="fas fa-paper-plane mr-2"></i>
                                Send Reset OTP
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
        // Compact interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on email field
            document.getElementById('email').focus();
            
            // Add focus effects to form inputs
            const inputs = document.querySelectorAll('input[type="email"]');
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
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Sending OTP...';
                submitBtn.disabled = true;
            });
        });
    </script>
</body>
</html>
