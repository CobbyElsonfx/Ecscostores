<?php
// Create this file: https://escostores.store/path_check.php
echo "PHP Path: " . PHP_BINARY . "\n";
echo "Document Root: " . $_SERVER['DOCUMENT_ROOT'] . "\n";
echo "Current Directory: " . getcwd() . "\n";
echo "Script Path: " . __FILE__ . "\n";
?>