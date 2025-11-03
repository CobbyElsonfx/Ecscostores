<?php
// Removed Composer autoload to fix PHP version compatibility
// require_once 'vendor/autoload.php';

// use App\classes\Site;

// Direct database query instead of using Site class
require_once 'config.php';
$sql = "SELECT * FROM `site`";
$result = mysqli_query($conn, $sql);
if ($result) {
    $siteData = mysqli_fetch_assoc($result);
} else {
    // Fallback data if site table doesn't exist
    $siteData = [
        'title' => 'Escostores',
        'footer' => '© 2024 Escostores. All rights reserved.'
    ];
}
$page = explode('/', $_SERVER['PHP_SELF']);
$page = end($page);
$title = '';
if ($page == 'login.php') {
    $title = 'Home';
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <!-- Basic -->
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    <!-- Mobile Metas -->
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

    <!-- Site Metas -->
    <title>Escostores</title>
    <meta name="keywords"
        content="escostores, data bundles, affordable data, mobile data, internet data, data plans, data sellers, Ghana data bundles, MTN data, Telecel data, AirtelTigo data, reliable data delivery">
    <meta name="description"
        content="Escostores - Ghana's leading data bundle provider. Get affordable, reliable data bundles for MTN, Telecel, and AirtelTigo networks. Fast delivery, secure payments, trusted by 25,000+ customers.">
    <meta name="author" content="Escostores">
    <meta name="robots" content="index, follow">
    <meta name="theme-color" content="#3b82f6">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/images/logo.JPG">
    <link rel="shortcut icon" type="image/x-icon" href="assets/images/logo.JPG">
    <link rel="apple-touch-icon" href="assets/images/logo.JPG">
    
    <meta property="og:title" content="<?= $title . ' | Escostores' ?>">
    <meta property="og:description" content="Escostores - Ghana's leading data bundle provider. Fast, reliable data delivery for all networks.">
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="Escostores">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= $title . ' | Escostores' ?>">
    <meta name="twitter:description" content="Escostores - Ghana's leading data bundle provider. Fast, reliable data delivery for all networks.">

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-1983131452016590"
     crossorigin="anonymous"></script>





    <!-- FontAwesome Icons core CSS -->
    <link href="assets/css/font-awesome.min.css" rel="stylesheet">


    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Font Awesome for icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    
    <!-- Dark Theme CSS -->
    <link rel="stylesheet" href="assets/css/dark-theme.css">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Macondo&family=Open+Sans:ital,wght@0,300..800;1,300..800&family=Outfit:wght@100..900&family=Roboto:ital,wght@0,100;0,300;0,400;0,500;0,700;0,900;1,100;1,300;1,400;1,500;1,700;1,900&family=Rubik:ital,wght@0,300..900;1,300..900&display=swap"
        rel="stylesheet">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.css">
        <link rel="stylesheet" type="text/css" href="https://cdn.datatables.net/responsive/3.0.2/css/responsive.dataTables.css">
        
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            200: '#bfdbfe',
                            300: '#93c5fd',
                            400: '#60a5fa',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            800: '#1e40af',
                            900: '#1e3a8a',
                        },
                        accent: {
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
                        mtn: '#FFC107',
                        airtel: '#FF6B35',
                        vodafone: '#E60000',
                        tigo: '#00A651',
                        glo: '#00A651'
                    },
                    fontFamily: {
                        'poppins': ['Poppins', 'sans-serif'],
                        'space': ['Space Grotesk', 'sans-serif'],
                    },
                    animation: {
                        'float': 'float 6s ease-in-out infinite',
                        'glow': 'glow 2s ease-in-out infinite alternate',
                        'slide-up': 'slide-up 0.3s ease-out',
                        'fade-in': 'fade-in 0.5s ease-out',
                    },
                    keyframes: {
                        float: {
                            '0%, 100%': { transform: 'translateY(0px)' },
                            '50%': { transform: 'translateY(-10px)' },
                        },
                        glow: {
                            '0%': { boxShadow: '0 0 20px rgba(14, 165, 233, 0.3)' },
                            '100%': { boxShadow: '0 0 30px rgba(14, 165, 233, 0.6)' },
                        },
                        'slide-up': {
                            '0%': { transform: 'translateY(20px)', opacity: '0' },
                            '100%': { transform: 'translateY(0)', opacity: '1' },
                        },
                        'fade-in': {
                            '0%': { opacity: '0' },
                            '100%': { opacity: '1' },
                        }
                    }
                }
            }
        }
    </script>
    
    <style>
        /* Smooth transitions for navigation */
        .smooth-transition {
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        }
        
        /* Dropdown hover effects */
        .group:hover .group-hover\:opacity-100 {
            opacity: 1 !important;
        }
        
        .group:hover .group-hover\:visible {
            visibility: visible !important;
        }
        
        .group:hover .group-hover\:rotate-180 {
            transform: rotate(180deg) !important;
        }
        
        /* Touch device support for dropdowns */
        @media (hover: none) and (pointer: coarse) {
            .group:focus-within .group-hover\:opacity-100 {
                opacity: 1 !important;
            }
            
            .group:focus-within .group-hover\:visible {
                visibility: visible !important;
            }
            
            .group:focus-within .group-hover\:rotate-180 {
                transform: rotate(180deg) !important;
            }
        }
        
        /* Ensure dropdowns stay open when clicking inside */
        .group .group-hover\:opacity-100:hover {
            opacity: 1 !important;
        }
        
        .group .group-hover\:visible:hover {
            visibility: visible !important;
        }
        
        /* Additional dropdown fixes */
        .group:hover .group-hover\:opacity-100,
        .group:focus-within .group-hover\:opacity-100 {
            opacity: 1 !important;
        }
        
        .group:hover .group-hover\:visible,
        .group:focus-within .group-hover\:visible {
            visibility: visible !important;
        }
