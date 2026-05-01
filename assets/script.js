const messageBox = document.getElementById("message");
const tableContainer = document.getElementById("tableContainer");
const duplicatePopup = document.getElementById("duplicatePopup");
const duplicatePopupMessage = document.getElementById("duplicatePopupMessage");
const closeDuplicatePopup = document.getElementById("closeDuplicatePopup");

function buildApiUrl(path) {
  return new URL(path, window.location.href).toString();
}

function setMessage(type, text) {
  messageBox.className = `message ${type}`.trim();
  messageBox.textContent = text;
}

function showDuplicatePopup(message) {
  duplicatePopupMessage.textContent = message;
  duplicatePopup.classList.add("is-visible");
  duplicatePopup.setAttribute("aria-hidden", "false");
  closeDuplicatePopup.focus();
}

function hideDuplicatePopup() {
  duplicatePopup.classList.remove("is-visible");
  duplicatePopup.setAttribute("aria-hidden", "true");
}

function clearTable() {
  tableContainer.innerHTML = "";
}

function escapeHtml(value) {
  return String(value)
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function validatePositiveNumber(value) {
  return !Number.isNaN(value) && Number(value) > 0;
}

function validateNonEmptyText(value) {
  return typeof value === "string" && value.trim().length > 0;
}

async function parseJsonResponse(response) {
  const rawText = await response.text();
  console.log("[API RAW]", response.url, rawText);

  if (!rawText || rawText.trim() === "") {
    throw new Error("Empty response from server. Check PHP errors and Apache logs.");
  }

  try {
    return JSON.parse(rawText);
  } catch (error) {
    throw new Error(`Invalid JSON from server. Raw response: ${rawText}`);
  }
}

async function postForm(endpoint, payload) {
  const url = buildApiUrl(endpoint);
  console.log("[POST]", url, payload);

  let response;
  try {
    response = await fetch(url, {
      method: "POST",
      headers: { "Content-Type": "application/json" },
      body: JSON.stringify(payload),
    });
  } catch (error) {
    throw new Error("Network error. Please check XAMPP Apache/MySQL and try again.");
  }

  const data = await parseJsonResponse(response);
  if (data.status !== "success") {
    const error = new Error(data.message || "Operation failed.");
    error.code = data.code || "";
    error.httpStatus = response.status;
    throw error;
  }

  return data;
}

function renderProducts(products, details = {}) {
  if (!Array.isArray(products) || products.length === 0) {
    clearTable();
    setMessage("", "No products found in database.");
    return;
  }

  const rows = products
    .map(
      (item) =>
        `<tr><td>${escapeHtml(item.Product_ID)}</td><td>${escapeHtml(item.Product_Name)}</td><td>${escapeHtml(item.Category_ID || "")}</td><td>${escapeHtml(item.Category_Name || "")}</td><td>${escapeHtml(item.Supplier_ID || "")}</td><td>${escapeHtml(item.Supplier_Name || "")}</td><td>${escapeHtml(item.Quantity || 0)}</td><td>${Number(item.Price).toFixed(2)}</td></tr>`
    )
    .join("");

  const modePanel = details.execution_mode
    ? `
      <div class="execution-panel ${details.cursor_trace ? "cursor-panel" : ""}">
        <div class="execution-title">${escapeHtml(details.execution_mode)}</div>
        <code>${escapeHtml(details.sql_used || "")}</code>
        ${
          Array.isArray(details.cursor_trace)
            ? `<ol>${details.cursor_trace.map((step) => `<li>${escapeHtml(step)}</li>`).join("")}</ol>`
            : ""
        }
      </div>
    `
    : "";

  tableContainer.innerHTML = `
    <table>
      <thead>
        <tr>
          <th>Product ID</th>
          <th>Product Name</th>
          <th>Category ID</th>
          <th>Category Name</th>
          <th>Supplier ID</th>
          <th>Supplier Name</th>
          <th>Stock</th>
          <th>Price</th>
        </tr>
      </thead>
      <tbody>${rows}</tbody>
    </table>
    ${modePanel}
  `;
}

const addForm = document.getElementById("addForm");
const updateForm = document.getElementById("updateForm");
const deleteForm = document.getElementById("deleteForm");
const stockForm = document.getElementById("stockForm");
const purchaseForm = document.getElementById("purchaseForm");
const salesForm = document.getElementById("salesForm");
const searchProductForm = document.getElementById("searchProductForm");
const searchSupplierForm = document.getElementById("searchSupplierForm");
const enterAppBtn = document.getElementById("enterAppBtn");

enterAppBtn.addEventListener("click", () => {
  document.getElementById("dashboard").scrollIntoView({ behavior: "smooth", block: "start" });
});

closeDuplicatePopup.addEventListener("click", hideDuplicatePopup);
duplicatePopup.addEventListener("click", (event) => {
  if (event.target === duplicatePopup) {
    hideDuplicatePopup();
  }
});

document.addEventListener("keydown", (event) => {
  if (event.key === "Escape" && duplicatePopup.classList.contains("is-visible")) {
    hideDuplicatePopup();
  }
});

addForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(addForm.product_id.value);
  const product_name = addForm.product_name.value.trim();
  const category_id = Number(addForm.category_id.value);
  const category_name = addForm.category_name.value.trim();
  const supplier_id = Number(addForm.supplier_id.value);
  const supplier_name = addForm.supplier_name.value.trim();
  const price = Number(addForm.price.value);

  if (
    !validatePositiveNumber(product_id) ||
    !validateNonEmptyText(product_name) ||
    !validatePositiveNumber(category_id) ||
    !validateNonEmptyText(category_name) ||
    !validatePositiveNumber(supplier_id) ||
    !validateNonEmptyText(supplier_name) ||
    !validatePositiveNumber(price)
  ) {
    setMessage("error", "Please enter valid Product, Category, Supplier, and Price details.");
    return;
  }

  try {
    const result = await postForm("api/add.php", { product_id, product_name, category_id, category_name, supplier_id, supplier_name, price });
    setMessage("success", result.message);
    addForm.reset();
  } catch (error) {
    setMessage("error", error.message);
    if (error.code === "DUPLICATE_PRODUCT_TRIGGER" || error.httpStatus === 409) {
      showDuplicatePopup(error.message);
    }
  }
});

stockForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const stock_id = Number(stockForm.stock_id.value);
  const product_id = Number(stockForm.product_id.value);
  const quantity = Number(stockForm.quantity.value);

  if (!validatePositiveNumber(stock_id) || !validatePositiveNumber(product_id) || Number.isNaN(quantity) || quantity < 0) {
    setMessage("error", "Please enter valid Stock ID, Product ID, and Quantity.");
    return;
  }

  try {
    const result = await postForm("api/stock.php", { stock_id, product_id, quantity });
    setMessage("success", result.message);
    stockForm.reset();
  } catch (error) {
    setMessage("error", error.message);
  }
});

purchaseForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(purchaseForm.product_id.value);
  const supplier_id = Number(purchaseForm.supplier_id.value);
  const purchase_date = purchaseForm.purchase_date.value;
  const purchase_quantity = Number(purchaseForm.purchase_quantity.value);
  const purchase_price = Number(purchaseForm.purchase_price.value);

  if (
    !validatePositiveNumber(product_id) ||
    !validatePositiveNumber(supplier_id) ||
    !validateNonEmptyText(purchase_date) ||
    !validatePositiveNumber(purchase_quantity) ||
    !validatePositiveNumber(purchase_price)
  ) {
    setMessage("error", "Please enter valid purchase details.");
    return;
  }

  try {
    const result = await postForm("api/purchase.php", { product_id, supplier_id, purchase_date, purchase_quantity, purchase_price });
    setMessage("success", result.message);
    purchaseForm.reset();
  } catch (error) {
    setMessage("error", error.message);
  }
});

salesForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(salesForm.product_id.value);
  const sales_date = salesForm.sales_date.value;
  const sales_quantity = Number(salesForm.sales_quantity.value);
  const sales_price = Number(salesForm.sales_price.value);

  if (
    !validatePositiveNumber(product_id) ||
    !validateNonEmptyText(sales_date) ||
    !validatePositiveNumber(sales_quantity) ||
    !validatePositiveNumber(sales_price)
  ) {
    setMessage("error", "Please enter valid sales details.");
    return;
  }

  try {
    const result = await postForm("api/sales.php", { product_id, sales_date, sales_quantity, sales_price });
    setMessage("success", result.message);
    salesForm.reset();
  } catch (error) {
    setMessage("error", error.message);
  }
});

updateForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(updateForm.product_id.value);
  const price = Number(updateForm.price.value);

  if (!validatePositiveNumber(product_id) || !validatePositiveNumber(price)) {
    setMessage("error", "Please enter valid Product ID and Price (> 0).");
    return;
  }

  try {
    const result = await postForm("api/update.php", { product_id, price });
    setMessage("success", result.message);
    updateForm.reset();
  } catch (error) {
    setMessage("error", error.message);
  }
});

deleteForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(deleteForm.product_id.value);
  if (!validatePositiveNumber(product_id)) {
    setMessage("error", "Please enter a valid Product ID (> 0).");
    return;
  }

  try {
    const result = await postForm("api/delete.php", { product_id });
    setMessage("success", result.message);
    deleteForm.reset();
  } catch (error) {
    setMessage("error", error.message);
  }
});

async function fetchSearch(mode, id) {
  const url = buildApiUrl(`api/search.php?mode=${encodeURIComponent(mode)}&id=${encodeURIComponent(id)}`);
  console.log("[GET]", url);

  try {
    let response;
    try {
      response = await fetch(url, { method: "GET" });
    } catch (error) {
      throw new Error("Network error. Please check XAMPP Apache/MySQL and try again.");
    }

    const data = await parseJsonResponse(response);

    if (data.status !== "success") {
      throw new Error(data.message || "Search failed.");
    }

    renderProducts(data.products, {
      execution_mode: data.execution_mode,
      sql_used: data.sql_used,
    });
    setMessage("success", data.message);
  } catch (error) {
    clearTable();
    setMessage("error", error.message);
  }
}

searchProductForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const product_id = Number(searchProductForm.product_id.value);
  if (!validatePositiveNumber(product_id)) {
    setMessage("error", "Please enter a valid Product ID (> 0).");
    return;
  }

  await fetchSearch("product", product_id);
});

searchSupplierForm.addEventListener("submit", async (event) => {
  event.preventDefault();

  const supplier_id = Number(searchSupplierForm.supplier_id.value);
  if (!validatePositiveNumber(supplier_id)) {
    setMessage("error", "Please enter a valid Supplier ID (> 0).");
    return;
  }

  await fetchSearch("supplier", supplier_id);
});

async function fetchProducts(mode = "normal") {
  const url = buildApiUrl(`api/view.php?mode=${encodeURIComponent(mode)}`);
  console.log("[GET]", url);

  try {
    let response;
    try {
      response = await fetch(url, { method: "GET" });
    } catch (error) {
      throw new Error("Network error. Please check XAMPP Apache/MySQL and try again.");
    }

    const data = await parseJsonResponse(response);

    if (data.status !== "success") {
      throw new Error(data.message || "Could not load products.");
    }

    renderProducts(data.products, {
      execution_mode: data.execution_mode,
      sql_used: data.sql_used,
      cursor_trace: data.cursor_trace,
    });
    setMessage("success", data.message);
  } catch (error) {
    clearTable();
    setMessage("error", error.message);
  }
}

document.getElementById("viewBtn").addEventListener("click", () => fetchProducts("normal"));
document.getElementById("viewCursorBtn").addEventListener("click", () => fetchProducts("cursor"));

if (window.location.protocol === "file:") {
  setMessage("error", "Please open this project through XAMPP (http://localhost/...) instead of opening the file directly.");
}
