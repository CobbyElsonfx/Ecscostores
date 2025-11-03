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
                    <div class="flex space-x-4">
                        <a href="<?= htmlspecialchars($whatsappLink) ?>" target="_blank" class="text-gray-400 hover:text-white transition-colors">
                            <i class="fab fa-whatsapp text-xl"></i>
                        </a>
                    </div>
                </div>

                <div>
                    <h3 class="font-bold text-lg mb-4 mtn-display">Quick Links</h3>
                    <ul class="space-y-2">
                        <li><a href="bundle.php" class="text-gray-400 hover:text-white transition-colors">Buy Data Bundle</a></li>
                        <li><a href="order-status.php" class="text-gray-400 hover:text-white transition-colors">Check Order Status</a></li>
                        <li><a href="login.php" class="text-gray-400 hover:text-white transition-colors">Login</a></li>
                    </ul>
                </div>

                <div>
                    <h3 class="font-bold text-lg mb-4 mtn-display">Contact</h3>
                    <ul class="space-y-2 text-gray-400">
                        <li class="flex items-center">
                            <i class="fas fa-phone mr-2"></i>
                            <?= htmlspecialchars($contactPhone) ?>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-envelope mr-2"></i>
                            <?= htmlspecialchars($contactEmail) ?>
                        </li>
                        <li class="flex items-center">
                            <i class="fas fa-map-marker-alt mr-2"></i>
                            <?= htmlspecialchars($businessAddress) ?>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
        <div class="border-t border-white/10 py-6 text-center">
            <p class="text-gray-400">&copy; <?= date('Y') ?> <?= htmlspecialchars($companyName) ?>. All rights reserved.</p>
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
</script>

</body>
</html> 