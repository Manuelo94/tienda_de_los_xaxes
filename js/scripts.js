document.addEventListener("DOMContentLoaded", () => {
    const badgeCarrito = document.getElementById("cart-count");
    const container = document.getElementById("product-container");
    const selectTalla = document.getElementById("select-talla");
    const btnToggleCart = document.getElementById("btn-toggle-cart");

    // Límite máximo de unidades permitido por variante (producto + talla)
    const MAX_UNIDADES = 10;

    // 1. Obtener carrito como objeto: { "id-talla": cantidad, ... }
    function getCarritoMap() {
        try {
            return JSON.parse(localStorage.getItem("carrito_map")) || {};
        } catch (e) {
            return {};
        }
    }

    function saveCarritoMap(map) {
        localStorage.setItem("carrito_map", JSON.stringify(map));
        updateBadge();
    }

    // 2. Actualizar el contador global en el navbar
    function updateBadge() {
        if (!badgeCarrito) return;
        const map = getCarritoMap();
        const total = Object.values(map).reduce((acc, curr) => acc + curr, 0);
        badgeCarrito.textContent = total;
    }

    updateBadge();

    // ==========================================
    // LÓGICA DE LA FICHA DE DETALLE DEL PRODUCTO
    // ==========================================
    if (container && selectTalla && btnToggleCart) {
        const prodId = container.getAttribute("data-id");
        const stockProducto = parseInt(container.getAttribute("data-stock") || "0", 10);

        function checkEstadoBoton() {
            // Sin stock: el botón se queda bloqueado también si el usuario cambia de talla.
            if (stockProducto <= 0) {
                btnToggleCart.disabled = true;
                btnToggleCart.innerHTML = '<i class="bi bi-x-octagon-fill me-1"></i> Sin stock';
                btnToggleCart.className = "btn btn-secondary flex-shrink-0 flex-grow-1 py-2";
                btnToggleCart.dataset.action = "none";
                return;
            }

            const talla = selectTalla.value;
            const claveItem = `${prodId}-${talla}`;
            const map = getCarritoMap();

            if (map.hasOwnProperty(claveItem)) {
                btnToggleCart.innerHTML = '<i class="bi bi-cart-x-fill me-1"></i> Quitar del carrito';
                btnToggleCart.className = "btn btn-outline-danger flex-shrink-0 flex-grow-1 py-2";
                btnToggleCart.dataset.action = "remove";
            } else {
                btnToggleCart.innerHTML = '<i class="bi bi-cart-fill me-1"></i> Añadir al carrito';
                btnToggleCart.className = "btn btn-dark flex-shrink-0 flex-grow-1 py-2";
                btnToggleCart.dataset.action = "add";
            }
        }

        checkEstadoBoton();
        selectTalla.addEventListener("change", checkEstadoBoton);

        btnToggleCart.addEventListener("click", () => {
            if (stockProducto <= 0) return;
            const talla = selectTalla.value;
            const claveItem = `${prodId}-${talla}`;
            let map = getCarritoMap();

            if (btnToggleCart.dataset.action === "add") {
                map[claveItem] = 1;
            } else {
                delete map[claveItem];
            }

            saveCarritoMap(map);
            checkEstadoBoton();
        });
    }

    // ==========================================
    // LÓGICA DE LA VENTANA DEL CARRITO
    // ==========================================
    const tableBody = document.getElementById("cart-table-body");
    const cartEmpty = document.getElementById("cart-empty");
    const cartContent = document.getElementById("cart-content");
    const totalElem = document.getElementById("cart-total");
    const subtotalElem = document.getElementById("cart-subtotal");
    const cartStockAlert = document.getElementById("cart-stock-alert");
    const checkoutLink = document.getElementById("cart-checkout-link");

    function mostrarAvisoStock(nombres) {
        if (cartStockAlert) {
            if (nombres.length > 0) {
                cartStockAlert.textContent = "No hay unidades suficientes para: " + nombres.join(", ")
                    + ". Ajusta las cantidades o elimina esos artículos antes de tramitar el pedido.";
                cartStockAlert.classList.remove("d-none");
            } else {
                cartStockAlert.classList.add("d-none");
            }
        }
        if (checkoutLink) {
            if (nombres.length > 0) {
                checkoutLink.classList.add("disabled", "pe-none");
                checkoutLink.setAttribute("aria-disabled", "true");
            } else {
                checkoutLink.classList.remove("disabled", "pe-none");
                checkoutLink.setAttribute("aria-disabled", "false");
            }
        }
    }

    if (tableBody && window.CATALOGO_PRODUCTOS) {
        function renderCarritoTable() {
            const map = getCarritoMap();
            const keys = Object.keys(map);
            const productosSinStock = [];

            if (keys.length === 0) {
                cartEmpty.classList.remove("d-none");
                cartContent.classList.add("d-none");
                mostrarAvisoStock([]);
                return;
            }

            cartEmpty.classList.add("d-none");
            cartContent.classList.remove("d-none");
            tableBody.innerHTML = "";

            let totalCompra = 0;

            keys.forEach(clave => {
                const [id, talla] = clave.split("-");
                const prod = window.CATALOGO_PRODUCTOS[id];
                if (!prod) return;

                const cantidad = map[clave];
                const stock = parseInt(prod.stock ?? 0, 10);
                if (stock <= 0 || cantidad > stock) {
                    productosSinStock.push(`${prod.nombre} (${stock <= 0 ? 'agotado' : 'quedan ' + stock})`);
                }
                const subtotal = prod.precio * cantidad;
                totalCompra += subtotal;

                // El tope es el menor entre 10 unidades y el stock disponible.
                const tope = Math.min(MAX_UNIDADES, Math.max(stock, 0));
                const botonPlusDisabled = (cantidad >= tope) ? 'disabled' : '';
                const etiquetaStock = stock <= 0
                    ? '<span class="badge bg-danger ms-2">Agotado</span>'
                    : (stock <= 5 ? `<span class="badge bg-warning text-dark ms-2">Quedan ${stock}</span>` : '');

                const tr = document.createElement("tr");
                tr.innerHTML = `
                    <td>
                        <div class="d-flex align-items-center">
                            <img src="${prod.foto}" alt="${prod.nombre}" style="width: 60px; height: 60px; object-fit: cover;" class="rounded me-3 border">
                            <div>
                                <h6 class="mb-0 fw-bold">${prod.nombre}</h6>
                                <span class="badge bg-secondary">Talla: ${talla}</span>${etiquetaStock}
                            </div>
                        </div>
                    </td>
                    <td class="text-center fw-bold">${prod.precio.toFixed(2)} €</td>
                    <td class="text-center">
                        <div class="input-group input-group-sm justify-content-center" style="max-width: 120px; margin: auto;">
                            <button class="btn btn-outline-secondary btn-qty-minus" data-key="${clave}" type="button">-</button>
                            <input type="text" class="form-control text-center bg-white" value="${cantidad}" readonly>
                            <button class="btn btn-outline-secondary btn-qty-plus" data-key="${clave}" type="button" ${botonPlusDisabled}>+</button>
                        </div>
                    </td>
                    <td class="text-end fw-bold text-dark">${subtotal.toFixed(2)} €</td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-danger btn-delete-item" data-key="${clave}" title="Eliminar artículo">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                `;
                tableBody.appendChild(tr);
            });

            mostrarAvisoStock(productosSinStock);
            subtotalElem.textContent = `${totalCompra.toFixed(2)} €`;
            totalElem.textContent = `${totalCompra.toFixed(2)} €`;
        }

        renderCarritoTable();

        // Control de eventos: restar, sumar y eliminar artículos
        tableBody.addEventListener("click", (e) => {
            const btnMinus = e.target.closest(".btn-qty-minus");
            const btnPlus = e.target.closest(".btn-qty-plus");
            const btnDelete = e.target.closest(".btn-delete-item");
            let map = getCarritoMap();

            // Restar unidad (si es 1, se elimina del carrito)
            if (btnMinus) {
                const key = btnMinus.getAttribute("data-key");
                if (map[key] > 1) {
                    map[key] -= 1;
                } else {
                    delete map[key];
                }
                saveCarritoMap(map);
                renderCarritoTable();
            }

            // Sumar unidad sin superar el tope de 10 ni el stock del producto.
            if (btnPlus) {
                const key = btnPlus.getAttribute("data-key");
                const [id] = key.split("-");
                const stock = parseInt((window.CATALOGO_PRODUCTOS[id] || {}).stock ?? 0, 10);
                const tope = Math.min(MAX_UNIDADES, Math.max(stock, 0));
                if (map[key] < tope) {
                    map[key] += 1;
                    saveCarritoMap(map);
                    renderCarritoTable();
                }
            }

            // Eliminar fila completa
            if (btnDelete) {
                const key = btnDelete.getAttribute("data-key");
                delete map[key];
                saveCarritoMap(map);
                renderCarritoTable();
            }
        });
    }
});