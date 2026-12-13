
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
        throw new Error(result.message || "Gabim gjatë komunikimit me serverin.");
    }

    return result;
}

// Ngarkimi i produkteve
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

// Shfaqja e produkteve
function renderProducts() {
    const tbody = $("products");

    if (!tbody) return;

    const search =
        (($("search")?.value || "") +
        " " +
        ($("globalSearch")?.value || "")).toLowerCase();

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
            <td>${product.id}</td>

            <td>
                ${product.photo
                    ? `<img src="${escapeHTML(product.photo)}"
                           alt="${escapeHTML(product.name)}"
                           width="40">`
                    : ""}
                ${escapeHTML(product.name)}
            </td>

            <td>${escapeHTML(product.category)}</td>

            <td>${product.quantity}</td>

            <td>${euro(product.price)}</td>

            <td>
                ${Number(product.quantity) <= 0
                    ? "Pa stok"
                    : Number(product.quantity) <= 5
                        ? "Stok i ulët"
                        : "Në stok"}
            </td>

            <td>
                <button type="button"
                    onclick="editProduct(${product.id})">
                    Ndrysho
                </button>

                <button type="button"
                    onclick="deleteProduct(${product.id})">
                    Fshij
                </button>
            </td>
        </tr>
    `).join("");

    if ($("count")) {
        $("count").textContent =
            `Duke shfaqur ${filtered.length} produkte`;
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

// Hapja e modalit
function openModal() {
    $("productForm").reset();

    $("editId").value = "";
    $("modalTitle").textContent = "Shto produkt të ri";

    $("modalBg").style.display = "flex";
}

// Mbyllja e modalit
function closeModal() {
    $("modalBg").style.display = "none";
}

// Ndryshimi i produktit
function editProduct(id) {
    const product = products.find(
        p => Number(p.id) === Number(id)
    );

    if (!product) return;

    $("editId").value = product.id;
    $("name").value = product.name;
    $("category").value = product.category;
    $("price").value = product.price;
    $("quantity").value = product.quantity;
    $("photo").value = product.photo || "";

    $("modalTitle").textContent = "Ndrysho produktin";
    $("modalBg").style.display = "flex";
}

// Ruajtja e produktit
$("productForm").addEventListener("submit", async function(e) {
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

        alert("Produkti u ruajt me sukses!");

    } catch (error) {
        console.error(error);
        alert(error.message);
    }
});

// Fshirja e produktit
async function deleteProduct(id) {
    if (!confirm("A dëshiron ta fshish këtë produkt?")) {
        return;
    }

    try {
        await apiRequest("delete", { id });

        await loadProducts();

        alert("Produkti u fshi me sukses!");

    } catch (error) {
        alert(error.message);
    }
}

// Kërkimi dhe filtrimi
$("search").addEventListener("input", renderProducts);
$("globalSearch").addEventListener("input", renderProducts);
$("filter").addEventListener("change", renderProducts);

// Ngarkimi fillestar
document.addEventListener("DOMContentLoaded", loadProducts);
