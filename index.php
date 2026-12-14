<?php
session_start();

// Conexión a la base de datos
require_once 'conexion.php';

// Catálogo ligero para el carrito y el checkout: precio final y stock en tiempo real.
// Se define aquí (y no solo en la vista del carrito) para que todas las páginas
// que usan js/scripts.js tengan los mismos datos.
$catalogoJs = [];
$resCatalogo = $conexion->query("SELECT id, nombre, referencia, precio, precio_rebajado, imagen, stock FROM productos");
if ($resCatalogo) {
    while ($filaCatalogo = $resCatalogo->fetch_assoc()) {
        $precioFinalCatalogo = (!is_null($filaCatalogo['precio_rebajado']) && (float) $filaCatalogo['precio_rebajado'] > 0)
            ? (float) $filaCatalogo['precio_rebajado']
            : (float) $filaCatalogo['precio'];
        $fotoCatalogo = (!empty($filaCatalogo['imagen']) && file_exists('assets/productos/' . $filaCatalogo['imagen']))
            ? 'assets/productos/' . $filaCatalogo['imagen']
            : 'https://dummyimage.com/150x150/dee2e6/6c757d.jpg';
        $catalogoJs[(int) $filaCatalogo['id']] = [
            'id' => (int) $filaCatalogo['id'],
            'nombre' => (string) $filaCatalogo['nombre'],
            'referencia' => (string) $filaCatalogo['referencia'],
            'precio' => $precioFinalCatalogo,
            'stock' => (int) $filaCatalogo['stock'],
            'foto' => $fotoCatalogo,
        ];
    }
}

// ===== Preferencia de tema (cookie) =====
$tema = (isset($_COOKIE['tema_tienda']) && $_COOKIE['tema_tienda'] === 'oscuro') ? 'oscuro' : 'claro';
if (isset($_GET['tema'])) {
    $nuevoTema = ($_GET['tema'] === 'oscuro') ? 'oscuro' : (($_GET['tema'] === 'claro') ? 'claro' : null);
    if ($nuevoTema !== null) {
        setcookie('tema_tienda', $nuevoTema, time() + (60 * 60 * 24 * 30), '/');
        $_COOKIE['tema_tienda'] = $nuevoTema;
        $tema = $nuevoTema;

        $redirParams = $_GET;
        unset($redirParams['tema']);
        $destino = 'index.php' . (!empty($redirParams) ? ('?' . http_build_query($redirParams)) : '');
        header('Location: ' . $destino);
        exit;
    }
}

$temaParams = $_GET;
$temaParams['tema'] = ($tema === 'oscuro') ? 'claro' : 'oscuro';
$toggleTemaUrl = 'index.php?' . http_build_query($temaParams);

