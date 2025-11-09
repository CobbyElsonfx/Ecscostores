</div><!-- end container -->
    </div><!-- end main content wrapper -->

<?php
// Load contact configuration
require_once 'app/classes/ContactConfig.php';
$contactConfig = new ContactConfig($conn);

// Get dynamic contact information
$companyName = $contactConfig->getCompanyName();
$contactPhone = $contactConfig->getContactPhone();
$contactEmail = $contactConfig->getContactEmail();
$businessAddress = $contactConfig->getBusinessAddress();
$whatsappLink = $contactConfig->getWhatsAppLink();
$whatsappGroupLink = $contactConfig->getWhatsAppGroupLink();
?>

    <!-- Modern Footer -->
    <footer class="bg-slate-900 text-white pt-12">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-10 pb-10">
                <div class="col-span-1 md:col-span-2">
                    <div class="flex items-center space-x-3 mb-4">
                        <div class="w-10 h-10 bg-gradient-to-r from-blue-500 to-purple-600 rounded-lg flex items-center justify-center">
                            <i class="fas fa-wifi text-white text-lg"></i>
                        </div>
                        <span class="text-xl font-bold mtn-display"><?= htmlspecialchars($companyName) ?></span>
                    </div>
                    <p class="text-gray-400 mb-4">Affordable data bundles for MTN, Telecel and AirtelTigo with instant delivery and 24/7 support.</p>
                    
                    <!-- Social Media Links -->
                    <div class="mb-4">
                        <h4 class="text-white font-semibold mb-3">Follow Us</h4>
                        <div class="flex space-x-4">
                            <a href="https://www.facebook.com/escostores" target="_blank" rel="noopener noreferrer" 
                               class="w-10 h-10 bg-blue-600 hover:bg-blue-700 rounded-full flex items-center justify-center text-white transition-colors"
                               title="Facebook">
                                <i class="fab fa-facebook-f"></i>
                            </a>
                            <a href="https://twitter.com/escostores" target="_blank" rel="noopener noreferrer"
                               class="w-10 h-10 bg-sky-500 hover:bg-sky-600 rounded-full flex items-center justify-center text-white transition-colors"
                               title="Twitter/X">
                                <i class="fab fa-twitter"></i>
                            </a>
                            <a href="https://www.instagram.com/escostores" target="_blank" rel="noopener noreferrer"
                               class="w-10 h-10 bg-gradient-to-r from-purple-600 to-pink-600 hover:from-purple-700 hover:to-pink-700 rounded-full flex items-center justify-center text-white transition-colors"
                               title="Instagram">
                                <i class="fab fa-instagram"></i>
                            </a>
                            <a href="https://www.linkedin.com/company/escostores" target="_blank" rel="noopener noreferrer"
                               class="w-10 h-10 bg-blue-700 hover:bg-blue-800 rounded-full flex items-center justify-center text-white transition-colors"
                               title="LinkedIn">
                                <i class="fab fa-linkedin-in"></i>
                            </a>
                            <a href="<?= htmlspecialchars($whatsappLink) ?>" target="_blank" rel="noopener noreferrer"
                               class="w-10 h-10 bg-green-500 hover:bg-green-600 rounded-full flex items-center justify-center text-white transition-colors"
                               title="WhatsApp">
                                <i class="fab fa-whatsapp"></i>
                            </a>
                            <a href="https://www.youtube.com/@escostores" target="_blank" rel="noopener noreferrer"
                               class="w-10 h-10 bg-red-600 hover:bg-red-700 rounded-full flex items-center justify-center text-white transition-colors"
                               title="YouTube">
                                <i class="fab fa-youtube"></i>
                            </a>
                        </div>
                    </div>
                </div>

                <div>
                    <h3 class="font-bold text-lg mb-4 mtn-display">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="login.php" class="text-gray-400 hover:text-white transition-colors">Login</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-bold text-lg mb-4 mtn-display">Contact & Support</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center">
                            <i class="fas fa-phone mr-2 text-green-400"></i>
                            <a href="<?= htmlspecialchars($whatsappLink) ?>" target="_blank" rel="noopener noreferrer" 
                               class="text-gray-400 hover:text-green-400 transition-colors hover:underline">
                                <?= htmlspecialchars($contactPhone) ?>
                            </a>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope mr-2 text-blue-400"></i>
                            <a href="mailto:<?= htmlspecialchars($contactEmail) ?>" 
                               class="text-gray-400 hover:text-blue-400 transition-colors hover:underline">
                                <?= htmlspecialchars($contactEmail) ?>
                            </a>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2 text-red-400"></i>
                            <span><?= htmlspecialchars($businessAddress) ?></span>
                        </li>
                        <li class="mt-4">
                            <a href="<?= htmlspecialchars($whatsappLink) ?>" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center px-4 py-2 bg-green-500 hover:bg-green-600 text-white rounded-lg font-semibold transition-colors">
                                <i class="fab fa-whatsapp mr-2 text-lg"></i>
                                Chat on WhatsApp
                            </a>
                        </li>
                        <?php if (!empty($whatsappGroupLink)): ?>
                        <li class="mt-2">
                            <a href="<?= htmlspecialchars($whatsappGroupLink) ?>" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center px-4 py-2 bg-blue-500 hover:bg-blue-600 text-white rounded-lg font-semibold transition-colors">
                                <i class="fas fa-users mr-2 text-lg"></i>
                                Join WhatsApp Group
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10 py-6">
            <div class="container mx-auto px-4">
                <div class="flex flex-col md:flex-row justify-between items-center gap-4">
                    <p class="text-gray-400 text-center md:text-left">&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. All rights reserved.</p>
                    
                    <!-- PWA Install Button -->
                    <button 
                        id="pwa-install-footer-btn" 
                        onclick="installApp()" 
                        class="hidden px-4 py-2 bg-gradient-to-r from-blue-600 to-indigo-600 text-white rounded-lg font-semibold text-sm hover:from-blue-700 hover:to-indigo-700 transition-all duration-200 transform hover:scale-105 shadow-lg flex items-center space-x-2"
                        style="display: none;"
                    >
                        <i class="fas fa-download"></i>
                        <span>Install App</span>
                    </button>
                </div>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <button id="scrollToTop" class="fixed bottom-6 right-6 w-12 h-12 bg-gradient-to-r from-accent-500 to-accent-600 text-white rounded-full shadow-lg hover:shadow-xl transition-all duration-200 transform hover:scale-105 opacity-0 invisible z-50">
        <i class="fas fa-arrow-up text-sm"></i>
    </button>

