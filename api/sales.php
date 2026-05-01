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
$salesDate = isset($input['sales_date']) ? trim((string)$input['sales_date']) : '';
$salesQuantity = isset($input['sales_quantity']) ? (int)$input['sales_quantity'] : 0;
$salesPrice = isset($input['sales_price']) ? (float)$input['sales_price'] : 0;

if ($productId <= 0 || $salesDate === '' || $salesQuantity <= 0 || $salesPrice <= 0) {
    send_json('error', 'Product ID, Sales Date, Quantity, and Price are required.', [], 400);
}

$stmt = $conn->prepare('INSERT INTO Sales (Product_ID, Sales_Date, Sales_Quantity, Sales_Price) VALUES (?, ?, ?, ?)');
if (!$stmt) {
    send_json('error', 'Failed to prepare sales query: ' . $conn->error, [], 500);
}

$stmt->bind_param('isid', $productId, $salesDate, $salesQuantity, $salesPrice);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Failed to add sales: ' . $err, [], 500);
}

$stmt->close();
$conn->close();
send_json('success', 'Sales Added Successfully');
?>
