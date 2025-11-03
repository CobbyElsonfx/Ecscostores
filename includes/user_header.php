<?php
// Notification handling is done in individual pages where AdminNotificationManager is initialized
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> | Escostores Agent Portal</title>
    <meta name="description" content="<?php echo $pageDescription; ?>">
    <meta name="keywords" content="escostores agent, agent portal, data bundle agent, agent dashboard, escostores platform, agent management">
    <meta name="author" content="Escostores">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#0ea5e9">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="../assets/images/logo.JPG">
    <link rel="shortcut icon" type="image/x-icon" href="../assets/images/logo.JPG">
    <link rel="apple-touch-icon" href="../assets/images/logo.JPG">
    
    <meta property="og:title" content="<?php echo $pageTitle; ?> | Escostores Agent Portal">
    <meta property="og:description" content="Escostores Agent Portal - Professional data bundle management platform">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Escostores Agent Portal">
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Dark Theme CSS -->
    <link rel="stylesheet" href="assets/css/dark-theme.css">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            500: '#0ea5e9',
                            600: '#0284c7',
                            700: '#0369a1',
                            900: '#0c4a6e'
                        },
                        accent: {
                            50: '#fdf4ff',
                            100: '#fae8ff',
                            500: '#a855f7',
                            600: '#9333ea',
                            700: '#7c3aed'
                        }
                    },
                    fontFamily: {
                        'inter': ['Inter', 'sans-serif']
                    }
                }
            }
        }
    </script>
    
    <style>
        body { font-family: 'Inter', sans-serif; }
        .glass-effect { backdrop-filter: blur(10px); background: rgba(255, 255, 255, 0.1); }
        .gradient-bg { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); }
        .card-hover { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .card-hover:hover { transform: translateY(-2px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04); }
        
        /* Notification Bell Animation */
        .notification-bell {
            animation: none;
            transition: all 0.3s ease;
        }
        
        .notification-bell.has-notifications {
            animation: shake 0.5s ease-in-out 3;
        }
        
        .notification-bell:hover {
            transform: scale(1.1);
        }
        
        .notification-bell:active {
            transform: scale(0.95);
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-2px); }
            75% { transform: translateX(2px); }
        }
        
        /* Notification badge pulse animation */
        .notification-badge {
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.7; }
        }
        
        /* Mobile notification dropdown */
        @media (max-width: 768px) {
            #mobileNotificationDropdown {
                backdrop-filter: blur(8px);
            }
            
            /* Mobile header actions styling */
            .mobile-header-actions {
                gap: 8px;
            }
            
            /* Mobile notification modal styling */
            #mobileNotificationDropdown .fixed {
                border-radius: 12px;
                max-height: calc(100vh - 160px);
                min-height: 300px;
            }
            
            #mobileNotificationDropdown .flex-1 {
                max-height: calc(100vh - 240px);
            }
            
            /* Clean notification items with proper padding */
            #mobileNotificationDropdown .px-6 {
                padding-left: 24px;
                padding-right: 24px;
            }
            
            #mobileNotificationDropdown .py-4 {
                padding-top: 16px;
                padding-bottom: 16px;
            }
            
            #mobileNotificationDropdown .py-12 {
                padding-top: 48px;
                padding-bottom: 48px;
            }
            
            /* Touch-friendly buttons */
            #mobileNotificationDropdown button {
                min-height: 44px;
                min-width: 44px;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            
            /* Hide desktop notification dropdown on mobile */
            #notificationDropdown {
                display: none !important;
            }
        }
        
        /* Enhanced notification styling */
        #notificationDropdown, #mobileNotificationDropdown {
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.05);
        }
        
        /* Desktop notification dropdown enhancements */
        @media (min-width: 769px) {
            #notificationDropdown {
                box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25), 0 0 0 1px rgba(255, 255, 255, 0.05);
                border-radius: 16px;
            }
        }
        
        /* Tablet responsiveness */
        @media (max-width: 1024px) and (min-width: 769px) {
            #notificationDropdown {
                width: 320px;
                right: -10px;
            }
        }
        
        /* Line clamp for text truncation */
        .line-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        .floating-action { position: fixed; bottom: 2rem; right: 2rem; z-index: 50; }
        .mobile-optimized { padding: 1rem; }
        @media (min-width: 768px) { .mobile-optimized { padding: 2rem; } }
    </style>
</head>

