<?php
$usuarioLogueado = isset($_SESSION['user_id']);
$usuarioEmail = $_SESSION['user_email'] ?? '';
$checkoutErrores = [
    'login' => 'Debes iniciar sesión para confirmar la compra.',
    'datos' => 'Completa todos los datos de envío obligatorios.',
    'email' => 'El correo electrónico no es válido.',
    'cp' => 'El código postal debe tener 5 dígitos.',
    'telefono' => 'El teléfono no es válido.',
    'pago' => 'Selecciona un método de pago válido.',
    'carrito_vacio' => 'Tu carrito está vacío. Añade productos antes de tramitar el pedido.',
    'carrito_invalido' => 'El carrito contiene datos no válidos. Revisa las cantidades.',
    'producto_no_existe' => 'Uno de los productos del carrito ya no existe. Revisa tu cesta.',
    'servidor' => 'No se pudo iniciar el pago. Inténtalo de nuevo.'
];
$checkoutError = $_GET['checkout_error'] ?? '';
$checkoutMensaje = $checkoutErrores[$checkoutError] ?? '';
?>

<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5 my-4">
        <nav aria-label="breadcrumb" class="mb-4">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="index.php" class="text-decoration-none text-secondary">Inicio</a></li>
                <li class="breadcrumb-item"><a href="index.php?p=carrito" class="text-decoration-none text-secondary">Carrito</a></li>
                <li class="breadcrumb-item active text-dark fw-bold" aria-current="page">Tramitar Pedido</li>
            </ol>
        </nav>

        <h1 class="display-6 fw-bolder mb-4"><i class="bi bi-credit-card-2-front me-2"></i>Finalizar Compra</h1>

        <?php if ($checkoutMensaje !== ''): ?>
            <div class="alert alert-danger shadow-sm" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i><?= htmlspecialchars($checkoutMensaje) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['pago']) && $_GET['pago'] === 'cancelado'): ?>
            <div class="alert alert-warning shadow-sm" role="alert">
                El pago fue cancelado en la pasarela. Puedes revisar tu pedido o intentarlo de nuevo.
            </div>
        <?php endif; ?>

        <?php if (!$usuarioLogueado): ?>
            <div class="alert alert-warning shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2" role="alert">
                <div>
                    <i class="bi bi-person-lock me-2"></i>
                    Para confirmar la compra debes iniciar sesión. El pedido se guardará asociado a tu cuenta.
                </div>
                <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#authModal">
                    Iniciar sesión / Registrarse
                </button>
            </div>
        <?php endif; ?>

        <div class="row gx-4 gx-lg-5">
            <div class="col-lg-8 mb-4">
                <form id="form-checkout" action="procesar-checkout.php" method="POST" class="needs-validation" novalidate>
                    <input type="hidden" name="carrito_json" id="carrito_json" value="">

                    <div class="card border-0 shadow-sm p-4 mb-4 bg-white">
                        <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="bi bi-truck me-2"></i>Dirección de Envío</h5>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">Nombre *</label>
                                <input type="text" class="form-control" name="nombre" required>
                                <div class="invalid-feedback">Introduce tu nombre.</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">Apellidos *</label>
                                <input type="text" class="form-control" name="apellidos" required>
                                <div class="invalid-feedback">Introduce tus apellidos.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-bold">Correo electrónico *</label>
                                <input type="email" class="form-control" name="email" placeholder="tu@correo.com" value="<?= htmlspecialchars($usuarioEmail) ?>" required>
                                <div class="invalid-feedback">Introduce un correo electrónico válido.</div>
                            </div>
                            <div class="col-sm-8">
                                <label class="form-label small fw-bold">Dirección / Calle *</label>
                                <input type="text" class="form-control" name="direccion" placeholder="Calle, número, piso..." required>
                                <div class="invalid-feedback">Introduce tu dirección de entrega.</div>
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label small fw-bold">Código Postal *</label>
                                <input type="text" class="form-control" name="cp" pattern="^[0-9]{5}$" placeholder="28001" required>
                                <div class="invalid-feedback">Introduce un CP de 5 dígitos.</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">Ciudad *</label>
                                <input type="text" class="form-control" name="ciudad" required>
                                <div class="invalid-feedback">Introduce la ciudad.</div>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small fw-bold">Teléfono de contacto *</label>
                                <input type="tel" class="form-control" name="telefono" pattern="^[0-9+\s]{9,15}$" placeholder="612345678" required>
                                <div class="invalid-feedback">Introduce un teléfono de contacto válido.</div>
                            </div>
                        </div>
                    </div>

                    <div class="card border-0 shadow-sm p-4 mb-4 bg-white">
                        <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="bi bi-wallet2 me-2"></i>Método de pago (pasarela sandbox)</h5>
                        <p class="small text-muted mb-3">Modo de pruebas: se creará el pedido y se redirigirá a una pasarela simulada para confirmar el resultado del pago en el servidor.</p>

                        <div class="mb-3">
                            <div class="form-check p-3 border rounded mb-2 bg-light">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="pago-tarjeta" value="tarjeta" checked>
                                <label class="form-check-label fw-bold d-flex justify-content-between align-items-center w-100" for="pago-tarjeta">
                                    <span><i class="bi bi-credit-card me-2"></i>Tarjeta (sandbox)</span>
                                    <span class="fs-5 text-muted"><i class="bi bi-credit-card-2-front"></i></span>
                                </label>
                            </div>

                            <div class="form-check p-3 border rounded mb-2 bg-light">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="pago-bizum" value="bizum">
                                <label class="form-check-label fw-bold d-flex justify-content-between align-items-center w-100" for="pago-bizum">
                                    <span><i class="bi bi-phone me-2"></i>Bizum (sandbox)</span>
                                    <span class="badge bg-primary">Simulado</span>
                                </label>
                            </div>

                            <div class="form-check p-3 border rounded bg-light">
                                <input class="form-check-input" type="radio" name="metodo_pago" id="pago-paypal" value="paypal">
                                <label class="form-check-label fw-bold d-flex justify-content-between align-items-center w-100" for="pago-paypal">
                                    <span><i class="bi bi-paypal text-primary me-2"></i>PayPal (sandbox)</span>
                                    <span class="small text-muted">Redirección simulada</span>
                                </label>
                            </div>
                        </div>
                    </div>

                    <button class="btn btn-dark btn-lg w-100 py-3 shadow-sm fw-bold" type="submit" <?= !$usuarioLogueado ? 'disabled' : '' ?>>
                        <i class="bi bi-shield-lock-fill me-2"></i>Continuar a pasarela segura (sandbox)
                    </button>
                    <?php if (!$usuarioLogueado): ?>
                        <div class="small text-muted mt-2 text-center">Inicia sesión para habilitar la confirmación del pedido.</div>
                    <?php endif; ?>
                </form>
            </div>

            <div class="col-lg-4">
                <div class="card border-0 shadow-sm p-4 bg-white sticky-top" style="top: 2rem;">
                    <h5 class="fw-bold mb-3 border-bottom pb-2">Artículos a Comprar</h5>

                    <ul class="list-group list-group-flush mb-3" id="checkout-items-list"></ul>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold" id="checkout-subtotal">0.00 €</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Gastos de Envío</span>
                        <span class="text-success fw-bold">Gratis</span>
                    </div>

                    <hr class="my-3">

                    <div class="d-flex justify-content-between mb-4">
                        <span class="fs-5 fw-bold">Total a Pagar</span>
                        <span class="fs-4 fw-bolder text-danger" id="checkout-total">0.00 €</span>
                    </div>

                    <div class="small text-muted text-center">
                        <i class="bi bi-shield-check text-success me-1"></i> Pago en modo pruebas con confirmación en servidor
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener("DOMContentLoaded", () => {
    const listContainer = document.getElementById("checkout-items-list");
    const subtotalEl = document.getElementById("checkout-subtotal");
    const totalEl = document.getElementById("checkout-total");
    const carritoInput = document.getElementById("carrito_json");

    const carrito = JSON.parse(localStorage.getItem("carrito_map")) || {};
    if (carritoInput) carritoInput.value = JSON.stringify(carrito);
    const keys = Object.keys(carrito);

    let total = 0;
    if (keys.length === 0) {
        listContainer.innerHTML = '<li class="list-group-item px-0 text-muted small">No hay productos en el carrito.</li>';
    } else {
        listContainer.innerHTML = '';
        keys.forEach(k => {
            const [id, talla] = k.split("-");
            const prod = (window.CATALOGO_PRODUCTOS || {})[id];
            if (!prod) return;
            const cant = parseInt(carrito[k], 10) || 0;
            if (cant <= 0) return;
            const sub = prod.precio * cant;
            total += sub;

            const li = document.createElement("li");
            li.className = "list-group-item d-flex justify-content-between lh-sm px-0 bg-transparent";
            li.innerHTML = `
                <div>
                    <h6 class="my-0 small fw-bold">${prod.nombre}</h6>
                    <small class="text-muted">Talla: ${talla} × ${cant}</small>
                </div>
                <span class="text-muted small fw-bold">${sub.toFixed(2)} €</span>
            `;
            listContainer.appendChild(li);
        });
    }

    subtotalEl.textContent = `${total.toFixed(2)} €`;
    totalEl.textContent = `${total.toFixed(2)} €`;

    const form = document.getElementById("form-checkout");
    form.addEventListener("submit", (e) => {
        const carritoActual = JSON.parse(localStorage.getItem("carrito_map")) || {};
        const carritoKeys = Object.keys(carritoActual);
        if (carritoInput) carritoInput.value = JSON.stringify(carritoActual);

        if (carritoKeys.length === 0) {
            e.preventDefault();
            e.stopPropagation();
            alert("Tu carrito está vacío. Añade productos antes de confirmar la compra.");
            return;
        }
        if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
        }
        form.classList.add("was-validated");
    });
});
</script>
