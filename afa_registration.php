<?php
session_start();
require_once 'config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];
$sessionRole = isset($_SESSION['role']) ? $_SESSION['role'] : null;

// Role-based access control
if ($sessionRole && !in_array($sessionRole, ['agent', 'super_agent'])) {
    header('Location: index.php');
    exit();
}

// Get user info
$result = mysqli_query($conn, "SELECT username, email, balance, role FROM agents WHERE id = $user_id");
$user = mysqli_fetch_assoc($result);
$username = isset($user['username']) ? $user['username'] : 'Unknown';
$user_email = isset($user['email']) ? $user['email'] : '';
$role = isset($user['role']) ? $user['role'] : 'agent';
$balance = isset($user['balance']) ? $user['balance'] : 0;

// Get AFA registration fee based on user role
$fee_key = 'afa_registration_fee_public'; // Default to public fee

// Determine fee key based on user role
if ($role === 'agent') {
    $fee_key = 'afa_registration_fee_agent';
} elseif ($role === 'super_agent') {
    $fee_key = 'afa_registration_fee_super_agent';
}

// Get the actual fee from settings
$afa_fee = 0; // Initialize to 0
$fee_result = mysqli_query($conn, "SELECT setting_value FROM afa_settings WHERE setting_key = '$fee_key'");
if ($fee_result && mysqli_num_rows($fee_result) > 0) {
    $fee_row = mysqli_fetch_assoc($fee_result);
    $afa_fee = floatval($fee_row['setting_value']);
}

// Handle form submission
$success_message = '';
$error_message = '';
$editing_registration = null;
$edit_mode = false;

// Check if editing an existing registration
if (isset($_GET['edit']) && !empty($_GET['edit'])) {
    $edit_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM afa_registrations WHERE id = ? AND user_id = ? AND payment_status = 'pending'");
    $stmt->bind_param("ii", $edit_id, $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $editing_registration = $result->fetch_assoc();
    $stmt->close();
    
    if ($editing_registration) {
        $edit_mode = true;
    }
}

// Check if fee is properly configured
if ($afa_fee <= 0) {
    $error_message = "AFA registration fee is not configured. Please contact administrator.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_afa_registration']) && $afa_fee > 0) {
    $fullname = trim($_POST['fullname']);
    $phone_number = trim($_POST['phone_number']);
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
    } else {
        // Remove all non-digit characters for validation
        $clean_phone = preg_replace('/[^0-9]/', '', $phone_number);
        
        // Validate Ghana phone number format
        // Accepts: 0XXXXXXXXX (10 digits) or 233XXXXXXXXX (12 digits) or +233XXXXXXXXX
        if (preg_match('/^233[0-9]{9}$/', $clean_phone)) {
            // Valid with 233 country code
        } elseif (preg_match('/^0[0-9]{9}$/', $clean_phone)) {
            // Valid with leading 0
        } else {
            $errors[] = "Invalid phone number format. Use format: 0XXXXXXXXX (e.g., 0241234567) or +233XXXXXXXXX";
        }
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
        if ($edit_mode && $editing_registration) {
            // Update existing registration
            $edit_id = intval($_POST['edit_id']);
            $stmt = $conn->prepare("UPDATE afa_registrations SET fullname = ?, phone_number = ?, residence = ?, region = ?, occupation = ?, id_number = ?, id_type = ? WHERE id = ? AND user_id = ? AND payment_status = 'pending'");
            $stmt->bind_param("sssssssii", $fullname, $phone_number, $residence, $region, $occupation, $id_number, $id_type, $edit_id, $user_id);
            
            if ($stmt->execute()) {
                $success_message = "Registration updated successfully! You can now proceed to payment.";
                $editing_registration = null;
                $edit_mode = false;
                // Refresh the page to show updated data
                header("Location: afa_registration.php?updated=1");
                exit();
            } else {
                $error_message = "Error updating registration: " . $conn->error;
            }
            $stmt->close();
        } else {
            // Generate payment reference
            $payment_reference = 'AGT-' . time() . '-' . rand(10000, 99999);
            
            // Insert into database
            $stmt = $conn->prepare("INSERT INTO afa_registrations (user_id, fullname, phone_number, residence, region, occupation, id_number, id_type, fee_amount, payment_status, payment_reference, status) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, 'pending')");
            $stmt->bind_param("isssssssds", $user_id, $fullname, $phone_number, $residence, $region, $occupation, $id_number, $id_type, $afa_fee, $payment_reference);
            
            if ($stmt->execute()) {
                $registration_id = $conn->insert_id;
                // Redirect to payment
                header("Location: afa_payment.php?ref=" . urlencode($payment_reference) . "&id=" . $registration_id);
                exit();
            } else {
                $error_message = "Error submitting registration: " . $conn->error;
            }
            $stmt->close();
        }
    } else {
        $error_message = implode("<br>", $errors);
    }
}

