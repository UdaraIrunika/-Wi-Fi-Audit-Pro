<?php
/**
 * Quick WiFi Scanner CLI Test
 */

// Simulate a POST request with authentication
$_SERVER['REQUEST_METHOD'] = 'POST';
$_GET['action'] = 'start';

// Set up fake session (you'll need to add a real user ID from your database)
session_start();
$_SESSION['user_id'] = 1; // Assuming admin user has ID 1

// Capture the output
ob_start();
include 'wifi-scanner.php';
$output = ob_get_clean();

echo $output;
