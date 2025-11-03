<?php
$error_message = '';
$success_message = '';

// Handle password change form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    // Validate input
    if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
        $error_message = 'Please fill in all fields.';
    } elseif ($new_password !== $confirm_password) {
        $error_message = 'New passwords do not match.';
    } elseif (strlen($new_password) < 8) {
        $error_message = 'New password must be at least 8 characters long.';
    } else {
        // Get current password hash
        $stmt = $conn->prepare("SELECT password_hash FROM agents WHERE id = ?");
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            
            // Verify current password
            if (password_verify($current_password, $user['password_hash'])) {
                // Update password
                $new_password_hash = password_hash($new_password, PASSWORD_BCRYPT);
                
                $update_stmt = $conn->prepare("UPDATE agents SET password_hash = ? WHERE id = ?");
                $update_stmt->bind_param("si", $new_password_hash, $user_id);
                
                if ($update_stmt->execute()) {
                    $success_message = 'Password changed successfully!';
                } else {
                    $error_message = 'Failed to update password. Please try again.';
                }
                $update_stmt->close();
            } else {
                $error_message = 'Current password is incorrect.';
            }
        } else {
            $error_message = 'User not found. Please try again.';
        }
        $stmt->close();
    }
}
?>

<!-- Modern Change Password Header -->
<div class="mb-8">
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-6">
        <!-- Welcome Section -->
        <div class="flex items-center space-x-4">
            <div class="w-20 h-20 bg-gradient-to-br from-red-500 to-pink-600 rounded-3xl flex items-center justify-center shadow-2xl">
                <i class="fas fa-key text-white text-3xl"></i>
            </div>
            <div>
                <h1 class="text-3xl font-bold text-white">Change Password</h1>
                <p class="text-gray-400">Update your account security settings</p>
            </div>
        </div>
        
        <!-- Back Button -->
        <a href="?page=profile" class="flex items-center px-6 py-3 bg-gray-700 text-gray-300 rounded-xl hover:bg-gray-600 transition-colors">
            <i class="fas fa-arrow-left mr-2"></i>Back to Profile
        </a>
    </div>
</div>

<!-- Enhanced Success/Error Messages -->
<?php if (!empty($success_message)): ?>
    <div class="bg-gradient-to-r from-green-500/20 to-emerald-500/20 border border-green-500/30 rounded-2xl p-6 mb-8">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-green-500/20 rounded-2xl flex items-center justify-center">
                <i class="fas fa-check-circle text-green-400 text-xl"></i>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-green-300">Success!</h3>
                <p class="text-green-200"><?= htmlspecialchars($success_message) ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if (!empty($error_message)): ?>
    <div class="bg-gradient-to-r from-red-500/20 to-pink-500/20 border border-red-500/30 rounded-2xl p-6 mb-8">
        <div class="flex items-center space-x-4">
            <div class="w-12 h-12 bg-red-500/20 rounded-2xl flex items-center justify-center">
                <i class="fas fa-exclamation-circle text-red-400 text-xl"></i>
            </div>
            <div>
                <h3 class="text-lg font-semibold text-red-300">Error!</h3>
                <p class="text-red-200"><?= htmlspecialchars($error_message) ?></p>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Compact Mobile-Optimized Password Change Form -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl p-4 sm:p-6 shadow-2xl border border-gray-700 mb-6">
    <div class="mb-6">
        <h2 class="text-xl sm:text-2xl font-bold text-white mb-2">Update Your Password</h2>
        <p class="text-sm text-gray-400">Enter your current password and choose a new secure password</p>
    </div>

    <form method="POST" class="space-y-4 sm:space-y-6">
        <div class="max-w-lg mx-auto space-y-4 sm:space-y-5">
            <!-- Current Password -->
            <div class="space-y-2">
                <label for="current_password" class="block text-sm font-medium text-white mb-2">
                    <i class="fas fa-lock mr-2 text-blue-400"></i>Current Password
                </label>
                <div class="relative">
                    <input type="password" id="current_password" name="current_password" 
                           class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 pr-10 text-sm focus:ring-2 focus:ring-blue-500 focus:border-blue-500 transition-all" 
                           required placeholder="Enter current password">
                    <button type="button" onclick="togglePassword('current_password')" 
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye text-sm" id="current_password_icon"></i>
                    </button>
                </div>
            </div>

            <!-- New Password -->
            <div class="space-y-2">
                <label for="new_password" class="block text-sm font-medium text-white mb-2">
                    <i class="fas fa-key mr-2 text-green-400"></i>New Password
                </label>
                <div class="relative">
                    <input type="password" id="new_password" name="new_password" 
                           class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 pr-10 text-sm focus:ring-2 focus:ring-green-500 focus:border-green-500 transition-all" 
                           required minlength="8" placeholder="Enter new password">
                    <button type="button" onclick="togglePassword('new_password')" 
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye text-sm" id="new_password_icon"></i>
                    </button>
                </div>
                <div class="mt-2 p-3 bg-gray-800 rounded-lg border border-gray-600">
                    <div class="space-y-2">
                        <div class="flex items-center justify-between text-xs">
                            <span id="length-check" class="flex items-center">
                                <i class="fas fa-times text-red-400 mr-1"></i>
                                <span class="text-gray-300">8+ characters</span>
                            </span>
                            <span id="strength-indicator" class="text-gray-400">Not Set</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Confirm New Password -->
            <div class="space-y-2">
                <label for="confirm_password" class="block text-sm font-medium text-white mb-2">
                    <i class="fas fa-check-circle mr-2 text-purple-400"></i>Confirm New Password
                </label>
                <div class="relative">
                    <input type="password" id="confirm_password" name="confirm_password" 
                           class="w-full border border-gray-600 bg-gray-700 text-white rounded-lg px-3 py-3 pr-10 text-sm focus:ring-2 focus:ring-purple-500 focus:border-purple-500 transition-all" 
                           required minlength="8" placeholder="Confirm new password">
                    <button type="button" onclick="togglePassword('confirm_password')" 
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-300 transition-colors">
                        <i class="fas fa-eye text-sm" id="confirm_password_icon"></i>
                    </button>
                </div>
                <div class="mt-2 p-3 bg-gray-800 rounded-lg border border-gray-600">
                    <div class="flex items-center text-xs">
                        <span id="match-check" class="flex items-center">
                            <i class="fas fa-times text-red-400 mr-1"></i>
                            <span class="text-gray-300">Passwords match</span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Compact Action Buttons -->
            <div class="flex flex-col sm:flex-row gap-3 pt-4 border-t border-gray-700">
                <button type="submit" 
                        class="flex-1 bg-gradient-to-r from-blue-500 to-indigo-600 text-white py-3 px-6 rounded-lg font-semibold text-base hover:from-blue-600 hover:to-indigo-700 transition-all transform hover:scale-105 shadow-lg disabled:opacity-50 disabled:cursor-not-allowed disabled:transform-none"
                        id="submit-btn" disabled>
                    <i class="fas fa-save mr-2"></i>Change Password
                </button>
                <a href="?page=profile" 
                   class="flex-1 bg-gradient-to-r from-gray-600 to-gray-700 text-white py-3 px-6 rounded-lg font-semibold text-base hover:from-gray-700 hover:to-gray-800 transition-all transform hover:scale-105 shadow-lg text-center">
                    <i class="fas fa-times mr-2"></i>Cancel
                </a>
            </div>
        </div>
    </form>
