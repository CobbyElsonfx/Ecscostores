<?php
// Get user information
$stmt = $conn->prepare("SELECT id, username, email, phone, balance, role, created_at FROM agents WHERE id = ?");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();
$user = $result->fetch_assoc();
$stmt->close();

if (!$user) {
    header('Location: logout.php');
    exit();
}

$success_message = '';
$error_message = '';

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $new_email = trim($_POST['email']);
    $new_phone = trim($_POST['phone']);
    
    // Validate email
    if (!filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $error_message = 'Please enter a valid email address.';
    } else {
        // Check if email is already taken by another user
        $stmt = $conn->prepare("SELECT id FROM agents WHERE email = ? AND id != ?");
        $stmt->bind_param("si", $new_email, $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $error_message = 'This email address is already in use by another account.';
        } else {
            // Validate phone number (Ghana format)
            if (!empty($new_phone)) {
                // Remove any non-digit characters
                $clean_phone = preg_replace('/\D/', '', $new_phone);
                
                // Check if it's a valid Ghana phone number
                if (strlen($clean_phone) == 10 && substr($clean_phone, 0, 1) == '0') {
                    // Valid Ghana number starting with 0
                } elseif (strlen($clean_phone) == 9) {
                    // Valid Ghana number without leading 0
                    $clean_phone = '0' . $clean_phone;
                } else {
                    $error_message = 'Please enter a valid Ghana phone number (e.g., 0247965501).';
                }
            }
            
            if (empty($error_message)) {
                // Update profile
                $stmt = $conn->prepare("UPDATE agents SET email = ?, phone = ? WHERE id = ?");
                $stmt->bind_param("ssi", $new_email, $clean_phone, $user_id);
                
                if ($stmt->execute()) {
                    $success_message = 'Profile updated successfully!';
                    // Update the user array with new values
                    $user['email'] = $new_email;
                    $user['phone'] = $clean_phone;
                } else {
                    $error_message = 'Failed to update profile. Please try again.';
                }
                $stmt->close();
            }
        }
    }
}
?>

<!-- Modern Profile Header -->
<div class="mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <!-- Welcome Section -->
        <div class="flex items-center space-x-4">
            <div class="w-20 h-20 bg-gradient-to-br from-blue-500 to-purple-600 rounded-3xl flex items-center justify-center shadow-2xl">
                <i class="fas fa-user text-white text-3xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-white">Profile Settings</h1>
                <p class="text-gray-400">Manage your account information and preferences</p>
            </div>
        </div>
        
        <!-- Account Status -->
        <div class="flex flex-wrap gap-3">
            <span class="px-4 py-2 bg-blue-500/20 text-blue-300 rounded-xl text-sm font-semibold border border-blue-500/30">
                <?php echo ucfirst(str_replace('_', ' ', $role)); ?>
            </span>
            <span class="px-4 py-2 bg-green-500/20 text-green-300 rounded-xl text-sm font-semibold border border-green-500/30">
                ID: <?php echo $user['id']; ?>
            </span>
        </div>
    </div>
</div>

<!-- Enhanced User Information Card -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-3xl p-8 shadow-2xl border border-gray-700 mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between">
        <div class="flex items-center space-x-6 mb-6 lg:mb-0">
            <div class="w-20 h-20 bg-gradient-to-r from-blue-500 to-indigo-600 rounded-3xl flex items-center justify-center shadow-xl">
                <i class="fas fa-user text-white text-2xl"></i>
            </div>
            <div>
                <h3 class="text-2xl font-bold text-white mb-2"><?php echo htmlspecialchars($user['username']); ?></h3>
                <p class="text-gray-400 mb-1">Member since <?php echo date('F Y', strtotime($user['created_at'])); ?></p>
                <p class="text-lg font-semibold text-green-400"><?php echo number_format($user['balance'], 2); ?> GHS Balance</p>
            </div>
        </div>
        
        <!-- Quick Stats -->
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="text-center p-4 bg-gray-700/50 rounded-2xl">
                <p class="text-2xl font-bold text-blue-400"><?php echo number_format($user['balance'], 2); ?></p>
                <p class="text-xs text-gray-400">Balance (GHS)</p>
            </div>
            <div class="text-center p-4 bg-gray-700/50 rounded-2xl">
                <p class="text-2xl font-bold text-green-400"><?php echo date('d', strtotime($user['created_at'])); ?></p>
                <p class="text-xs text-gray-400">Account Day</p>
            </div>
            <div class="text-center p-4 bg-gray-700/50 rounded-2xl">
                <p class="text-2xl font-bold text-purple-400"><?php echo date('Y', strtotime($user['created_at'])); ?></p>
                <p class="text-xs text-gray-400">Member Since</p>
            </div>
            <div class="text-center p-4 bg-gray-700/50 rounded-2xl">
                <p class="text-2xl font-bold text-orange-400"><?php echo ucfirst($user['role']); ?></p>
                <p class="text-xs text-gray-400">Account Type</p>
            </div>
        </div>
    </div>
