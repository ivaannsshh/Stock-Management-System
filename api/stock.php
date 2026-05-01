<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    send_json('error', 'Invalid request method. Use POST.', [], 405);
}

$inputRaw = file_get_contents('php://input');
$input = json_decode($inputRaw, true);

if (!is_array($input)) {
    send_json('error', 'Invalid JSON body.', [], 400);
}

$stockId = isset($input['stock_id']) ? (int)$input['stock_id'] : 0;
$productId = isset($input['product_id']) ? (int)$input['product_id'] : 0;
$quantity = isset($input['quantity']) ? (int)$input['quantity'] : -1;

if ($stockId <= 0 || $productId <= 0 || $quantity < 0) {
    send_json('error', 'Stock ID, Product ID, and Quantity are required. Quantity cannot be negative.', [], 400);
}

$stmt = $conn->prepare('INSERT INTO Stock (Stock_ID, Product_ID, Quantity) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE Product_ID = VALUES(Product_ID), Quantity = VALUES(Quantity)');
if (!$stmt) {
    send_json('error', 'Failed to prepare stock query: ' . $conn->error, [], 500);
}

$stmt->bind_param('iii', $stockId, $productId, $quantity);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Failed to save stock: ' . $err, [], 500);
}

$stmt->close();
$conn->close();
send_json('success', 'Stock Added Successfully');
?>
