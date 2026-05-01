-- Run this file in phpMyAdmin or MySQL CLI.mm

CREATE DATABASE IF NOT EXISTS StockManagement;
USE StockManagement;

CREATE TABLE IF NOT EXISTS Category (
    Category_ID INT PRIMARY KEY,
    Category_Name VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS Supplier (
    Supplier_ID INT PRIMARY KEY AUTO_INCREMENT,
    Supplier_Name VARCHAR(50),
    Contact VARCHAR(15),
    Address VARCHAR(100),
    City VARCHAR(50),
    PostalCode VARCHAR(10),
    Country VARCHAR(50)
);

CREATE TABLE IF NOT EXISTS Product (
    Product_ID INT PRIMARY KEY,
    Product_Name VARCHAR(100) NOT NULL,
    Category_ID INT,
    Supplier_ID INT,
    Price DECIMAL(10,2) NOT NULL CHECK (Price > 0),
    FOREIGN KEY (Category_ID) REFERENCES Category(Category_ID),
    FOREIGN KEY (Supplier_ID) REFERENCES Supplier(Supplier_ID)
);

DROP TRIGGER IF EXISTS before_product_insert_duplicate;

CREATE TABLE IF NOT EXISTS Stock (
    Stock_ID INT PRIMARY KEY,
    Product_ID INT,
    Quantity INT,
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID)
);

CREATE TABLE IF NOT EXISTS Purchase (
    Purchase_ID INT PRIMARY KEY AUTO_INCREMENT,
    Product_ID INT,
    Supplier_ID INT,
    Purchase_Date DATE,
    Purchase_Quantity INT,
    Purchase_Price DECIMAL(10,2),
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID),
    FOREIGN KEY (Supplier_ID) REFERENCES Supplier(Supplier_ID)
);

CREATE TABLE IF NOT EXISTS Sales (
    Sales_ID INT PRIMARY KEY AUTO_INCREMENT,
    Product_ID INT,
    Sales_Date DATE,
    Sales_Quantity INT,
    Sales_Price DECIMAL(10,2),
    FOREIGN KEY (Product_ID) REFERENCES Product(Product_ID)
);

-- Sample data for quick testing (optional).
INSERT INTO Category (Category_ID, Category_Name)
VALUES
(301, 'Computer Accessories'),
(302, 'Display Devices'),
(303, 'Storage Devices'),
(304, 'Computers'),
(305, 'Printing'),
(306, 'Networking')
ON DUPLICATE KEY UPDATE
Category_Name = VALUES(Category_Name);

INSERT INTO Supplier (Supplier_ID, Supplier_Name)
VALUES
(201, 'Logitech'),
(202, 'Dell'),
(203, 'Samsung'),
(204, 'HP'),
(205, 'Lenovo'),
(206, 'TP-Link'),
(207, 'Kingston'),
(208, 'Canon')
ON DUPLICATE KEY UPDATE
Supplier_Name = VALUES(Supplier_Name);

INSERT INTO Product (Product_ID, Product_Name, Category_ID, Supplier_ID, Price)
VALUES
(101, 'Mouse', 301, 201, 499.00),
(102, 'Keyboard', 301, 201, 999.00),
(103, 'Monitor', 302, 203, 7999.00),
(104, 'Laptop', 304, 202, 55999.00),
(105, 'Printer', 305, 204, 12499.00),
(106, 'CPU Cabinet', 304, 205, 3499.00),
(107, 'RAM 8GB', 304, 207, 2199.00),
(108, 'SSD 512GB', 303, 207, 3999.00),
(109, 'External Hard Drive 1TB', 303, 207, 4999.00),
(110, 'Webcam', 301, 201, 2499.00),
(111, 'Headphones', 301, 201, 1499.00),
(112, 'Graphics Card', 304, 202, 29999.00),
(113, 'Router', 306, 206, 1899.00),
(114, 'Ethernet Cable', 306, 206, 299.00),
(115, 'Ink Cartridge', 305, 208, 899.00),
(116, 'Scanner', 305, 208, 6999.00),
(117, 'Tablet', 304, 203, 24999.00),
(118, 'USB Flash Drive 64GB', 303, 207, 699.00),
(119, 'Laptop Charger', 301, 204, 1799.00),
(120, 'Wireless Adapter', 306, 206, 999.00)
ON DUPLICATE KEY UPDATE
Product_Name = VALUES(Product_Name),
Category_ID = VALUES(Category_ID),
Supplier_ID = VALUES(Supplier_ID),
Price = VALUES(Price);

