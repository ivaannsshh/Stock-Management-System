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

if ($productId <= 0) {
    send_json('error', 'Valid Product ID is required.', [], 400);
}

$stmt = $conn->prepare('DELETE FROM Product WHERE Product_ID = ?');
if (!$stmt) {
    send_json('error', 'Failed to prepare delete query: ' . $conn->error, [], 500);
}

$stmt->bind_param('i', $productId);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Failed to delete product: ' . $err, [], 500);
}

if ($stmt->affected_rows > 0) {
    $stmt->close();
    $conn->close();
    send_json('success', 'Product Deleted Successfully');
}

$stmt->close();
$conn->close();
send_json('error', 'Product not found.', [], 404);
?>