</div>
</div>

<!-- Compact Password Security Tips -->
<div class="bg-gradient-to-br from-gray-800 to-gray-900 rounded-2xl p-4 sm:p-6 shadow-2xl border border-gray-700 mb-6">
    <div class="mb-6">
        <h3 class="text-lg sm:text-xl font-bold text-white mb-2">
            <i class="fas fa-shield-alt mr-2 text-green-400"></i>Password Security Tips
        </h3>
        <p class="text-sm text-gray-400">Follow these best practices for a strong password</p>
    </div>
    
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
        <!-- Do's Section -->
        <div class="bg-gray-700/50 rounded-xl p-4 border border-gray-600">
            <div class="flex items-center space-x-2 mb-4">
                <div class="w-8 h-8 bg-green-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-check text-green-400 text-sm"></i>
                </div>
                <h4 class="text-base font-semibold text-white">Best Practices</h4>
            </div>
            <div class="space-y-2">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">8+ characters with letters, numbers, symbols</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Mix uppercase and lowercase letters</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Add numbers and special characters</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-check-circle text-green-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Use unique password for this account</span>
                </div>
            </div>
        </div>
        
        <!-- Don'ts Section -->
        <div class="bg-gray-700/50 rounded-xl p-4 border border-gray-600">
            <div class="flex items-center space-x-2 mb-4">
                <div class="w-8 h-8 bg-red-500/20 rounded-lg flex items-center justify-center">
                    <i class="fas fa-times text-red-400 text-sm"></i>
                </div>
                <h4 class="text-base font-semibold text-white">Avoid These</h4>
            </div>
            <div class="space-y-2">
                <div class="flex items-start space-x-2">
                    <i class="fas fa-times-circle text-red-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Don't use personal info (names, birthdays)</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-times-circle text-red-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Avoid common words or patterns</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-times-circle text-red-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Never share your password</span>
                </div>
                <div class="flex items-start space-x-2">
                    <i class="fas fa-times-circle text-red-400 mt-0.5 text-xs"></i>
                    <span class="text-xs text-gray-300">Don't reuse passwords</span>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Compact Security Notice -->
