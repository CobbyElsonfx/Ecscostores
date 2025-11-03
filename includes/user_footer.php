    </main>

    <!-- Old notification system removed - using new toast notifications in individual pages -->

    <!-- Top-Up Options Modal (shared across all pages) -->
    <div id="topUpModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden flex items-center justify-center p-3">
        <div class="bg-gray-800 rounded-lg shadow-2xl max-w-sm w-full max-h-[90vh] overflow-y-auto border border-gray-700">
            <!-- Modal Header -->
            <div class="flex items-center justify-between p-3 border-b border-gray-700">
                <h3 class="text-base font-bold text-white">
                    <i class="fas fa-wallet mr-1.5 text-green-400 text-sm"></i>Top Up Account
                </h3>
                <button onclick="closeTopUpModal()" class="text-gray-400 hover:text-white transition-colors">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            
            <!-- Modal Body -->
            <div class="p-3 space-y-2">
                <p class="text-gray-300 text-xs mb-2">Choose payment method:</p>
                
                <!-- Payment Gateway Option -->
                <div class="border border-gray-600 rounded-lg p-2.5 hover:border-blue-500 transition-colors cursor-pointer" onclick="selectPaymentMethod('gateway')">
                    <div class="flex items-start space-x-2">
                        <div class="w-8 h-8 bg-blue-500/20 rounded flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-credit-card text-blue-400 text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-white text-sm mb-0.5">Payment Gateway</h4>
                            <p class="text-[10px] text-gray-400">Pay instantly via Paystack or Moolre</p>
                            <p class="text-[10px] text-blue-400 mt-1"><i class="fas fa-check-circle mr-0.5"></i>Instant credit</p>
                        </div>
                        <input type="radio" name="payment_method" value="gateway" class="mt-1" id="method_gateway">
                    </div>
                </div>
                
                <!-- Manual Mobile Money Option -->
                <div class="border border-gray-600 rounded-lg p-2.5 hover:border-orange-500 transition-colors cursor-pointer" onclick="selectPaymentMethod('manual')">
                    <div class="flex items-start space-x-2">
                        <div class="w-8 h-8 bg-orange-500/20 rounded flex items-center justify-center flex-shrink-0">
                            <i class="fas fa-mobile-alt text-orange-400 text-sm"></i>
                        </div>
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-white text-sm mb-0.5">Manual Mobile Money</h4>
                            <p class="text-[10px] text-gray-400">Send mobile money directly</p>
                            <p class="text-[10px] text-orange-400 mt-1"><i class="fas fa-clock mr-0.5"></i>Manual verification</p>
                        </div>
                        <input type="radio" name="payment_method" value="manual" class="mt-1" id="method_manual">
                    </div>
                </div>
                
                <!-- Manual Payment Instructions (Hidden by default) -->
                <div id="manualInstructions" class="hidden bg-orange-900/20 border border-orange-700/50 rounded-lg p-2.5 mt-2">
                    <h4 class="font-semibold text-orange-300 text-xs mb-2 flex items-center">
                        <i class="fas fa-info-circle mr-1 text-[10px]"></i>Payment Instructions
                    </h4>
                    <div class="space-y-2 text-[11px]">
                        <div class="bg-gray-700/50 rounded p-2">
                            <p class="text-gray-400 mb-1">Send payment to:</p>
                            <p class="text-white font-bold text-sm"><?php echo htmlspecialchars($paymentPhone ?? ''); ?></p>
                            <p class="text-gray-400 text-[10px] mt-0.5">Account: <?php echo htmlspecialchars($paymentName ?? ''); ?></p>
                        </div>
                        
                        <div class="bg-gray-700/50 rounded p-2">
                            <p class="text-gray-400 mb-1">Use as Reference:</p>
                            <p class="text-white font-bold text-sm font-mono"><?php echo htmlspecialchars($username ?? ''); ?></p>
                            <p class="text-gray-400 text-[10px] mt-0.5">Enter username exactly as shown</p>
                        </div>
                        
                        <div class="bg-blue-900/20 border border-blue-700/50 rounded p-2">
                            <p class="text-blue-300 font-semibold mb-1 text-[10px]"><i class="fas fa-exclamation-triangle mr-1"></i>Important:</p>
                            <ul class="text-gray-300 text-[10px] space-y-0.5 list-disc list-inside leading-tight">
                                <li>Use username "<?php echo htmlspecialchars($username ?? ''); ?>" as reference</li>
                                <li>Manual verification within 24 hours</li>
                                <li>You'll receive notification when confirmed</li>
                            </ul>
                        </div>
                    </div>
                </div>
                
                <!-- Amount Input (shown for gateway) -->
                <div id="amountInput" class="hidden mt-2">
                    <label class="block text-xs font-medium text-gray-300 mb-1">Amount (GHS)</label>
                    <input type="number" id="topupAmount" min="<?php echo $minimumTopupAmount ?? 1; ?>" max="10000" step="0.01" 
                           class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-2 text-sm focus:ring-1 focus:ring-green-500 focus:border-green-500"
                           placeholder="e.g., <?php echo number_format($minimumTopupAmount ?? 1, 2); ?>">
                    <p class="text-[10px] text-gray-400 mt-1">
                        <?php if (isset($isMinimumTopupEnabled) && $isMinimumTopupEnabled): ?>
                            Min: <?php echo number_format($minimumTopupAmount ?? 1, 2); ?> GHS | Max: 10,000.00 GHS
                        <?php else: ?>
                            Max: 10,000.00 GHS
                        <?php endif; ?>
                    </p>
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="flex items-center justify-end space-x-2 p-3 border-t border-gray-700">
                <button onclick="closeTopUpModal()" class="px-3 py-1.5 text-xs text-gray-300 hover:text-white transition-colors">
                    Cancel
                </button>
                <button id="proceedBtn" onclick="proceedWithTopUp()" disabled
                        class="px-4 py-1.5 bg-green-500 text-white rounded-lg hover:bg-green-600 transition-colors disabled:bg-gray-600 disabled:cursor-not-allowed text-xs font-semibold">
                    Proceed
                </button>
            </div>
        </div>
    </div>

    <script>
        // Mobile menu toggle
        document.addEventListener('DOMContentLoaded', function() {
            const mobileMenuBtn = document.getElementById('mobileMenuBtn');
            const mobileMenu = document.getElementById('mobileMenu');
            
            if (mobileMenuBtn && mobileMenu) {
                mobileMenuBtn.addEventListener('click', function() {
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

                document.addEventListener('click', function(event) {
                    if (!mobileMenu.contains(event.target) && !mobileMenuBtn.contains(event.target)) {
                        mobileMenu.classList.add('hidden');
                        const icon = mobileMenuBtn.querySelector('i');
                        icon.classList.remove('fa-times');
                        icon.classList.add('fa-bars');
                    }
                });
            }
        });

        // Auto-hide messages removed - handled by individual page notification systems

        // Notification functions
        function toggleNotifications() {
            const dropdown = document.getElementById('notificationDropdown');
            const mobileDropdown = document.getElementById('mobileNotificationDropdown');
            
            // Close mobile dropdown if open
            if (!mobileDropdown.classList.contains('hidden')) {
                mobileDropdown.classList.add('hidden');
            }
            
            dropdown.classList.toggle('hidden');
        }
        
        function toggleMobileNotifications() {
            const dropdown = document.getElementById('mobileNotificationDropdown');
            const desktopDropdown = document.getElementById('notificationDropdown');
            
            // Close desktop dropdown if open
            if (!desktopDropdown.classList.contains('hidden')) {
                desktopDropdown.classList.add('hidden');
            }
            
            dropdown.classList.toggle('hidden');
        }
        
        // Close notification dropdowns when clicking outside
        document.addEventListener('click', function(event) {
            const notificationDropdown = document.getElementById('notificationDropdown');
            const mobileNotificationDropdown = document.getElementById('mobileNotificationDropdown');
            
            // Close desktop notification dropdown
            if (!event.target.closest('[onclick="toggleNotifications()"]') && 
                !event.target.closest('#notificationDropdown')) {
                notificationDropdown.classList.add('hidden');
            }
            
            // Close mobile notification dropdown
            if (!event.target.closest('[onclick="toggleMobileNotifications()"]') && 
                !event.target.closest('#mobileNotificationDropdown')) {
                mobileNotificationDropdown.classList.add('hidden');
            }
        });
        
        // Close mobile notification dropdown when scrolling
        document.addEventListener('scroll', function() {
            const mobileNotificationDropdown = document.getElementById('mobileNotificationDropdown');
            if (!mobileNotificationDropdown.classList.contains('hidden')) {
                mobileNotificationDropdown.classList.add('hidden');
            }
        });
        
       
        
        // Payment Gateway Top Up flow - now uses modal
        function startTopUp() {
            showTopUpModal();
        }
        
        // Top-up modal functions
        let selectedPaymentMethod = null;
        
        function showTopUpModal() {
            document.getElementById('topUpModal').classList.remove('hidden');
            document.getElementById('topUpModal').classList.add('flex');
            selectedPaymentMethod = null;
            document.getElementById('proceedBtn').disabled = true;
            document.getElementById('manualInstructions').classList.add('hidden');
            document.getElementById('amountInput').classList.add('hidden');
            // Reset radio buttons
            document.querySelectorAll('input[name="payment_method"]').forEach(radio => radio.checked = false);
        }
        
        function closeTopUpModal() {
            document.getElementById('topUpModal').classList.add('hidden');
            document.getElementById('topUpModal').classList.remove('flex');
            selectedPaymentMethod = null;
            document.getElementById('topupAmount').value = '';
        }
        
        function selectPaymentMethod(method) {
            selectedPaymentMethod = method;
            document.getElementById('proceedBtn').disabled = false;
            
            // Update radio button
            document.getElementById('method_' + method).checked = true;
            
            if (method === 'manual') {
                // Show manual instructions, hide amount input
                document.getElementById('manualInstructions').classList.remove('hidden');
                document.getElementById('amountInput').classList.add('hidden');
            } else {
                // Show amount input, hide manual instructions
                document.getElementById('amountInput').classList.remove('hidden');
                document.getElementById('manualInstructions').classList.add('hidden');
                document.getElementById('topupAmount').focus();
            }
        }
        
        function proceedWithTopUp() {
            if (!selectedPaymentMethod) {
                alert('Please select a payment method.');
                return;
            }
            
            if (selectedPaymentMethod === 'manual') {
                // For manual payment, just show instructions (already visible)
                alert('Please make payment to the number shown and use your username as reference. Your payment will be verified manually within 24 hours.');
                closeTopUpModal();
                return;
            }
            
            // Gateway payment - validate amount
            const amountInput = document.getElementById('topupAmount').value;
            if (!amountInput || amountInput.trim() === '') {
                alert('Please enter an amount.');
                document.getElementById('topupAmount').focus();
                return;
            }
            
            const amountGHS = parseFloat(amountInput.trim());
            const minimumAmount = <?php echo $minimumTopupAmount; ?>;
            const isMinimumEnabled = <?php echo $isMinimumTopupEnabled ? 'true' : 'false'; ?>;
            
            // Validate amount
            if (isNaN(amountGHS) || amountGHS <= 0) {
                alert('Please enter a valid amount.');
                document.getElementById('topupAmount').focus();
                return;
            }
            
            if (isMinimumEnabled && amountGHS < minimumAmount) {
                alert('Minimum top-up amount is GHS ' + minimumAmount.toFixed(2) + '. Please enter an amount of GHS ' + minimumAmount.toFixed(2) + ' or more.');
                document.getElementById('topupAmount').focus();
                return;
            }
            
            if (amountGHS > 10000) {
                alert('Maximum top-up amount is 10,000.00 GHS.');
                document.getElementById('topupAmount').focus();
                return;
            }
            
            // Get user email and phone
            const userEmail = <?php echo json_encode($user_email); ?>;
            const userPhone = <?php echo json_encode($user_phone ?? ''); ?>;
            
            if (!userEmail && !userPhone) {
                alert('No email or phone on file. Please update your profile.');
                return;
            }
            
            // Confirm the transaction
            const confirmMessage = `Confirm top-up of GHS ${amountGHS.toFixed(2)}?\n\nThis will redirect you to the payment gateway for secure payment.`;
            if (!confirm(confirmMessage)) {
                return;
            }
            
            const amountKobo = Math.round(amountGHS * 100); // Convert to pesewas
            
            // Generate reference (matching header format)
            const rolePrefix = '<?php echo $role === 'super_agent' ? 'SAGT' : 'AGT'; ?>';
            const reference = rolePrefix + '-' + Date.now() + '-' + Math.floor(Math.random() * 100000);
            
            // Build URL parameters (matching header implementation)
            const params = new URLSearchParams({ 
                ref: reference, 
                amount: amountKobo.toString(), 
                email: userEmail || '',
                phone: userPhone || userEmail,
                type: 'topup'
            });
            
            // Redirect to unified payment router (will route to Paystack or Moolre based on config)
            window.location.href = 'payment_redirect.php?' + params.toString();
        }
        
        // Close modal when clicking outside
        document.addEventListener('DOMContentLoaded', function() {
            const modal = document.getElementById('topUpModal');
            if (modal) {
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeTopUpModal();
                    }
                });
            }
            
            // Allow Enter key to proceed when amount input is focused
            const amountInput = document.getElementById('topupAmount');
            if (amountInput) {
                amountInput.addEventListener('keypress', function(e) {
                    if (e.key === 'Enter' && selectedPaymentMethod === 'gateway' && !document.getElementById('proceedBtn').disabled) {
                        proceedWithTopUp();
                    }
                });
            }
        });
    </script>
</body>
</html>

