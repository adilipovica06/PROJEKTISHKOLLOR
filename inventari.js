
let products = [];

const $ = id => document.getElementById(id);

const euro = number =>
    Number(number).toLocaleString("de-DE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + " €";

// Siguria e tekstit
function escapeHTML(value) {
    return String(value ?? "").replace(/[&<>"']/g, character => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#039;"
    })[character]);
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

// Ngarko produktet
async function loadProducts() {
    try {
        const result = await apiRequest();

        products = result.products || [];

        renderProducts();
        updateStats();

    } catch (error) {
        console.error(error);

        $("products").innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    ${escapeHTML(error.message)}
                </td>
            </tr>
        `;
    }
}

// Shfaq produktet në tabelë
function renderProducts() {
    const tbody = $("products");

    const searches = [
        $("search").value.trim().toLowerCase(),
        $("globalSearch").value.trim().toLowerCase()
    ].filter(Boolean);

    const filter = $("filter").value;

    const filtered = products.filter(product => {
        const text = (
            String(product.name) + " " +
            String(product.category) + " " +
            String(product.id)
        ).toLowerCase();

        const matchesSearch =
            searches.length === 0 ||
            searches.some(term => text.includes(term));

        const matchesCategory =
            !filter || product.category === filter;

        return matchesSearch && matchesCategory;
    });

    if (filtered.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    Nuk u gjet asnjë produkt.
                </td>
            </tr>
        `;
    } else {
        tbody.innerHTML = filtered.map(product => {
            const quantity = Number(product.quantity);

            let status = "Në stok";
            let statusClass = "available";

            if (quantity <= 0) {
                status = "Pa stok";
                statusClass = "out";
            } else if (quantity <= 5) {
                status = "Stok i ulët";
                statusClass = "low";
            }

            return `
                <tr>
                    <td>#${Number(product.id)}</td>

                    <td>
                        <div class="product">
                            ${
                                product.photo
                                ? `<img
                                    src="${escapeHTML(product.photo)}"
                                    alt="${escapeHTML(product.name)}"
                                    onerror="this.style.display='none'"
                                >`
                                : ""
                            }

                            <span class="product-name">
                                ${escapeHTML(product.name)}
                            </span>
                        </div>
                    </td>

                    <td>${escapeHTML(product.category)}</td>

                    <td>${quantity}</td>

                    <td>${euro(product.price)}</td>

                    <td>
                        <span class="badge ${statusClass}">
                            ${status}
                        </span>
                    </td>

                    <td>
                        <div class="actions">
                            <button
                                type="button"
                                class="edit"
                                onclick="editProduct(${Number(product.id)})">
                                Ndrysho
                            </button>

                            <button
                                type="button"
                                class="delete"
                                onclick="deleteProduct(${Number(product.id)})">
                                Fshij
                            </button>
                        </div>
                    </td>
                </tr>
            `;
        }).join("");
    }

    $("count").textContent =
        `Duke shfaqur ${filtered.length} produkte`;
}

// Përditëso statistikat
function updateStats() {
    const total = products.length;

    const stock = products.reduce(
        (sum, product) => sum + Number(product.quantity), 0
    );

    const value = products.reduce(
        (sum, product) =>
            sum + Number(product.quantity) * Number(product.price), 0
    );

    const low = products.filter(
        product => Number(product.quantity) <= 5
    ).length;

    $("total").textContent = total;
    $("stock").textContent = stock;
    $("value").textContent = euro(value);
    $("low").textContent = low;
}

// Hap formularin
function openModal() {
    $("productForm").reset();

    $("editId").value = "";
    $("modalTitle").textContent = "Shto produkt të ri";

    $("modalBg").style.display = "flex";
}

// Mbyll formularin
function closeModal() {
    $("modalBg").style.display = "none";
}

// Ndrysho produktin
function editProduct(id) {
    const product = products.find(
        item => Number(item.id) === Number(id)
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

document.getElementById('photo').addEventListener('change', function(e) {
  const file = e.target.files[0];
  if (file) {
    const preview = document.getElementById('photoPreview');
    preview.src = URL.createObjectURL(file);
    preview.style.display = 'block';
  }
});

// Ruaj produktin
$("productForm").addEventListener("submit", async function(event) {
    event.preventDefault();

    const editId = $("editId").value;

    const product = {
        id: editId ? Number(editId) : null,
        name: $("name").value.trim(),
        category: $("category").value,
        price: Number($("price").value),
        quantity: Number($("quantity").value),
        photo: $("photo").value.trim()
    };

    const saveButton = $("productForm").querySelector(
        'button[type="submit"]'
    );

    saveButton.disabled = true;
    saveButton.textContent = "Duke ruajtur...";

    try {
        const action = editId ? "update" : "add";

        await apiRequest(action, product);

        closeModal();

        $("productForm").reset();
        $("editId").value = "";

        await loadProducts();

        alert("Produkti u ruajt me sukses!");

    } catch (error) {
        console.error(error);
        alert(error.message);

    } finally {
        saveButton.disabled = false;
        saveButton.textContent = "Ruaj produktin";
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

        alert("Produkti u fshi me sukses!");

    } catch (error) {
        console.error(error);
        alert(error.message);
    }
}

// Kërkimi dhe filtrimi
$("search").addEventListener("input", renderProducts);
$("globalSearch").addEventListener("input", renderProducts);
$("filter").addEventListener("change", renderProducts);

// Mbyll formularin kur klikohet jashtë tij
$("modalBg").addEventListener("click", function(event) {
    if (event.target === $("modalBg")) {
        closeModal();
    }
});

// Ngarko produktet kur hapet faqja
loadProducts();
