
let products = [];

const $ = id => document.getElementById(id);

const euro = n =>
    Number(n).toLocaleString("de-DE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + " €";

function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, c => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[c]);
}

// Komunikimi me produktet.php
async function apiRequest(action = null, data = null) {
    const options = {};

    if (action) {
        options.method = "POST";
        options.headers = {
            "Content-Type": "application/json"
        };
        options.body = JSON.stringify({
            action,
            ...data
        });
    }

    const response = await fetch("produktet.php", options);
    const result = await response.json();

    if (!response.ok || !result.success) {
        throw new Error(result.message || "Ndodhi një gabim.");
    }

    return result;
}

// Merr produktet nga databaza
async function loadProducts() {
    try {
        const result = await apiRequest();

        products = result.products || [];

        renderProducts();
        updateStats();
    } catch (error) {
        console.error(error);
        alert(error.message);
    }
}

// Shfaq produktet
function renderProducts() {
    const tbody = $("products");

    if (!tbody) return;

    const search = ($("search")?.value || "").toLowerCase();
    const filter = $("filter")?.value || "";

    const filtered = products.filter(product => {
        const matchesSearch =
            product.name.toLowerCase().includes(search) ||
            product.category.toLowerCase().includes(search);

        const matchesFilter =
            !filter || product.category === filter;

        return matchesSearch && matchesFilter;
    });

    tbody.innerHTML = filtered.map(product => `
        <tr>
            <td>
                ${product.photo
                    ? `<img src="${escapeHTML(product.photo)}"
                           alt="${escapeHTML(product.name)}"
                           width="45">`
                    : "—"}
            </td>

            <td>${escapeHTML(product.name)}</td>
            <td>${escapeHTML(product.category)}</td>
            <td>${product.quantity}</td>
            <td>${euro(product.price)}</td>
            <td>${euro(product.quantity * product.price)}</td>

            <td>
                <button onclick="editProduct(${product.id})">
                    Ndrysho
                </button>

                <button onclick="deleteProduct(${product.id})">
                    Fshij
                </button>
            </td>
        </tr>
    `).join("");

    if ($("count")) {
        $("count").textContent = filtered.length;
    }
}

// Statistikat
function updateStats() {
    const total = products.length;

    const stock = products.reduce(
        (sum, p) => sum + Number(p.quantity), 0
    );

    const value = products.reduce(
        (sum, p) => sum + Number(p.quantity) * Number(p.price), 0
    );

    const low = products.filter(
        p => Number(p.quantity) <= 5
    ).length;

    if ($("total")) $("total").textContent = total;
    if ($("stock")) $("stock").textContent = stock;
    if ($("value")) $("value").textContent = euro(value);
    if ($("low")) $("low").textContent = low;
}

// Hap formularin
function openModal() {
    $("productForm")?.reset();

    if ($("editId")) $("editId").value = "";

    const modal = $("productModal");
    if (modal) modal.style.display = "flex";
}

// Mbyll formularin
function closeModal() {
    const modal = $("productModal");
    if (modal) modal.style.display = "none";
}

// Ndrysho produktin
function editProduct(id) {
    const product = products.find(p => Number(p.id) === Number(id));

    if (!product) return;

    $("editId").value = product.id;
    $("name").value = product.name;
    $("category").value = product.category;
    $("price").value = product.price;
    $("quantity").value = product.quantity;
    $("photo").value = product.photo || "";

    const modal = $("productModal");
    if (modal) modal.style.display = "flex";
}

// Ruaj produktin
$("productForm")?.addEventListener("submit", async function(e) {
    e.preventDefault();

    const editId = $("editId").value;

    const product = {
        id: editId ? Number(editId) : null,
        name: $("name").value.trim(),
        category: $("category").value,
        price: Number($("price").value),
        quantity: Number($("quantity").value),
        photo: $("photo").value.trim()
    };

    try {
        const action = editId ? "update" : "add";

        await apiRequest(action, product);

        closeModal();
        await loadProducts();

    } catch (error) {
        alert(error.message);
    }
});

// Fshij produktin
async function deleteProduct(id) {
    if (!confirm("A dëshiron ta fshish këtë produkt?")) {
        return;
    }

    try {
        await apiRequest("delete", { id });

        await loadProducts();

    } catch (error) {
        alert(error.message);
    }
}

// Kërkimi
$("search")?.addEventListener("input", renderProducts);

// Filtrimi
$("filter")?.addEventListener("change", renderProducts);

// Ngarko produktet kur hapet faqja
document.addEventListener("DOMContentLoaded", loadProducts);
