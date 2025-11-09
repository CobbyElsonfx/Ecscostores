<?php
// Smartdatalink - Home Page
session_start();

// Check if user is already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    // Redirect to user dashboard
    header('Location: user_index.php');
    exit();
}

// Load contact configuration for WhatsApp group link
require_once 'config.php';
require_once 'app/classes/ContactConfig.php';
$contactConfig = new ContactConfig($conn);
$whatsappGroupLink = $contactConfig->getWhatsAppGroupLink();

// Set page title for header
$title = 'Home';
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

<!-- Hero Section -->

<section class="relative py-20 md:py-32">
    <div class="container mx-auto px-4">
        <!-- Hero Content -->
        <div class="max-w-4xl mx-auto text-center mb-16">
            <!-- Badge -->
            <div class="inline-flex items-center px-5 py-2 rounded-full text-sm bg-gray-800/60 text-gray-200 font-medium mb-8 border border-gray-600">
                <span class="w-2 h-2 rounded-full bg-green-500 mr-2.5 animate-pulse"></span>
                Ghana's Leading Digital Services Platform
            </div>
            
            <!-- Main Heading -->
            <h1 class="text-4xl sm:text-5xl md:text-6xl font-bold text-white mb-6 leading-tight">
                Your Complete Digital
                <span class="block text-transparent bg-clip-text bg-gradient-to-r from-blue-400 via-purple-400 to-pink-400">
                    Services Hub
                </span>
            </h1>
            
            <!-- Description -->
            <p class="text-lg md:text-xl text-gray-300 max-w-3xl mx-auto mb-10 leading-relaxed">
                Fast, reliable, and affordable digital services. From data bundles to entertainment subscriptions everything you need in one place.
            </p>
            
            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row gap-4 justify-center items-center">
                <a href="login.php" class="inline-flex items-center justify-center bg-blue-600 text-white px-8 py-3.5 rounded-lg font-semibold hover:bg-blue-700 transition-colors w-full sm:w-auto">
                    <i class="fas fa-wifi mr-2.5"></i>
                    Buy Data Now
                </a>
                <a href="services.php" class="inline-flex items-center justify-center bg-gray-800 text-white px-8 py-3.5 rounded-lg font-semibold hover:bg-gray-700 transition-colors border border-gray-600 w-full sm:w-auto">
                    <i class="fas fa-th-large mr-2.5"></i>
                    All Services
                </a>
                <?php if (!empty($whatsappGroupLink)): ?>
                <a href="<?= htmlspecialchars($whatsappGroupLink) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center bg-green-600 text-white px-8 py-3.5 rounded-lg font-semibold hover:bg-green-700 transition-colors w-full sm:w-auto">
                    <i class="fab fa-whatsapp mr-2.5"></i>
                    Join WhatsApp Group
                </a>
                <?php endif; ?>
                <a href="login.php" class="inline-flex items-center justify-center bg-transparent text-gray-300 px-8 py-3.5 rounded-lg font-semibold hover:bg-gray-800 transition-colors border border-gray-600 w-full sm:w-auto">
                    <i class="fas fa-user mr-2.5"></i>
                    Agent Login
                </a>
            </div>
        </div>

        <!-- Quick Stats Bar -->
        <div class="max-w-5xl mx-auto">
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4 bg-gray-800/40 backdrop-blur-sm rounded-2xl p-6 border border-gray-600/50">
                <div class="text-center">
                    <div class="text-2xl md:text-3xl font-bold text-white mb-1">25K+</div>
                    <div class="text-sm text-gray-400">Active Users</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl md:text-3xl font-bold text-white mb-1">100K+</div>
                    <div class="text-sm text-gray-400">Orders Completed</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl md:text-3xl font-bold text-white mb-1">24/7</div>
                    <div class="text-sm text-gray-400">Support Available</div>
                </div>
                <div class="text-center">
                    <div class="text-2xl md:text-3xl font-bold text-white mb-1">99.9%</div>
                    <div class="text-sm text-gray-400">Uptime</div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Main Services Section -->