<div class="bg-gradient-to-r from-yellow-500/20 to-orange-500/20 border border-yellow-500/30 rounded-xl p-4">
    <div class="flex items-start space-x-3">
        <div class="w-8 h-8 bg-yellow-500/20 rounded-lg flex items-center justify-center flex-shrink-0">
            <i class="fas fa-exclamation-triangle text-yellow-400 text-sm"></i>
        </div>
        <div>
            <h4 class="text-sm font-semibold text-yellow-300 mb-1">Security Notice</h4>
            <p class="text-xs text-yellow-200 mb-2">
                You may need to log in again on other devices after changing your password.
            </p>
            <div class="flex flex-wrap gap-1">
                <span class="px-2 py-1 bg-yellow-500/20 text-yellow-300 rounded text-xs">Multi-Device</span>
                <span class="px-2 py-1 bg-yellow-500/20 text-yellow-300 rounded text-xs">Password Manager</span>
            </div>
        </div>
    </div>
</div>

<script>
    function togglePassword(fieldId) {
        const field = document.getElementById(fieldId);
        const icon = document.getElementById(fieldId + '_icon');
        
        if (field.type === 'password') {
            field.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            field.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    }
    
    function validatePasswords() {
        const newPassword = document.getElementById('new_password').value;
        const confirmPassword = document.getElementById('confirm_password').value;
        const submitBtn = document.getElementById('submit-btn');
        
        // Check length
        const lengthCheck = document.getElementById('length-check');
        if (newPassword.length >= 8) {
            lengthCheck.innerHTML = '<i class="fas fa-check text-green-400 mr-2"></i><span class="text-green-300">At least 8 characters</span>';
        } else {
            lengthCheck.innerHTML = '<i class="fas fa-times text-red-400 mr-2"></i><span class="text-red-300">At least 8 characters</span>';
        }
        
        // Check match
        const matchCheck = document.getElementById('match-check');
        if (newPassword && confirmPassword && newPassword === confirmPassword) {
            matchCheck.innerHTML = '<i class="fas fa-check text-green-400 mr-2"></i><span class="text-green-300">Passwords match</span>';
        } else {
            matchCheck.innerHTML = '<i class="fas fa-times text-red-400 mr-2"></i><span class="text-red-300">Passwords match</span>';
        }
        
        // Enhanced validation with visual feedback
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');
        
        // Visual feedback for new password
        if (newPassword.length >= 8) {
            newPasswordInput.classList.add('border-green-500', 'bg-green-500/10');
            newPasswordInput.classList.remove('border-gray-600');
        } else {
            newPasswordInput.classList.remove('border-green-500', 'bg-green-500/10');
            newPasswordInput.classList.add('border-gray-600');
        }
        
        // Visual feedback for confirm password
        if (newPassword && confirmPassword && newPassword === confirmPassword) {
            confirmPasswordInput.classList.add('border-green-500', 'bg-green-500/10');
            confirmPasswordInput.classList.remove('border-gray-600');
        } else {
            confirmPasswordInput.classList.remove('border-green-500', 'bg-green-500/10');
            confirmPasswordInput.classList.add('border-gray-600');
        }
        
        // Enable/disable submit button with enhanced styling
        if (newPassword.length >= 8 && newPassword === confirmPassword) {
            submitBtn.disabled = false;
            submitBtn.classList.remove('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.add('hover:scale-105');
        } else {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
            submitBtn.classList.remove('hover:scale-105');
        }
    }
    
    // Enhanced form submission with loading state
    document.addEventListener('DOMContentLoaded', function() {
        const form = document.querySelector('form[method="POST"]');
        const submitBtn = document.getElementById('submit-btn');
        
        form.addEventListener('submit', function(e) {
            const originalText = submitBtn.innerHTML;
            
            // Show loading state
            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Changing Password...';
            submitBtn.disabled = true;
            
            // Re-enable after 5 seconds (in case of slow response)
            setTimeout(() => {
                submitBtn.innerHTML = originalText;
                submitBtn.disabled = false;
            }, 5000);
        });
        
        // Enhanced password strength indicator
        const newPasswordInput = document.getElementById('new_password');
        newPasswordInput.addEventListener('input', function() {
            const password = this.value;
            const strengthIndicator = document.getElementById('strength-indicator');
            
            if (strengthIndicator) {
                let strength = 0;
                if (password.length >= 8) strength++;
                if (/[a-z]/.test(password)) strength++;
                if (/[A-Z]/.test(password)) strength++;
                if (/[0-9]/.test(password)) strength++;
                if (/[^A-Za-z0-9]/.test(password)) strength++;
                
                const strengthText = ['Very Weak', 'Weak', 'Fair', 'Good', 'Strong'][strength - 1] || 'Very Weak';
                const strengthColor = ['text-red-400', 'text-orange-400', 'text-yellow-400', 'text-blue-400', 'text-green-400'][strength - 1] || 'text-red-400';
                
                strengthIndicator.innerHTML = `<span class="${strengthColor}">${strengthText}</span>`;
            }
        });
    });

    // Add event listeners
    document.getElementById('new_password').addEventListener('input', validatePasswords);
    document.getElementById('confirm_password').addEventListener('input', validatePasswords);
</script>