<body class="bg-slate-900 dark min-h-screen">
    <!-- Mobile-First Header -->
    <header class="bg-slate-700/95 backdrop-blur-md border-b border-slate-600/50 sticky top-0 z-40">
        <div class="mobile-optimized">
            <div class="flex items-center justify-between">
                <!-- Logo & Title -->
                <a href="?page=dashboard" class="flex items-center space-x-3 hover:opacity-80 transition-opacity">
                    <div class="w-10 h-10 bg-gradient-to-r from-primary-500 to-accent-500 rounded-xl flex items-center justify-center shadow-lg">
                        <i class="fas <?php echo $role === 'super_agent' ? 'fa-bolt' : 'fa-user-tie'; ?> text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-lg font-bold text-white">Escostores</h1>
                        <p class="text-xs text-gray-300"><?php echo ucfirst(str_replace('_', ' ', $role)); ?></p>
                    </div>
                </a>
                
                <!-- Mobile Header Actions -->
                <div class="flex items-center space-x-2 md:hidden mobile-header-actions">
                    <!-- Mobile Notification Bell -->
                    <div class="relative">
                        <button onclick="toggleMobileNotifications()" class="relative p-2 text-gray-300 hover:text-white transition-colors notification-bell <?php echo $unreadCount > 0 ? 'has-notifications' : ''; ?>">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unreadCount > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center font-medium notification-badge">
                                <?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?>
                            </span>
                            <?php endif; ?>
                        </button>
                    </div>
                    
                    <!-- Mobile Menu Button -->
                    <button id="mobileMenuBtn" onclick="toggleMobileMenu()" class="p-2 rounded-lg text-gray-300 hover:bg-gray-700 transition-colors">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                </div>
                
                <!-- Desktop Actions -->
                <div class="hidden md:flex items-center space-x-3">
                    <div class="text-right">
                        <p class="text-sm font-medium text-white"><?php echo $username; ?></p>
                        <p class="text-xs text-gray-300">Balance: <span class="font-semibold text-green-400"><?php echo number_format($balance, 2); ?> GHS</span></p>
                    </div>
                    
                    <!-- Notification Bell -->
                    <div class="relative">
                        <button onclick="toggleNotifications()" class="relative p-2 text-gray-300 hover:text-white transition-colors notification-bell <?php echo $unreadCount > 0 ? 'has-notifications' : ''; ?>">
                            <i class="fas fa-bell text-lg"></i>
                            <?php if ($unreadCount > 0): ?>
                            <span class="absolute -top-1 -right-1 bg-red-500 text-white text-xs rounded-full h-5 w-5 flex items-center justify-center font-medium notification-badge">
                                <?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?>
                            </span>
                            <?php endif; ?>
                        </button>
                        
                        <!-- Notification Dropdown -->
                        <div id="notificationDropdown" class="hidden absolute right-0 mt-2 w-80 sm:w-72 md:w-80 bg-[#1f2937] rounded-2xl shadow-2xl border border-gray-700 z-50 max-h-96 overflow-hidden backdrop-blur-sm">
                            <!-- Header -->
                            <div class="px-6 py-5 bg-gradient-to-r from-gray-800 to-gray-700 border-b border-gray-600">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center space-x-3">
                                        <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                                            <i class="fas fa-bell text-white text-sm"></i>
                                        </div>
                                        <h3 class="text-lg font-semibold text-white">Notifications</h3>
                                    </div>
                                    <button onclick="toggleNotifications()" class="p-2 text-gray-400 hover:text-white rounded-full hover:bg-gray-600 hover:shadow-md transition-all">
                                        <i class="fas fa-times text-sm"></i>
                                    </button>
                                </div>
                            </div>
                            
                            <!-- Notifications List -->
                            <div class="max-h-64 overflow-y-auto">
                                <?php if (empty($notifications)): ?>
                                <div class="px-6 py-12 text-center">
                                    <div class="w-16 h-16 bg-gradient-to-r from-gray-700 to-gray-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                        <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                                    </div>
                                    <p class="text-sm text-gray-300 font-medium">No notifications</p>
                                    <p class="text-xs text-gray-400 mt-1">You're all caught up!</p>
                                </div>
                                <?php else: ?>
                                    <div class="px-6 py-2">
                                        <?php foreach ($notifications as $notification): ?>
                                        <div class="py-4 border-b border-gray-600 last:border-b-0 hover:bg-gradient-to-r hover:from-gray-700 hover:to-gray-600 transition-all duration-200">
                                            <div class="flex items-start justify-between">
                                                <div class="flex-1 min-w-0 pr-4">
                                                    <div class="flex items-center space-x-2 mb-1">
                                                        <div class="w-2 h-2 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full"></div>
                                                        <h4 class="text-sm font-semibold text-white"><?php echo htmlspecialchars($notification['title']); ?></h4>
                                                    </div>
                                                    <p class="text-sm text-gray-300 mb-2 leading-relaxed"><?php echo htmlspecialchars(substr($notification['message'], 0, 80)) . (strlen($notification['message']) > 80 ? '...' : ''); ?></p>
                                                    <p class="text-xs text-gray-400 flex items-center">
                                                        <i class="fas fa-clock mr-1"></i><?php echo date('M j, g:i A', strtotime($notification['created_at'])); ?>
                                                    </p>
                                                </div>
                                                <form method="POST" class="flex-shrink-0 notification-form">
                                                    <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                                    <button type="submit" name="mark_notification_read" class="p-2 text-gray-400 hover:text-white transition-all duration-200 rounded-full hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-600 hover:shadow-lg transform hover:scale-105">
                                                        <i class="fas fa-check text-sm"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <!-- Mark All Read Button -->
                                    <?php if ($unreadCount > 0): ?>
                                    <div class="px-6 py-3 border-t border-gray-600 bg-gradient-to-r from-gray-800 to-gray-700">
                                        <form method="POST" class="notification-form">
                                            <button type="submit" name="mark_all_read" class="w-full py-2 px-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl text-sm font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                                <i class="fas fa-check-double mr-2"></i>Mark All Read
                                            </button>
                                        </form>
                                    </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Professional Navigation -->
                    <nav class="flex items-center space-x-1">
                        <a href="?page=dashboard" class="px-3 py-2 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-home mr-2"></i>Dashboard
                        </a>
                        <a href="?page=profile" class="px-3 py-2 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-user mr-2"></i>Profile
                        </a>
                        <a href="?page=balance_history" class="px-3 py-2 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-chart-line mr-2"></i>History
                        </a>
                        <a href="?page=api_keys" class="px-3 py-2 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-code mr-2"></i>API
                        </a>
                        <div class="h-6 w-px bg-gray-600 mx-2"></div>
                        <button onclick="startTopUp()" class="px-3 py-2 bg-primary-500 text-white rounded-lg text-sm font-medium hover:bg-primary-600 transition-colors">
                            <i class="fas fa-wallet mr-2"></i>Top Up
                        </button>
                        <a href="logout.php" class="px-3 py-2 text-gray-300 hover:text-white hover:bg-red-500/20 rounded-lg text-sm font-medium transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i>Logout
                        </a>
                    </nav>
                </div>
            </div>
            
            <!-- Mobile Menu -->
            <div id="mobileMenu" class="md:hidden hidden mt-4 bg-[#1f2937] rounded-xl shadow-lg border border-gray-700">
                <div class="p-4">
                    <!-- User Info -->
                    <div class="p-4 bg-gray-800/50 rounded-lg mb-4">
                        <p class="font-medium text-white"><?php echo $username; ?></p>
                        <p class="text-sm text-gray-300">Balance: <span class="text-green-400 font-semibold"><?php echo number_format($balance, 2); ?> GHS</span></p>
                    </div>
                    
                    <!-- Navigation Links -->
                    <nav class="space-y-2">
                        <a href="?page=dashboard" class="flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg transition-colors">
                            <i class="fas fa-home mr-3 w-5"></i>Dashboard
                        </a>
                        <a href="?page=profile" class="flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg transition-colors">
                            <i class="fas fa-user mr-3 w-5"></i>Profile
                        </a>
                        <a href="?page=balance_history" class="flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg transition-colors">
                            <i class="fas fa-chart-line mr-3 w-5"></i>Balance History
                        </a>
                        <a href="?page=api_keys" class="flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg transition-colors">
                            <i class="fas fa-code mr-3 w-5"></i>API Keys
                        </a>
                        <a href="?page=change_password" class="flex items-center px-4 py-3 text-gray-300 hover:text-white hover:bg-gray-700/50 rounded-lg transition-colors">
                            <i class="fas fa-key mr-3 w-5"></i>Change Password
                        </a>
                    </nav>
                    
                    <!-- Action Buttons -->
                    <div class="mt-6 pt-4 border-t border-gray-600 space-y-3">
                        <button onclick="startTopUp()" class="w-full flex items-center justify-center px-4 py-3 bg-primary-500 text-white rounded-lg font-medium hover:bg-primary-600 transition-colors">
                            <i class="fas fa-wallet mr-2"></i>Top Up Balance
                        </button>
                        <a href="logout.php" class="w-full flex items-center justify-center px-4 py-3 text-gray-300 hover:text-white hover:bg-red-500/20 rounded-lg font-medium transition-colors">
                            <i class="fas fa-sign-out-alt mr-2"></i>Logout
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Notification Modal -->
        <div id="mobileNotificationDropdown" class="md:hidden hidden fixed inset-0 bg-black bg-opacity-60 z-50">
            <div class="fixed inset-x-4 top-20 bottom-20 bg-[#1f2937] rounded-2xl shadow-2xl border border-gray-700 overflow-hidden backdrop-blur-sm">
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-5 bg-gradient-to-r from-gray-800 to-gray-700 border-b border-gray-600">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full flex items-center justify-center">
                            <i class="fas fa-bell text-white text-sm"></i>
                        </div>
                        <h3 class="text-lg font-semibold text-white">Notifications</h3>
                    </div>
                    <button onclick="toggleMobileNotifications()" class="p-2 text-gray-400 hover:text-white rounded-full hover:bg-gray-600 hover:shadow-md transition-all">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <!-- Notifications List -->
                <div class="flex-1 overflow-y-auto">
                    <?php if (empty($notifications)): ?>
                    <div class="px-6 py-16 text-center">
                        <div class="w-20 h-20 bg-gradient-to-r from-gray-700 to-gray-600 rounded-full flex items-center justify-center mx-auto mb-4">
                            <i class="fas fa-bell-slash text-3xl text-gray-400"></i>
                        </div>
                        <p class="text-base text-gray-300 font-medium">No notifications</p>
                        <p class="text-sm text-gray-400 mt-1">You're all caught up!</p>
                    </div>
                    <?php else: ?>
                        <div class="px-6 py-4">
                            <?php foreach ($notifications as $notification): ?>
                            <div class="py-4 border-b border-gray-600 last:border-b-0 hover:bg-gradient-to-r hover:from-gray-700 hover:to-gray-600 transition-all duration-200">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0 pr-4">
                                        <div class="flex items-center space-x-2 mb-2">
                                            <div class="w-2 h-2 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full"></div>
                                            <h4 class="text-base font-semibold text-white"><?php echo htmlspecialchars($notification['title']); ?></h4>
                                        </div>
                                        <p class="text-sm text-gray-300 mb-3 leading-relaxed"><?php echo htmlspecialchars($notification['message']); ?></p>
                                        <p class="text-xs text-gray-400 flex items-center">
                                            <i class="fas fa-clock mr-1"></i><?php echo date('M j, g:i A', strtotime($notification['created_at'])); ?>
                                        </p>
                                    </div>
                                    <form method="POST" class="flex-shrink-0">
                                        <input type="hidden" name="notification_id" value="<?php echo $notification['id']; ?>">
                                        <button type="submit" name="mark_notification_read" class="p-3 text-gray-400 hover:text-white transition-all duration-200 rounded-full hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-600 hover:shadow-lg transform hover:scale-105">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Mark All Read Button -->
                        <?php if ($unreadCount > 0): ?>
                        <div class="px-6 py-4 border-t border-gray-600 bg-gradient-to-r from-gray-800 to-gray-700">
                            <form method="POST">
                                <button type="submit" name="mark_all_read" class="w-full py-3 px-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl text-sm font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                    <i class="fas fa-check-double mr-2"></i>Mark All Read
                                </button>
                            </form>
                        </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main class="mobile-optimized max-w-6xl mx-auto bg-slate-900">

    <script>
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        function toggleMobileNotifications() {
            const dropdown = document.getElementById('mobileNotificationDropdown');
            dropdown.classList.toggle('hidden');
        }
        
        function toggleMobileMenu() {
            const mobileMenu = document.getElementById('mobileMenu');
            if (mobileMenu) {
                // Toggle the hidden class (Tailwind CSS)
                mobileMenu.classList.toggle('hidden');
                
                // Also toggle aria attributes for accessibility
                const isHidden = mobileMenu.classList.contains('hidden');
                mobileMenu.setAttribute('aria-hidden', isHidden);
                
                // Update button icon
                const mobileMenuBtn = document.getElementById('mobileMenuBtn');
                if (mobileMenuBtn) {
                    const icon = mobileMenuBtn.querySelector('i');
                    if (icon) {
                        if (isHidden) {
                            icon.className = 'fas fa-bars text-lg';
                        } else {
                            icon.className = 'fas fa-times text-lg';
                        }
                    }
                }
            }
        }
        
        // Ensure mobile menu is properly initialized
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            
            if (mobileMenuBtn && mobileMenu) {
                // Ensure menu starts as hidden
                mobileMenu.classList.add('hidden');
                mobileMenu.setAttribute('aria-hidden', 'true');
                
                // Attach click event listener
                mobileMenuBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    toggleMobileMenu();
                });
                
                // Close menu when clicking outside
                document.addEventListener('click', function(e) {
                    if (mobileMenu && !mobileMenu.contains(e.target) && 
                        mobileMenuBtn && !mobileMenuBtn.contains(e.target)) {
                        if (!mobileMenu.classList.contains('hidden')) {
                            mobileMenu.classList.add('hidden');
                            mobileMenu.setAttribute('aria-hidden', 'true');
                            const icon = mobileMenuBtn.querySelector('i');
                            if (icon) {
                                icon.className = 'fas fa-bars text-lg';
                            }
                        }
                    }
                });
            }
        });
        
        // Handle notification form submissions with AJAX
        function handleHeaderNotificationFormSubmission(form) {
            const formData = new FormData(form);
            const notificationId = formData.get('notification_id');
            const isMarkAllRead = form.querySelector('button[name="mark_all_read"]');
            
            // Show loading state
            const submitButton = form.querySelector('button[type="submit"]');
            const originalContent = submitButton.innerHTML;
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
            submitButton.disabled = true;
            
            // Prepare request data
            const requestData = {
                action: isMarkAllRead ? 'mark_all_read' : 'mark_read',
                notification_id: notificationId
            };
            
            // Submit to AJAX endpoint
            fetch('../api/update_notification.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(requestData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update notification count in UI
                    updateHeaderNotificationCount(data.unread_count);
                    
                    // Update notification dropdown with fresh data
                    updateHeaderNotificationList(data.notifications);
                    
                    // Show success message
                    showHeaderNotificationToast('success', data.message);
                } else {
                    throw new Error(data.message || 'Failed to update notification');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showHeaderNotificationToast('error', 'Failed to update notification. Please try again.');
            })
            .finally(() => {
                // Restore button state
                submitButton.innerHTML = originalContent;
                submitButton.disabled = false;
            });
        }
        
        // Update notification count in header UI
        function updateHeaderNotificationCount(count) {
            const notificationBells = document.querySelectorAll('.notification-bell');
            const notificationBadges = document.querySelectorAll('.notification-badge');
            
            notificationBells.forEach(bell => {
                if (count > 0) {
                    bell.classList.add('has-notifications');
                } else {
                    bell.classList.remove('has-notifications');
                }
            });
            
            notificationBadges.forEach(badge => {
                if (count > 0) {
                    badge.textContent = count > 9 ? '9+' : count;
                    badge.style.display = 'flex';
                } else {
                    badge.style.display = 'none';
                }
            });
        }
        
        // Update notification list in header dropdown with fresh data
        function updateHeaderNotificationList(notifications) {
            const notificationDropdown = document.getElementById('notificationDropdown');
            const mobileNotificationDropdown = document.getElementById('mobileNotificationDropdown');
            
            if (!notificationDropdown && !mobileNotificationDropdown) return;
            
            const updateDropdown = (dropdown) => {
                if (!dropdown) return;
                
                const notificationsList = dropdown.querySelector('.max-h-64, .max-h-80');
                if (!notificationsList) return;
                
                if (notifications.length === 0) {
                    notificationsList.innerHTML = `
                        <div class="px-6 py-12 text-center">
                            <div class="w-16 h-16 bg-gradient-to-r from-gray-700 to-gray-600 rounded-full flex items-center justify-center mx-auto mb-4">
                                <i class="fas fa-bell-slash text-2xl text-gray-400"></i>
                            </div>
                            <p class="text-sm text-gray-300 font-medium">No notifications</p>
                            <p class="text-xs text-gray-400 mt-1">You're all caught up!</p>
                        </div>
                    `;
                } else {
                    let notificationsHTML = '<div class="px-6 py-2">';
                    notifications.forEach(notification => {
                        notificationsHTML += `
                            <div class="py-4 border-b border-gray-600 last:border-b-0 hover:bg-gradient-to-r hover:from-gray-700 hover:to-gray-600 transition-all duration-200">
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0 pr-4">
                                        <div class="flex items-center space-x-2 mb-1">
                                            <div class="w-2 h-2 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-full"></div>
                                            <h4 class="text-sm font-semibold text-white">${escapeHtml(notification.title)}</h4>
                                        </div>
                                        <p class="text-sm text-gray-300 mb-2 leading-relaxed">${escapeHtml(notification.message.length > 80 ? notification.message.substring(0, 80) + '...' : notification.message)}</p>
                                        <p class="text-xs text-gray-400 flex items-center">
                                            <i class="fas fa-clock mr-1"></i>${formatDate(notification.created_at)}
                                        </p>
                                    </div>
                                    <form method="POST" class="flex-shrink-0 notification-form">
                                        <input type="hidden" name="notification_id" value="${notification.id}">
                                        <button type="submit" name="mark_notification_read" class="p-2 text-gray-400 hover:text-white transition-all duration-200 rounded-full hover:bg-gradient-to-r hover:from-green-500 hover:to-emerald-600 hover:shadow-lg transform hover:scale-105">
                                            <i class="fas fa-check text-sm"></i>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        `;
                    });
                    notificationsHTML += '</div>';
                    
                    // Add mark all read button if there are notifications
                    if (notifications.length > 0) {
                        notificationsHTML += `
                            <div class="px-6 py-3 border-t border-gray-600 bg-gradient-to-r from-gray-800 to-gray-700">
                                <form method="POST" class="notification-form">
                                    <button type="submit" name="mark_all_read" class="w-full py-2 px-4 bg-gradient-to-r from-blue-500 to-indigo-600 text-white rounded-xl text-sm font-semibold hover:from-blue-600 hover:to-indigo-700 transition-all duration-200 shadow-lg hover:shadow-xl transform hover:scale-105">
                                        <i class="fas fa-check-double mr-2"></i>Mark All Read
                                    </button>
                                </form>
                            </div>
                        `;
                    }
                    
                    notificationsList.innerHTML = notificationsHTML;
                }
            };
            
            updateDropdown(notificationDropdown);
            updateDropdown(mobileNotificationDropdown);
            
            // Re-attach event listeners to new forms
            attachHeaderNotificationFormListeners();
        }
        
        // Helper functions for header
        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = text;
            return div.innerHTML;
        }
        
        function formatDate(dateString) {
            const date = new Date(dateString);
            return date.toLocaleDateString('en-US', { 
                month: 'short', 
                day: 'numeric', 
                hour: 'numeric', 
                minute: '2-digit',
                hour12: true 
            });
        }
        
        // Attach event listeners to header notification forms
        function attachHeaderNotificationFormListeners() {
            const notificationForms = document.querySelectorAll('.notification-form');
            notificationForms.forEach(form => {
                if (form.querySelector('input[name="notification_id"]') || form.querySelector('button[name="mark_all_read"]')) {
                    // Remove existing listeners to prevent duplicates
                    form.removeEventListener('submit', handleHeaderNotificationFormSubmission);
                    form.addEventListener('submit', function(e) {
                        e.preventDefault();
                        handleHeaderNotificationFormSubmission(this);
                    });
                }
            });
        }
        
        // Show notification toast in header
        function showHeaderNotificationToast(type, message) {
            const toast = document.createElement('div');
            toast.className = `fixed top-4 right-4 z-50 p-4 rounded-lg shadow-lg transition-all duration-300 ${
                type === 'success' ? 'bg-green-500 text-white' : 'bg-red-500 text-white'
            }`;
            toast.innerHTML = `
                <div class="flex items-center space-x-2">
                    <i class="fas ${type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'}"></i>
                    <span>${message}</span>
                </div>
            `;
            
            document.body.appendChild(toast);
            
            // Auto remove after 3 seconds
            setTimeout(() => {
                toast.style.opacity = '0';
                setTimeout(() => {
                    if (document.body.contains(toast)) {
                        document.body.removeChild(toast);
                    }
                }, 300);
            }, 3000);
        }
        
        // Initialize header notification listeners
        document.addEventListener('DOMContentLoaded', function() {
            attachHeaderNotificationFormListeners();
        });
    </script>