<section class="py-20 bg-gray-900/30">
    <div class="container mx-auto px-4">
        <!-- Section Header -->
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">
                Our Core Services
            </h2>
            <p class="text-lg text-gray-300 max-w-2xl mx-auto">
                Everything you need for your digital lifestyle at unbeatable prices—delivered instantly with reliable support
            </p>
        </div>

        <!-- Main Service Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 max-w-7xl mx-auto mb-16">
            <!-- WAEC Results Checker Pins -->
            <div class="bg-gray-800/60 backdrop-blur-sm border border-gray-600 rounded-xl p-8 hover:border-green-500/50 transition-colors">
                <div class="w-14 h-14 bg-green-600 rounded-lg flex items-center justify-center mb-5">
                    <i class="fas fa-graduation-cap text-white text-xl"></i>
                </div>
                
                <h3 class="text-xl font-bold text-white mb-3">WAEC Results Checker Pins</h3>
                <p class="text-gray-300 mb-6 text-sm leading-relaxed">
                    Official WAEC result checker pins for BECE and WASSCE examinations. Instant delivery via SMS/Email.
                </p>
                
                <ul class="space-y-2.5 mb-6">
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        BECE & WASSCE pins
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Instant delivery
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        100% valid vouchers
                    </li>
                </ul>
                
                <a href="waec.php" class="block w-full bg-green-600 text-white py-3 px-6 rounded-lg font-semibold text-center hover:bg-green-700 transition-colors">
                    <i class="fas fa-shopping-cart mr-2"></i>Buy Pins Now
                </a>
            </div>

            <!-- Data Bundles -->
            <div class="bg-gray-800/60 backdrop-blur-sm border border-gray-600 rounded-xl p-8 hover:border-blue-500/50 transition-colors">
                <div class="w-14 h-14 bg-blue-600 rounded-lg flex items-center justify-center mb-5">
                    <i class="fas fa-wifi text-white text-xl"></i>
                </div>
                
                <h3 class="text-xl font-bold text-white mb-3">Data Bundle Packages</h3>
                <p class="text-gray-300 mb-6 text-sm leading-relaxed">
                    Affordable data bundles for all networks at <strong class="text-green-400">reduced prices</strong>. Instant delivery within minutes.
                </p>
                
                <ul class="space-y-2.5 mb-6">
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        MTN, Telecel & AirtelTigo
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Best prices guaranteed
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Instant activation
                    </li>
                </ul>
                
                <a href="login.php" class="block w-full bg-blue-600 text-white py-3 px-6 rounded-lg font-semibold text-center hover:bg-blue-700 transition-colors">
                    <i class="fas fa-shopping-cart mr-2"></i>Buy Data Now
                </a>
            </div>

            <!-- DSTV Subscription -->
            <div class="bg-gray-800/60 backdrop-blur-sm border border-gray-600 rounded-xl p-8 hover:border-red-500/50 transition-colors">
                <div class="w-14 h-14 bg-red-600 rounded-lg flex items-center justify-center mb-5">
                    <i class="fas fa-tv text-white text-xl"></i>
                </div>
                
                <h3 class="text-xl font-bold text-white mb-3">DSTV Subscription</h3>
                <p class="text-gray-300 mb-6 text-sm leading-relaxed">
                    Pay for your DStv packages at affordable rates with instant activation and competitive pricing.
                </p>
                
                <ul class="space-y-2.5 mb-6">
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        All DSTV packages
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Instant activation
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Best rates available
                    </li>
                </ul>
                
                <a href="dstv.php" class="block w-full bg-red-600 text-white py-3 px-6 rounded-lg font-semibold text-center hover:bg-red-700 transition-colors">
                    <i class="fas fa-credit-card mr-2"></i>Subscribe Now
                </a>
            </div>

            <!-- Subscriptions -->
            <div class="bg-gray-800/60 backdrop-blur-sm border border-gray-600 rounded-xl p-8 hover:border-purple-500/50 transition-colors">
                <div class="w-14 h-14 bg-purple-600 rounded-lg flex items-center justify-center mb-5">
                    <i class="fas fa-stream text-white text-xl"></i>
                </div>
                
                <h3 class="text-xl font-bold text-white mb-3">Premium Subscriptions</h3>
                <p class="text-gray-300 mb-6 text-sm leading-relaxed">
                    Netflix, iCloud, and other premium subscription services. Subscribe hassle-free with instant activation.
                </p>
                
                <ul class="space-y-2.5 mb-6">
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Netflix, iCloud & more
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Instant activation
                    </li>
                    <li class="flex items-center text-sm text-gray-300">
                        <i class="fas fa-check text-green-400 mr-3 text-xs"></i>
                        Secure & reliable
                    </li>
                </ul>
                
                <a href="services.php" class="block w-full bg-purple-600 text-white py-3 px-6 rounded-lg font-semibold text-center hover:bg-purple-700 transition-colors">
                    <i class="fas fa-th-large mr-2"></i>View All Services
                </a>
            </div>
        </div>

        <!-- Digital Services Grid -->
        <div class="bg-gray-800/40 backdrop-blur-sm border border-gray-600 rounded-xl p-8 max-w-6xl mx-auto">
            <div class="text-center mb-8">
                <h3 class="text-2xl font-bold text-white mb-3">Available Subscription Services</h3>
                <p class="text-gray-300">Subscribe to popular streaming and digital services including Netflix, iCloud, and more</p>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4">
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-red-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-red-600 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-play text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">Netflix</h4>
                </div>
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-blue-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-blue-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-cloud text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">iCloud</h4>
                </div>
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-pink-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-pink-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-music text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">Apple Music</h4>
                </div>
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-purple-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-purple-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-palette text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">Canva Pro</h4>
                </div>
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-yellow-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-yellow-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-ghost text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">Snapchat</h4>
                </div>
                <div class="text-center p-4 rounded-lg bg-gray-900/50 border border-gray-600/50 hover:border-green-500 transition-colors cursor-pointer">
                    <div class="w-12 h-12 bg-green-500 rounded-lg flex items-center justify-center mx-auto mb-3">
                        <i class="fas fa-robot text-white"></i>
                    </div>
                    <h4 class="text-white font-medium text-sm">ChatGPT Plus</h4>
                </div>
            </div>
            
            <div class="text-center mt-6">
                <a href="services.php" class="inline-flex items-center text-blue-400 hover:text-blue-300 font-medium">
                    View All Subscription Services
                    <i class="fas fa-arrow-right ml-2"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Why Choose Us Section -->
