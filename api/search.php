<?php
require_once 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    send_json('error', 'Invalid request method. Use GET.', [], 405);
}

$mode = isset($_GET['mode']) ? trim((string)$_GET['mode']) : '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    send_json('error', 'A valid ID is required.', [], 400);
}

$baseSelect = 'SELECT p.Product_ID, p.Product_Name, p.Category_ID, c.Category_Name, p.Supplier_ID, s.Supplier_Name, COALESCE(st.Quantity, 0) AS Quantity, p.Price
    FROM Product p
    LEFT JOIN Category c ON p.Category_ID = c.Category_ID
    LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID
    LEFT JOIN (
        SELECT Product_ID, SUM(Quantity) AS Quantity
        FROM Stock
        GROUP BY Product_ID
    ) st ON p.Product_ID = st.Product_ID';

if ($mode === 'product') {
    $query = $baseSelect . ' WHERE p.Product_ID = ? ORDER BY p.Product_ID';
    $message = 'Product search completed.';
    $executionMode = 'Search Product By Product ID';
} elseif ($mode === 'supplier') {
    $query = $baseSelect . ' WHERE p.Supplier_ID = ? ORDER BY p.Product_ID';
    $message = 'Supplier search completed.';
    $executionMode = 'Search Products By Supplier ID';
} else {
    send_json('error', 'Invalid search mode.', [], 400);
}

$stmt = $conn->prepare($query);
if (!$stmt) {
    send_json('error', 'Failed to prepare search query: ' . $conn->error, [], 500);
}

$stmt->bind_param('i', $id);
if (!$stmt->execute()) {
    $err = $stmt->error;
    $stmt->close();
    $conn->close();
    send_json('error', 'Search failed: ' . $err, [], 500);
}

$result = $stmt->get_result();
$products = [];

while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

$stmt->close();
$conn->close();

if (count($products) === 0) {
    $message = $mode === 'product' ? 'No product found with that Product ID.' : 'No products found with that Supplier ID.';
}

send_json('success', $message, [
    'products' => $products,
    'execution_mode' => $executionMode,
    'sql_used' => $mode === 'product'
        ? 'SELECT product, category, supplier, and stock details WHERE Product_ID = ?'
        : 'SELECT product, category, supplier, and stock details WHERE Supplier_ID = ?',
]);
?>
