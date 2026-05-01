# Stock Management System (PHP + MySQL + HTML/CSS/JS)

A complete beginner-friendly stock management project with:
- Add Product
- Update Product Price
- Delete Product
- View Products (normal query and CURSOR procedure)

## Folder Structure

```text
Stock management database/
├── index.php
├── assets/
│   ├── style.css
│   └── script.js
├── api/
│   ├── db.php
│   ├── add.php
│   ├── update.php
│   ├── delete.php
│   └── view.php
└── sql/
    ├── database.sql
    └── duplicate_product_trigger_demo.sql
```

## Setup in XAMPP (htdocs)

1. Copy this project folder into:
   `C:/xampp/htdocs/` (Windows)
2. Start **Apache** and **MySQL** from XAMPP Control Panel.
3. Open app in browser:
   <http://localhost/Stock%20management%20database/index.php>
4. (Optional but recommended) Open phpMyAdmin: <http://localhost/phpmyadmin>
5. (Optional) Import `sql/database.sql` if you want seed data.

The backend now auto-creates:
- Database: `StockManagement`
- Table: `Product`
- Procedure: `show_products_cursor`
- Trigger: `before_product_insert_duplicate`

## Duplicate Product Trigger

When an added product uses an existing `Product_ID`, MySQL trigger `before_product_insert_duplicate` blocks the insert and the frontend shows a popup.

To demonstrate the trigger separately, run:

```text
sql/duplicate_product_trigger_demo.sql
```

## MySQL CURSOR Procedure

Procedure name: `show_products_cursor`

It uses:
- `DECLARE` (variables, cursor, handler)
- `OPEN`
- `FETCH`
- `LOOP`
- `CLOSE`

## Calling Procedure from PHP

In `api/view.php`, cursor mode is called with:

```php
$result = $conn->query('CALL show_products_cursor()');
```

The frontend button **View Using CURSOR Procedure** triggers:

```text
GET api/view.php?mode=cursor
```

## Validation and Error Handling

- Frontend validates positive values and required fields.
- Backend validates input again before database actions.
- APIs return JSON success/error messages.
- SQL table includes `CHECK (Price > 0)`.

## Notes

- Default DB user in `api/db.php`: `root` with empty password.
- If your MySQL credentials are different, update `api/db.php`.
- If you still get JSON errors, check Apache + PHP error logs in XAMPP.
