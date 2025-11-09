<?php
session_start();
require_once 'config.php';

// Get AFA registration fee for public users
$afa_fee = 0; // Initialize to 0
$fee_result = mysqli_query($conn, "SELECT setting_value FROM afa_settings WHERE setting_key = 'afa_registration_fee_public'");
if ($fee_result && mysqli_num_rows($fee_result) > 0) {
    $fee_row = mysqli_fetch_assoc($fee_result);
    $afa_fee = floatval($fee_row['setting_value']);
}

// Handle form submission
$success_message = '';
$error_message = '';

// Check if fee is properly configured
if ($afa_fee <= 0) {
    $error_message = "AFA registration fee is not configured. Please contact administrator.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_afa_registration']) && $afa_fee > 0) {
    $fullname = trim($_POST['fullname']);
    $phone_number = trim($_POST['phone_number']);
    $email = trim($_POST['email']);
    $residence = trim($_POST['residence']);
    $region = trim($_POST['region']);
    $occupation = trim($_POST['occupation']);
    $id_number = trim($_POST['id_number']);
    $id_type = $_POST['id_type'];
    
    // Validation
    $errors = [];
    
    if (empty($fullname)) {
        $errors[] = "Full name is required";
    }
    
    if (empty($phone_number)) {
        $errors[] = "Phone number is required";
    } elseif (!preg_match('/^[0-9+\-\s()]+$/', $phone_number)) {
        $errors[] = "Invalid phone number format";
    }
    
    if (empty($email)) {
        $errors[] = "Email address is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email address format";
    }
    
    if (empty($residence)) {
        $errors[] = "Residence is required";
    }
    
    if (empty($region)) {
        $errors[] = "Region is required";
    }
    
    if (empty($occupation)) {
        $errors[] = "Occupation is required";
    }
    
    if (empty($id_number)) {
        $errors[] = "ID number is required";
    }
    
    if (empty($id_type)) {
        $errors[] = "ID type is required";
    }
    
    if (empty($errors)) {
        // Generate payment reference
        $payment_reference = 'PUBLIC-AFA-' . time() . '-' . rand(1000, 9999);
        
        // Insert into dedicated public AFA registrations table
        $stmt = $conn->prepare("INSERT INTO public_afa_registrations (fullname, phone_number, email, residence, region, occupation, id_number, id_type, fee_amount, payment_status, payment_reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, 'pending')");
        $stmt->bind_param("ssssssssds", $fullname, $phone_number, $email, $residence, $region, $occupation, $id_number, $id_type, $afa_fee, $payment_reference);
        
        if ($stmt->execute()) {
            $registration_id = $conn->insert_id;
            // Redirect to payment
            header("Location: public_afa_payment.php?ref=" . urlencode($payment_reference) . "&id=" . $registration_id);
            exit();
        } else {
            $error_message = "Error submitting registration: " . $conn->error;
        }
        $stmt->close();
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Set page title
$page_title = 'AFA Registration';
?>

<?php require_once 'header.php'; ?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
</style>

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

    <!-- Main Content -->
    <div class="relative z-10">
        <div class="container mx-auto px-4 py-20 max-w-6xl">
            <!-- Enhanced Page Title -->
            <div class="text-center mb-16">
                <div class="inline-flex items-center px-6 py-3 rounded-full text-sm bg-white/5 backdrop-blur-sm border border-white/10 mb-8">
                    <span class="w-2 h-2 rounded-full bg-green-400 mr-3"></span>
                    <span class="text-gray-200 font-medium">Join Our Partner Program</span>
                </div>
                
                <h1 class="text-5xl md:text-6xl font-bold text-white mb-6">
                    <span class="text-white">Register Afa</span>
                    <br>
                    <span class="bg-gradient-to-r from-yellow-400 to-orange-500 bg-clip-text text-transparent">
                        Now
                    </span>
                </h1>
              
            </div>

        <!-- Messages -->
        <?php if ($success_message): ?>
            <div class="bg-green-900/20 border border-green-500/30 text-green-300 px-6 py-4 rounded-lg mb-8 max-w-4xl mx-auto">
                <i class="fas fa-check-circle mr-2"></i><?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-900/20 border border-red-500/30 text-red-300 px-6 py-4 rounded-lg mb-8 max-w-4xl mx-auto">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Enhanced Registration Form -->
            <div class="lg:col-span-2">
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-8 hover:bg-white/10 transition-all duration-300">
                    <h2 class="text-2xl font-bold text-white mb-8">
                        <i class="fas fa-user-plus mr-3 text-yellow-400"></i>Agent Registration Form
                    </h2>
                    
                    <form method="POST" class="space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="fullname" class="block text-sm font-medium text-white mb-2">Full Name *</label>
                                <input type="text" id="fullname" name="fullname" required 
                                       class="w-full px-4 py-3 bg-white/5 backdrop-blur-sm text-white rounded-lg placeholder-gray-400"
                                       placeholder="Enter your full name"
                                       value="<?php echo isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''; ?>">
                            </div>

                            <div>
                                <label for="phone_number" class="block text-sm font-medium text-white mb-2">Phone Number *</label>
                                <input type="tel" id="phone_number" name="phone_number" required 
                                       class="w-full px-4 py-3 bg-white/5 backdrop-blur-sm text-white rounded-lg placeholder-gray-400"
                                       placeholder="e.g., +233 24 123 4567"
                                       value="<?php echo isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''; ?>">
                            </div>
                        </div>

                        <div>
                            <label for="email" class="block text-sm font-medium text-white mb-2">Email Address *</label>
                            <input type="email" id="email" name="email" required 
                                   class="w-full px-4 py-3 bg-white/5 backdrop-blur-sm text-white rounded-lg placeholder-gray-400"
                                   placeholder="e.g., yourname@example.com"
                                   value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="residence" class="block text-sm font-medium text-white mb-2">Residence *</label>
                                <input type="text" id="residence" name="residence" required 
                                       class="w-full px-4 py-3 bg-white/5 backdrop-blur-sm text-white rounded-lg placeholder-gray-400"
                                       placeholder="e.g., Sefwi Bekwai"
                                       value="<?php echo isset($_POST['residence']) ? htmlspecialchars($_POST['residence']) : ''; ?>">
                            </div>

                            <div>
                                <label for="region" class="block text-sm font-medium text-white mb-2">Region *</label>
                                <select id="region" name="region" required 
                                        class="w-full px-4 py-3 bg-slate-700 border border-white/20 text-white rounded-lg transition-all focus:outline-none">
                                    <option value="">Select Region</option>
                                    <option value="Greater Accra" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Greater Accra') ? 'selected' : ''; ?>>Greater Accra</option>
                                    <option value="Ashanti" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Ashanti') ? 'selected' : ''; ?>>Ashanti</option>
                                    <option value="Western" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Western') ? 'selected' : ''; ?>>Western</option>
                                    <option value="Western North" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Western North') ? 'selected' : ''; ?>>Western North</option>
                                    <option value="Central" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Central') ? 'selected' : ''; ?>>Central</option>
                                    <option value="Eastern" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Eastern') ? 'selected' : ''; ?>>Eastern</option>
                                    <option value="Volta" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Volta') ? 'selected' : ''; ?>>Volta</option>
                                    <option value="Oti" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Oti') ? 'selected' : ''; ?>>Oti</option>
                                    <option value="Northern" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Northern') ? 'selected' : ''; ?>>Northern</option>
                                    <option value="Savannah" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Savannah') ? 'selected' : ''; ?>>Savannah</option>
                                    <option value="North East" <?php echo (isset($_POST['region']) && $_POST['region'] == 'North East') ? 'selected' : ''; ?>>North East</option>
                                    <option value="Upper East" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Upper East') ? 'selected' : ''; ?>>Upper East</option>
                                    <option value="Upper West" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Upper West') ? 'selected' : ''; ?>>Upper West</option>
                                    <option value="Bono" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Bono') ? 'selected' : ''; ?>>Bono</option>
                                    <option value="Bono East" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Bono East') ? 'selected' : ''; ?>>Bono East</option>
                                    <option value="Ahafo" <?php echo (isset($_POST['region']) && $_POST['region'] == 'Ahafo') ? 'selected' : ''; ?>>Ahafo</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="occupation" class="block text-sm font-medium text-white mb-2">Occupation *</label>
                            <input type="text" id="occupation" name="occupation" required 
                                   class="w-full px-4 py-3 bg-[#0b1220] border border-gray-600 text-white rounded-lg focus:outline-none transition-all"
                                   placeholder="e.g., Teacher, Business Owner, Student"
                                   value="<?php echo isset($_POST['occupation']) ? htmlspecialchars($_POST['occupation']) : ''; ?>">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="id_number" class="block text-sm font-medium text-white mb-2">ID Number *</label>
                                <input type="text" id="id_number" name="id_number" required 
                                       class="w-full px-4 py-3 bg-white/5 backdrop-blur-sm text-white rounded-lg  placeholder-gray-400"
                                       placeholder="Enter your ID number"
                                       value="<?php echo isset($_POST['id_number']) ? htmlspecialchars($_POST['id_number']) : ''; ?>">
                            </div>

                            <div>
                                <label for="id_type" class="block text-sm font-medium text-white mb-2">ID Type *</label>
                                <select id="id_type" name="id_type" required 
                                        class="w-full px-4 py-3 bg-slate-700 border border-white/20 text-white rounded-lg focus:outline-none transition-all">
                                    <option value="">Select ID Type</option>
                                    <option value="Ghana Card" <?php echo (isset($_POST['id_type']) && $_POST['id_type'] == 'Ghana Card') ? 'selected' : ''; ?>>Ghana Card</option>
                                    <option value="Voters ID" <?php echo (isset($_POST['id_type']) && $_POST['id_type'] == 'Voters ID') ? 'selected' : ''; ?>>Voters ID</option>
                                </select>
                            </div>
                        </div>

                        <!-- Enhanced Fee Information -->
                        <?php if ($afa_fee > 0): ?>
                        <div class="bg-white/5 backdrop-blur-sm rounded-lg p-6">
                            <div class="flex items-center justify-between">
                                <div>
                                    <h3 class="text-lg font-semibold text-yellow-300">Partner Registration Fee</h3>
                                    <p class="text-sm text-gray-300">One-time payment to activate your agent account</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold text-yellow-300">¢<?php echo number_format($afa_fee, 2); ?></p>
                                </div>
                            </div>
                        </div>

                        <button type="submit" name="submit_afa_registration" 
                                class="w-full bg-gradient-to-r from-yellow-400 to-orange-500 hover:from-yellow-300 hover:to-orange-400 text-black font-bold py-4 px-6 rounded-lg transition-all text-lg transform hover:scale-105 shadow-lg hover:shadow-xl">
                            <i class="fas fa-credit-card mr-2"></i>Complete Registration (¢<?php echo number_format($afa_fee, 2); ?>)
                        </button>
                        <?php else: ?>
                        <div class="bg-red-900/20 border border-red-500/30 rounded-lg p-6">
                            <div class="flex items-center">
                                <i class="fas fa-exclamation-triangle text-red-400 mr-3 text-2xl"></i>
                                <div>
                                    <h3 class="text-lg font-semibold text-red-300">Registration Unavailable</h3>
                                    <p class="text-sm text-red-200">AFA registration fee is not configured. Please contact administrator.</p>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Enhanced Benefits & Information -->
            <div class="space-y-6">
            
                <!-- Partner Requirements Card -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-6 hover:bg-white/10 transition-all duration-300">
                    <h3 class="text-xl font-bold text-white mb-6">
                        <i class="fas fa-clipboard-list mr-2 text-blue-400"></i>Partner Requirements
                    </h3>
                    <div class="space-y-3">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-id-card text-blue-400"></i>
                            <span class="text-gray-300 text-sm">Valid Ghana Card or Voters ID</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-phone text-blue-400"></i>
                            <span class="text-gray-300 text-sm">Active mobile number</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-envelope text-blue-400"></i>
                            <span class="text-gray-300 text-sm">Valid email address</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-money-bill text-blue-400"></i>
                            <span class="text-gray-300 text-sm">Partner fee: ¢<?php echo number_format($afa_fee, 2); ?></span>
                        </div>
                    </div>
                </div>

                <!-- Partner Benefits Card -->
                <div class="bg-white/5 backdrop-blur-sm border border-white/10 rounded-2xl p-6 hover:bg-white/10 transition-all duration-300">
                    <h3 class="text-xl font-bold text-white mb-4">
                        <i class="fas fa-star mr-2 text-green-400"></i>Partner Benefits
                    </h3>
                    <div class="space-y-3">
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-dollar-sign text-green-400"></i>
                            <span class="text-gray-300 text-sm">Earn commissions on sales</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-chart-line text-green-400"></i>
                            <span class="text-gray-300 text-sm">Track your performance</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-users text-green-400"></i>
                            <span class="text-gray-300 text-sm">Build your client base</span>
                        </div>
                        <div class="flex items-center space-x-3">
                            <i class="fas fa-clock text-green-400"></i>
                            <span class="text-gray-300 text-sm">24/7 platform access</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Enhanced Page Interactions Script -->
    <script>
        // Animated Background Particles
        (function() {
            const container = document.querySelector('.particles-container');
            if (!container) return;
            
            function createParticle() {
                const particle = document.createElement('div');
                particle.className = 'absolute w-1 h-1 bg-white/20 rounded-full animate-pulse';
                particle.style.left = Math.random() * 100 + '%';
                particle.style.top = Math.random() * 100 + '%';
                particle.style.animationDuration = (Math.random() * 3 + 2) + 's';
                particle.style.animationDelay = Math.random() * 2 + 's';
                container.appendChild(particle);
                
                setTimeout(() => {
                    if (particle.parentNode) {
                        particle.parentNode.removeChild(particle);
                    }
                }, 5000);
            }
            
            // Create particles periodically
            setInterval(createParticle, 800);
            for (let i = 0; i < 20; i++) {
                setTimeout(createParticle, i * 200);
            }
        })();

        // Form validation and enhancement
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                // Basic form validation is handled by HTML5 required attributes
                // Additional validation can be added here if needed
            });

            // Add focus effects to form inputs
            const inputs = document.querySelectorAll('input, select');
            inputs.forEach(input => {
                input.addEventListener('focus', function() {
                    this.parentElement.classList.add('ring-2', 'ring-yellow-500/50');
                });
                
                input.addEventListener('blur', function() {
                    this.parentElement.classList.remove('ring-2', 'ring-yellow-500/50');
                });
            });
        });

        // Parallax effect for background elements
        (function() {
            const parallaxElements = document.querySelectorAll('[class*="blur-3xl"]');
            if (parallaxElements.length === 0) return;
            
            window.addEventListener('scroll', () => {
                const scrolled = window.pageYOffset;
                const rate = scrolled * -0.5;
                
                parallaxElements.forEach((el, index) => {
                    const speed = 0.5 + (index * 0.2);
                    el.style.transform = `translateY(${rate * speed}px)`;
                });
            });
        })();
    </script>

<?php require_once 'footer.php'; ?>
