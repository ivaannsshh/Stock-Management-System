<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Stock Management System</title>
  <link rel="stylesheet" href="assets/style.css" />
</head>
<body>
  <div class="background-glow"></div>

  <section class="welcome-page">
    <div class="welcome-pattern" aria-hidden="true"></div>
    <div class="welcome-content">
      <p class="welcome-kicker">Database Management Project</p>
      <h1>Stock Management System</h1>
      <p class="welcome-subtitle">A clean workspace for products, suppliers, pricing, search, and inventory records.</p>

      <button id="enterAppBtn" class="welcome-button" type="button">Enter Dashboard</button>
    </div>
  </section>

  <main id="dashboard" class="container">
    <header class="hero">
      <h1>Stock Management System</h1>
      <p>Manage products with Add, Update, Delete, and View operations.</p>
    </header>

    <section class="card-grid">
      <article class="card">
        <h2>Add Product</h2>
        <form id="addForm">
          <label for="addProductId">Product ID</label>
          <input type="number" id="addProductId" name="product_id" min="1" required />

          <label for="addProductName">Product Name</label>
          <input type="text" id="addProductName" name="product_name" maxlength="100" required />

          <label for="addCategoryId">Category ID</label>
          <input type="number" id="addCategoryId" name="category_id" min="1" required />

          <label for="addCategoryName">Category Name</label>
          <input type="text" id="addCategoryName" name="category_name" maxlength="50" required />

          <label for="addSupplierId">Supplier ID</label>
          <input type="number" id="addSupplierId" name="supplier_id" min="1" required />

          <label for="addSupplierName">Supplier Name</label>
          <input type="text" id="addSupplierName" name="supplier_name" maxlength="50" required />

          <label for="addPrice">Price</label>
          <input type="number" id="addPrice" name="price" min="0.01" step="0.01" required />

          <button type="submit">Add Product</button>
        </form>
      </article>

      <article class="card">
        <h2>Update Product Price</h2>
        <form id="updateForm">
          <label for="updateProductId">Product ID</label>
          <input type="number" id="updateProductId" name="product_id" min="1" required />

          <label for="updatePrice">New Price</label>
          <input type="number" id="updatePrice" name="price" min="0.01" step="0.01" required />

          <button type="submit">Update Price</button>
        </form>
      </article>

      <article class="card">
        <h2>Delete Product</h2>
        <form id="deleteForm">
          <label for="deleteProductId">Product ID</label>
          <input type="number" id="deleteProductId" name="product_id" min="1" required />

          <button type="submit" class="danger">Delete Product</button>
        </form>
      </article>
    </section>

    <section class="card-grid">
      <article class="card">
        <h2>Add Stock</h2>
        <form id="stockForm">
          <label for="stockId">Stock ID</label>
          <input type="number" id="stockId" name="stock_id" min="1" required />

          <label for="stockProductId">Product ID</label>
          <input type="number" id="stockProductId" name="product_id" min="1" required />

          <label for="stockQuantity">Quantity</label>
          <input type="number" id="stockQuantity" name="quantity" min="0" required />

          <button type="submit">Add Stock</button>
        </form>
      </article>

      <article class="card">
        <h2>Add Purchase</h2>
        <form id="purchaseForm">
          <label for="purchaseProductId">Product ID</label>
          <input type="number" id="purchaseProductId" name="product_id" min="1" required />

          <label for="purchaseSupplierId">Supplier ID</label>
          <input type="number" id="purchaseSupplierId" name="supplier_id" min="1" required />

          <label for="purchaseDate">Purchase Date</label>
          <input type="date" id="purchaseDate" name="purchase_date" required />

          <label for="purchaseQuantity">Purchase Quantity</label>
          <input type="number" id="purchaseQuantity" name="purchase_quantity" min="1" required />

          <label for="purchasePrice">Purchase Price</label>
          <input type="number" id="purchasePrice" name="purchase_price" min="0.01" step="0.01" required />

          <button type="submit">Add Purchase</button>
        </form>
      </article>

      <article class="card">
        <h2>Add Sales</h2>
        <form id="salesForm">
          <label for="salesProductId">Product ID</label>
          <input type="number" id="salesProductId" name="product_id" min="1" required />

          <label for="salesDate">Sales Date</label>
          <input type="date" id="salesDate" name="sales_date" required />

          <label for="salesQuantity">Sales Quantity</label>
          <input type="number" id="salesQuantity" name="sales_quantity" min="1" required />

          <label for="salesPrice">Sales Price</label>
          <input type="number" id="salesPrice" name="sales_price" min="0.01" step="0.01" required />

          <button type="submit">Add Sales</button>
        </form>
      </article>
    </section>

    <section class="card actions-card">
      <h2>View Products</h2>
      <div class="button-row">
        <button id="viewBtn" type="button">View All Products (Normal Query)</button>
        <button id="viewCursorBtn" type="button">View Using CURSOR Procedure</button>
      </div>
      <p class="hint">Both buttons fetch data from MySQL and show dynamic results below.</p>
    </section>

    <section class="card-grid">
      <article class="card">
        <h2>Search Product</h2>
        <form id="searchProductForm">
          <label for="searchProductId">Product ID</label>
          <input type="number" id="searchProductId" name="product_id" min="1" required />

          <button type="submit">Search Product</button>
        </form>
      </article>

      <article class="card">
        <h2>Search Supplier</h2>
        <form id="searchSupplierForm">
          <label for="searchSupplierId">Supplier ID</label>
          <input type="number" id="searchSupplierId" name="supplier_id" min="1" required />

          <button type="submit">Search Supplier</button>
        </form>
      </article>
    </section>

    <section class="card">
      <h2>Output</h2>
      <div id="message" class="message">System ready.</div>
      <div id="tableContainer" class="table-wrap"></div>
    </section>
  </main>

  <div id="duplicatePopup" class="popup-overlay" aria-hidden="true">
    <div class="popup-card" role="dialog" aria-modal="true" aria-labelledby="duplicatePopupTitle">
      <p class="popup-kicker">MySQL Trigger</p>
      <h2 id="duplicatePopupTitle">Product Already Exists</h2>
      <p id="duplicatePopupMessage">The duplicate product trigger blocked this insert.</p>
      <button id="closeDuplicatePopup" type="button">Close</button>
    </div>
  </div>

  <script src="assets/script.js"></script>
</body>
</html>