// Get user's existing AFA registrations
$afa_registrations = [];
$result = mysqli_query($conn, "SELECT * FROM afa_registrations WHERE user_id = $user_id ORDER BY created_at DESC");
if ($result) {
    while ($row = mysqli_fetch_assoc($result)) {
        $afa_registrations[] = $row;
    }
}

// Check for success messages
if (isset($_GET['updated']) && $_GET['updated'] == 1) {
    $success_message = "Registration updated successfully! You can now proceed to payment.";
}
?>

<?php
// Include header
include 'includes/user_header.php';
?>

<style>
    /* Force all labels to be white - override tech.css */
    label {
        color: #ffffff !important;
    }
</style>

    <!-- Main Content -->
    <div class="container mx-auto px-4 py-8 max-w-5xl">
        <!-- Page Title -->
        <div class="mb-8">
            <h1 class="text-3xl font-bold text-gray-200 mb-2">AFA Registration</h1>
            <p class="text-gray-400">Submit your AFA registration form for approval</p>
        </div>

        <!-- Messages -->
        <?php if ($success_message): ?>
            <div class="bg-green-900/20 border border-green-500/30 text-green-300 px-4 py-3 rounded-lg mb-6">
                <i class="fas fa-check-circle mr-2"></i><?php echo $success_message; ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message): ?>
            <div class="bg-red-900/20 border border-red-500/30 text-red-300 px-4 py-3 rounded-lg mb-6">
                <i class="fas fa-exclamation-circle mr-2"></i><?php echo $error_message; ?>
            </div>
        <?php endif; ?>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Registration Form -->
            <div class="bg-[#111827] rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-semibold text-gray-200 mb-6">
                    <i class="fas <?php echo $edit_mode ? 'fa-edit' : 'fa-user-plus'; ?> mr-2 text-accent-400"></i><?php echo $edit_mode ? 'Edit AFA Registration' : 'New AFA Registration'; ?>
                </h2>
                
                <?php if ($edit_mode): ?>
                <div class="bg-blue-900/20 border border-blue-500/30 text-blue-300 px-4 py-3 rounded-lg mb-4 text-sm">
                    <i class="fas fa-info-circle mr-2"></i>You are editing your registration. Update the information below and submit.
                </div>
                <?php endif; ?>
                
                <form method="POST" class="space-y-4">
                    <?php if ($edit_mode && $editing_registration): ?>
                        <input type="hidden" name="edit_id" value="<?php echo $editing_registration['id']; ?>">
                    <?php endif; ?>
                    
                    <div>
                        <label for="fullname" class="block text-sm font-medium text-white mb-1">Full Name *</label>
                        <input type="text" id="fullname" name="fullname" required 
                               class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent"
                               value="<?php echo $edit_mode && $editing_registration ? htmlspecialchars($editing_registration['fullname']) : (isset($_POST['fullname']) ? htmlspecialchars($_POST['fullname']) : ''); ?>">
                    </div>

                    <div>
                        <label for="phone_number" class="block text-sm font-medium text-white mb-1">Phone Number *</label>
                        <input type="tel" id="phone_number" name="phone_number" required 
                               class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent"
                               placeholder="0241234567 or +233241234567"
                               pattern="^(\+?233|0)[0-9]{9}$"
                               title="Enter a valid Ghana phone number: 0XXXXXXXXX or +233XXXXXXXXX"
                               value="<?php echo $edit_mode && $editing_registration ? htmlspecialchars($editing_registration['phone_number']) : (isset($_POST['phone_number']) ? htmlspecialchars($_POST['phone_number']) : ''); ?>">
                        <p class="text-xs text-gray-400 mt-1">Format: 0241234567 or +233241234567</p>
                    </div>

                    <div>
                        <label for="residence" class="block text-sm font-medium text-white mb-1">Residence *</label>
                        <input type="text" id="residence" name="residence" required 
                               class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent"
                               placeholder="e.g., Sefwi Bekwai"
                               value="<?php echo $edit_mode && $editing_registration ? htmlspecialchars($editing_registration['residence']) : (isset($_POST['residence']) ? htmlspecialchars($_POST['residence']) : ''); ?>">
                    </div>

                    <div>
                        <label for="region" class="block text-sm font-medium text-white mb-1">Region *</label>
                        <select id="region" name="region" required 
                                class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent">
                            <option value="">Select Region</option>
                            <?php
                            $selected_region = $edit_mode && $editing_registration ? $editing_registration['region'] : (isset($_POST['region']) ? $_POST['region'] : '');
                            ?>
                            <option value="Greater Accra" <?php echo ($selected_region == 'Greater Accra') ? 'selected' : ''; ?>>Greater Accra</option>
                            <option value="Ashanti" <?php echo ($selected_region == 'Ashanti') ? 'selected' : ''; ?>>Ashanti</option>
                            <option value="Western" <?php echo ($selected_region == 'Western') ? 'selected' : ''; ?>>Western</option>
                            <option value="Western North" <?php echo ($selected_region == 'Western North') ? 'selected' : ''; ?>>Western North</option>
                            <option value="Central" <?php echo ($selected_region == 'Central') ? 'selected' : ''; ?>>Central</option>
                            <option value="Eastern" <?php echo ($selected_region == 'Eastern') ? 'selected' : ''; ?>>Eastern</option>
                            <option value="Volta" <?php echo ($selected_region == 'Volta') ? 'selected' : ''; ?>>Volta</option>
                            <option value="Oti" <?php echo ($selected_region == 'Oti') ? 'selected' : ''; ?>>Oti</option>
                            <option value="Northern" <?php echo ($selected_region == 'Northern') ? 'selected' : ''; ?>>Northern</option>
                            <option value="Savannah" <?php echo ($selected_region == 'Savannah') ? 'selected' : ''; ?>>Savannah</option>
                            <option value="North East" <?php echo ($selected_region == 'North East') ? 'selected' : ''; ?>>North East</option>
                            <option value="Upper East" <?php echo ($selected_region == 'Upper East') ? 'selected' : ''; ?>>Upper East</option>
                            <option value="Upper West" <?php echo ($selected_region == 'Upper West') ? 'selected' : ''; ?>>Upper West</option>
                            <option value="Bono" <?php echo ($selected_region == 'Bono') ? 'selected' : ''; ?>>Bono</option>
                            <option value="Bono East" <?php echo ($selected_region == 'Bono East') ? 'selected' : ''; ?>>Bono East</option>
                            <option value="Ahafo" <?php echo ($selected_region == 'Ahafo') ? 'selected' : ''; ?>>Ahafo</option>
                        </select>
                    </div>

                    <div>
                        <label for="occupation" class="block text-sm font-medium text-white mb-1">Occupation *</label>
                        <input type="text" id="occupation" name="occupation" required 
                               class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent"
                               value="<?php echo $edit_mode && $editing_registration ? htmlspecialchars($editing_registration['occupation']) : (isset($_POST['occupation']) ? htmlspecialchars($_POST['occupation']) : ''); ?>">
                    </div>


                    <div>
                        <label for="id_number" class="block text-sm font-medium text-white mb-1">ID Number *</label>
                        <input type="text" id="id_number" name="id_number" required 
                               class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent"
                               value="<?php echo $edit_mode && $editing_registration ? htmlspecialchars($editing_registration['id_number']) : (isset($_POST['id_number']) ? htmlspecialchars($_POST['id_number']) : ''); ?>">
                    </div>

                    <div>
                        <label for="id_type" class="block text-sm font-medium text-white mb-1">ID Type *</label>
                        <select id="id_type" name="id_type" required 
                                class="w-full px-3 py-2 bg-[#0b1220] border border-gray-600 text-gray-200 rounded-lg focus:outline-none focus:ring-2 focus:ring-accent-500 focus:border-transparent">
                            <?php
                            $selected_id_type = $edit_mode && $editing_registration ? $editing_registration['id_type'] : (isset($_POST['id_type']) ? $_POST['id_type'] : '');
                            ?>
                            <option value="">Select ID Type</option>
                            <option value="Ghana Card" <?php echo ($selected_id_type == 'Ghana Card') ? 'selected' : ''; ?>>Ghana Card</option>
                            <option value="Voters ID" <?php echo ($selected_id_type == 'Voters ID') ? 'selected' : ''; ?>>Voters ID</option>
                        </select>
                    </div>

                    <!-- Fee Information -->
                    <?php if ($afa_fee > 0): ?>
                    <div class="bg-yellow-900/20 border border-yellow-500/30 rounded-lg p-4 mb-4">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-sm font-semibold text-yellow-300">Registration Fee</h3>
                                <p class="text-xs text-yellow-200">Payment required to complete registration</p>
                            </div>
                            <div class="text-right">
                                <p class="text-lg font-bold text-yellow-300">¢<?php echo number_format($afa_fee, 2); ?></p>
                            </div>
                        </div>
                    </div>

                    <button type="submit" name="submit_afa_registration" 
                            class="w-full bg-gradient-to-r from-accent-500 to-accent-600 hover:from-accent-600 hover:to-accent-700 text-black font-semibold py-3 px-4 rounded-lg transition-all">
                        <?php if ($edit_mode): ?>
                            <i class="fas fa-save mr-2"></i>Update Registration
                        <?php else: ?>
                            <i class="fas fa-credit-card mr-2"></i>Proceed to Payment (¢<?php echo number_format($afa_fee, 2); ?>)
                        <?php endif; ?>
                    </button>
                    <?php if ($edit_mode): ?>
                        <a href="afa_registration.php" class="w-full bg-gray-600 hover:bg-gray-700 text-white font-medium py-3 px-4 rounded-lg transition-all text-center block">
                            <i class="fas fa-times mr-2"></i>Cancel Edit
                        </a>
                    <?php endif; ?>
                    <?php else: ?>
                    <div class="bg-red-900/20 border border-red-500/30 rounded-lg p-4 mb-4">
                        <div class="flex items-center">
                            <i class="fas fa-exclamation-triangle text-red-400 mr-3"></i>
                            <div>
                                <h3 class="text-sm font-semibold text-red-300">Registration Unavailable</h3>
                                <p class="text-xs text-red-200">AFA registration fee is not configured. Please contact administrator.</p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Registration History -->
            <div class="bg-[#111827] rounded-2xl shadow-lg p-6">
                <h2 class="text-xl font-semibold text-gray-200 mb-6">
                    <i class="fas fa-history mr-2 text-green-400"></i>Registration History
                </h2>
                
                <?php if (empty($afa_registrations)): ?>
                    <div class="text-center py-8 text-gray-400">
                        <i class="fas fa-inbox text-4xl mb-4"></i>
                        <p>No registrations found</p>
                    </div>
                <?php else: ?>
                    <div class="space-y-4 max-h-96 overflow-y-auto">
                        <?php foreach ($afa_registrations as $registration): ?>
                            <div class="border border-gray-600 rounded-lg p-4 bg-[#0b1220]">
                                <div class="flex items-center justify-between mb-2">
                                    <h3 class="font-semibold text-gray-200"><?php echo htmlspecialchars($registration['fullname']); ?></h3>
                                    <span class="px-2 py-1 text-xs rounded-full 
                                        <?php 
                                        switch($registration['status']) {
                                            case 'pending': echo 'bg-yellow-900/30 text-yellow-300 border border-yellow-500/30'; break;
                                            case 'approved': echo 'bg-green-900/30 text-green-300 border border-green-500/30'; break;
                                            case 'rejected': echo 'bg-red-900/30 text-red-300 border border-red-500/30'; break;
                                        }
                                        ?>">
                                        <?php echo ucfirst($registration['status']); ?>
                                    </span>
                                </div>
                                
                                <div class="text-sm text-gray-300 space-y-1">
                                    <p><strong>Phone:</strong> <?php echo htmlspecialchars($registration['phone_number'] ?? ''); ?></p>
                                    <p><strong>Residence:</strong> <?php echo htmlspecialchars($registration['residence'] ?? ''); ?></p>
                                    <p><strong>Region:</strong> <?php echo htmlspecialchars($registration['region'] ?? ''); ?></p>
                                    <p><strong>Occupation:</strong> <?php echo htmlspecialchars($registration['occupation'] ?? ''); ?></p>
                                    <p><strong>ID:</strong> <?php echo htmlspecialchars(($registration['id_type'] ?? '') . ' - ' . ($registration['id_number'] ?? '')); ?></p>
                                    <p><strong>Fee:</strong> ¢<?php echo number_format($registration['fee_amount'] ?? 0, 2); ?></p>
                                    <p><strong>Payment:</strong> 
                                        <span class="px-2 py-1 text-xs rounded-full 
                                            <?php 
                                            switch($registration['payment_status']) {
                                                case 'pending': echo 'bg-yellow-900/30 text-yellow-300 border border-yellow-500/30'; break;
                                                case 'paid': echo 'bg-green-900/30 text-green-300 border border-green-500/30'; break;
                                                case 'failed': echo 'bg-red-900/30 text-red-300 border border-red-500/30'; break;
                                            }
                                            ?>">
                                            <?php echo ucfirst($registration['payment_status']); ?>
                                        </span>
                                    </p>
                                    <p><strong>Submitted:</strong> <?php echo date('M j, Y g:i A', strtotime($registration['created_at'])); ?></p>
                                    
                                    <?php if ($registration['status'] == 'rejected' && !empty($registration['rejection_reason'])): ?>
                                        <p class="text-red-300"><strong>Rejection Reason:</strong> <?php echo htmlspecialchars($registration['rejection_reason'] ?? ''); ?></p>
                                    <?php endif; ?>
                                </div>
                                
                                <!-- Action Buttons -->
                                <?php if ($registration['payment_status'] == 'pending'): ?>
                                    <div class="mt-3 pt-3 border-t border-gray-600 flex gap-2">
                                        <a href="?edit=<?php echo $registration['id']; ?>" 
                                           class="flex-1 bg-blue-600 hover:bg-blue-700 text-white text-xs font-medium py-2 px-3 rounded transition-colors text-center">
                                            <i class="fas fa-edit mr-1"></i>Edit
                                        </a>
                                        <a href="afa_payment.php?ref=<?php echo urlencode($registration['payment_reference']); ?>&id=<?php echo $registration['id']; ?>" 
                                           class="flex-1 bg-green-600 hover:bg-green-700 text-white text-xs font-medium py-2 px-3 rounded transition-colors text-center">
                                            <i class="fas fa-credit-card mr-1"></i>Pay Now
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Form validation
        document.addEventListener('DOMContentLoaded', function() {
            const form = document.querySelector('form');
            
            form.addEventListener('submit', function(e) {
                // Basic form validation is handled by HTML5 required attributes
                // Additional validation can be added here if needed
            });
        });
    </script>

<?php
// Include footer
include 'includes/user_footer.php';
?>
