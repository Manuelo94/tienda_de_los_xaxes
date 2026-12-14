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
    'sin_stock' => 'No hay unidades suficientes para tramitar el pedido. Revisa tu cesta y ajusta las cantidades.',
    'cupon' => 'El cupón introducido no es válido o ya no se puede aplicar. Revisa el código.',
    'servidor' => 'No se pudo iniciar el pago. Inténtalo de nuevo.'
];
$checkoutError = $_GET['checkout_error'] ?? '';
$checkoutMensaje = $checkoutErrores[$checkoutError] ?? '';
if ($checkoutError === 'sin_stock' && isset($_GET['producto'])) {
    $checkoutMensaje .= ' Producto afectado: ' . (string) $_GET['producto'] . '.';
}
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
                    <input type="hidden" name="codigo_cupon" id="codigo_cupon" value="">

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
                        <h5 class="fw-bold mb-3 border-bottom pb-2"><i class="bi bi-ticket-perforated me-2"></i>Cupón de descuento</h5>
                        <p class="small text-muted mb-3">Si tienes un cupón, aplícalo aquí. La validez y el descuento se confirman en el servidor al tramitar el pedido.</p>
                        <div class="row g-2 align-items-start">
                            <div class="col-sm-8">
                                <label class="form-label small fw-bold" for="cupon-input">Código de cupón</label>
                                <input type="text" class="form-control" id="cupon-input" placeholder="Ej: XAXES10" maxlength="50" autocomplete="off">
                            </div>
                            <div class="col-sm-4 d-grid">
                                <label class="form-label small fw-bold d-none d-sm-block">&nbsp;</label>
                                <button type="button" class="btn btn-outline-dark" id="btn-aplicar-cupon">Aplicar cupón</button>
                            </div>
                        </div>
                        <div id="cupon-feedback" class="small mt-2 text-muted">Puedes probar códigos como <code>XAXES10</code> o <code>ENVIOFREE</code> (si están activos).</div>
                        <button type="button" class="btn btn-link btn-sm px-0 mt-1 d-none" id="btn-quitar-cupon">Quitar cupón</button>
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

                    <div id="checkout-stock-alert" class="alert alert-danger py-2 small d-none" role="alert"></div>
                    <ul class="list-group list-group-flush mb-3" id="checkout-items-list"></ul>

                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Subtotal</span>
                        <span class="fw-bold" id="checkout-subtotal">0.00 €</span>
                    </div>
                    <div class="d-flex justify-content-between mb-2 text-success" id="checkout-discount-row" style="display:none !important;">
                        <span>Descuento cupón <span class="small" id="checkout-coupon-label"></span></span>
                        <span class="fw-bold" id="checkout-discount">-0.00 €</span>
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
    const cuponInput = document.getElementById("cupon-input");
    const cuponHidden = document.getElementById("codigo_cupon");
    const btnAplicar = document.getElementById("btn-aplicar-cupon");
    const btnQuitar = document.getElementById("btn-quitar-cupon");
    const cuponFeedback = document.getElementById("cupon-feedback");
    const discountRow = document.getElementById("checkout-discount-row");
    const discountEl = document.getElementById("checkout-discount");
    const couponLabel = document.getElementById("checkout-coupon-label");
    const stockAlert = document.getElementById("checkout-stock-alert");
    const submitBtn = document.querySelector('#form-checkout button[type="submit"]');
    const submitBloqueadoBase = submitBtn ? submitBtn.disabled : false;

    function avisarStock(nombres) {
        if (stockAlert) {
            if (nombres.length > 0) {
                stockAlert.textContent = "Sin stock suficiente: " + nombres.join(", ")
                    + ". Vuelve al carrito para ajustar las cantidades antes de pagar.";
                stockAlert.classList.remove("d-none");
            } else {
                stockAlert.classList.add("d-none");
            }
        }
        if (submitBtn) {
            submitBtn.disabled = submitBloqueadoBase || nombres.length > 0;
        }
    }

    let appliedCoupon = JSON.parse(localStorage.getItem("cupon_checkout") || "null");
    if (appliedCoupon && appliedCoupon.codigo) {
        cuponInput.value = appliedCoupon.codigo;
        cuponHidden.value = appliedCoupon.codigo;
    }

    function getCarrito() {
        return JSON.parse(localStorage.getItem("carrito_map")) || {};
    }

    function calcularSubtotal() {
        const carrito = getCarrito();
        let total = 0;
        Object.keys(carrito).forEach(k => {
            const [id] = k.split("-");
            const prod = (window.CATALOGO_PRODUCTOS || {})[id];
            if (!prod) return;
            const cant = parseInt(carrito[k], 10) || 0;
            if (cant <= 0) return;
            total += prod.precio * cant;
        });
        return Math.round(total * 100) / 100;
    }

    function renderCarrito() {
        const carrito = getCarrito();
        if (carritoInput) carritoInput.value = JSON.stringify(carrito);
        const keys = Object.keys(carrito);
        let subtotal = 0;
        const sinStock = [];
        if (keys.length === 0) {
            listContainer.innerHTML = '<li class="list-group-item px-0 text-muted small">No hay productos en el carrito.</li>';
            avisarStock([]);
        } else {
            listContainer.innerHTML = '';
            keys.forEach(k => {
                const [id, talla] = k.split("-");
                const prod = (window.CATALOGO_PRODUCTOS || {})[id];
                if (!prod) return;
                const cant = parseInt(carrito[k], 10) || 0;
                if (cant <= 0) return;
                const stock = parseInt(prod.stock ?? 0, 10);
                if (stock <= 0 || cant > stock) {
                    sinStock.push(`${prod.nombre} (${stock <= 0 ? 'agotado' : 'quedan ' + stock})`);
                }
                const sub = prod.precio * cant;
                subtotal += sub;

                const li = document.createElement("li");
                li.className = "list-group-item d-flex justify-content-between lh-sm px-0 bg-transparent";
                li.innerHTML = `
                    <div>
                        <h6 class="my-0 small fw-bold">${prod.nombre}</h6>
                        <small class="text-muted">Talla: ${talla} × ${cant}</small>
                        ${stock <= 0 ? '<div class="small text-danger fw-bold">Agotado</div>'
                          : (cant > stock ? `<div class="small text-danger fw-bold">Solo quedan ${stock}</div>` : '')}
                    </div>
                    <span class="text-muted small fw-bold">${sub.toFixed(2)} €</span>
                `;
                listContainer.appendChild(li);
            });
        }
        avisarStock(sinStock);
        subtotalEl.textContent = `${subtotal.toFixed(2)} €`;
        aplicarDescuentoLocal(subtotal);
    }

    function aplicarDescuentoLocal(subtotal) {
        let descuento = 0;
        let codigo = (cuponHidden.value || '').trim().toUpperCase();
        if (appliedCoupon && appliedCoupon.ok && appliedCoupon.codigo === codigo) {
            // Recalcular solo de forma orientativa en cliente; servidor manda.
            // Usamos info guardada si coincide el código; si no, limpiamos visual.
            if (appliedCoupon.tipo === 'porcentaje') descuento = subtotal * (parseFloat(appliedCoupon.valor) / 100);
            else descuento = parseFloat(appliedCoupon.valor || 0);
            descuento = Math.min(subtotal, Math.max(0, Math.round(descuento * 100) / 100));
        } else if (codigo) {
            // hay código pero no validado en esta sesión: mostrar sin descuento hasta validar
            descuento = 0;
        }
        const total = Math.max(0, Math.round((subtotal - descuento) * 100) / 100);
        if (descuento > 0 && codigo) {
            discountRow.style.setProperty('display', 'flex', 'important');
            discountEl.textContent = `-${descuento.toFixed(2)} €`;
            couponLabel.textContent = `(${codigo})`;
            btnQuitar.classList.remove('d-none');
        } else {
            discountRow.style.setProperty('display', 'none', 'important');
            discountEl.textContent = '-0.00 €';
            couponLabel.textContent = '';
            if (!codigo) btnQuitar.classList.add('d-none');
        }
        totalEl.textContent = `${total.toFixed(2)} €`;
        return {subtotal, descuento, total};
    }

    async function validarCuponServidor() {
        const codigo = (cuponInput.value || '').trim().toUpperCase();
        const subtotal = calcularSubtotal();
        if (!codigo) {
            appliedCoupon = null;
            cuponHidden.value = '';
            localStorage.removeItem('cupon_checkout');
            cuponFeedback.className = 'small mt-2 text-muted';
            cuponFeedback.textContent = 'Introduce un código de cupón para aplicarlo.';
            renderCarrito();
            return;
        }
        btnAplicar.disabled = true;
        btnAplicar.textContent = 'Validando...';
        try {
            const body = new URLSearchParams();
            body.append('codigo', codigo);
            body.append('subtotal', subtotal.toFixed(2));
            const res = await fetch('validar-cupon.php', { method: 'POST', headers: {'Content-Type':'application/x-www-form-urlencoded'}, body: body.toString() });
            const data = await res.json();
            if (data.ok) {
                appliedCoupon = { ok: true, codigo: data.codigo, tipo: data.tipo, valor: data.valor, descuento: data.descuento };
                cuponHidden.value = data.codigo;
                localStorage.setItem('cupon_checkout', JSON.stringify(appliedCoupon));
                cuponFeedback.className = 'small mt-2 text-success';
                cuponFeedback.textContent = data.mensaje + ` (-${Number(data.descuento).toFixed(2)} €)`;
                btnQuitar.classList.remove('d-none');
            } else {
                appliedCoupon = null;
                cuponHidden.value = '';
                localStorage.removeItem('cupon_checkout');
                cuponFeedback.className = 'small mt-2 text-danger';
                cuponFeedback.textContent = data.mensaje || 'El cupón no es válido.';
                btnQuitar.classList.remove('d-none');
            }
        } catch (e) {
            cuponFeedback.className = 'small mt-2 text-danger';
            cuponFeedback.textContent = 'No se pudo validar el cupón en este momento. Puedes intentarlo de nuevo o continuar sin él (se validará en el servidor).';
            // mantener código escrito para que se envíe y el servidor decida
            cuponHidden.value = codigo;
            appliedCoupon = { ok: false, codigo: codigo };
            localStorage.setItem('cupon_checkout', JSON.stringify(appliedCoupon));
            btnQuitar.classList.remove('d-none');
        } finally {
            btnAplicar.disabled = false;
            btnAplicar.textContent = 'Aplicar cupón';
            renderCarrito();
        }
    }

    btnAplicar.addEventListener('click', validarCuponServidor);
    cuponInput.addEventListener('keydown', (e) => { if (e.key === 'Enter') { e.preventDefault(); validarCuponServidor(); } });
    btnQuitar.addEventListener('click', () => {
        cuponInput.value = '';
        cuponHidden.value = '';
        appliedCoupon = null;
        localStorage.removeItem('cupon_checkout');
        cuponFeedback.className = 'small mt-2 text-muted';
        cuponFeedback.textContent = 'Cupón eliminado.';
        btnQuitar.classList.add('d-none');
        renderCarrito();
    });

    // Si había cupón guardado, revalidar contra subtotal actual
    renderCarrito();
    if (appliedCoupon && appliedCoupon.codigo) {
        validarCuponServidor();
    }

    const form = document.getElementById("form-checkout");
    form.addEventListener("submit", (e) => {
        const carritoActual = getCarrito();
        const carritoKeys = Object.keys(carritoActual);
        if (carritoInput) carritoInput.value = JSON.stringify(carritoActual);
        // Si el usuario escribió un código pero no pulsó aplicar, lo enviamos igualmente (servidor valida)
        const typed = (cuponInput.value || '').trim().toUpperCase();
        if (typed && !cuponHidden.value) cuponHidden.value = typed;
        if (!typed) cuponHidden.value = '';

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