<!-- Core JavaScript -->
<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/tether.min.js"></script>
<script src="assets/js/bootstrap.min.js"></script>
<script src="assets/js/custom.js"></script>



<!-- datatables -->
<script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.js"></script>
<script src="https://cdn.datatables.net/responsive/3.0.2/js/dataTables.responsive.js"></script>

<!-- Scroll to Top JavaScript -->
<script>
    // Scroll to top functionality
    const scrollToTopBtn = document.getElementById('scrollToTop');
    
    if (scrollToTopBtn) {
        window.addEventListener('scroll', function() {
            if (window.pageYOffset > 300) {
                scrollToTopBtn.classList.remove('opacity-0', 'invisible');
                scrollToTopBtn.classList.add('opacity-100', 'visible');
            } else {
                scrollToTopBtn.classList.add('opacity-0', 'invisible');
                scrollToTopBtn.classList.remove('opacity-100', 'visible');
            }
        });
        
        scrollToTopBtn.addEventListener('click', function() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        });
    }
    
    // Show/hide PWA install button in footer
    function updateFooterInstallButton() {
        const footerBtn = document.getElementById('pwa-install-footer-btn');
        if (!footerBtn) return;
        
        // Check if already installed
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches;
        const isIOS = /iPad|iPhone|iPod/.test(navigator.userAgent) && !window.MSStream;
        
        // Hide if already installed or if deferredPrompt is not available
        if (isStandalone) {
            footerBtn.style.display = 'none';
            return;
        }
        
        // For iOS, always show the button
        if (isIOS) {
            footerBtn.style.display = 'flex';
            footerBtn.classList.remove('hidden');
            return;
        }
        
        // For other browsers, show if beforeinstallprompt is available
        // Check if window.installApp exists and deferredPrompt is available
        if (typeof window.installApp === 'function') {
            // Check if deferredPrompt is available (stored globally)
            if (window.deferredPrompt !== null && window.deferredPrompt !== undefined) {
                footerBtn.style.display = 'flex';
                footerBtn.classList.remove('hidden');
            } else {
                footerBtn.style.display = 'none';
            }
        } else {
            footerBtn.style.display = 'none';
        }
    }
    
    // Update footer button visibility when page loads
    window.addEventListener('load', function() {
        setTimeout(updateFooterInstallButton, 1000);
    });
    
    // Update footer button when beforeinstallprompt fires
    document.addEventListener('beforeinstallprompt', function() {
        setTimeout(updateFooterInstallButton, 500);
    });
    
    // Update footer button when app is installed
    window.addEventListener('appinstalled', function() {
        setTimeout(updateFooterInstallButton, 100);
    });
</script>

</body>
</html> 