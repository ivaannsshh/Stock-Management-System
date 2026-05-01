-- Separate trigger demonstration file.
-- Run this in phpMyAdmin or the MySQL CLI after selecting/importing StockManagement.

USE StockManagement;

DROP TRIGGER IF EXISTS before_product_insert_duplicate;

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

-- Demonstration:
-- This insert should fire the trigger when Product_ID 101 already exists.
INSERT INTO Product (Product_ID, Product_Name, Category_ID, Supplier_ID, Price)
VALUES (101, 'Duplicate Demo Product', 301, 201, 999.00);
