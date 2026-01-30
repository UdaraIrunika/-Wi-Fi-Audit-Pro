<?php
// Simple test endpoint - just returns JSON
header('Content-Type: application/json; charset=utf-8');

$response = [
    'status' => 'success',
    'message' => 'API is reachable',
    'timestamp' => date('Y-m-d H:i:s'),
    'path' => __DIR__,
    'session_status' => session_status() === PHP_SESSION_ACTIVE ? 'active' : 'inactive'
];

echo json_encode($response, JSON_PRETTY_PRINT);
