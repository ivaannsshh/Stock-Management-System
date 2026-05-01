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
$productName = isset($input['product_name']) ? trim((string)$input['product_name']) : '';
$categoryId = isset($input['category_id']) ? (int)$input['category_id'] : 0;
$categoryName = isset($input['category_name']) ? trim((string)$input['category_name']) : '';
$supplierId = isset($input['supplier_id']) ? (int)$input['supplier_id'] : 0;
$supplierName = isset($input['supplier_name']) ? trim((string)$input['supplier_name']) : '';
$price = isset($input['price']) ? (float)$input['price'] : 0;

if ($productId <= 0 || $productName === '' || $categoryId <= 0 || $categoryName === '' || $supplierId <= 0 || $supplierName === '' || $price <= 0) {
    send_json('error', 'Product ID, Product Name, Category ID, Category Name, Supplier ID, Supplier Name and Price are required. Price must be greater than 0.', [], 400);
}

$categoryStmt = $conn->prepare('INSERT INTO Category (Category_ID, Category_Name) VALUES (?, ?) ON DUPLICATE KEY UPDATE Category_Name = VALUES(Category_Name)');
if (!$categoryStmt) {
    send_json('error', 'Failed to prepare category insert query: ' . $conn->error, [], 500);
}

$categoryStmt->bind_param('is', $categoryId, $categoryName);
if (!$categoryStmt->execute()) {
    $err = $categoryStmt->error;
    $categoryStmt->close();
    $conn->close();
    send_json('error', 'Failed to save category: ' . $err, [], 500);
}
$categoryStmt->close();

$supplierStmt = $conn->prepare('INSERT INTO Supplier (Supplier_ID, Supplier_Name) VALUES (?, ?) ON DUPLICATE KEY UPDATE Supplier_Name = VALUES(Supplier_Name)');
if (!$supplierStmt) {
    send_json('error', 'Failed to prepare supplier insert query: ' . $conn->error, [], 500);
}

$supplierStmt->bind_param('is', $supplierId, $supplierName);
if (!$supplierStmt->execute()) {
    $err = $supplierStmt->error;
    $supplierStmt->close();
    $conn->close();
    send_json('error', 'Failed to save supplier: ' . $err, [], 500);
}
$supplierStmt->close();

$stmt = $conn->prepare('INSERT INTO Product (Product_ID, Product_Name, Category_ID, Supplier_ID, Price) VALUES (?, ?, ?, ?, ?)');
if (!$stmt) {
    send_json('error', 'Failed to prepare insert query: ' . $conn->error, [], 500);
}

$stmt->bind_param('isiid', $productId, $productName, $categoryId, $supplierId, $price);

if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();

    if (strpos($err, 'TRIGGER_PRODUCT_EXISTS') !== false || strpos($err, 'Duplicate entry') !== false) {
        send_json(
            'error',
            'Trigger fired: Product ID already exists. The duplicate item was not inserted.',
            ['code' => 'DUPLICATE_PRODUCT_TRIGGER'],
            409
        );
    }

    send_json('error', 'Failed to add product: ' . $err, [], 500);
}

$stmt->close();
$conn->close();
send_json('success', 'Product Added Successfully');
?>
