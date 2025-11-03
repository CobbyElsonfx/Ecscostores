<?php
// Security index file - Access denied
http_response_code(403);
header('Content-Type: text/plain');
echo "Access Denied";
exit();
?>