</div>

<!-- Modern Profile Update Form -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-3xl p-8 shadow-2xl border border-gray-700 mb-8">
    <div class="mb-8">
        <h2 class="text-2xl font-bold text-white mb-2">Personal Information</h2>
        <p class="text-gray-400">Update your account details and contact information</p>
    </div>

    <form method="POST" class="space-y-8">
        <!-- Form Fields Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Username (Read-only) -->
            <div class="space-y-3">
                <label class="block text-sm font-semibold text-white mb-3">
                    <i class="fas fa-user mr-2 text-blue-400"></i>Username
                </label>
                <input type="text" value="<?php echo htmlspecialchars($user['username']); ?>" 
                       class="w-full border border-gray-600 bg-gray-700 text-gray-400 rounded-xl px-4 py-4 text-base" 
                       readonly>
                <p class="text-xs text-gray-400 mt-2">Username cannot be changed</p>
            </div>

            <!-- Role (Read-only) -->
            <div class="space-y-3">
                <label class="block text-sm font-semibold text-white mb-3">
                    <i class="fas fa-user-tag mr-2 text-purple-400"></i>Account Role
                </label>
                <input type="text" value="<?php echo ucfirst(str_replace('_', ' ', $user['role'])); ?>" 
                       class="w-full border border-gray-600 bg-gray-700 text-gray-400 rounded-xl px-4 py-4 text-base" 
                       readonly>
                <p class="text-xs text-gray-400 mt-2">Role is assigned by administrators</p>
            </div>

            <!-- Email -->
            <div class="space-y-3">
                <label for="email" class="block text-sm font-semibold text-white mb-3">
                    <i class="fas fa-envelope mr-2 text-green-400"></i>Email Address
                </label>
                <input type="email" id="email" name="email" 
                       value="<?php echo htmlspecialchars($user['email']); ?>" 
                       class="w-full border border-gray-600 bg-gray-700 text-white rounded-xl px-4 py-4 text-base focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" 
                       required>
                <p class="text-xs text-gray-400 mt-2">Used for notifications and account recovery</p>
            </div>

            <!-- Phone -->
            <div class="space-y-3">
                <label for="phone" class="block text-sm font-semibold text-white mb-3">
                    <i class="fas fa-phone mr-2 text-orange-400"></i>Phone Number
                </label>
                <input type="tel" id="phone" name="phone" 
                       value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" 
                       placeholder="0247965501"
                       class="w-full border border-gray-600 bg-gray-700 text-white rounded-xl px-4 py-4 text-base focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all">
                <p class="text-xs text-gray-400 mt-2">Ghana phone number (e.g., 0247965501)</p>
            </div>
        </div>

        <!-- Enhanced Action Buttons -->
        <div class="flex flex-col sm:flex-row gap-4 pt-6 border-t border-gray-700">
            <button type="submit" name="update_profile" 
                    class="flex-1 bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-4 px-8 rounded-xl font-semibold text-lg hover:from-blue-600 hover:to-indigo-700 transition-all transform hover:scale-105 shadow-xl">
                <i class="fas fa-save mr-3"></i>Update Profile
            </button>
            <a href="?page=change_password" 
               class="flex-1 bg-gradient-to-r from-gray-600 to-gray-700 text-white py-4 px-8 rounded-xl font-semibold text-lg hover:from-gray-700 hover:to-gray-800 transition-all transform hover:scale-105 shadow-xl text-center">
                <i class="fas fa-key mr-3"></i>Change Password
            </a>
        </div>
    </form>
</div>
</div>

