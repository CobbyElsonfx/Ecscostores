<?php
session_start();
require_once '../config.php';
require_once '../app/classes/AdminAuth.php';

$adminAuth = new AdminAuth($conn);

// Redirect if already logged in
if ($adminAuth->isAuthenticated()) {
    header('Location: index.php');
    exit();
}

$error = '';
$success = '';

// Handle login form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    
    // Debug logging
    error_log("Admin login attempt: username='$username'");
    
    // Validate input
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password.';
    } else {
        try {
            // Authenticate using AdminAuth class
            $result = $adminAuth->authenticate($username, $password);
            
            // Debug logging
            error_log("Authentication result: " . json_encode($result));
            
            if ($result['success']) {
                // Create session
                $adminAuth->createSession($result['admin']);
                
                // Debug logging
                error_log("Session created for admin: " . $result['admin']['username']);
                
                // Redirect to admin dashboard
                header('Location: index.php');
                exit();
            } else {
                $error = $result['error'];
                error_log("Login failed: " . $error);
            }
        } catch (Exception $e) {
            $error = 'Login error: ' . $e->getMessage();
            error_log("Login exception: " . $e->getMessage());
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    
    <title>🔐 Admin Login | Escostores</title>
    <meta name="description" content="Secure admin login for Escostores - Access your administrative dashboard to manage agents, orders, and system configuration.">
    <meta name="keywords" content="escostores admin login, admin panel, secure login, administrative access, data bundle management, agent management">
    <meta name="author" content="Escostores">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1f2937">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.JPG">
    <link rel="shortcut icon" type="image/x-icon" href="../assets/images/logo.JPG">
    <link rel="apple-touch-icon" href="../assets/images/logo.JPG">
    
    <meta property="og:title" content="Admin Login | Escostores">
    <meta property="og:description" content="Secure admin login for Escostores administrative dashboard">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Escostores Admin">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Dark Theme CSS -->
    <link rel="stylesheet" href="../assets/css/dark-theme.css">
    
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
</head>

<body class="min-h-screen bg-gradient-to-br from-slate-900 via-gray-900 to-slate-800 font-poppins">
    <!-- Animated Background -->
    <div class="fixed inset-0 overflow-hidden">
        <div class="absolute -inset-10 opacity-30">
            <div class="absolute top-1/4 left-1/4 w-96 h-96 bg-primary-500/20 rounded-full mix-blend-multiply filter blur-xl animate-float"></div>
            <div class="absolute top-3/4 right-1/4 w-96 h-96 bg-accent-500/20 rounded-full mix-blend-multiply filter blur-xl animate-float" style="animation-delay: 2s;"></div>
            <div class="absolute bottom-1/4 left-1/3 w-96 h-96 bg-primary-400/20 rounded-full mix-blend-multiply filter blur-xl animate-float" style="animation-delay: 4s;"></div>
        </div>
    </div>

    <!-- Main Container -->
    <div class="relative min-h-screen flex items-center justify-center p-4">
        <div class="w-full max-w-md animate-slide-up">
            <!-- Logo & Brand -->
            <div class="text-center mb-8 animate-fade-in">
                <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-primary-500 to-accent-500 rounded-2xl shadow-2xl shadow-primary-500/25 mb-6 animate-glow">
                    <i class="fas fa-shield-alt text-white text-3xl"></i>
                </div>
                <h1 class="text-3xl font-bold text-white font-space mb-2">Escostores</h1>
                <p class="text-gray-400 text-sm">Admin Portal</p>
            </div>

            <!-- Admin Login Card -->
            <div class="bg-white/5 backdrop-blur-xl rounded-3xl shadow-2xl border border-white/10 p-8 relative overflow-hidden">
                <!-- Decorative Elements -->
                <div class="absolute top-0 right-0 w-32 h-32 bg-gradient-to-br from-primary-400/20 to-accent-400/20 rounded-full -translate-y-16 translate-x-16"></div>
                <div class="absolute bottom-0 left-0 w-24 h-24 bg-gradient-to-tr from-accent-400/20 to-primary-400/20 rounded-full translate-y-12 -translate-x-12"></div>
                
                <div class="relative z-10">
                    <!-- Header -->
                    <div class="text-center mb-8">
                        <h2 class="text-2xl font-bold text-white font-space mb-2">Admin Access</h2>
                        <p class="text-gray-400 text-sm">Secure administrative login</p>
                    </div>

                    <!-- Login Form -->
                    <form method="POST" class="space-y-6">
                        <!-- Error/Success Messages -->
                        <?php if (!empty($error)): ?>
                        <div class="bg-red-500/10 border border-red-500/20 text-red-300 px-4 py-3 rounded-xl flex items-center text-sm animate-slide-up">
                            <i class="fas fa-exclamation-triangle mr-3 text-red-400"></i>
                            <span><?php echo htmlspecialchars($error); ?></span>
                        </div>
                        <?php endif; ?>

                        <?php if (!empty($success)): ?>
                        <div class="bg-green-500/10 border border-green-500/20 text-green-300 px-4 py-3 rounded-xl flex items-center text-sm animate-slide-up">
                            <i class="fas fa-check-circle mr-3 text-green-400"></i>
                            <span><?php echo htmlspecialchars($success); ?></span>
                        </div>
                        <?php endif; ?>

                        <!-- Username Field -->
                        <div class="space-y-2">
                            <label for="username" class="block text-sm font-medium text-gray-300">Username</label>
                            <div class="relative">
                                <input 
                                    id="username" 
                                    name="username" 
                                    type="text" 
                                    required 
                                    class="w-full px-4 py-3 pl-12 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                                    placeholder="Enter your username"
                                    value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                    autocomplete="username"
                                >
                                <i class="fas fa-user absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                            </div>
                        </div>

                        <!-- Password Field -->
                        <div class="space-y-2">
                            <label for="password" class="block text-sm font-medium text-gray-300">Password</label>
                            <div class="relative">
                                <input 
                                    id="password" 
                                    name="password" 
                                    type="password" 
                                    required 
                                    class="w-full px-4 py-3 pl-12 pr-12 bg-white/5 border border-white/10 rounded-xl text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-primary-500 focus:border-primary-500 transition-all duration-200"
                                    placeholder="Enter your password"
                                    autocomplete="current-password"
                                >
                                <i class="fas fa-lock absolute left-4 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                                <button type="button" onclick="togglePassword()" class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 hover:text-gray-300 transition-colors">
                                    <i id="passwordToggle" class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <button 
                            type="submit" 
                            name="login"
                            class="w-full bg-gradient-to-r from-primary-500 to-accent-500 text-white py-3 px-4 rounded-xl font-semibold hover:from-primary-600 hover:to-accent-600 focus:outline-none focus:ring-2 focus:ring-primary-500 transition-all duration-200 transform hover:scale-[1.02] shadow-lg shadow-primary-500/25"
                        >
                            <i class="fas fa-sign-in-alt mr-2"></i>
                            Sign In
                        </button>
                    </form>

                    <!-- Security Notice -->
                    <div class="mt-6 text-center">
                        <div class="flex justify-center items-center space-x-6 text-xs text-gray-500">
                            <div class="flex items-center">
                                <i class="fas fa-shield-check mr-1 text-green-400"></i>
                                <span>Secure</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-lock mr-1 text-green-400"></i>
                                <span>Encrypted</span>
                            </div>
                            <div class="flex items-center">
                                <i class="fas fa-user-shield mr-1 text-green-400"></i>
                                <span>Admin Only</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- System Info -->
            <div class="mt-8 text-center">
                <p class="text-xs text-gray-500">Escostores Admin System v2.0</p>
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

        // Enhanced interactive effects
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus on username field
            document.getElementById('username').focus();
            
            // Add focus effects to form inputs
            const inputs = document.querySelectorAll('input[type="text"], input[type="password"]');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('ring-2', 'ring-primary-500');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('ring-2', 'ring-primary-500');
                });
            });

            // Add loading state to submit button
            const form = document.querySelector('form');
            const submitBtn = document.querySelector('button[type="submit"]');
            
            form.addEventListener('submit', function() {
                // Show loading state but don't disable the button
                submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Signing In...';
                // Don't disable the button to allow form submission
            });

            // Add smooth animations on scroll
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-fade-in');
                    }
                });
            });

            // Observe all animated elements
            document.querySelectorAll('.animate-slide-up, .animate-fade-in').forEach(el => {
                observer.observe(el);
            });
        });
    </script>
</body>
</html>
