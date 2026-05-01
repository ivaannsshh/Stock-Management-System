<?php
ob_start();

ini_set('display_errors', '0');
ini_set('log_errors', '1');
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');

$host = 'localhost';
$user = 'root';
$password = '';
$database = 'StockManagement';

function send_json($status, $message, $extra = array(), $httpCode = 200)
{
    http_response_code($httpCode);

    // Drop any accidental PHP output (warnings/notices) to keep JSON valid.
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    echo json_encode(array_merge([
        'status' => $status,
        'message' => $message,
    ], $extra));
    exit;
}

set_error_handler(function ($severity, $message, $file, $line) {
    // Convert PHP warnings/notices into JSON error responses.
    if (!(error_reporting() & $severity)) {
        return false;
    }
    send_json('error', "PHP Warning: {$message} in {$file} on line {$line}", [], 500);
});

set_exception_handler(function ($exception) {
    send_json('error', 'Uncaught Exception: ' . $exception->getMessage(), [], 500);
});

register_shutdown_function(function () {
    $lastError = error_get_last();
    if ($lastError !== null) {
        $fatalTypes = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR, E_USER_ERROR];
        if (in_array($lastError['type'], $fatalTypes, true)) {
            send_json(
                'error',
                "Fatal Error: {$lastError['message']} in {$lastError['file']} on line {$lastError['line']}",
                [],
                500
            );
        }
    }
});

mysqli_report(MYSQLI_REPORT_OFF);

$serverConn = new mysqli($host, $user, $password);
if ($serverConn->connect_error) {
    send_json('error', 'Database server connection failed: ' . $serverConn->connect_error, [], 500);
}

if (!$serverConn->query("CREATE DATABASE IF NOT EXISTS `$database`")) {
    $err = $serverConn->error;
    $serverConn->close();
    send_json('error', 'Failed to create database: ' . $err, [], 500);
}
$serverConn->close();

$conn = new mysqli($host, $user, $password, $database);
if ($conn->connect_error) {
    send_json('error', 'Database connection failed: ' . $conn->connect_error, [], 500);
}

$conn->set_charset('utf8mb4');

$createCategorySql = "CREATE TABLE IF NOT EXISTS Category (
    Category_ID INT PRIMARY KEY,
    Category_Name VARCHAR(50)
)";

if (!$conn->query($createCategorySql)) {
    send_json('error', 'Failed to initialize Category table: ' . $conn->error, [], 500);
}

$createSupplierSql = "CREATE TABLE IF NOT EXISTS Supplier (
    Supplier_ID INT PRIMARY KEY AUTO_INCREMENT,
    Supplier_Name VARCHAR(50),
    Contact VARCHAR(15),
    Address VARCHAR(100),
    City VARCHAR(50),
    PostalCode VARCHAR(10),
    Country VARCHAR(50)
)";

if (!$conn->query($createSupplierSql)) {
    send_json('error', 'Failed to initialize Supplier table: ' . $conn->error, [], 500);
}

$createProductSql = "CREATE TABLE IF NOT EXISTS Product (
    Product_ID INT PRIMARY KEY,
    Product_Name VARCHAR(50),
    Category_ID INT,
    Supplier_ID INT,
    Price DECIMAL(10,2),
    FOREIGN KEY (Category_ID) REFERENCES Category(Category_ID),
    FOREIGN KEY (Supplier_ID) REFERENCES Supplier(Supplier_ID)
)";

if (!$conn->query($createProductSql)) {
    send_json('error', 'Failed to initialize Product table: ' . $conn->error, [], 500);
}

if (!$conn->query('DROP TRIGGER IF EXISTS before_product_insert_duplicate')) {
    send_json('error', 'Failed to refresh duplicate product trigger: ' . $conn->error, [], 500);
}

$duplicateProductTriggerSql = "CREATE TRIGGER before_product_insert_duplicate
BEFORE INSERT ON Product
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM Product WHERE Product_ID = NEW.Product_ID) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'TRIGGER_PRODUCT_EXISTS: Product ID already exists.';
    END IF;
END";

if (!$conn->query($duplicateProductTriggerSql)) {
    send_json('error', 'Failed to initialize duplicate product trigger: ' . $conn->error, [], 500);
}

// Keep older local databases compatible without dropping existing Product data.
$conn->query('ALTER TABLE Product MODIFY Product_Name VARCHAR(50)');
$conn->query('ALTER TABLE Product MODIFY Price DECIMAL(10,2) NULL');
$conn->query('ALTER TABLE Product ADD COLUMN Category_ID INT NULL AFTER Product_Name');
$conn->query('ALTER TABLE Product ADD COLUMN Supplier_ID INT NULL AFTER Category_ID');
$conn->query('ALTER TABLE Product ADD CONSTRAINT fk_product_category FOREIGN KEY (Category_ID) REFERENCES Category(Category_ID)');
$conn->query('ALTER TABLE Product ADD CONSTRAINT fk_product_supplier FOREIGN KEY (Supplier_ID) REFERENCES Supplier(Supplier_ID)');

$createStockSql = "CREATE TABLE IF NOT EXISTS Stock (
    Stock_ID INT PRIMARY KEY,
    Product_ID INT,
    Quantity INT,
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID)
)";

if (!$conn->query($createStockSql)) {
    send_json('error', 'Failed to initialize Stock table: ' . $conn->error, [], 500);
}

$createPurchaseSql = "CREATE TABLE IF NOT EXISTS Purchase (
    Purchase_ID INT PRIMARY KEY AUTO_INCREMENT,
    Product_ID INT,
    Supplier_ID INT,
    Purchase_Date DATE,
    Purchase_Quantity INT,
    Purchase_Price DECIMAL(10,2),
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID),
    FOREIGN KEY (Supplier_ID) REFERENCES Supplier(Supplier_ID)
)";

if (!$conn->query($createPurchaseSql)) {
    send_json('error', 'Failed to initialize Purchase table: ' . $conn->error, [], 500);
}

$createSalesSql = "CREATE TABLE IF NOT EXISTS Sales (
    Sales_ID INT PRIMARY KEY AUTO_INCREMENT,
    Product_ID INT,
    Sales_Date DATE,
    Sales_Quantity INT,
    Sales_Price DECIMAL(10,2),
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID)
)";

if (!$conn->query($createSalesSql)) {
    send_json('error', 'Failed to initialize Sales table: ' . $conn->error, [], 500);
}
?>
