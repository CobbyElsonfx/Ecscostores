<?php
require_once 'config.php';

$success_message = '';
$error_message = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $account_name = trim($_POST['account_name'] ?? '');
    $complaint_text = trim($_POST['complaint_text'] ?? '');
    $contact = trim($_POST['contact'] ?? '');
    $network = trim($_POST['network'] ?? '');
    $data_volume = trim($_POST['data_volume'] ?? '');
    $time = trim($_POST['time'] ?? '');
    $date = trim($_POST['date'] ?? '');
    
    // Validation
    if (empty($account_name) || empty($complaint_text) || empty($contact) || empty($network) || empty($data_volume) || empty($time) || empty($date)) {
        $error_message = "Please fill in all required fields.";
    } else {
        // Insert complaint into database
        $stmt = $conn->prepare("INSERT INTO complaints (account_name, complaint_text, contact, network, data_volume, time, date) VALUES (?, ?, ?, ?, ?, ?, ?)");
        
        if ($stmt) {
            $stmt->bind_param("sssssss", $account_name, $complaint_text, $contact, $network, $data_volume, $time, $date);
            
            if ($stmt->execute()) {
                $success_message = "Your complaint has been submitted successfully. We'll review it and get back to you soon.";
            } else {
                $error_message = "Failed to submit complaint. Please try again.";
            }
            $stmt->close();
        } else {
            $error_message = "Database error. Please try again.";
        }
    }
}

$title = 'Submit Complaint';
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

