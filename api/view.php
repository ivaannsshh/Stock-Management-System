<?php
require_once 'db.php';

$mode = isset($_GET['mode']) ? (string)$_GET['mode'] : 'normal';
$products = [];

function build_cursor_trace(array $products, string $source): array
{
    $trace = [
        'DECLARE cursor FOR product, category, supplier, and stock details ordered by Product_ID',
        'OPEN product_cursor',
    ];

    foreach ($products as $index => $product) {
        $step = $index + 1;
        $trace[] = "FETCH {$step}: Product_ID={$product['Product_ID']}, Product_Name={$product['Product_Name']}, Category_ID={$product['Category_ID']}, Category_Name={$product['Category_Name']}, Supplier_ID={$product['Supplier_ID']}, Supplier_Name={$product['Supplier_Name']}, Quantity={$product['Quantity']}, Price={$product['Price']}";
    }

    $trace[] = 'FETCH next row: NOT FOUND handler sets done = 1';
    $trace[] = 'CLOSE product_cursor';

    if ($source === 'fallback') {
        $trace[] = 'Note: Stored procedure was unavailable, so the app used the cursor-mode fallback query and still shows row-by-row fetch trace.';
    }

    return $trace;
}

if ($mode === 'cursor') {
    // Create procedure if missing, then call it.
    $createProcedureSql = "CREATE PROCEDURE show_products_cursor()
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_product_id INT;
    DECLARE v_product_name VARCHAR(100);
    DECLARE v_category_id INT;
    DECLARE v_category_name VARCHAR(50);
    DECLARE v_supplier_id INT;
    DECLARE v_supplier_name VARCHAR(50);
    DECLARE v_quantity INT;
    DECLARE v_price DECIMAL(10,2);
    DECLARE product_cursor CURSOR FOR
        SELECT p.Product_ID, p.Product_Name, p.Category_ID, c.Category_Name, p.Supplier_ID, s.Supplier_Name, COALESCE(st.Quantity, 0), p.Price
        FROM Product p
        LEFT JOIN Category c ON p.Category_ID = c.Category_ID
        LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID
        LEFT JOIN (
            SELECT Product_ID, SUM(Quantity) AS Quantity
            FROM Stock
            GROUP BY Product_ID
        ) st ON p.Product_ID = st.Product_ID
        ORDER BY p.Product_ID;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;

    DROP TEMPORARY TABLE IF EXISTS temp_products;
    CREATE TEMPORARY TABLE temp_products (
        Product_ID INT,
        Product_Name VARCHAR(100),
        Category_ID INT,
        Category_Name VARCHAR(50),
        Supplier_ID INT,
        Supplier_Name VARCHAR(50),
        Quantity INT,
        Price DECIMAL(10,2)
    );

    OPEN product_cursor;

    read_loop: LOOP
        FETCH product_cursor INTO v_product_id, v_product_name, v_category_id, v_category_name, v_supplier_id, v_supplier_name, v_quantity, v_price;
        IF done = 1 THEN
            LEAVE read_loop;
        END IF;

        INSERT INTO temp_products (Product_ID, Product_Name, Category_ID, Category_Name, Supplier_ID, Supplier_Name, Quantity, Price)
        VALUES (v_product_id, v_product_name, v_category_id, v_category_name, v_supplier_id, v_supplier_name, v_quantity, v_price);
    END LOOP;

    CLOSE product_cursor;
    SELECT Product_ID, Product_Name, Category_ID, Category_Name, Supplier_ID, Supplier_Name, Quantity, Price FROM temp_products;
END";

    // Ignore drop/create failures and fallback below if needed.
    $conn->query('DROP PROCEDURE IF EXISTS show_products_cursor');
    $conn->query($createProcedureSql);

    if ($result = $conn->query('CALL show_products_cursor()')) {
        while ($row = $result->fetch_assoc()) {
            $products[] = $row;
        }
        $result->free();

        while ($conn->more_results() && $conn->next_result()) {
            $extra = $conn->store_result();
            if ($extra instanceof mysqli_result) {
                $extra->free();
            }
        }

        $conn->close();
        send_json('success', 'Products fetched using CURSOR procedure.', [
            'products' => $products,
            'execution_mode' => 'CURSOR Stored Procedure',
            'sql_used' => 'CALL show_products_cursor()',
            'cursor_trace' => build_cursor_trace($products, 'procedure'),
        ]);
    }
}

$query = 'SELECT p.Product_ID, p.Product_Name, p.Category_ID, c.Category_Name, p.Supplier_ID, s.Supplier_Name, COALESCE(st.Quantity, 0) AS Quantity, p.Price FROM Product p LEFT JOIN Category c ON p.Category_ID = c.Category_ID LEFT JOIN Supplier s ON p.Supplier_ID = s.Supplier_ID LEFT JOIN (SELECT Product_ID, SUM(Quantity) AS Quantity FROM Stock GROUP BY Product_ID) st ON p.Product_ID = st.Product_ID ORDER BY p.Product_ID';
$result = $conn->query($query);
if (!$result) {
    $err = $conn->error;
    $conn->close();
    send_json('error', 'Failed to fetch products: ' . $err, [], 500);
}

while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}
$result->free();
$conn->close();

if ($mode === 'cursor') {
    send_json('success', 'Cursor mode fallback: products fetched using normal query.', [
        'products' => $products,
        'execution_mode' => 'Cursor-Mode Fallback',
        'sql_used' => $query,
        'cursor_trace' => build_cursor_trace($products, 'fallback'),
    ]);
}

send_json('success', 'Products fetched successfully.', [
    'products' => $products,
    'execution_mode' => 'Normal SELECT Query',
    'sql_used' => $query,
]);
?>
