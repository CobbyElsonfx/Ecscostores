<?php
// Admin Header Component
if (!isset($page_title)) {
    $page_title = 'Admin Dashboard';
}
if (!isset($page_description)) {
    $page_description = 'Escostores Admin Panel';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> - Escostores Admin</title>
    <meta name="description" content="<?= htmlspecialchars($page_description) ?> - Escostores Admin Panel">
    <meta name="keywords" content="escostores admin, admin panel, data bundle management, agent management, order management, escostores dashboard">
    <meta name="author" content="Escostores">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#1f2937">
    
    <meta property="og:title" content="<?= htmlspecialchars($page_title) ?> - Escostores Admin">
    <meta property="og:description" content="Escostores Admin Panel - Manage your data bundle platform">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Escostores Admin">
    
    <!-- Tailwind CSS with Dark Theme Configuration -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- jQuery (Local) -->
    <script src="../assets/js/jquery.min.js"></script>
    
    <!-- DataTables CSS and JS (with fallback) -->
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css" onerror="this.onerror=null;this.href='../assets/css/datatables.css';">
    <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.13.7/css/dataTables.tailwindcss.min.css">
    <script src="https://cdn.datatables.net/1.13.7/js/jquery.dataTables.min.js" onerror="this.onerror=null;this.src='../assets/js/datatables.min.js';"></script>
    <script src="https://cdn.datatables.net/1.13.7/js/dataTables.tailwindcss.min.js" onerror="this.onerror=null;console.log('DataTables Tailwind plugin failed to load');"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        // Dark Theme Color Palette
                        'dark': {
                            'primary': '#111827',      // Main background
                            'secondary': '#1f2937',    // Card backgrounds
                            'tertiary': '#374151',     // Input backgrounds
                            'quaternary': '#4b5563',   // Borders
                            'quinary': '#6b7280',      // Muted text
                        },
                        'text': {
                            'primary': '#f9fafb',      // Main text
                            'secondary': '#e5e7eb',    // Secondary text
                            'muted': '#d1d5db',        // Muted text
                            'disabled': '#9ca3af',     // Disabled text
                        },
                        'accent': {
                            'blue': '#3b82f6',         // Primary accent
                            'green': '#10b981',        // Success
                            'red': '#ef4444',          // Error
                            'yellow': '#f59e0b',       // Warning
                            'purple': '#8b5cf6',       // Secondary accent
                        }
                    },
                    backgroundColor: {
                        'dark-primary': '#111827',
                        'dark-secondary': '#1f2937',
                        'dark-tertiary': '#374151',
                        'dark-quaternary': '#4b5563',
                    },
                    textColor: {
                        'dark-primary': '#f9fafb',
                        'dark-secondary': '#e5e7eb',
                        'dark-muted': '#d1d5db',
                        'dark-disabled': '#9ca3af',
                    },
                    borderColor: {
                        'dark-primary': '#374151',
                        'dark-secondary': '#4b5563',
                        'dark-tertiary': '#6b7280',
                    }
                }
            }
        }
    </script>
    
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Admin Styles -->
    <style>
        /* Dark Theme Utility Classes */
        .dark-theme {
            background-color: #111827 !important;
            color: #f9fafb !important;
        }
        
        .dark-card {
            background-color: #1f2937 !important;
            border: 1px solid #374151 !important;
        }
        
        .dark-input {
            background-color: #374151 !important;
            border-color: #4b5563 !important;
            color: #f9fafb !important;
        }
        
        .dark-input:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }
        
        .dark-text-primary {
            color: #f9fafb !important;
        }
        
        .dark-text-secondary {
            color: #e5e7eb !important;
        }
        
        .dark-text-muted {
            color: #d1d5db !important;
        }
        
        .dark-border {
            border-color: #374151 !important;
        }
        
        .dark-border-secondary {
            border-color: #4b5563 !important;
        }
        
        /* Override Tailwind classes for dark theme */
        .bg-white {
            background-color: #1f2937 !important;
        }
        
        .bg-gray-50 {
            background-color: #111827 !important;
        }
        
        .text-gray-900 {
            color: #f9fafb !important;
        }
        
        .text-gray-700 {
            color: #e5e7eb !important;
        }
        
        .text-gray-600 {
            color: #d1d5db !important;
        }
        
        .text-gray-500 {
            color: #9ca3af !important;
        }
        
        .border-gray-300 {
            border-color: #4b5563 !important;
        }
        
        .border-gray-200 {
            border-color: #374151 !important;
        }
        
        /* Form elements dark theme */
        input, select, textarea {
            background-color: #374151 !important;
            border-color: #4b5563 !important;
            color: #f9fafb !important;
        }
        
        input:focus, select:focus, textarea:focus {
            border-color: #3b82f6 !important;
            box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1) !important;
        }
        
        /* Status badges dark theme */
        .bg-green-100 {
            background-color: rgba(16, 185, 129, 0.2) !important;
            color: #6ee7b7 !important;
        }
        
        .bg-red-100 {
            background-color: rgba(239, 68, 68, 0.2) !important;
            color: #fca5a5 !important;
        }
        
        .text-green-800 {
            color: #6ee7b7 !important;
        }
        
        .text-red-800 {
            color: #fca5a5 !important;
        }
        
        .sidebar-blur {
            backdrop-filter: blur(10px);
            background: rgba(15, 23, 42, 0.95);
        }
        
        .sidebar-nav-item {
            position: relative;
            transition: all 0.3s ease;
        }
        
        .sidebar-nav-item:hover {
            transform: translateX(2px);
        }
        
        .sidebar-nav-item.active::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 3px;
            background: linear-gradient(to bottom, #3b82f6, #8b5cf6);
            border-radius: 0 2px 2px 0;
        }
        
        .sidebar-toggle {
            display: none;
            position: fixed;
            top: 20px;
            left: 20px;
            z-index: 50;
            background: rgba(15, 23, 42, 0.9);
            color: white;
            border: none;
            padding: 10px;
            border-radius: 8px;
            cursor: pointer;
            backdrop-filter: blur(10px);
        }
        
        .main-content {
            margin-left: 16rem;
            transition: margin-left 0.3s ease;
        }
        
        .sidebar {
            transition: transform 0.3s ease;
        }
        
        .sidebar.hidden {
            transform: translateX(-100%);
        }
        
        .main-content.expanded {
            margin-left: 0;
        }
        
        /* Responsive adjustments */
        @media (max-width: 1024px) {
            .sidebar {
                position: fixed;
                z-index: 45;
            }
            .main-content {
                margin-left: 0;
            }
            .sidebar-toggle {
                display: block;
            }
        }
        
        /* Custom scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            width: 4px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-track {
            background: rgba(255, 255, 255, 0.1);
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.3);
            border-radius: 2px;
        }
        
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.5);
        }
        
        /* Dropdown Styles */
        .dropdown-group {
            position: relative;
        }
        
        .dropdown-content {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease-out;
        }
        
        .dropdown-content.show {
            max-height: 500px;
            transition: max-height 0.3s ease-in;
            overflow-y: auto;
            overflow-x: hidden;
        }
        
        .dropdown-content.hidden {
            max-height: 0;
        }
        
        /* Ensure dropdown items are visible */
        .dropdown-content a {
            font-size: 0.75rem;
            padding: 0.5rem 0.75rem;
            white-space: nowrap;
            min-height: 2.5rem;
        }
        
        .dropdown-content a:hover {
            background-color: rgba(55, 65, 81, 0.2) !important;
        }
        
        .dropdown-chevron {
            transition: transform 0.3s ease;
        }
        
        .dropdown-chevron.rotated {
            transform: rotate(180deg);
        }
        
        /* Dropdown button hover effects */
        .dropdown-group button:hover {
            background-color: rgba(55, 65, 81, 0.3) !important;
        }
    </style>