<section class="py-20">
    <div class="container mx-auto px-4">
        <div class="text-center mb-12">
            <h2 class="text-3xl md:text-4xl font-bold text-white mb-4">
                Why Choose Escostores?
            </h2>
            <p class="text-lg text-gray-300 max-w-2xl mx-auto">
                We provide reliable, fast, and secure digital services you can trust
            </p>
        </div>
        
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 max-w-6xl mx-auto mb-12">
            <div class="bg-gray-800/40 backdrop-blur-sm border border-gray-600 rounded-xl p-6 text-center">
                <div class="w-14 h-14 bg-blue-600/20 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-shield-alt text-blue-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Secure Payments</h3>
                <p class="text-gray-300 text-sm">Industry-standard encryption protects all transactions</p>
            </div>
            
            <div class="bg-gray-800/40 backdrop-blur-sm border border-gray-600 rounded-xl p-6 text-center">
                <div class="w-14 h-14 bg-green-600/20 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-bolt text-green-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Instant Delivery</h3>
                <p class="text-gray-300 text-sm">Services delivered within minutes of payment</p>
            </div>
            
            <div class="bg-gray-800/40 backdrop-blur-sm border border-gray-600 rounded-xl p-6 text-center">
                <div class="w-14 h-14 bg-purple-600/20 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-headset text-purple-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">24/7 Support</h3>
                <p class="text-gray-300 text-sm">Round-the-clock support for all your needs</p>
            </div>
            
            <div class="bg-gray-800/40 backdrop-blur-sm border border-gray-600 rounded-xl p-6 text-center">
                <div class="w-14 h-14 bg-orange-600/20 rounded-lg flex items-center justify-center mx-auto mb-4">
                    <i class="fas fa-star text-orange-400 text-xl"></i>
                </div>
                <h3 class="text-lg font-semibold text-white mb-2">Best Rates</h3>
                <p class="text-gray-300 text-sm">Competitive pricing on all services</p>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="max-w-4xl mx-auto">
            <div class="bg-gradient-to-r from-blue-600 to-purple-600 rounded-2xl p-8 md:p-12 text-center">
                <h3 class="text-2xl md:text-3xl font-bold text-white mb-4">
                    Ready to Get Started?
                </h3>
                <p class="text-lg text-blue-100 mb-8 max-w-2xl mx-auto">
                    Join thousands of satisfied customers and experience seamless digital services today
                </p>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="services.php" class="inline-flex items-center justify-center bg-white text-blue-600 px-8 py-3.5 rounded-lg font-semibold hover:bg-blue-50 transition-colors">
                        <i class="fas fa-th-large mr-2.5"></i>
                        Browse All Services
                    </a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'footer.php'; ?>