<!-- Enhanced Security Information -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-3xl p-8 shadow-2xl border border-gray-700">
    <div class="mb-8">
        <h3 class="text-2xl font-bold text-white mb-2">
            <i class="fas fa-shield-alt mr-3 text-green-400"></i>Security & Privacy
        </h3>
        <p class="text-gray-400">Your account security and data protection information</p>
    </div>
    
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Account Security -->
        <div class="bg-gray-700/50 rounded-2xl p-6 border border-gray-600">
            <div class="flex items-center space-x-4 mb-4">
                <div class="w-12 h-12 bg-green-500/20 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-check text-green-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-lg font-semibold text-white">Account Security</h4>
                    <p class="text-sm text-gray-400">Protected & Secure</p>
                </div>
            </div>
            <p class="text-sm text-gray-300">Your account is secured with industry-standard encryption and multi-factor authentication protocols.</p>
        </div>
        
        <!-- Data Privacy -->
        <div class="bg-gray-700/50 rounded-2xl p-6 border border-gray-600">
            <div class="flex items-center space-x-4 mb-4">
                <div class="w-12 h-12 bg-blue-500/20 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-lock text-blue-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-lg font-semibold text-white">Data Privacy</h4>
                    <p class="text-sm text-gray-400">Your Data is Safe</p>
                </div>
            </div>
            <p class="text-sm text-gray-300">Your personal information is protected and will never be shared with third parties without your consent.</p>
        </div>
        
        <!-- Important Notice -->
        <div class="bg-gray-700/50 rounded-2xl p-6 border border-gray-600">
            <div class="flex items-center space-x-4 mb-4">
                <div class="w-12 h-12 bg-yellow-500/20 rounded-2xl flex items-center justify-center">
                    <i class="fas fa-exclamation-triangle text-yellow-400 text-xl"></i>
                </div>
                <div>
                    <h4 class="text-lg font-semibold text-white">Stay Updated</h4>
                    <p class="text-sm text-gray-400">Keep Information Current</p>
                </div>
            </div>
            <p class="text-sm text-gray-300">Keep your email and phone number updated to receive important notifications about your account and transactions.</p>
        </div>
    </div>
</div>

<script>
    // Enhanced phone number formatting
    document.getElementById('phone').addEventListener('input', function(e) {
        let value = e.target.value.replace(/\D/g, '');
        
        // Limit to 10 digits
        if (value.length > 10) {
            value = value.substring(0, 10);
        }
        
        // Add leading 0 if missing
        if (value.length > 0 && !value.startsWith('0')) {
            value = '0' + value;
        }
        
        e.target.value = value;
        
        // Visual feedback for valid phone numbers
        const phoneInput = e.target;
        if (value.length === 10 && value.startsWith('0')) {
            phoneInput.classList.add('border-green-500', 'bg-green-500/10');
            phoneInput.classList.remove('border-gray-600');
        } else {
            phoneInput.classList.remove('border-green-500', 'bg-green-500/10');
            phoneInput.classList.add('border-gray-600');
        }
    });

    // Enhanced form validation
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form[method="POST"]');
        const emailInput = document.getElementById('email');
        const phoneInput = document.getElementById('phone');
        
        // Email validation
        emailInput.addEventListener('blur', function() {
            const email = this.value;
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            
            if (email && !emailRegex.test(email)) {
                this.classList.add('border-red-500', 'bg-red-500/10');
                this.classList.remove('border-gray-600');
            } else {
                this.classList.remove('border-red-500', 'bg-red-500/10');
                this.classList.add('border-gray-600');
            }
        });
        
        // Form submission enhancement
        form.addEventListener('submit', function(e) {
            const submitButton = form.querySelector('button[type="submit"]');
            const originalText = submitButton.innerHTML;
            
            // Show loading state
            submitButton.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Updating...';
            submitButton.disabled = true;
            
            // Re-enable after 3 seconds (in case of slow response)
            setTimeout(() => {
                submitButton.innerHTML = originalText;
                submitButton.disabled = false;
            }, 3000);
        });
    });

    // Smooth scroll to notifications
    function scrollToNotifications() {
        const notifications = document.querySelectorAll('.notification-toast');
        if (notifications.length > 0) {
            notifications[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    // Auto-scroll to notifications on page load if they exist
    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(scrollToNotifications, 500);
    });
</script>

<!-- Enhanced Notification System -->
<?php if (isset($success_message) && !empty($success_message)): ?>
<div id="notification-success" class="notification-toast notification-success">
    <div class="notification-content">
        <div class="notification-icon">
            <i class="fas fa-check-circle"></i>
        </div>
        <div class="notification-body">
            <h4 class="notification-title">Success!</h4>
            <p class="notification-message"><?php echo htmlspecialchars($success_message); ?></p>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="notification-progress"></div>
</div>
<?php endif; ?>

<?php if (isset($error_message) && !empty($error_message)): ?>
<div id="notification-error" class="notification-toast notification-error">
    <div class="notification-content">
        <div class="notification-icon">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <div class="notification-body">
            <h4 class="notification-title">Error!</h4>
            <p class="notification-message"><?php echo htmlspecialchars($error_message); ?></p>
        </div>
        <button class="notification-close" onclick="closeNotification(this)">
            <i class="fas fa-times"></i>
        </button>
    </div>
    <div class="notification-progress"></div>
</div>
<?php endif; ?>

<script>
    // Enhanced notification system
    function closeNotification(button) {
        const notification = button.closest('.notification-toast');
        notification.classList.add('notification-hide');
        setTimeout(() => {
            notification.remove();
        }, 300);
    }

    // Auto-hide notifications with progress bar
    document.addEventListener('DOMContentLoaded', function() {
        const notifications = document.querySelectorAll('.notification-toast');
        
        notifications.forEach(notification => {
            // Show notification with animation
            setTimeout(() => {
                notification.classList.add('notification-show');
            }, 100);
            
            // Start progress bar animation
            const progressBar = notification.querySelector('.notification-progress');
            if (progressBar) {
                progressBar.style.animation = 'notification-progress 5s linear forwards';
            }
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                if (notification.classList.contains('notification-show')) {
                    notification.classList.add('notification-hide');
                    setTimeout(() => {
                        notification.remove();
                    }, 300);
                }
            }, 5000);
        });
    });