DELIMITER $$

CREATE TRIGGER before_product_insert_duplicate
BEFORE INSERT ON Product
FOR EACH ROW
BEGIN
    IF EXISTS (SELECT 1 FROM Product WHERE Product_ID = NEW.Product_ID) THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'TRIGGER_PRODUCT_EXISTS: Product ID already exists.';
    END IF;
END$$

DELIMITER ;

INSERT INTO Stock (Stock_ID, Product_ID, Quantity)
VALUES
(1, 101, 50),
(2, 102, 35),
(3, 103, 20),
(4, 104, 10),
(5, 105, 15),
(6, 106, 25),
(7, 107, 40),
(8, 108, 30),
(9, 109, 18),
(10, 110, 22),
(11, 111, 45),
(12, 112, 8),
(13, 113, 28),
(14, 114, 100),
(15, 115, 60),
(16, 116, 12),
(17, 117, 14),
(18, 118, 75),
(19, 119, 26),
(20, 120, 32)
ON DUPLICATE KEY UPDATE
Product_ID = VALUES(Product_ID),
Quantity = VALUES(Quantity);

INSERT INTO Purchase (Product_ID, Supplier_ID, Purchase_Date, Purchase_Quantity, Purchase_Price)
VALUES
(101, 201, '2026-04-01', 25, 420.00),
(102, 201, '2026-04-02', 15, 850.00),
(103, 203, '2026-04-03', 10, 7200.00),
(104, 202, '2026-04-04', 5, 52000.00),
(105, 204, '2026-04-05', 8, 11000.00),
(106, 205, '2026-04-06', 15, 3000.00),
(107, 207, '2026-04-07', 20, 1800.00),
(108, 207, '2026-04-08', 15, 3400.00),
(109, 207, '2026-04-09', 8, 4300.00),
(110, 201, '2026-04-10', 12, 2100.00),
(111, 201, '2026-04-11', 20, 1200.00),
(112, 202, '2026-04-12', 4, 27000.00),
(113, 206, '2026-04-13', 14, 1500.00),
(114, 206, '2026-04-14', 50, 180.00),
(115, 208, '2026-04-15', 30, 700.00),
(116, 208, '2026-04-16', 6, 6200.00),
(117, 203, '2026-04-17', 7, 22000.00),
(118, 207, '2026-04-18', 40, 520.00),
(119, 204, '2026-04-19', 12, 1400.00),
(120, 206, '2026-04-20', 15, 760.00);

INSERT INTO Sales (Product_ID, Sales_Date, Sales_Quantity, Sales_Price)
VALUES
(101, '2026-04-10', 5, 499.00),
(102, '2026-04-11', 3, 999.00),
(103, '2026-04-12', 2, 7999.00),
(104, '2026-04-13', 1, 55999.00),
(105, '2026-04-14', 2, 12499.00),
(106, '2026-04-15', 4, 3499.00),
(107, '2026-04-16', 6, 2199.00),
(108, '2026-04-17', 5, 3999.00),
(109, '2026-04-18', 2, 4999.00),
(110, '2026-04-19', 3, 2499.00),
(111, '2026-04-20', 8, 1499.00),
(112, '2026-04-21', 1, 29999.00),
(113, '2026-04-22', 5, 1899.00),
(114, '2026-04-23', 20, 299.00),
(115, '2026-04-24', 10, 899.00),
(116, '2026-04-25', 1, 6999.00),
(117, '2026-04-26', 2, 24999.00),
(118, '2026-04-27', 15, 699.00),
(119, '2026-04-28', 4, 1799.00),
(120, '2026-04-29', 6, 999.00);

-- Stored Procedure using CURSOR to fetch products row-by-row.
DROP PROCEDURE IF EXISTS show_products_cursor;
DELIMITER $$

CREATE PROCEDURE show_products_cursor()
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

    -- Temporary table to store rows fetched one-by-one from cursor.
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

    -- Return fetched rows as a result set.
    SELECT Product_ID, Product_Name, Category_ID, Category_Name, Supplier_ID, Supplier_Name, Quantity, Price FROM temp_products;
END$$

DELIMITER ;
