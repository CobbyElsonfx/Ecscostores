<?php
require_once 'config.php';
session_start();

use App\classes\Database;

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php'); // Redirect to login if not logged in
    exit();
}

$user_id = $_SESSION['user_id'];

// Define the bundle packages
$bundlePackages = [
    '1GB' => 5.5,
    '2GB' => 10.5,
    '3GB' => 15,
    '4GB' => 20,
    '5GB' => 24,
    '6GB' => 28,
    '7GB' => 33,
    '8GB' => 37,
    '9GB' => 41,
    '10GB' => 44,
    '12GB' => 52,
    '13GB' => 56,
    '14GB' => 60,
    '15GB' => 64,
    '16GB' => 68,
    '18GB' => 76,
    '20GB' => 84,
    '25GB' => 108,
    '30GB' => 127,
    '50GB' => 210,
    '100GB'=> 405

    // Add more packages as necessary
];

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $selectedBundle = $_POST['bundle'];
    $cost = $bundlePackages[$selectedBundle];

    // Get user's current balance using secure database methods
    
    $result = Database::preparedQuery("SELECT balance FROM users WHERE id = ?", [$user_id], 'i');
    if (!$result['success'] || empty($result['data'])) {
        $error_message = "Unable to retrieve user balance. Please try again.";
        header("Location: user_index.php?error=" . urlencode($error_message));
        exit();
    }
    $user = $result['data'][0];

    // Check if sufficient balance
    if ($user['balance'] >= $cost) {
        // Deduct the cost from the user's balance using secure database methods
        $newBalance = $user['balance'] - $cost;
        $updateResult = Database::preparedQuery("UPDATE users SET balance = ? WHERE id = ?", [$newBalance, $user_id], 'di');
        
        if (!$updateResult['success']) {
            error_log("Failed to update user balance: " . $updateResult['error']);
            echo "Error processing order. Please try again.";
            exit();
        }

        echo "Order placed successfully!";
    } else {
        echo "Insufficient balance!";
    }
}
?>