</script>

<style>
    /* Enhanced Notification Styles */
    .notification-toast {
        position: fixed;
        top: 20px;
        right: 20px;
        min-width: 320px;
        max-width: 400px;
        background: white;
        border-radius: 12px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.15);
        z-index: 9999;
        transform: translateX(100%);
        opacity: 0;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border-left: 4px solid;
        overflow: hidden;
    }

    .notification-toast.notification-show {
        transform: translateX(0);
        opacity: 1;
    }

    .notification-toast.notification-hide {
        transform: translateX(100%);
        opacity: 0;
    }

    .notification-success {
        border-left-color: #10b981;
    }

    .notification-error {
        border-left-color: #ef4444;
    }

    .notification-content {
        display: flex;
        align-items: flex-start;
        padding: 16px;
        gap: 12px;
    }

    .notification-icon {
        flex-shrink: 0;
        width: 24px;
        height: 24px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 14px;
    }

    .notification-success .notification-icon {
        background: #d1fae5;
        color: #10b981;
    }

    .notification-error .notification-icon {
        background: #fee2e2;
        color: #ef4444;
    }

    .notification-body {
        flex: 1;
        min-width: 0;
    }

    .notification-title {
        font-size: 14px;
        font-weight: 600;
        margin: 0 0 4px 0;
        color: #1f2937;
    }

    .notification-message {
        font-size: 13px;
        color: #6b7280;
        margin: 0;
        line-height: 1.4;
    }

    .notification-close {
        flex-shrink: 0;
        background: none;
        border: none;
        color: #9ca3af;
        cursor: pointer;
        padding: 4px;
        border-radius: 4px;
        transition: all 0.2s;
        font-size: 12px;
    }

    .notification-close:hover {
        background: #f3f4f6;
        color: #374151;
    }

    .notification-progress {
        position: absolute;
        bottom: 0;
        left: 0;
        height: 3px;
        background: #e5e7eb;
        width: 100%;
    }

    .notification-success .notification-progress {
        background: linear-gradient(90deg, #10b981, #34d399);
    }

    .notification-error .notification-progress {
        background: linear-gradient(90deg, #ef4444, #f87171);
    }

    @keyframes notification-progress {
        from {
            width: 100%;
        }
        to {
            width: 0%;
        }
    }

    /* Mobile responsiveness */
    @media (max-width: 640px) {
        .notification-toast {
            top: 10px;
            right: 10px;
            left: 10px;
            min-width: auto;
            max-width: none;
        }
    }

    /* Hover effects */
    .notification-toast:hover {
        transform: translateX(0) scale(1.02);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }

    .notification-toast:hover .notification-progress {
        animation-play-state: paused;
    }
</style>