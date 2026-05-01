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
$supplierId = isset($input['supplier_id']) ? (int)$input['supplier_id'] : 0;
$purchaseDate = isset($input['purchase_date']) ? trim((string)$input['purchase_date']) : '';
$purchaseQuantity = isset($input['purchase_quantity']) ? (int)$input['purchase_quantity'] : 0;
$purchasePrice = isset($input['purchase_price']) ? (float)$input['purchase_price'] : 0;

if ($productId <= 0 || $supplierId <= 0 || $purchaseDate === '' || $purchaseQuantity <= 0 || $purchasePrice <= 0) {
    send_json('error', 'Product ID, Supplier ID, Purchase Date, Quantity, and Price are required.', [], 400);
}

$stmt = $conn->prepare('INSERT INTO Purchase (Product_ID, Supplier_ID, Purchase_Date, Purchase_Quantity, Purchase_Price) VALUES (?, ?, ?, ?, ?)');
if (!$stmt) {
    send_json('error', 'Failed to prepare purchase query: ' . $conn->error, [], 500);
}

$stmt->bind_param('iisid', $productId, $supplierId, $purchaseDate, $purchaseQuantity, $purchasePrice);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Failed to add purchase: ' . $err, [], 500);
}

$stmt->close();
$conn->close();
send_json('success', 'Purchase Added Successfully');
?>
