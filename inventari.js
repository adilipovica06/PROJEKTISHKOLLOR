
let products = initialProducts.map(p => ({
    id: Number(p.id),
    name: p.name,
    category: p.category,
    quantity: Number(p.quantity),
    price: Number(p.price),
    photo: p.photo || ""
}));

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
                        <button
                            class="edit"
                            onclick="editProduct(${product.id})"
                            title="Edito"
                        >✎</button>

                        <button
                            class="delete"
                            onclick="deleteProduct(${product.id})"
                            title="Fshije"
                        >✕</button>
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

function editProduct(id) {
    const product = products.find(p => p.id === id);

    if (product) {
        openModal(product);
    }
}

function deleteProduct(id) {
    const product = products.find(p => p.id === id);

    if (
        product &&
        confirm(`A dëshiron ta fshish "${product.name}"?`)
    ) {
        alert("Fshirja nga databaza ende nuk është lidhur.");
    }
}

$("productForm").addEventListener("submit", event => {
    event.preventDefault();

    alert("Ruajtja në databazë ende nuk është lidhur.");
});

$("search").addEventListener("input", render);
$("filter").addEventListener("change", render);

$("globalSearch").addEventListener("input", () => {
    $("search").value = $("globalSearch").value;
    render();
});

$("modalBg").addEventListener("click", event => {
    if (event.target === $("modalBg")) {
        closeModal();
    }
});

render();
