<?php
// Redirect to main admin index for proper routing
// This file handles direct access to admin/pages/ URLs

// Get the current page parameter
$page = $_GET['page'] ?? 'dashboard';

// Get all other query parameters
$queryParams = $_GET;
unset($queryParams['page']); // Remove page from params since it will be added back

// Build the redirect URL
$redirectUrl = '../index.php?page=' . urlencode($page);

// Add other query parameters if they exist
if (!empty($queryParams)) {
    $redirectUrl .= '&' . http_build_query($queryParams);
}

// Perform the redirect
header("Location: $redirectUrl");
exit();
?>
