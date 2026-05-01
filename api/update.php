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

$productId = isset($input['product_id']) ? (int)$input['product_id'] : 0;
$price = isset($input['price']) ? (float)$input['price'] : 0;

if ($productId <= 0 || $price <= 0) {
    send_json('error', 'Product ID and Price are required. Price must be greater than 0.', [], 400);
}

$stmt = $conn->prepare('UPDATE Product SET Price = ? WHERE Product_ID = ?');
if (!$stmt) {
    send_json('error', 'Failed to prepare update query: ' . $conn->error, [], 500);
}

$stmt->bind_param('di', $price, $productId);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Failed to update product price: ' . $err, [], 500);
}

if ($stmt->affected_rows > 0) {
    $stmt->close();
    $conn->close();
    send_json('success', 'Product Price Updated Successfully');
}

$stmt->close();

// Distinguish between not-found and unchanged price.
$checkStmt = $conn->prepare('SELECT Product_ID FROM Product WHERE Product_ID = ?');
if (!$checkStmt) {
    $conn->close();
    send_json('error', 'Failed to verify product existence: ' . $conn->error, [], 500);
}
$checkStmt->bind_param('i', $productId);
$checkStmt->execute();
$checkStmt->store_result();

if ($checkStmt->num_rows === 0) {
    $checkStmt->close();
    $conn->close();
    send_json('error', 'Product not found.', [], 404);
}

$checkStmt->close();
$conn->close();
send_json('success', 'Price is already set to this value. No change made.');
?>