m        
        /* Select option styling - make options visible */
        select option {
            background-color: #1e293b !important;
            color: #ffffff !important;
        }
        
        select option:checked {
            background-color: #3b82f6 !important;
            color: #ffffff !important;
        }
        
        select option:hover {
            background-color: #334155 !important;
            color: #ffffff !important;
        }
    </style>
    
 

</head>

<body class="relative min-h-screen dark">
    <!-- Gradient Background -->
    <div class="fixed inset-0 bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 -z-10"></div>
    <div class="fixed inset-0 bg-gradient-to-tr from-blue-900/20 via-purple-900/10 to-slate-900 -z-10"></div>

    <!-- Modern Header -->
    <header class="fixed top-0 left-0 right-0 z-50 bg-gradient-to-br from-blue-900/30 via-purple-900/20 to-orange-900/10 backdrop-blur-md border-b border-slate-600/50">
        <div class="container mx-auto px-4">
            <div class="flex items-center justify-between h-16">
                <!-- Logo -->
                <div class="flex items-center space-x-3">
                    <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                        <i class="fas fa-wifi text-white text-lg"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-bold text-white">Escostores</h1>
                        <p class="text-xs text-slate-300 font-medium">Fast & Reliable Data</p>
                    </div>
                </div>

                <!-- Desktop Navigation -->
                <nav class="hidden md:flex items-center space-x-6">
                    <a href="index.php" class="relative px-2 py-2 text-slate-300 hover:text-blue-400 font-medium smooth-transition">
                        <i class="fas fa-home mr-1"></i>Home
                    </a>
                    
                    <!-- Services Dropdown -->
                    <div class="relative group">
                        <button type="button" class="flex items-center px-2 py-2 text-slate-300 hover:text-purple-400 font-medium smooth-transition focus:outline-none">
                            <i class="fas fa-th-large mr-1"></i>Services
                            <i class="fas fa-chevron-down ml-1 text-xs transition-transform group-hover:rotate-180"></i>
                        </button>
                        <div class="absolute top-full left-0 mt-1 w-56 bg-slate-700 rounded-lg shadow-xl border border-slate-600 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                            <a href="dstv.php" class="block px-4 py-3 text-slate-300 hover:text-white hover:bg-slate-600/50 transition-colors">
                                <i class="fas fa-tv mr-2"></i>DSTV
                            </a>
                            <a href="waec.php" class="block px-4 py-3 text-slate-300 hover:text-white hover:bg-slate-600/50 transition-colors">
                                <i class="fas fa-graduation-cap mr-2"></i>WAEC Checker Pins
                            </a>
                            <a href="services.php" class="block px-4 py-3 text-slate-300 hover:text-white hover:bg-slate-600/50 transition-colors">
                                <i class="fas fa-list mr-2"></i>Subscriptions
                            </a>
                        </div>
                    </div>
                    
                    <a href="public_afa_registration.php" class="relative px-2 py-2 text-slate-300 hover:text-green-400 font-medium smooth-transition">
                        <i class="fas fa-user-plus mr-1"></i>AFA
                    </a>
                    
                    <a href="order-status.php" class="relative px-2 py-2 text-slate-300 hover:text-orange-400 font-medium smooth-transition">
                        <i class="fas fa-box mr-1"></i>Orders Status
                    </a>
                    
                    <!-- Support Dropdown -->
                    <div class="relative group">
                        <button type="button" class="flex items-center px-2 py-2 text-slate-300 hover:text-blue-400 font-medium smooth-transition focus:outline-none">
                            <i class="fas fa-headset mr-1"></i>Support
                            <i class="fas fa-chevron-down ml-1 text-xs transition-transform group-hover:rotate-180"></i>
                        </button>
                        <div class="absolute top-full left-0 mt-1 w-56 bg-slate-700 rounded-lg shadow-xl border border-slate-600 opacity-0 invisible group-hover:opacity-100 group-hover:visible transition-all duration-200 z-50">
                            <a href="complaint.php" class="block px-4 py-3 text-slate-300 hover:text-white hover:bg-slate-600/50 transition-colors">
                                <i class="fas fa-exclamation-triangle mr-2"></i> Complaint
                            </a>
                            <div class="border-t border-gray-600 my-1"></div>
                            <a href="login.php" class="block px-4 py-3 text-slate-300 hover:text-white hover:bg-slate-600/50 transition-colors">
                                <i class="fas fa-sign-in-alt mr-2"></i>Agent Login
                            </a>
                        </div>
                    </div>
                </nav>

                <!-- Mobile Menu Button -->
                <button id="mobileMenuBtn" class="md:hidden p-2 rounded-lg text-slate-300 hover:bg-slate-800 transition-colors">
                    <i class="fas fa-bars text-xl"></i>
                </button>
            </div>

            <!-- Mobile Navigation -->
            <div id="mobileMenu" class="md:hidden hidden bg-slate-800 border-t border-slate-500/50 mt-2 rounded-lg shadow-lg">
                <div class="px-4 py-6 space-y-4">
                    <!-- Home -->
                    <a href="index.php" class="flex items-center text-slate-300 hover:text-blue-400 font-medium transition-colors">
                        <i class="fas fa-home mr-3"></i>Home
                    </a>
                    
                    <!-- Services Section -->
                    <div class="border-l-2 border-purple-500/30 pl-4">
                        <h3 class="text-xs font-semibold text-purple-400 uppercase tracking-wider mb-2">Services</h3>
                        <div class="space-y-2">
                            <a href="dstv.php" class="flex items-center text-slate-300 hover:text-purple-400 font-medium transition-colors ml-2">
                                <i class="fas fa-tv mr-3"></i>DSTV
                            </a>
                            <a href="waec.php" class="flex items-center text-slate-300 hover:text-purple-400 font-medium transition-colors ml-2">
                                <i class="fas fa-graduation-cap mr-3"></i>WAEC Checker Pins
                            </a>
                            <a href="services.php" class="flex items-center text-slate-300 hover:text-purple-400 font-medium transition-colors ml-2">
                                <i class="fas fa-list mr-3"></i>Subscriptions
                            </a>
                        </div>
                    </div>
                    
                    <!-- AFA -->
                    <a href="public_afa_registration.php" class="flex items-center text-slate-300 hover:text-green-400 font-medium transition-colors">
                        <i class="fas fa-user-plus mr-3"></i>AFA
                    </a>
                    
                    <!-- Orders Status -->
                    <a href="order-status.php" class="flex items-center text-slate-300 hover:text-orange-400 font-medium transition-colors">
                        <i class="fas fa-box mr-3"></i>Orders Status
                    </a>
                    
                    <!-- Support Section -->
                    <div class="border-l-2 border-blue-500/30 pl-4">
                        <h3 class="text-xs font-semibold text-blue-400 uppercase tracking-wider mb-2">Support</h3>
                        <div class="space-y-2">
                            <a href="complaint.php" class="flex items-center text-slate-300 hover:text-blue-400 font-medium transition-colors ml-2">
                                <i class="fas fa-exclamation-triangle mr-3"></i> Complaint
                            </a>
                            <a href="login.php" class="flex items-center text-slate-300 hover:text-blue-400 font-medium transition-colors ml-2">
                                <i class="fas fa-sign-in-alt mr-3"></i>Agent Login
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Mobile Navigation JavaScript -->
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const mobileMenuBtn = document.getElementById('mobileMenuBtn');
                const mobileMenu = document.getElementById('mobileMenu');
                
                if (mobileMenuBtn && mobileMenu) {
                    // Toggle menu on button click
                    mobileMenuBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const icon = this.querySelector('i');
                        
                        if (mobileMenu.classList.contains('hidden')) {
                            mobileMenu.classList.remove('hidden');
                            icon.classList.remove('fa-bars');
                            icon.classList.add('fa-times');
                        } else {
                            mobileMenu.classList.add('hidden');
                            icon.classList.remove('fa-times');
                            icon.classList.add('fa-bars');
                        }
                    });

                    // Close mobile menu when clicking outside
                    document.addEventListener('click', function(event) {
                        if (!mobileMenu.contains(event.target) && !mobileMenuBtn.contains(event.target)) {
                            mobileMenu.classList.add('hidden');
                            const icon = mobileMenuBtn.querySelector('i');
                            icon.classList.remove('fa-times');
                            icon.classList.add('fa-bars');
                        }
                    });
                    
                    // Close menu when clicking on a link
                    const menuLinks = mobileMenu.querySelectorAll('a');
                    menuLinks.forEach(function(link) {
                        link.addEventListener('click', function() {
                            mobileMenu.classList.add('hidden');
                            const icon = mobileMenuBtn.querySelector('i');
                            icon.classList.remove('fa-times');
                            icon.classList.add('fa-bars');
                        });
                    });
                }
            });
        </script>
    </header>

    <!-- Main Content Wrapper -->
    <div class="pt-16 bg-slate-900">
        <div class="container mx-auto px-4 py-6 bg-slate-900">
        

          