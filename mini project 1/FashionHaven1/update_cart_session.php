<?php
session_start();
header('Content-Type: application/json');

// Get the cart data sent from JavaScript
$data = json_decode(file_get_contents('php://input'), true);

if ($data !== null) {
    // Save the cart data to the PHP session
    $_SESSION['cart'] = $data;
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false]);
}