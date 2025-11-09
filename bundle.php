<?php require_once 'header.php'; ?>

<?php
require_once 'config.php';
require_once 'config_api.php';
require_once 'config_paystack.php';
require_once 'app/classes/ExternalAPIService.php';
require_once 'app/classes/Helper.php';
require_once 'app/classes/PaymentConfig.php';

// Initialize payment configuration
$paymentConfig = new PaymentConfig($conn);

// Handle form submission
$success_message = '';
$error_message = '';

if ($_POST && isset($_POST['momo_name']) && isset($_POST['momo_number']) && isset($_POST['package']) && isset($_POST['network_type'])) {
    $momo_name = trim($_POST['momo_name']);
    $momo_number = trim($_POST['momo_number']);
    $package = trim($_POST['package']);
    $package_mb = trim(isset($_POST['package_mb']) ? $_POST['package_mb'] : '');
    $amount_paid = trim(isset($_POST['amount_paid']) ? $_POST['amount_paid'] : '');
    $reference = trim(isset($_POST['reference']) ? $_POST['reference'] : '');
    $megabytes = trim(isset($_POST['megabytes']) ? $_POST['megabytes'] : '');
    $network_type = trim($_POST['network_type']);
    
    // Validate required fields
    if (empty($momo_name) || empty($momo_number) || empty($package) || empty($amount_paid) || empty($network_type)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Validate phone number
        $phone = preg_replace('/[^0-9]/', '', $momo_number);
        if (strlen($phone) < 10 || strlen($phone) > 10) {
            $error_message = "Phone number must be exactly 10 digits.";
        } else {
            // Validate network-specific phone number prefixes
            $network_prefixes = [
                'mtn' => ['024', '025', '053', '054', '055', '059'],
                'telecel' => ['020', '050'],
                'airtel_tigo' => ['027', '057', '026', '056']
            ];
            
            $phone_prefix = substr($phone, 0, 3);
            $valid_prefixes = isset($network_prefixes[$network_type]) ? $network_prefixes[$network_type] : [];
            
            if (!in_array($phone_prefix, $valid_prefixes)) {
                $network_names = [
                    'mtn' => 'MTN',
                    'telecel' => 'Telecel (Vodafone)',
                    'airtel_tigo' => 'AirtelTigo'
                ];
                $valid_prefixes_str = implode(', ', $valid_prefixes);
                $error_message = "Invalid phone number prefix for {$network_names[$network_type]}. Valid prefixes: {$valid_prefixes_str}";
            } else {
                // Validate amount
                $amount = floatval($amount_paid);
                if ($amount <= 0) {
                    $error_message = "Invalid amount.";
                } else {
                    // Generate order ID if not provided
                    if (empty($reference)) {
                        $reference = 'ORD' . date('Ymd') . rand(1000, 9999);
                    }
                    
                    // Set status: 'delivered' for airtel_tigo, 'pending' for others
                    $orderStatus = ($network_type === 'airtel_tigo') ? 'delivered' : 'pending';
                    
                    // Insert into both orders table and pending_databundle_orders table
                    $stmt = $conn->prepare("INSERT INTO orders (user_id, order_reference, momo_name, package_size, amount, beneficiary_number, network_type, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                    
                    if ($stmt) {
                        $user_id = null; // For regular users, user_id is NULL
                        $stmt->bind_param("isssdsss", $user_id, $reference, $momo_name, $package, $amount, $phone, $network_type, $orderStatus);
                        
                        if ($stmt->execute()) {
                            $order_id = $conn->insert_id;
                            
                            // Also insert into pending_databundle_orders for workflow management
                            $workflow_stmt = $conn->prepare("INSERT INTO pending_databundle_orders (momo_name, momo_number, package, package_mb, amount_paid, reference, megabytes, received, network_type, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                            
                            if ($workflow_stmt) {
                                $package_mb = isset($package_mb) ? $package_mb : $package; // Use package_mb if provided, otherwise use package
                                $megabytes = isset($megabytes) ? intval($megabytes) : 0; // Convert to integer
                                $received = 1; // Use integer 1 for received status
                                
                                $workflow_stmt->bind_param("ssssdsiis", $momo_name, $phone, $package, $package_mb, $amount, $reference, $megabytes, $received, $network_type);
                                
                                if ($workflow_stmt->execute()) {
                                    error_log("Customer order created successfully - Order ID: $order_id, Reference: $reference");
                                } else {
                                    error_log("Failed to insert into pending_databundle_orders: " . $workflow_stmt->error);
                                }
                                $workflow_stmt->close();
                            } else {
                                error_log("Failed to prepare pending_databundle_orders statement: " . $conn->error);
                            }
                            
                            // Redirect to Paystack checkout
                            $email = isset($_POST['email']) ? trim($_POST['email']) : '';
                            if ($email === '') {
                                // Fallback email if not collected
                                $email = 'user+' . $reference . '@alphatechnologies.com';
                            }

                            // Redirect to unified payment router (will route to Paystack or Moolre based on config)
                            echo "<script>window.location.href='payment_redirect.php?ref=" . rawurlencode($reference) . "&amount=" . intval($amount * 100) . "&email=" . rawurlencode($email) . "&type=bundle';</script>";
                            exit;
                        } else {
                            $error_message = "Failed to save order. Please try again.";
                            error_log("Failed to execute order insert: " . $stmt->error);
                        }
                        $stmt->close();
                    } else {
                        $error_message = "Database error. Please try again.";
                        error_log("Failed to prepare order insert statement: " . $conn->error);
                    }
                }
            }
        }
    }
}
?>

<!-- Dark theme overrides for this page -->
<style>
     /* Force all labels to be white - override tech.css */
     label {
        color: #ffffff !important;
     }
     
     /* Form elements dark theme */
     input[type="text"],
    input[type="date"],
    select {
        background-color: rgba(255, 255, 255, 0.1) !important;
        color: #f3f4f6 !important;
        border: 1px solid rgba(255, 255, 255, 0.2) !important;
    }
    
    input[type="text"]:focus,
    input[type="date"]:focus,
    select:focus {
        background-color: rgba(255, 255, 255, 0.15) !important;
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2) !important;
    }
    
    input[type="text"]::placeholder,
    input[type="date"]::placeholder {
        color: #9ca3af !important;
    }
    
    /* Button styling */
    button[type="submit"] {
        background: linear-gradient(135deg, #3b82f6, #1d4ed8) !important;
        color: #ffffff !important;
        border: none !important;
        transition: all 0.3s ease !important;
    }
    
    button[type="submit"]:hover {
        background: linear-gradient(135deg, #1d4ed8, #1e40af) !important;
        transform: translateY(-1px) !important;
        box-shadow: 0 4px 12px rgba(59, 130, 246, 0.3) !important;
    }
    
    /* Card backgrounds */
    .bg-white\/5 {
        background-color: rgba(255, 255, 255, 0.05) !important;
        backdrop-filter: blur(16px) !important;
        border: 1px solid rgba(255, 255, 255, 0.1) !important;
    }
    
    /* Status badges */
    .bg-green-500\/20 {
        background-color: rgba(34, 197, 94, 0.2) !important;
        color: #86efac !important;
    }
    
    .bg-yellow-500\/20 {
        background-color: rgba(234, 179, 8, 0.2) !important;
        color: #fde047 !important;
    }
    
    .bg-red-500\/20 {
        background-color: rgba(239, 68, 68, 0.2) !important;
        color: #fca5a5 !important;
    }
    
    .bg-orange-500\/20 {
        background-color: rgba(249, 115, 22, 0.2) !important;
        color: #fdba74 !important;
    }
    
    .bg-gray-500\/20 {
        background-color: rgba(107, 114, 128, 0.2) !important;
        color: #d1d5db !important;
    }
    
    /* Network badges */
    .bg-yellow-500\/20 {
        background-color: rgba(234, 179, 8, 0.2) !important;
        color: #fde047 !important;
    }
    
    .bg-red-500\/20 {
        background-color: rgba(239, 68, 68, 0.2) !important;
        color: #fca5a5 !important;
    }
    
    .bg-orange-500\/20 {
        background-color: rgba(249, 115, 22, 0.2) !important;
        color: #fdba74 !important;
    }
    
    /* Text colors */
    .text-white {
        color: #f3f4f6 !important;
    }
    
    .text-gray-300 {
        color: #d1d5db !important;
    }
    
    .text-gray-400 {
        color: #9ca3af !important;
    }
    
    .text-blue-400 {
        color: #60a5fa !important;
    }
    
    .text-green-400 {
        color: #86efac !important;
    }
    

    select.input-focus { background-color: #111827 !important; color: #e5e7eb !important; }
    option { background-color: #111827; color: #e5e7eb; }
</style>

<!-- Main Content -->
<div class="pt-16">
    <div class="container mx-auto px-4">
        <!-- Success/Error Messages -->
        <?php if (!empty($success_message)): ?>
            <div class="bg-green-500/10 border border-green-500/30 text-green-300 px-4 py-3 rounded-xl mb-6">
                <i class="fas fa-check-circle mr-2"></i><?= htmlspecialchars($success_message) ?>
            </div>
        <?php endif; ?>

        <?php if (!empty($error_message)): ?>
            <div class="bg-red-500/10 border border-red-500/30 text-red-300 px-4 py-3 rounded-xl mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i><?= htmlspecialchars($error_message) ?>
            </div>
        <?php endif; ?>

        <!-- Form Section -->
        <div class=" rounded-2xl p-8 shadow-lg max-w-2xl mx-auto">
            <h2 class="text-2xl font-bold text-primary-900 mb-6">
                <i class="fas fa-shopping-cart mr-2 text-accent-500"></i>Order Data Bundle
            </h2>

            <!-- Payment via Paystack notice -->
            <div class="bg-white/5 border border-white/10 rounded-xl p-4 mb-6">
                <h5 class="font-semibold text-white mb-1">
                    <i class="fas fa-lock mr-2"></i>Secure Checkout
                </h5>
                <p class="text-gray-300 text-sm">You'll be redirected to Paystack to complete payment securely.</p>
            </div>

            <!-- Order Form -->
            <form id="order-form" class="space-y-6" action="" method="POST" name="form">
                <div>
                    <label for="momo_name" class="block text-white font-medium mb-2">
                        <i class="fas fa-user mr-2 text-accent-500"></i>MOMO Name
                    </label>
                    <input type="text"
                           data-toggle="tooltip"
                           title="Input the name on the momo number used for payment"
                           maxlength="30"
                           placeholder="Enter your MOMO name"
                           id="momo_name"
                           name="momo_name"
                           class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                           pattern="[a-zA-Z\s]+"
                           title="Please enter only alphabets"
                           required>
                </div>

                <!-- Hidden input fields -->
                <input type="hidden" id="reference" name="reference">
                <input type="hidden" id="megabytes" name="megabytes">
                <input type="hidden" id="received" value="Received" name="received">

                <div>
                    <label for="network_type" class="block text-white font-medium mb-2">
                        <i class="fas fa-network-wired mr-2 text-accent-500"></i>Network Type
                    </label>
                    <select id="network_type"
                            name="network_type"
                            class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                            required>
                        <option value="">Select Network</option>
                        <option value="mtn">MTN</option>
                        <option value="telecel">Telecel (Vodafone)</option>
                        <option value="airtel_tigo">AirtelTigo</option>
                        <option value="big_time">Big-Time</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <label for="package" class="block text-white font-medium mb-2">
                            <i class="fas fa-database mr-2 text-accent-500"></i>Choose Package
                        </label>
                        <select id="package"
                                name="package"
                                class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-alls"
                                required>
                            <option value="">Select Package</option>
                            <!-- Dynamically generate options using JavaScript -->
                        </select>
                    </div>

                    <div>
                        <label for="package_mb" class="block text-white font-medium mb-2" >Package Size</label>
                        <input type="text"
                               id="package_mb"
                               name="package_mb"
                               class="w-full border-2 border-primary-200 rounded-xl p-4 bg-primary-50 text-primary-600 font-medium"
                               readonly>
                    </div>
                    
                    <div>
                        <label for="amount_paid" class="block text-white font-medium mb-2">Amount (GHC)</label>
                        <input type="text"
                               id="amount_paid"
                               name="amount_paid"
                               class="w-full bg-white/10 border border-white/20 rounded-lg p-3 text-white placeholder-gray-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all"
                               readonly>
                    </div>
                </div>

                <div>
                    <label for="momo_number" class="block text-white font-medium mb-2">
                        <i class="fas fa-mobile-alt mr-2 text-accent-500"></i>Beneficiary Number
                    </label>
                    <input type="text"
                           maxlength="10"
                           placeholder="Select network first"
                           id="momo_number"
                           name="momo_number"
                           class="w-full border-2 border-primary-200 rounded-xl p-4 focus:border-accent-500 focus:ring-2 focus:ring-accent-200 transition-all input-focus"
                           title="Please select a network first, then enter a valid phone number for that network"
                           required>
                    <div id="phone_validation_message" class="mt-2 text-sm text-red-400 hidden">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <span id="validation_text"></span>
                    </div>
                    <div id="phone_valid_message" class="mt-2 text-sm text-green-300 hidden">
                        <i class="fas fa-check-circle mr-1"></i>
                        Valid phone number for selected network
                    </div>
                </div>

                <button type="submit" class="w-full bg-gradient-to-r from-accent-500 to-accent-600 text-black py-4 rounded-xl font-semibold hover:from-accent-400 hover:to-accent-500 transition-all transform hover:scale-105 floating-btn">
                    <i class="fas fa-paper-plane mr-2"></i>Submit Order
                </button>
            </form>
        </div>
    </div>
</div>

<?php require_once 'footer.php'; ?>

<!-- Form submission script -->
<script>
    function generateReference() {
        const characters = '0123456789ABCDEFGHIJKLMNPQRSTUVWXYZ';
        let reference = '';
        for (let i = 0; i < 4; i++) {
            reference += characters.charAt(Math.floor(Math.random() * characters.length));
        }
        return reference;
    }

    function copyToClipboard(text) {
        const tempInput = document.createElement('textarea');
        tempInput.style.position = 'absolute';
        tempInput.style.left = '-9999px';
        tempInput.value = text;
        document.body.appendChild(tempInput);
        tempInput.select();
        try {
            document.execCommand('copy');
            console.log('Copied to clipboard:', text);
        } catch (err) {
            console.error('Failed to copy to clipboard:', err);
        }
        document.body.removeChild(tempInput);
    }

    // Generate reference when form loads
    document.addEventListener('DOMContentLoaded', function() {
        const reference = generateReference();
        document.getElementById('reference').value = reference;
        document.getElementById('referenceDisplay').textContent = reference;
    });

    function selectPackageFromCarousel(packageName) {
        document.getElementById('package').value = packageName;
        updateAmountPaidAndMb();
    }
</script>

<script>
    // Network prefixes for validation
    const networkPrefixes = {
        'mtn': ['024', '025', '053', '054', '055', '059'],
        'telecel': ['020', '050'],
        'airtel_tigo': ['027', '057', '026', '056']
    };

    // Network display names
    const networkNames = {
        'mtn': 'MTN',
        'telecel': 'Telecel (Vodafone)',
        'airtel_tigo': 'AirtelTigo'
    };

    document.addEventListener('DOMContentLoaded', function () {
        const networkSelect = document.getElementById('network_type');
        const phoneInput = document.getElementById('momo_number');
        const validationMessage = document.getElementById('phone_validation_message');
        const validMessage = document.getElementById('phone_valid_message');
        const validationText = document.getElementById('validation_text');

        // Update placeholder when network is selected
        networkSelect.addEventListener('change', function() {
            const selectedNetwork = this.value;
            if (selectedNetwork && networkPrefixes[selectedNetwork]) {
                const prefixes = networkPrefixes[selectedNetwork].join(', ');
                phoneInput.placeholder = `e.g. ${networkPrefixes[selectedNetwork][0]}4 000 000`;
                phoneInput.title = `Valid prefixes for ${networkNames[selectedNetwork]}: ${prefixes}`;
                
                // Clear previous validation messages
                hideValidationMessages();
                
                // Clear phone input when network changes
                phoneInput.value = '';
            } else {
                phoneInput.placeholder = 'Select network first';
                phoneInput.title = 'Please select a network first, then enter a valid phone number for that network';
                hideValidationMessages();
            }
        });

        // Phone number validation
        phoneInput.addEventListener('input', function () {
            this.value = this.value.replace(/[^0-9]/g, ''); // Remove non-numeric characters
            if (this.value.length > 10) {
                this.value = this.value.slice(0, 10); // Limit input to 10 characters
            }

            if (this.value.length > 0 && this.value[0] !== '0'){
                this.value = '0' + this.value;
            }

            // Validate phone number against selected network
            validatePhoneNumber();
        });

        function validatePhoneNumber() {
            const selectedNetwork = networkSelect.value;
            const phoneNumber = phoneInput.value;
            
            hideValidationMessages();
            
            if (!selectedNetwork) {
                validationText.textContent = 'Please select a network first';
                validationMessage.classList.remove('hidden');
                return false;
            }
            
            if (phoneNumber.length < 10) {
                validationText.textContent = 'Phone number must be 10 digits';
                validationMessage.classList.remove('hidden');
                return false;
            }
            
            const prefix = phoneNumber.substring(0, 3);
            const validPrefixes = networkPrefixes[selectedNetwork];
            
            if (!validPrefixes.includes(prefix)) {
                validationText.textContent = `Invalid prefix for ${networkNames[selectedNetwork]}. Valid prefixes: ${validPrefixes.join(', ')}`;
                validationMessage.classList.remove('hidden');
                return false;
            }
            
            // Valid phone number
            validMessage.classList.remove('hidden');
            return true;
        }

        function hideValidationMessages() {
            validationMessage.classList.add('hidden');
            validMessage.classList.add('hidden');
        }

        // Validate on form submission
        document.querySelector('form[name="form"]').addEventListener('submit', function(e) {
            if (!validatePhoneNumber()) {
                e.preventDefault();
                phoneInput.focus();
            }
        });
    });
</script>

<script>
    // Dynamic packages will be loaded from database
    const bundlePackages = <?php
    // Fetch packages from database based on selected network
    $network_type = isset($_POST['network_type']) ? $_POST['network_type'] : 'mtn';
    $packages_query = "SELECT package_name, price, package_size_mb FROM customer_packages WHERE network_type = ? AND is_active = 1 ORDER BY sort_order";
    $stmt = $conn->prepare($packages_query);
    
    if ($stmt) {
        $stmt->bind_param("s", $network_type);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $packages = [];
        while ($row = $result->fetch_assoc()) {
            $packages[$row['package_name']] = [
                'price' => floatval($row['price']),
                'size_mb' => intval($row['package_size_mb'])
            ];
        }
        $stmt->close();
    } else {
        // Fallback packages if database query fails
        $packages = [
            '1GB' => ['price' => 5.0, 'size_mb' => 1024],
            '2GB' => ['price' => 10.0, 'size_mb' => 2048],
            '5GB' => ['price' => 25.0, 'size_mb' => 5120],
            '10GB' => ['price' => 50.0, 'size_mb' => 10240]
        ];
        error_log("Failed to prepare packages query: " . $conn->error);
    }
    
    echo json_encode($packages);
    ?>;

    document.addEventListener('DOMContentLoaded', function () {
        const packageSelect = document.getElementById('package');
        const amountPaidInput = document.getElementById('amount_paid');
        const packageMbInput = document.getElementById('package_mb');
        const networkSelect = document.getElementById('network_type');

        function updateAmountPaidAndMb() {
            const selectedPackage = packageSelect.value;
            if (selectedPackage) {
                const packageData = bundlePackages[selectedPackage];
                let price, packageInMb;

                if (packageData && typeof packageData === 'object') {
                    // New format with size_mb
                    price = packageData.price;
                    packageInMb = packageData.size_mb;
                } else if (typeof packageData === 'number') {
                    // Old format - extract from package name
                    price = packageData;
                    if (selectedPackage.toUpperCase().includes('GB')) {
                        const gbValue = parseFloat(selectedPackage.toUpperCase().replace(/[^0-9.]/g, ''));
                        packageInMb = gbValue * 1024;
                    } else if (selectedPackage.toUpperCase().includes('MB')) {
                        packageInMb = parseFloat(selectedPackage.toUpperCase().replace(/[^0-9.]/g, ''));
                    } else {
                        packageInMb = 0; // fallback
                    }
                } else {
                    price = 0;
                    packageInMb = 0;
                }

                amountPaidInput.value = price;
                packageMbInput.value = packageInMb + ' MB';
                document.getElementById('megabytes').value = packageInMb; // Set the hidden input field
            } else {
                amountPaidInput.value = '';
                packageMbInput.value = '';
                document.getElementById('megabytes').value = ''; // Clear the hidden input field
            }
        }

        function loadPackagesForNetwork(networkType) {
            // Clear existing options
            packageSelect.innerHTML = '<option value="">Select Package</option>';
            
            // Load packages for the selected network
            fetch('get_packages.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: 'network_type=' + encodeURIComponent(networkType)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Update bundlePackages object
                    Object.keys(bundlePackages).forEach(key => delete bundlePackages[key]);
                    Object.assign(bundlePackages, data.packages);
                    
                    // Add options to select
                    for (const [packageName, packageData] of Object.entries(data.packages)) {
                        const option = document.createElement('option');
                        option.value = packageName;
                        option.textContent = packageName;
                        packageSelect.appendChild(option);
                    }
                }
            })
            .catch(error => {
                console.error('Error loading packages:', error);
            });
        }

        // Load initial packages
        for (const [packageName, price] of Object.entries(bundlePackages)) {
            const option = document.createElement('option');
            option.value = packageName;
            option.textContent = packageName;
            packageSelect.appendChild(option);
        }

        // Listen for network changes
        if (networkSelect) {
            networkSelect.addEventListener('change', function() {
                loadPackagesForNetwork(this.value);
            });
        }

        packageSelect.addEventListener('change', updateAmountPaidAndMb);
        updateAmountPaidAndMb();
    });
</script>
