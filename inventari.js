
let products = [];

const $ = id => document.getElementById(id);

const euro = n =>
    Number(n).toLocaleString("de-DE", {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    }) + " €";

function escapeHTML(value) {
    return String(value).replace(/[&<>"']/g, c => ({
        "&": "&amp;",
        "<": "&lt;",
        ">": "&gt;",
        '"': "&quot;",
        "'": "&#39;"
    })[c]);
}

function status(product) {
    if (product.quantity === 0) {
        return '<span class="badge out">Pa stok</span>';
    }

    if (product.quantity <= 5) {
        return '<span class="badge low">Stok i ulët</span>';
    }

    return '<span class="badge available">Në stok</span>';
}

// Merr produktet nga databaza
async function loadProducts() {
    try {
        const response = await fetch("get_products.php");
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Gabim gjatë leximit.");
        }

        products = data.products.map(p => ({
            id: Number(p.id),
            name: p.name,
            category: p.category,
            quantity: Number(p.quantity),
            price: Number(p.price),
            photo: p.photo || ""
        }));

        render();

    } catch (error) {
        console.error(error);
        $("products").innerHTML = `
            <tr>
                <td colspan="7" class="empty">
                    Nuk mund të ngarkohen produktet.
                </td>
            </tr>
        `;
    }
}

// Shfaq produktet dhe statistikat
function render() {
    const query = $("search").value.toLowerCase().trim();
    const category = $("filter").value;

    const filtered = products.filter(product =>
        (
            product.name.toLowerCase().includes(query) ||
            String(product.id).includes(query)
        ) &&
        (!category || product.category === category)
    );

    $("products").innerHTML = filtered.length
        ? filtered.map(product => `
            <tr>
                <td>#${product.id}</td>

                <td>
                    <div class="product">
                        ${product.photo ? `
                            <img
                                src="${escapeHTML(product.photo)}"
                                alt=""
                                onerror="this.style.visibility='hidden'"
                            >
                        ` : ""}

                        <div>
                            <div class="product-name">
                                ${escapeHTML(product.name)}
                            </div>

                            <div class="product-id">
                                SKU-${product.id}
                            </div>
                        </div>
                    </div>
                </td>

                <td>${escapeHTML(product.category)}</td>
                <td>${product.quantity} copë</td>
                <td><b>${euro(product.price)}</b></td>
                <td>${status(product)}</td>

                <td>
                    <div class="actions">
                        <button class="edit"
                            onclick="editProduct(${product.id})"
                            title="Edito">✎</button>

                        <button class="delete"
                            onclick="deleteProduct(${product.id})"
                            title="Fshije">✕</button>
                    </div>
                </td>
            </tr>
        `).join("")
        : `
            <tr>
                <td colspan="7" class="empty">
                    Nuk u gjet asnjë produkt.
                </td>
            </tr>
        `;

    $("total").textContent = products.length;

    $("stock").textContent =
        products.filter(p => p.quantity > 5).length;

    $("low").textContent =
        products.filter(p => p.quantity <= 5).length;

    const inventoryValue = products.reduce(
        (sum, product) => sum + product.price * product.quantity,
        0
    );

    $("value").textContent = euro(inventoryValue);

    $("count").textContent =
        `Duke shfaqur ${filtered.length} nga ${products.length} produkte`;
}

// Hap formularin
function openModal(product = null) {
    $("productForm").reset();

    $("editId").value = product ? product.id : "";

    $("modalTitle").textContent = product
        ? "Ndrysho produktin"
        : "Shto produkt të ri";

    if (product) {
        $("name").value = product.name;
        $("category").value = product.category;
        $("price").value = product.price;
        $("quantity").value = product.quantity;
        $("photo").value = product.photo || "";
    }

    $("modalBg").style.display = "flex";
}

function closeModal() {
    $("modalBg").style.display = "none";
}

// Ndrysho produktin
function editProduct(id) {
    const product = products.find(p => p.id === id);

    if (product) {
        openModal(product);
    }
}

// Fshij produktin
async function deleteProduct(id) {
    const product = products.find(p => p.id === id);

    if (!product) return;

    if (!confirm(`A dëshiron ta fshish "${product.name}"?`)) {
        return;
    }

    try {
        const response = await fetch("delete_product.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ id })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Fshirja dështoi.");
        }

        await loadProducts();
        alert("Produkti u fshi me sukses!");

    } catch (error) {
        alert(error.message);
    }
}

// Shto ose përditëso produktin
$("productForm").addEventListener("submit", async event => {
    event.preventDefault();

    const product = {
        id: $("editId").value || null,
        name: $("name").value.trim(),
        category: $("category").value,
        price: Number($("price").value),
        quantity: Number($("quantity").value),
        photo: $("photo").value.trim()
    };

    try {
        const response = await fetch("save_product.php", {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(product)
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Ruajtja dështoi.");
        }

        closeModal();
        await loadProducts();

        alert("Produkti u ruajt me sukses!");

    } catch (error) {
        alert(error.message);
    }
});

// Kërkimi dhe filtrimi
$("search").addEventListener("input", render);
$("filter").addEventListener("change", render);

$("globalSearch").addEventListener("input", () => {
    $("search").value = $("globalSearch").value;
    render();
});

// Mbyll modalin kur klikohet jashtë
$("modalBg").addEventListener("click", event => {
    if (event.target === $("modalBg")) {
        closeModal();
    }
});

// Ngarko produktet kur hapet faqja
loadProducts();
