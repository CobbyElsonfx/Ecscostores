<?php
// Start the session
session_start();

// Log logout if user was logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['login_time'])) {
    require_once 'config.php';
    require_once 'app/classes/UserLoginTracker.php';
    
    $loginTracker = new UserLoginTracker($conn);
    $loginTracker->logLogout($_SESSION['user_id'], date('Y-m-d H:i:s', $_SESSION['login_time']));
}

// Destroy all session data
session_destroy();

// Clear any session cookies
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 3600, '/');
}

// Redirect to index page
header('Location: index.php');
exit();
?>