<!-- Main Container -->
<div class="min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-2xl">
        <!-- Header -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center justify-center w-20 h-20 bg-gradient-to-br from-red-500 to-red-600 rounded-2xl shadow-xl mb-4">
                <i class="fas fa-exclamation-triangle text-white text-3xl"></i>
            </div>
            <h1 class="text-3xl font-bold text-white mb-2">Submit a Complaint</h1>
            <p class="text-blue-200 text-sm">We're here to help resolve any issues with your data bundle orders</p>
        </div>

        <!-- Complaint Form Card -->
        <div class="bg-white/10 backdrop-blur-xl rounded-2xl shadow-2xl border border-white/20 p-8 relative overflow-hidden">
            <!-- Decorative Elements -->
            <div class="absolute top-0 right-0 w-20 h-20 bg-gradient-to-br from-red-500/20 to-orange-500/20 rounded-full -translate-y-10 translate-x-10"></div>
            <div class="absolute bottom-0 left-0 w-16 h-16 bg-gradient-to-tr from-orange-500/20 to-red-500/20 rounded-full translate-y-8 -translate-x-8"></div>
            
            <div class="relative z-10">
                <!-- Success/Error Messages -->
                <?php if (!empty($success_message)): ?>
                <div class="bg-green-500/20 border border-green-500/30 text-green-300 px-4 py-3 rounded-lg flex items-center text-sm mb-6">
                    <i class="fas fa-check-circle mr-3 text-green-400"></i>
                    <span><?php echo htmlspecialchars($success_message); ?></span>
                </div>
                <?php endif; ?>

                <?php if (!empty($error_message)): ?>
                <div class="bg-red-500/20 border border-red-500/30 text-red-300 px-4 py-3 rounded-lg flex items-center text-sm mb-6">
                    <i class="fas fa-exclamation-triangle mr-3 text-red-400"></i>
                    <span><?php echo htmlspecialchars($error_message); ?></span>
                </div>
                <?php endif; ?>

                <!-- Complaint Form -->
                <form method="POST" class="space-y-6">
                    <!-- Account Name -->
                    <div class="space-y-2">
                        <label for="account_name" class="block text-sm font-medium text-white">
                            <i class="fas fa-user mr-2 text-red-300"></i>Account Name *
                        </label>
                        <input 
                            type="text" 
                            id="account_name" 
                            name="account_name" 
                            required 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-200 focus:outline-none focus:ring-2  transition-all duration-200"
                            placeholder="Enter your MOMO name or agent name"
                            value="<?php echo htmlspecialchars($account_name ?? ''); ?>"
                        >
                    </div>

                    <!-- Complaint Text -->
                    <div class="space-y-2">
                        <label for="complaint_text" class="block text-sm font-medium text-white">
                            <i class="fas fa-comment-alt mr-2 text-red-300"></i>Complaint Details *
                        </label>
                        <textarea 
                            id="complaint_text" 
                            name="complaint_text" 
                            rows="4" 
                            required 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-200 focus:outline-none focus:ring-2  transition-all duration-200 resize-none"
                            placeholder="Please describe your complaint in detail..."
                        ><?php echo htmlspecialchars($complaint_text ?? ''); ?></textarea>
                    </div>

                    <!-- Contact and Network Row -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Contact -->
                        <div class="space-y-2">
                            <label for="contact" class="block text-sm font-medium text-white">
                                <i class="fas fa-phone mr-2 text-red-300"></i>Contact *
                            </label>
                            <input 
                                type="text" 
                                id="contact" 
                                name="contact" 
                                required 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-200 focus:outline-none focus:ring-2  transition-all duration-200"
                                placeholder="e.g., 0554024046"
                                value="<?php echo htmlspecialchars($contact ?? ''); ?>"
                            >
                        </div>

                        <!-- Network -->
                        <div class="space-y-2">
                            <label for="network" class="block text-sm font-medium text-white">
                                <i class="fas fa-signal mr-2 text-red-300"></i>Network *
                            </label>
                            <select 
                                id="network" 
                                name="network" 
                                required 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2  transition-all duration-200"
                            >
                                <option value="">Select Network</option>
                                <option value="MTN" <?php echo ($network ?? '') === 'MTN' ? 'selected' : ''; ?>>MTN</option>
                                <option value="Telecel" <?php echo ($network ?? '') === 'Telecel' ? 'selected' : ''; ?>>Telecel</option>
                                <option value="AirtelTigo" <?php echo ($network ?? '') === 'AirtelTigo' ? 'selected' : ''; ?>>AirtelTigo</option>
                                <option value="Big-Time" <?php echo ($network ?? '') === 'Big-Time' ? 'selected' : ''; ?>>Big-Time</option>
                            </select>
                        </div>
                    </div>

                    <!-- Data Volume and Time Row -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <!-- Data Volume -->
                        <div class="space-y-2">
                            <label for="data_volume" class="block text-sm font-medium text-white">
                                <i class="fas fa-database mr-2 text-red-300"></i>Data Volume *
                            </label>
                            <input 
                                type="text" 
                                id="data_volume" 
                                name="data_volume" 
                                required 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white placeholder-blue-200 focus:outline-none focus:ring-2  transition-all duration-200"
                                placeholder="e.g., 1GB, 2GB, 5GB"
                                value="<?php echo htmlspecialchars($data_volume ?? ''); ?>"
                            >
                        </div>

                        <!-- Time -->
                        <div class="space-y-2">
                            <label for="time" class="block text-sm font-medium text-white">
                                <i class="fas fa-clock mr-2 text-red-300"></i>Time *
                            </label>
                            <input 
                                type="time" 
                                id="time" 
                                name="time" 
                                required 
                                class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2  transition-all duration-200"
                                value="<?php echo htmlspecialchars($time ?? ''); ?>"
                            >
                        </div>
                    </div>

                    <!-- Date -->
                    <div class="space-y-2">
                        <label for="date" class="block text-sm font-medium text-white">
                            <i class="fas fa-calendar mr-2 text-red-300"></i>Date *
                        </label>
                        <input 
                            type="date" 
                            id="date" 
                            name="date" 
                            required 
                            class="w-full px-4 py-3 bg-white/10 border border-white/20 rounded-lg text-white focus:outline-none focus:ring-2  transition-all duration-200"
                            value="<?php echo htmlspecialchars($date ?? ''); ?>"
                        >
                    </div>

                    <!-- Submit Button -->
                    <button 
                        type="submit" 
                        class="w-full bg-gradient-to-r from-red-500 to-red-600 text-white py-3 px-4 rounded-lg font-semibold hover:from-red-600 hover:to-red-700 focus:outline-none focus:ring-2 focus:ring-red-500 transition-all duration-200 transform hover:scale-[1.02] shadow-lg"
                    >
                        <i class="fas fa-paper-plane mr-2"></i>
                        Submit Complaint
                    </button>
                </form>

                <!-- Help Text -->
                <div class="mt-6 p-4 bg-blue-500/20 border border-blue-500/30 rounded-lg">
                    <div class="flex items-start">
                        <i class="fas fa-info-circle text-blue-300 mr-3 mt-1"></i>
                        <div class="text-sm text-blue-200">
                            <p class="font-medium mb-1">Need immediate help?</p>
                            <p>Contact us directly at <span class="font-semibold text-white">+233 54 280 1117</span> or WhatsApp for urgent issues.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Auto-focus on first field
    document.getElementById('account_name').focus();
    
    // Add focus effects to form inputs
    const inputs = document.querySelectorAll('input, textarea, select');
    inputs.forEach(input => {
        input.addEventListener('focus', function() {
            this.classList.add('ring-2', 'ring-red-500');
        });
        
        input.addEventListener('blur', function() {
            this.classList.remove('ring-2', 'ring-red-500');
        });
    });

    // Add loading state to submit button
    const form = document.querySelector('form');
    const submitBtn = document.querySelector('button[type="submit"]');
    
    form.addEventListener('submit', function() {
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin mr-2"></i>Submitting...';
        submitBtn.disabled = true;
    });
});
</script>

<?php require_once 'footer.php'; ?>