</head>

<body class="bg-slate-900 min-h-screen">
    <!-- Sidebar Toggle Button -->
    <button onclick="toggleSidebar()" class="sidebar-toggle" id="sidebarToggle">
        <i class="fas fa-bars"></i>
    </button>

    <!-- Sidebar -->
    <div class="sidebar fixed left-0 top-0 h-screen w-64 sidebar-blur border-r border-gray-200 z-40 flex flex-col" id="sidebar">
        <!-- Header Section -->
        <div class="p-6 flex-shrink-0">
            <!-- Close Button -->
            <button onclick="toggleSidebar()" class="absolute top-4 right-4 text-gray-400 hover:text-white transition-colors">
                <i class="fas fa-times text-lg"></i>
            </button>
            
            <!-- Logo -->
            <div class="flex items-center space-x-3 mb-6">
                <div class="w-8 h-8 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                    <i class="fas fa-shield-alt text-white text-sm"></i>
                </div>
                <div>
                    <h1 class="text-lg font-bold text-gray-200">Admin Panel</h1>
                    <p class="text-xs text-gray-400">Escostores</p>
                </div>
            </div>

            <!-- Admin Info -->
            <div class="bg-gradient-to-r from-blue-600/20 to-purple-600/20 border border-blue-500/30 rounded-lg p-3 mb-4 text-white">
                <div class="flex items-center space-x-3">
                    <div class="w-8 h-8 bg-blue-500 rounded-full flex items-center justify-center">
                        <i class="fas fa-user text-white text-sm"></i>
                    </div>
                    <div>
                        <p class="text-sm font-medium"><?= htmlspecialchars($_SESSION['admin_username'] ?? 'Admin') ?></p>
                        <p class="text-xs text-blue-300">Administrator</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation -->
        <div class="flex-1 overflow-y-auto px-4 custom-scrollbar pb-4">
            <nav class="space-y-1 pb-4">
                <!-- Dashboard -->
                <a href="index.php" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-tachometer-alt w-4 text-sm"></i>
                    <span class="text-sm font-medium">Dashboard</span>
                </a>
                
                <!-- Orders & Analytics Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('orders-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-chart-line w-4 text-sm"></i>
                            <span class="text-sm font-medium">Orders & Analytics</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="orders-chevron"></i>
                    </button>
                    <div id="orders-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=orders" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-clipboard-list w-3 text-xs"></i>
                            <span class="text-xs font-medium">Order Processing</span>
                        </a>
                        <a href="index.php?page=analytics" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-chart-pie w-3 text-xs"></i>
                            <span class="text-xs font-medium">Revenue Analytics</span>
                        </a>
                    </div>
                </div>

                <!-- Transactions Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('transactions-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-exchange-alt w-4 text-sm"></i>
                            <span class="text-sm font-medium">Transactions</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="transactions-chevron"></i>
                    </button>
                    <div id="transactions-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=balance_history" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-history w-3 text-xs"></i>
                            <span class="text-xs font-medium">Transaction History</span>
                        </a>
                        <a href="index.php?page=deposits" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-database w-3 text-xs"></i>
                            <span class="text-xs font-medium">Agent Transactions</span>
                        </a>
                    </div>
                </div>

                <!-- Services Management -->
                <a href="index.php?page=services_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-th-large w-4 text-sm"></i>
                    <span class="text-sm font-medium">Services Management</span>
                </a>

                <!-- WAEC Management -->
                <a href="index.php?page=waec_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-graduation-cap w-4 text-sm"></i>
                    <span class="text-sm font-medium">WAEC Pins Management</span>
                </a>

                <!-- WAEC Orders History -->
                <a href="index.php?page=waec_orders_history" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-history w-4 text-sm"></i>
                    <span class="text-sm font-medium">WAEC Orders History</span>
                </a>

                <!-- DSTV Orders History -->
                <a href="index.php?page=dstv_orders_history" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-tv w-4 text-sm"></i>
                    <span class="text-sm font-medium">DSTV Orders History</span>
                </a>

                <!-- DSTV Packages Management -->
                <a href="index.php?page=dstv_packages_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-cog w-4 text-sm"></i>
                    <span class="text-sm font-medium">DSTV Packages</span>
                </a>

                <!-- Subscription Orders (Unified) -->
                <a href="index.php?page=subscription_orders_unified" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-box-open w-4 text-sm"></i>
                    <span class="text-sm font-medium">Subscription Orders</span>
                </a>

                <!-- Subscription Credentials -->
                <a href="index.php?page=subscription_credentials_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-key w-4 text-sm"></i>
                    <span class="text-sm font-medium">Subscription Credentials</span>
                </a>

                <!-- AFA Management -->
                <a href="index.php?page=afa_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                    <i class="fas fa-user-check w-4 text-sm"></i>
                    <span class="text-sm font-medium">AFA Management</span>
                </a>

                <!-- Configuration Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('config-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-cogs w-4 text-sm"></i>
                            <span class="text-sm font-medium">Configuration</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="config-chevron"></i>
                    </button>
                    <div id="config-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=pricing" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-calculator w-3 text-xs"></i>
                            <span class="text-xs font-medium">Pricing Configuration</span>
                        </a>
                        <a href="index.php?page=payment_config" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-credit-card w-3 text-xs"></i>
                            <span class="text-xs font-medium">Payment Settings</span>
                        </a>
                        <a href="index.php?page=minimum_topup_config" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-coins w-3 text-xs"></i>
                            <span class="text-xs font-medium">Top-up Limits</span>
                        </a>
                        <a href="index.php?page=registration_fees_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-money-bill-wave w-3 text-xs"></i>
                            <span class="text-xs font-medium">Registration Fees</span>
                        </a>
                        <a href="index.php?page=afa_settings" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-cog w-3 text-xs"></i>
                            <span class="text-xs font-medium">AFA Settings</span>
                        </a>
                        <a href="index.php?page=sms_templates" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-comment-sms w-3 text-xs"></i>
                            <span class="text-xs font-medium">SMS Templates</span>
                        </a>
                    </div>
                </div>

                <!-- API Management Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('api-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                    <i class="fas fa-plug w-4 text-sm"></i>
                            <span class="text-sm font-medium">API Management</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="api-chevron"></i>
                    </button>
                    <div id="api-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=api_config" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-plug w-3 text-xs"></i>
                            <span class="text-xs font-medium">API Settings</span>
                        </a>
                        <a href="index.php?page=api_keys" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-key w-3 text-xs"></i>
                            <span class="text-xs font-medium">API Access Keys</span>
                        </a>
                        <a href="index.php?page=api_error_logs" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-bug w-3 text-xs"></i>
                            <span class="text-xs font-medium">System Logs</span>
                        </a>
                        <a href="index.php?page=data_integration" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-exchange-alt w-3 text-xs"></i>
                            <span class="text-xs font-medium">Data Sync</span>
                        </a>
                    </div>
                </div>

                <!-- User Management Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('users-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-users w-4 text-sm"></i>
                            <span class="text-sm font-medium">User Management</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="users-chevron"></i>
                    </button>
                    <div id="users-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=user_activity" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-user-clock w-3 text-xs"></i>
                            <span class="text-xs font-medium">User Sessions</span>
                        </a>
                        <a href="index.php?page=account_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-user-cog w-3 text-xs"></i>
                            <span class="text-xs font-medium">User Accounts</span>
                        </a>
                        <a href="index.php?page=complaints" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-exclamation-triangle w-3 text-xs"></i>
                            <span class="text-xs font-medium">Complaints</span>
                        </a>
                        <a href="index.php?page=pending_registrations_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-hourglass-half w-3 text-xs"></i>
                            <span class="text-xs font-medium">Pending Registrations</span>
                        </a>
                        <a href="index.php?page=password_management" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-shield-alt w-3 text-xs"></i>
                            <span class="text-xs font-medium">Security Settings</span>
                        </a>
                    </div>
                </div>

                <!-- System Dropdown -->
                <div class="dropdown-group">
                    <button onclick="toggleDropdown('system-dropdown')" class="sidebar-nav-item flex items-center justify-between w-full px-3 py-2.5 text-gray-300 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-tools w-4 text-sm"></i>
                            <span class="text-sm font-medium">System</span>
                        </div>
                        <i class="fas fa-chevron-down text-xs transition-transform duration-200" id="system-chevron"></i>
                    </button>
                    <div id="system-dropdown" class="dropdown-content hidden ml-4 mt-1 space-y-1">
                        <a href="index.php?page=notifications" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-bell w-3 text-xs"></i>
                            <span class="text-xs font-medium">Alert Settings</span>
                        </a>
                        <a href="index.php?page=profile" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2 text-gray-400 hover:text-white hover:bg-gray-700/30 rounded-lg transition-all duration-200 group">
                            <i class="fas fa-user-edit w-3 text-xs"></i>
                            <span class="text-xs font-medium">Admin Profile</span>
                        </a>
                    </div>
                </div>
            </nav>
        </div>

        <!-- Footer Section with Logout Button -->
        <div class="p-4 flex-shrink-0 border-t border-gray-700">
            <a href="../logout.php" class="sidebar-nav-item flex items-center space-x-3 px-3 py-2.5 text-red-400 hover:text-white hover:bg-red-600/20 rounded-lg transition-all duration-200 group">
                <i class="fas fa-sign-out-alt w-4 text-sm"></i>
                <span class="text-sm font-medium">Logout</span>
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Page Header -->
        <div class="bg-white shadow-sm border-b border-gray-200">
            <div class="px-6 py-4">
                <div class="flex items-center justify-between">
                    <div>
                        <h1 class="text-2xl font-bold text-gray-900"><?= htmlspecialchars($page_title) ?></h1>
                        <p class="text-gray-600 mt-1"><?= htmlspecialchars($page_description) ?></p>
                    </div>
                    <div class="flex items-center space-x-4">
                        <a href="index.php?page=profile" class="flex items-center space-x-2 px-3 py-2 bg-blue-50 hover:bg-blue-100 rounded-lg transition-colors group">
                            <i class="fas fa-user-circle text-blue-600 group-hover:text-blue-700"></i>
                            <span class="text-sm font-medium text-blue-600 group-hover:text-blue-700">Profile</span>
                        </a>
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-calendar-alt mr-1"></i>
                            <?= date('M j, Y') ?>
                        </div>
                        <div class="text-sm text-gray-500">
                            <i class="fas fa-clock mr-1"></i>
                            <?= date('H:i') ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Page Content -->
        <div class="p-6">

    <!-- JavaScript for Dropdown Functionality -->
    <script>
        // Dropdown toggle functionality
        function toggleDropdown(dropdownId) {
            const dropdown = document.getElementById(dropdownId);
            const chevronId = dropdownId.replace('-dropdown', '-chevron');
            const chevron = document.getElementById(chevronId);
            
            if (dropdown.classList.contains('hidden')) {
                // Close all other dropdowns first
                closeAllDropdowns();
                
                // Open the clicked dropdown
                dropdown.classList.remove('hidden');
                dropdown.classList.add('show');
                chevron.classList.add('rotated');
                
                // Scroll dropdown into view if it's near the bottom
                setTimeout(() => {
                    const dropdownGroup = dropdown.closest('.dropdown-group');
                    if (dropdownGroup) {
                        const rect = dropdownGroup.getBoundingClientRect();
                        const sidebarNav = document.querySelector('.flex-1.overflow-y-auto');
                        if (sidebarNav && rect.bottom > window.innerHeight - 50) {
                            dropdownGroup.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    }
                }, 100);
            } else {
                // Close the dropdown
                dropdown.classList.add('hidden');
                dropdown.classList.remove('show');
                chevron.classList.remove('rotated');
            }
        }
        
        // Close all dropdowns
        function closeAllDropdowns() {
            const dropdowns = document.querySelectorAll('.dropdown-content');
            const chevrons = document.querySelectorAll('[id$="-chevron"]');
            
            dropdowns.forEach(dropdown => {
                dropdown.classList.add('hidden');
                dropdown.classList.remove('show');
            });
            
            chevrons.forEach(chevron => {
                chevron.classList.remove('rotated');
            });
        }
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            if (!event.target.closest('.dropdown-group')) {
                closeAllDropdowns();
            }
        });
        
        // Sidebar toggle functionality
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            const mainContent = document.getElementById('mainContent');
            const sidebarToggle = document.getElementById('sidebarToggle');
            
            if (sidebar.classList.contains('hidden')) {
                sidebar.classList.remove('hidden');
                mainContent.classList.remove('expanded');
            } else {
                sidebar.classList.add('hidden');
                mainContent.classList.add('expanded');
            }
        }
        
        // Auto-close dropdowns on mobile when sidebar is toggled
        function handleMobileSidebar() {
            if (window.innerWidth <= 1024) {
                closeAllDropdowns();
            }
        }
        
        // Listen for window resize
        window.addEventListener('resize', handleMobileSidebar);
        
        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set initial state
            closeAllDropdowns();
        });
    </script>