$pagina = isset($_GET['p']) ? $_GET['p'] : null;
?>
<!DOCTYPE html>
<html lang="es">
    <head>
        <meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <title>Tienda de los Xaxes</title>
        <!-- Favicon-->
        <link rel="icon" type="image/x-icon" href="assets/favicon.ico" />
        <!-- Bootstrap icons-->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />
        <!-- Core theme CSS-->
        <link href="css/styles.css" rel="stylesheet" />
        <!-- Catálogo para el carrito/checkout (precio final y stock) -->
        <script>
            window.CATALOGO_PRODUCTOS = <?= json_encode($catalogoJs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
        </script>
    </head>
    <body class="theme-<?= htmlspecialchars($tema) ?>">
        <!-- Navigation-->
        <nav class="navbar navbar-expand-lg <?= $tema === 'oscuro' ? 'navbar-dark bg-dark' : 'navbar-light bg-light' ?>">
            <div class="container px-4 px-lg-5">
                <a class="navbar-brand fw-bold" href="index.php">TIENDA DE LOS XAXES</a>
                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>
                <div class="collapse navbar-collapse" id="navbarSupportedContent">
                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-4">
                        <li class="nav-item"><a class="nav-link active" aria-current="page" href="index.php">Inicio</a></li>
                        <li class="nav-item"><a class="nav-link" href="index.php?p=sobre-nosotros">Sobre nosotros</a></li>
                    </ul>
                    <div class="d-flex align-items-center gap-2">
                        <!-- Preferencia de tema (cookie) -->
                        <a href="<?= htmlspecialchars($toggleTemaUrl) ?>" class="btn <?= $tema === 'oscuro' ? 'btn-outline-light' : 'btn-outline-secondary' ?>" title="Cambiar tema">
                            <i class="bi <?= $tema === 'oscuro' ? 'bi-sun-fill' : 'bi-moon-stars-fill' ?>"></i>
                            <span class="d-none d-sm-inline"><?= $tema === 'oscuro' ? 'Modo claro' : 'Modo oscuro' ?></span>
                        </a>

                        <!-- Carrito -->
                        <a href="index.php?p=carrito" class="btn <?= $tema === 'oscuro' ? 'btn-outline-light' : 'btn-outline-dark' ?>">
                            <i class="bi-cart-fill me-1"></i>
                            Carrito
                            <span id="cart-count" class="badge <?= $tema === 'oscuro' ? 'bg-light text-dark' : 'bg-dark text-white' ?> ms-1 rounded-pill">0</span>
                        </a>

                        <!-- Acceso de usuarios / Sesión iniciada -->
                        <?php if (isset($_SESSION['user_id'])): ?>
                            <?php if (($_SESSION['user_rol'] ?? '') === 'cliente'): ?>
                                <a href="index.php?p=mis-pedidos" class="btn <?= $tema === 'oscuro' ? 'btn-outline-light' : 'btn-outline-secondary' ?> btn-sm" title="Ver mis pedidos">
                                    <i class="bi bi-bag-check me-1"></i><span class="d-none d-lg-inline">Mis pedidos</span>
                                </a>
                            <?php endif; ?>
                            <span class="small <?= $tema === 'oscuro' ? 'text-light' : 'text-muted' ?> d-none d-lg-inline ms-2">
                                <i class="bi bi-person-check-fill me-1"></i><?php echo htmlspecialchars($_SESSION['user_email']); ?>
                            </span>
                            <a href="logout.php" class="btn <?= $tema === 'oscuro' ? 'btn-light' : 'btn-dark' ?> btn-sm" title="Cerrar sesión">
                                Salir
                            </a>
                        <?php else: ?>
                            <button type="button" class="btn <?= $tema === 'oscuro' ? 'btn-light' : 'btn-dark' ?>" data-bs-toggle="modal" data-bs-target="#authModal">
                                <i class="bi bi-person me-1"></i>
                                <span class="d-none d-sm-inline">Iniciar sesión</span>
                            </button>
                        <?php endif; ?>

                        <!-- Acceso al panel de administración -->
                        <a href="index.php?p=admin" class="btn <?= $tema === 'oscuro' ? 'btn-outline-light' : 'btn-outline-secondary' ?>" title="Administración de productos">
                            <i class="bi bi-gear"></i>
                            <span class="d-none d-sm-inline">Admin</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Aviso tras registrarse correctamente -->
        <?php if (isset($_GET['registro']) && $_GET['registro'] === 'ok'): ?>
            <div class="container mt-3">
                <div class="alert alert-success alert-dismissible fade show py-2 small mb-0" role="alert">
                    ¡Cuenta creada con éxito! Has iniciado sesión como <strong><?php echo htmlspecialchars($_SESSION['user_email'] ?? ''); ?></strong>.
                    <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="Cerrar"></button>
                </div>
            </div>
        <?php endif; ?>

        <!-- CONTENIDO CENTRAL DINÁMICO -->
        <?php
        switch ($pagina) {
            case "sobre-nosotros":
                include 'contact-us.html';
                break;

            case "solicitud-recibida":
                echo '<div class="container py-5 text-center my-5">';
                echo '    <div class="alert alert-success d-inline-block p-4 shadow-sm">';
                echo '        <h2 class="fw-bolder mb-3"><i class="bi bi-check-circle-fill"></i> ¡Solicitud recibida!</h2>';
                echo '        <p class="lead mb-4">Hemos recibido tu mensaje correctamente.</p>';
                echo '        <a class="btn btn-primary" href="index.php">Volver a la tienda</a>';
                echo '    </div>';
                echo '</div>';
                break;

            case "informacion-producto":
                include 'product-detail.php';
                break;

            case null:
            case "":
            case "tienda":
                include 'products-section.php';
                break;

            case "carrito":
                include 'cart-section.php';
                break;

            case "checkout":
                include 'checkout-section.php';
                break;

            case "admin":
                // Si no hay sesión de administrador, muestra el login exclusivo de admin
                if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'admin') {
                    include 'admin-login.php';
                } else {
                    // Panel de administración: ?edit=ID carga un producto en el formulario
                    $edit = isset($_GET['edit']) ? (int) $_GET['edit'] : 0;
                    include 'admin-products.php';
                }
                break;

            case "mis-pedidos":
                if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'cliente') {
                    echo '<div class="container py-5 my-4">';
                    echo '  <div class="alert alert-warning shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2">';
                    echo '    <div><i class="bi bi-person-lock me-2"></i>Debes iniciar sesión como cliente para consultar tus pedidos.</div>';
                    echo '    <button type="button" class="btn btn-dark btn-sm" data-bs-toggle="modal" data-bs-target="#authModal">Iniciar sesión</button>';
                    echo '  </div>';
                    echo '</div>';
                    break;
                }

                $uid = (int) $_SESSION['user_id'];
                $misPedidos = [];
                $stmtMis = $conexion->prepare("SELECT p.id, p.fecha, p.estado, p.pago_estado, p.total, p.metodo_pago, p.pago_referencia, p.cupon_codigo, p.descuento_cupon,
                        COUNT(lp.id) AS num_lineas, COALESCE(SUM(lp.cantidad), 0) AS unidades
                    FROM pedidos p
                    LEFT JOIN lineas_pedido lp ON lp.pedido_id = p.id
                    WHERE p.cliente_id = ?
                    GROUP BY p.id, p.fecha, p.estado, p.pago_estado, p.total, p.metodo_pago, p.pago_referencia, p.cupon_codigo, p.descuento_cupon
                    ORDER BY p.fecha DESC, p.id DESC");
                if ($stmtMis) {
                    $stmtMis->bind_param('i', $uid);
                    $stmtMis->execute();
                    $resMis = $stmtMis->get_result();
                    $misPedidos = $resMis ? $resMis->fetch_all(MYSQLI_ASSOC) : [];
                    $stmtMis->close();
                }

                $etiquetasEstado = [
                    'pendiente_pago' => ['Pendiente de pago', 'warning text-dark'],
                    'confirmado' => ['Confirmado', 'primary'],
                    'enviado' => ['Enviado', 'info text-dark'],
                    'entregado' => ['Entregado', 'success'],
                    'cancelado' => ['Cancelado', 'danger'],
                    'pago_error' => ['Error de pago', 'danger'],
                    'pendiente' => ['Pendiente', 'warning text-dark'],
                ];
                $etiquetasPago = [
                    'pendiente' => ['Pendiente', 'warning text-dark'],
                    'pagado' => ['Pagado', 'success'],
                    'cancelado' => ['Cancelado', 'secondary'],
                    'error' => ['Error', 'danger'],
                    'no_iniciado' => ['No iniciado', 'secondary'],
                ];

                echo '<div class="container py-5 my-4">';
                echo '  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">';
                echo '    <div>';
                echo '      <h1 class="fw-bolder mb-1"><i class="bi bi-bag-check me-2"></i>Mis pedidos</h1>';
                echo '      <p class="text-muted mb-0">Consulta el estado de tus compras y accede al detalle de cada pedido.</p>';
                echo '    </div>';
                echo '    <span class="badge bg-dark fs-6">' . count($misPedidos) . ' ' . (count($misPedidos) === 1 ? 'pedido' : 'pedidos') . '</span>';
                echo '  </div>';

                if (empty($misPedidos)) {
                    echo '  <div class="card border-0 shadow-sm p-4 text-center">';
                    echo '    <div class="mb-2"><i class="bi bi-receipt text-muted" style="font-size: 3rem;"></i></div>';
                    echo '    <h5 class="fw-bold">Todavía no has realizado ningún pedido</h5>';
                    echo '    <p class="text-muted mb-3">Cuando completes una compra, podrás consultar aquí su estado.</p>';
                    echo '    <div><a class="btn btn-dark" href="index.php">Ir a la tienda</a></div>';
                    echo '  </div>';
                } else {
                    echo '  <div class="card border-0 shadow-sm">';
                    echo '    <div class="table-responsive">';
                    echo '      <table class="table align-middle mb-0">';
                    echo '        <thead class="table-light"><tr>';
                    echo '          <th>Nº pedido</th><th>Fecha</th><th>Estado</th><th>Pago</th><th class="text-center">Artículos</th><th class="text-end">Total</th><th class="text-end">Acción</th>';
                    echo '        </tr></thead><tbody>';
                    foreach ($misPedidos as $mp) {
                        $est = (string) $mp['estado'];
                        $pago = (string) $mp['pago_estado'];
                        $estInfo = $etiquetasEstado[$est] ?? [ucfirst(str_replace('_', ' ', $est)), 'secondary'];
                        $pagoInfo = $etiquetasPago[$pago] ?? [ucfirst(str_replace('_', ' ', $pago)), 'secondary'];
                        $fecha = $mp['fecha'] ? date('d/m/Y H:i', strtotime((string) $mp['fecha'])) : '-';
                        echo '<tr>';
                        echo '<td class="fw-bold">#' . (int) $mp['id'] . '</td>';
                        echo '<td class="small text-muted">' . htmlspecialchars($fecha) . '</td>';
                        echo '<td><span class="badge bg-' . $estInfo[1] . '">' . htmlspecialchars($estInfo[0]) . '</span></td>';
                        echo '<td><span class="badge bg-' . $pagoInfo[1] . '">' . htmlspecialchars($pagoInfo[0]) . '</span></td>';
                        echo '<td class="text-center small">' . (int) $mp['unidades'] . ' uds. (' . (int) $mp['num_lineas'] . ' ' . ((int)$mp['num_lineas'] === 1 ? 'línea' : 'líneas') . ')</td>';
                        echo '<td class="text-end fw-semibold">' . number_format((float) $mp['total'], 2) . ' &euro;</td>';
                        echo '<td class="text-end"><a class="btn btn-sm btn-outline-dark" href="index.php?p=pago-resultado&pedido=' . (int) $mp['id'] . '">Ver detalle</a></td>';
                        echo '</tr>';
                    }
                    echo '        </tbody></table>';
                    echo '    </div>';
                    echo '  </div>';
                    echo '  <div class="small text-muted mt-3"><i class="bi bi-info-circle me-1"></i>El estado lo actualiza la tienda según el pago y la preparación/envío del pedido.</div>';
                }
                echo '</div>';
                break;

            case "pedido-completado":
            case "pago-resultado":
                $pedidoId = isset($_GET['pedido']) ? (int) $_GET['pedido'] : 0;
                $estadoPagoGet = strtolower(trim((string)($_GET['estado'] ?? '')));
                $pedidoResumen = null;
                $pedidoLineas = [];
                if ($pedidoId > 0 && isset($_SESSION['user_id'])) {
                    $esAdmin = (($_SESSION['user_rol'] ?? '') === 'admin');
                    if ($esAdmin) {
                        $stmtPed = $conexion->prepare("SELECT p.*, u.email AS cliente_email FROM pedidos p LEFT JOIN usuarios u ON u.id = p.cliente_id WHERE p.id = ? LIMIT 1");
                        if ($stmtPed) { $stmtPed->bind_param('i', $pedidoId); }
                    } else {
                        $uid = (int) $_SESSION['user_id'];
                        $stmtPed = $conexion->prepare("SELECT p.*, u.email AS cliente_email FROM pedidos p LEFT JOIN usuarios u ON u.id = p.cliente_id WHERE p.id = ? AND p.cliente_id = ? LIMIT 1");
                        if ($stmtPed) { $stmtPed->bind_param('ii', $pedidoId, $uid); }
                    }
                    if (!empty($stmtPed)) {
                        $stmtPed->execute();
                        $pedidoResumen = $stmtPed->get_result()->fetch_assoc() ?: null;
                        $stmtPed->close();
                    }
                    if ($pedidoResumen) {
                        $stmtLin = $conexion->prepare("SELECT nombre_producto, talla, cantidad, precio_unitario, subtotal FROM lineas_pedido WHERE pedido_id = ? ORDER BY id ASC");
                        if ($stmtLin) {
                            $stmtLin->bind_param('i', $pedidoId);
                            $stmtLin->execute();
                            $resLin = $stmtLin->get_result();
                            $pedidoLineas = $resLin ? $resLin->fetch_all(MYSQLI_ASSOC) : [];
                            $stmtLin->close();
                        }
                    }
                }

                $estadoPago = $pedidoResumen['pago_estado'] ?? ($estadoPagoGet ?: 'desconocido');
                $estadoPedido = (string)($pedidoResumen['estado'] ?? '');
                $esExito = ($estadoPago === 'pagado' || $estadoPago === 'success' || ($estadoPago === 'no_iniciado' && $estadoPedido === 'confirmado'));
                $esCancelado = ($estadoPago === 'cancelado' || $estadoPago === 'cancel' || $estadoPedido === 'cancelado');
                $esError = ($estadoPago === 'error' || $estadoPago === 'pago_error' || $estadoPedido === 'pago_error');
                $titulo = $esExito ? '¡Pago completado con éxito!' : ($esCancelado ? 'Pago cancelado' : ($esError ? 'Error en el pago' : 'Estado del pedido'));
                $mensaje = $esExito
                    ? 'El pago se ha confirmado en el servidor (modo pruebas) y el pedido se ha actualizado correctamente.'
                    : ($esCancelado
                        ? 'Has cancelado el pago en la pasarela. El pedido queda registrado como cancelado y no se ha confirmado el cobro.'
                        : ($esError
                            ? 'La pasarela ha devuelto un error o la verificación del pago ha fallado. El pedido no se ha marcado como pagado.'
                            : 'No se ha podido determinar el resultado del pago.'));
                $icono = $esExito ? 'bi-patch-check-fill text-success' : ($esCancelado ? 'bi-x-circle-fill text-warning' : ($esError ? 'bi-exclamation-triangle-fill text-danger' : 'bi-info-circle-fill text-secondary'));
                $alerta = $esExito ? 'success' : ($esCancelado ? 'warning' : ($esError ? 'danger' : 'secondary'));

                echo '<div class="container py-5 my-4">';
                echo '  <div class="card border-0 shadow-sm p-4 p-md-5">';
                echo '    <div class="text-center mb-4">';
                echo '      <div class="mb-3"><i class="bi ' . $icono . '" style="font-size: 4rem;"></i></div>';
                echo '      <h1 class="fw-bolder mb-2">' . htmlspecialchars($titulo) . '</h1>';
                echo '      <p class="lead text-muted mb-0">' . htmlspecialchars($mensaje) . '</p>';
                echo '    </div>';

                if ($pedidoResumen) {
                    echo '    <div class="alert alert-' . $alerta . ' small">';
                    echo '      <strong>Referencia de pago:</strong> ' . htmlspecialchars((string)($pedidoResumen['pago_referencia'] ?? '-'));
                    if (!empty($pedidoResumen['pago_mensaje'])) {
                        echo '<br><strong>Detalle:</strong> ' . htmlspecialchars((string)$pedidoResumen['pago_mensaje']);
                    }
                    echo '    </div>';
                    echo '    <div class="row g-3 mb-4">';
                    echo '      <div class="col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Nº pedido</div><div class="fw-bold fs-5">#' . (int)$pedidoResumen['id'] . '</div></div></div>';
                    echo '      <div class="col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Estado pedido</div><div class="fw-bold">' . htmlspecialchars((string)$pedidoResumen['estado']) . '</div></div></div>';
                    echo '      <div class="col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Estado pago</div><div class="fw-bold">' . htmlspecialchars((string)$pedidoResumen['pago_estado']) . '</div></div></div>';
                                        $subtotalMostrar = (float)($pedidoResumen['subtotal_pedido'] ?? $pedidoResumen['total']);
                    $descuentoMostrar = (float)($pedidoResumen['descuento_cupon'] ?? 0);
                    $cuponMostrar = trim((string)($pedidoResumen['cupon_codigo'] ?? ''));
                    echo '      <div class="col-md-3"><div class="border rounded p-3 h-100"><div class="small text-muted">Total</div><div class="fw-bold fs-5 text-danger">' . number_format((float)$pedidoResumen['total'], 2) . ' &euro;</div>' . ($descuentoMostrar > 0 ? '<div class="small text-success">Cupón ' . htmlspecialchars($cuponMostrar) . ': -' . number_format($descuentoMostrar, 2) . ' &euro;</div>' : ($cuponMostrar !== '' ? '<div class="small text-muted">Cupón: ' . htmlspecialchars($cuponMostrar) . '</div>' : '')) . '<div class="small text-muted">Subtotal: ' . number_format($subtotalMostrar, 2) . ' &euro;</div></div></div>';
                    echo '    </div>';
                    echo '    <div class="mb-3 small text-muted">Cliente: ' . htmlspecialchars($pedidoResumen['cliente_email'] ?? '') . ' | Método de pago: ' . htmlspecialchars((string)$pedidoResumen['metodo_pago']) . '</div>';
                    echo '    <div class="table-responsive">';
                    echo '      <table class="table align-middle"><thead><tr><th>Producto</th><th>Talla</th><th class="text-center">Cantidad</th><th class="text-end">Precio</th><th class="text-end">Subtotal</th></tr></thead><tbody>';
                    foreach ($pedidoLineas as $ln) {
                        echo '<tr>';
                        echo '<td>' . htmlspecialchars($ln['nombre_producto']) . '</td>';
                        echo '<td>' . htmlspecialchars($ln['talla']) . '</td>';
                        echo '<td class="text-center">' . (int)$ln['cantidad'] . '</td>';
                        echo '<td class="text-end">' . number_format((float)$ln['precio_unitario'], 2) . ' &euro;</td>';
                        echo '<td class="text-end fw-semibold">' . number_format((float)$ln['subtotal'], 2) . ' &euro;</td>';
                        echo '</tr>';
                    }
                    echo '      </tbody></table>';
                    echo '    </div>';
                } else {
                    echo '    <div class="alert alert-info text-center">No se pudo mostrar el resumen del pedido (o no tienes permiso para verlo). Si acabas de realizar el pago, revisa que hayas iniciado sesión.</div>';
                }

                echo '    <div class="d-flex flex-wrap justify-content-center gap-2 mt-3">';
                if ($pedidoResumen && ($esCancelado || $esError) && (string)$pedidoResumen['pago_estado'] !== 'pagado') {
                    echo '      <a class="btn btn-warning" href="pasarela-sim.php?pedido=' . (int)$pedidoResumen['id'] . '">Reintentar pago (sandbox)</a>';
                }
                if (isset($_SESSION['user_id']) && ($_SESSION['user_rol'] ?? '') === 'cliente') {
                    echo '      <a class="btn btn-outline-dark" href="index.php?p=mis-pedidos">Ver mis pedidos</a>';
                }
                echo '      <a class="btn btn-dark" href="index.php">Volver a la tienda</a>';
                echo '    </div>';
                echo '  </div>';
                echo '</div>';
                break;

            default:
                echo '<div class="container py-5 text-center my-5"><h2>Página no encontrada</h2><a class="btn btn-dark mt-3" href="index.php">Volver a Inicio</a></div>';
                break;
        }
        ?>

        <!-- Footer Completo E-commerce -->
        <footer class="bg-dark text-white pt-5 pb-4 mt-5">
            <div class="container text-center text-md-start">
                <div class="row text-center text-md-start">

                    <!-- Columna 1: Marca y descripción -->
                    <div class="col-md-3 col-lg-3 col-xl-3 mx-auto mt-3">
                        <h5 class="text-uppercase mb-4 fw-bold text-warning">Los Xaxes</h5>
                        <p class="text-white-50 small">
                            Tu tienda urbana de referencia. Moda, accesorios y colecciones exclusivas fabricadas con los mejores materiales. Diseñado para destacar en cada momento.
                        </p>
                        <div class="d-flex justify-content-center justify-content-md-start gap-3 mt-3">
                            <a href="#!" class="text-white text-decoration-none fs-5"><i class="bi bi-instagram"></i></a>
                            <a href="#!" class="text-white text-decoration-none fs-5"><i class="bi bi-tiktok"></i></a>
                            <a href="#!" class="text-white text-decoration-none fs-5"><i class="bi bi-twitter-x"></i></a>
                            <a href="#!" class="text-white text-decoration-none fs-5"><i class="bi bi-facebook"></i></a>
                        </div>
                    </div>

                    <!-- Columna 2: Enlaces rápidos -->
                    <div class="col-md-2 col-lg-2 col-xl-2 mx-auto mt-3">
                        <h6 class="text-uppercase mb-4 fw-bold text-white">Navegación</h6>
                        <p><a href="index.php" class="text-white-50 text-decoration-none small">Inicio</a></p>
                        <p><a href="index.php?p=tienda" class="text-white-50 text-decoration-none small">Catálogo Completo</a></p>
                        <p><a href="index.php?p=sobre-nosotros" class="text-white-50 text-decoration-none small">Sobre Nosotros</a></p>
                        <p><a href="#!" class="text-white-50 text-decoration-none small">Novedades</a></p>
                    </div>

                    <!-- Columna 3: Atención al cliente -->
                    <div class="col-md-3 col-lg-2 col-xl-2 mx-auto mt-3">
                        <h6 class="text-uppercase mb-4 fw-bold text-white">Ayuda y Soporte</h6>
                        <p><a href="#!" class="text-white-50 text-decoration-none small">Envíos y Entregas</a></p>
                        <p><a href="#!" class="text-white-50 text-decoration-none small">Devoluciones y Garantía</a></p>
                        <p><a href="#!" class="text-white-50 text-decoration-none small">Guía de Tallas</a></p>
                        <p><a href="#!" class="text-white-50 text-decoration-none small">Preguntas Frecuentes (FAQ)</a></p>
                    </div>

                    <!-- Columna 4: Información de contacto -->
                    <div class="col-md-4 col-lg-3 col-xl-3 mx-auto mt-3">
                        <h6 class="text-uppercase mb-4 fw-bold text-white">Contacto</h6>
                        <p class="text-white-50 small mb-2"><i class="bi bi-geo-alt-fill text-warning me-2"></i> Calle Gran Vía 28, Madrid, España</p>
                        <p class="text-white-50 small mb-2"><i class="bi bi-envelope-fill text-warning me-2"></i> soporte@losxaxes.local</p>
                    </div>

                </div>

                <hr class="my-4 border-secondary opacity-50">

                <!-- Fila inferior: Copyright, métodos de pago y enlaces legales -->
                <div class="row align-items-center">
                    <div class="col-md-7 col-lg-8 text-center text-md-start">
                        <p class="text-white-50 small mb-1">
                            &copy; <?= date('Y'); ?> <strong>Tienda de los Xaxes</strong>. Todos los derechos reservados.
                        </p>
                        <div class="small">
                            <a href="#!" class="text-white-50 text-decoration-none me-3">Aviso Legal</a>
                            <a href="#!" class="text-white-50 text-decoration-none me-3">Política de Privacidad</a>
                            <a href="#!" class="text-white-50 text-decoration-none">Política de Cookies</a>
                        </div>
                    </div>

                    <!-- Métodos de pago aceptados -->
                    <div class="col-md-5 col-lg-4 text-center text-md-end mt-3 mt-md-0">
                        <span class="text-white-50 small me-2 d-block d-sm-inline mb-2 mb-sm-0">Pagos 100% seguros:</span>
                        <span class="fs-4 text-white-50">
                            <i class="bi bi-credit-card-2-front me-2" title="Tarjeta"></i>
                            <i class="bi bi-paypal me-2" title="PayPal"></i>
                            <i class="bi bi-shield-check me-2" title="Pago Seguro"></i>
                            <i class="bi bi-phone" title="Bizum / Móvil"></i>
                        </span>
                    </div>
                </div>
            </div>
        </footer>

        <!-- MODAL DE INICIO DE SESIÓN Y REGISTRO (USUARIOS) -->
        <?php if (!isset($_SESSION['user_id'])): ?>
        <?php
            $mensajesError = [
                'credenciales'    => 'Correo o contraseña incorrectos.',
                'datos_invalidos' => 'Introduce un correo válido y una contraseña de al menos 6 caracteres.',
                'no_coinciden'    => 'Las contraseñas no coinciden.',
                'email_duplicado' => 'Ese correo electrónico ya está registrado.',
                'servidor'        => 'Error en el servidor al crear la cuenta.'
            ];
            $errorCodigo = $_GET['auth_error'] ?? null;
            $mensajeAlerta = $errorCodigo ? ($mensajesError[$errorCodigo] ?? 'Ha ocurrido un error.') : null;
            $tabActiva = ($_GET['tab'] ?? 'login') === 'register' ? 'register' : 'login';
        ?>
        <div class="modal fade" id="authModal" tabindex="-1" aria-labelledby="authModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" id="authModalLabel">Mi cuenta</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
                    </div>
                    <div class="modal-body">
                        <ul class="nav nav-tabs nav-fill mb-3" id="authTabs" role="tablist">
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $tabActiva === 'login' ? 'active' : ''; ?> fw-semibold"
                                        id="login-tab" data-bs-toggle="tab" data-bs-target="#login-pane" type="button" role="tab">
                                    Iniciar sesión
                                </button>
                            </li>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link <?php echo $tabActiva === 'register' ? 'active' : ''; ?> fw-semibold"
                                        id="register-tab" data-bs-toggle="tab" data-bs-target="#register-pane" type="button" role="tab">
                                    Registrarse
                                </button>
                            </li>
                        </ul>

                        <?php if ($mensajeAlerta): ?>
                            <div class="alert alert-danger py-2 small" role="alert">
                                <?php echo htmlspecialchars($mensajeAlerta); ?>
                            </div>
                        <?php endif; ?>

                        <div class="tab-content" id="authTabsContent">
                            <!-- Pestaña: Iniciar sesión -->
                            <div class="tab-pane fade <?php echo $tabActiva === 'login' ? 'show active' : ''; ?>" id="login-pane" role="tabpanel">
                                <form method="POST" action="login.php">
                                    <div class="mb-3">
                                        <label for="login-email" class="form-label">Correo electrónico</label>
                                        <input type="email" class="form-control" id="login-email" name="email" required autocomplete="email">
                                    </div>
                                    <div class="mb-3">
                                        <label for="login-password" class="form-label">Contraseña</label>
                                        <input type="password" class="form-control" id="login-password" name="password" required autocomplete="current-password">
                                    </div>
                                    <button type="submit" class="btn btn-dark w-100">Entrar</button>
                                </form>
                            </div>

                            <!-- Pestaña: Registro -->
                            <div class="tab-pane fade <?php echo $tabActiva === 'register' ? 'show active' : ''; ?>" id="register-pane" role="tabpanel">
                                <form method="POST" action="register.php">
                                    <div class="mb-3">
                                        <label for="reg-nombre" class="form-label">Nombre</label>
                                        <input type="text" class="form-control" id="reg-nombre" name="nombre" required maxlength="100" autocomplete="name" placeholder="Tu nombre">
                                    </div>
                                    <div class="mb-3">
                                        <label for="reg-email" class="form-label">Correo electrónico</label>
                                        <input type="email" class="form-control" id="reg-email" name="email" required autocomplete="email">
                                    </div>
                                    <div class="mb-3">
                                        <label for="reg-password" class="form-label">Contraseña (mín. 6 caracteres)</label>
                                        <input type="password" class="form-control" id="reg-password" name="password" minlength="6" required autocomplete="new-password">
                                    </div>
                                    <div class="mb-3">
                                        <label for="reg-password-confirm" class="form-label">Repetir contraseña</label>
                                        <input type="password" class="form-control" id="reg-password-confirm" name="password_confirm" minlength="6" required autocomplete="new-password">
                                    </div>
                                    <button type="submit" class="btn btn-dark w-100">Crear cuenta</button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- Bootstrap JS y Scripts -->
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
        <script src="js/scripts.js"></script>

        <?php if (!isset($_SESSION['user_id'])): ?>
        <script>
            if (new URLSearchParams(window.location.search).has("auth_error")) {
                const modalEl = document.getElementById("authModal");
                if (modalEl && typeof bootstrap !== "undefined") {
                    new bootstrap.Modal(modalEl).show();
                }
            }
        </script>
        <?php endif; ?>
        <script>
            // Limpia el carrito local solo cuando el pago se confirma en servidor
            (function () {
                const params = new URLSearchParams(window.location.search);
                const p = params.get("p");
                const estado = (params.get("estado") || "").toLowerCase();
                const pagoOk = (p === "pago-resultado" && (estado === "success" || estado === "pagado"));
                if (pagoOk) {
                    localStorage.removeItem("carrito_map");
                    localStorage.removeItem("cupon_checkout");
                    const badge = document.getElementById("cart-count");
                    if (badge) badge.textContent = "0";
                }
            })();
        </script>
    </body>
</html>
