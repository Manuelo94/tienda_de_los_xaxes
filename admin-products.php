<?php
// Vista del panel de administraciÃ³n de productos y pedidos.
// Se incluye desde index.php, que ya ha creado $conexion y ha definido $edit.

$edit = isset($edit) ? (int) $edit : 0;
$editCat = isset($_GET['edit_cat']) ? (int) $_GET['edit_cat'] : 0;
$pedidoSeleccionadoId = isset($_GET['pedido']) ? (int) $_GET['pedido'] : 0;

// CategorÃ­as (para gestiÃ³n y para asignar a productos)
$categorias = [];
$resCategorias = $conexion->query("SELECT c.id, c.nombre, c.slug, COUNT(p.id) AS total_productos
    FROM categorias c
    LEFT JOIN productos p ON p.categoria_id = c.id
    GROUP BY c.id, c.nombre, c.slug
    ORDER BY c.nombre ASC");
if ($resCategorias) {
    $categorias = $resCategorias->fetch_all(MYSQLI_ASSOC);
}

$categoriaEdit = null;
if ($editCat > 0) {
    $stmtCat = $conexion->prepare("SELECT c.id, c.nombre, c.slug, COUNT(p.id) AS total_productos
        FROM categorias c
        LEFT JOIN productos p ON p.categoria_id = c.id
        WHERE c.id = ?
        GROUP BY c.id, c.nombre, c.slug
        LIMIT 1");
    if ($stmtCat) {
        $stmtCat->bind_param('i', $editCat);
        $stmtCat->execute();
        $categoriaEdit = $stmtCat->get_result()->fetch_assoc() ?: null;
        $stmtCat->close();
    }
    if (!$categoriaEdit) {
        $editCat = 0;
    }
}

// Listado de productos
$resultado = $conexion->query(
    "SELECT p.id, p.referencia, p.nombre, p.precio, p.precio_rebajado, p.descripcion, p.valoracion, p.categoria_id, p.stock, c.nombre AS categoria_nombre
     FROM productos p
     LEFT JOIN categorias c ON c.id = p.categoria_id
     ORDER BY p.id"
);

if (!$resultado) {
    echo '<div class="container py-5"><div class="alert alert-danger">'
        . 'Error al consultar productos: ' . htmlspecialchars($conexion->error)
        . '</div></div>';
    return;
}
$productos = $resultado->fetch_all(MYSQLI_ASSOC);

// Producto en ediciÃ³n
$produedit = [];
$avisoProducto = '';
if ($edit > 0) {
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $edit);
    $stmt->execute();
    $produedit = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();
    if (!$produedit) {
        $edit = 0;
        $avisoProducto = 'El producto que intentas editar no existe.';
    }
}

// Mensajes productos
$mensajes_ok = [
    'creado'      => 'Producto creado correctamente.',
    'actualizado' => 'Producto actualizado correctamente.',
    'borrado'     => 'Producto eliminado correctamente.',
];
$mensajes_error = [
    'datos'  => 'Revisa los datos: el nombre es obligatorio, el precio debe ser vÃ¡lido y el precio rebajado (si existe) debe ser menor que el precio.',
    'categoria_no_existe' => 'La categorÃ­a seleccionada no existe.',
    'bd'     => 'No se pudo completar la operaciÃ³n en la base de datos.',
    'accion' => 'AcciÃ³n no reconocida.',
];
$mensajes_stock_ok = [
    'repuesto' => 'Stock repuesto correctamente.',
];
$mensajes_stock_error = [
    'datos' => 'Indica una cantidad válida (entre 1 y 9999 unidades).',
    'bd' => 'No se pudo reponer el stock en la base de datos.',
    'producto_no_encontrado' => 'El producto indicado no existe.',
];
$ok = $_GET['ok'] ?? '';
$error = $_GET['error'] ?? '';
$stockOk = $_GET['stock_ok'] ?? '';
$stockError = $_GET['stock_error'] ?? '';
$stockProducto = isset($_GET['producto']) ? (string) $_GET['producto'] : '';
$stockUnidades = isset($_GET['unidades']) ? (int) $_GET['unidades'] : 0;

// Mensajes categorías
$mensajes_cat_ok = [
    'creada' => 'Categoría creada correctamente.',
    'actualizada' => 'Categoría actualizada correctamente.',
    'eliminada' => 'Categoría eliminada correctamente.',
    'desasignada' => 'Se ha quitado la categoría de los productos afectados. Ahora ya puedes eliminarla si lo deseas.',
];
$mensajes_cat_error = [
    'datos' => 'El nombre de la categoría es obligatorio.',
    'duplicada' => 'Ya existe una categoría con ese nombre/slug.',
    'bd' => 'No se pudo completar la operación de categoría en la base de datos.',
    'tiene_productos' => 'No se puede eliminar la categoría porque contiene productos.',
];
$catOk = $_GET['cat_ok'] ?? '';
$catError = $_GET['cat_error'] ?? '';
$catTotalAfectado = isset($_GET['cat_total']) ? (int) $_GET['cat_total'] : 0;
$catIdAfectada = isset($_GET['cat_id']) ? (int) $_GET['cat_id'] : 0;

// Mensajes cupones
$mensajes_coupon_ok = [
    'creado' => 'Cupón creado correctamente.',
    'actualizado' => 'Cupón actualizado correctamente.',
    'eliminado' => 'Cupón eliminado correctamente.',
];
$mensajes_coupon_error = [
    'datos' => 'Revisa los datos del cupón (código, tipo, valor o usos).',
    'fechas' => 'La fecha de fin no puede ser anterior a la fecha de inicio.',
    'duplicado' => 'Ya existe un cupón con ese código.',
    'bd' => 'No se pudo completar la operación del cupón en la base de datos.',
];
$couponOk = $_GET['coupon_ok'] ?? '';
$couponError = $_GET['coupon_error'] ?? '';
$editCoupon = isset($_GET['edit_coupon']) ? (int)$_GET['edit_coupon'] : 0;
$cuponEdit = null;
if ($editCoupon > 0) {
    $stmtC = $conexion->prepare("SELECT * FROM cupones WHERE id = ? LIMIT 1");
    if ($stmtC) {
        $stmtC->bind_param('i', $editCoupon);
        $stmtC->execute();
        $cuponEdit = $stmtC->get_result()->fetch_assoc() ?: null;
        $stmtC->close();
    }
    if (!$cuponEdit) $editCoupon = 0;
}

$cupones = [];
$resCupones = $conexion->query("SELECT * FROM cupones ORDER BY activo DESC, id DESC");
if ($resCupones) $cupones = $resCupones->fetch_all(MYSQLI_ASSOC);
// Mensajes pedidos
$mensajes_order_ok = [
    'estado_actualizado' => 'Estado del pedido actualizado correctamente.',
    'sin_cambios' => 'El pedido ya tenÃ­a ese estado.',
];
$mensajes_order_error = [
    'estado_invalido' => 'El estado solicitado no es vÃ¡lido.',
    'transicion_no_permitida' => 'No se permite ese cambio de estado para el pedido seleccionado.',
    'pedido_no_encontrado' => 'El pedido indicado no existe.',
    'bd' => 'No se pudo actualizar el estado del pedido en la base de datos.',
];
$orderOk = $_GET['order_ok'] ?? '';
$orderError = $_GET['order_error'] ?? '';

// Listado de pedidos (con comprador)
$pedidos = [];
$sqlPedidos = "SELECT p.id, p.fecha, p.estado, p.metodo_pago, p.total,
                      p.nombre_envio, p.apellidos_envio, p.email_envio,
                      p.cliente_id, u.nombre AS cliente_nombre, u.email AS cliente_email,
                      COUNT(lp.id) AS num_lineas,
                      COALESCE(SUM(lp.cantidad), 0) AS unidades
               FROM pedidos p
               LEFT JOIN usuarios u ON u.id = p.cliente_id
               LEFT JOIN lineas_pedido lp ON lp.pedido_id = p.id
               GROUP BY p.id, p.fecha, p.estado, p.metodo_pago, p.total, p.nombre_envio, p.apellidos_envio, p.email_envio, p.cliente_id, u.nombre, u.email
               ORDER BY p.fecha DESC, p.id DESC";
$resPedidos = $conexion->query($sqlPedidos);
if ($resPedidos) {
    $pedidos = $resPedidos->fetch_all(MYSQLI_ASSOC);
    if ($pedidoSeleccionadoId <= 0 && !empty($pedidos)) {
        $pedidoSeleccionadoId = (int) $pedidos[0]['id'];
    }
}

// Pedido seleccionado + lí­neas
$pedidoDetalle = null;
$lineasPedido = [];
if ($pedidoSeleccionadoId > 0) {
    $stmtPedido = $conexion->prepare("SELECT p.*, u.nombre AS cliente_nombre, u.email AS cliente_email, u.rol AS cliente_rol
                                     FROM pedidos p
                                     LEFT JOIN usuarios u ON u.id = p.cliente_id
                                     WHERE p.id = ? LIMIT 1");
    if ($stmtPedido) {
        $stmtPedido->bind_param('i', $pedidoSeleccionadoId);
        $stmtPedido->execute();
        $pedidoDetalle = $stmtPedido->get_result()->fetch_assoc() ?: null;
        $stmtPedido->close();
    }
    if ($pedidoDetalle) {
        $stmtLineas = $conexion->prepare("SELECT lp.*, pr.referencia AS referencia_actual
                                          FROM lineas_pedido lp
                                          LEFT JOIN productos pr ON pr.id = lp.producto_id
                                          WHERE lp.pedido_id = ?
                                          ORDER BY lp.id ASC");
        if ($stmtLineas) {
            $stmtLineas->bind_param('i', $pedidoSeleccionadoId);
            $stmtLineas->execute();
            $resLineas = $stmtLineas->get_result();
            $lineasPedido = $resLineas ? $resLineas->fetch_all(MYSQLI_ASSOC) : [];
            $stmtLineas->close();
        }
    }
}

function badge_estado_pedido(string $estado): string {
    return match ($estado) {
        'pendiente' => 'warning text-dark',
        'confirmado' => 'primary',
        'enviado' => 'info text-dark',
        'entregado' => 'success',
        'cancelado' => 'danger',
        default => 'secondary',
    };
}

$estadosPermitidos = ['pendiente', 'confirmado', 'enviado', 'entregado', 'cancelado'];
$transiciones = [
    'pendiente'  => ['confirmado', 'cancelado'],
    'confirmado' => ['enviado', 'cancelado'],
    'enviado'    => ['entregado'],
    'entregado'  => [],
    'cancelado'  => [],
];
?>
<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5 mt-4">

        <?php if (isset($mensajes_ok[$ok])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($mensajes_ok[$ok]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($mensajes_error[$error])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($mensajes_error[$error]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($mensajes_stock_ok[$stockOk])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-box-seam me-1"></i><?= htmlspecialchars($mensajes_stock_ok[$stockOk]) ?>
                <?php if ($stockProducto !== '' && $stockUnidades > 0): ?>
                    Se añadieron <?= $stockUnidades ?> unidades a <strong><?= htmlspecialchars($stockProducto) ?></strong>.
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($mensajes_stock_error[$stockError])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($mensajes_stock_error[$stockError]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($mensajes_cat_ok[$catOk])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                <?= htmlspecialchars($mensajes_cat_ok[$catOk]) ?>
                <?php if ($catOk === 'desasignada' && $catTotalAfectado > 0): ?>
                    (<?= $catTotalAfectado ?> producto<?= $catTotalAfectado === 1 ? '' : 's' ?>)
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($mensajes_cat_error[$catError])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <?= htmlspecialchars($mensajes_cat_error[$catError]) ?>
                <?php if ($catError === 'tiene_productos'): ?>
                    <?php if ($catTotalAfectado > 0): ?>
                        (<?= $catTotalAfectado ?> producto<?= $catTotalAfectado === 1 ? '' : 's' ?> asignado<?= $catTotalAfectado === 1 ? '' : 's' ?>).
                    <?php endif; ?>
                    <div class="small mt-2">
                        Para controlarlo, puedes reasignar esos productos a otra categorÃ­a o quitarlos de esta categorÃ­a antes de eliminarla.
                    </div>
                    <?php if ($catIdAfectada > 0): ?>
                        <form action="actions.php" method="POST" class="mt-2" onsubmit="return confirm('Se quitarÃ¡ esta categorÃ­a de los productos asignados (quedarÃ¡n sin categorÃ­a). Â¿Continuar?');">
                            <input type="hidden" name="action" value="category_detach_products">
                            <input type="hidden" name="id" value="<?= $catIdAfectada ?>">
                            <button type="submit" class="btn btn-sm btn-outline-danger">Quitar categorÃ­a de esos productos</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($mensajes_order_ok[$orderOk])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($mensajes_order_ok[$orderOk]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($mensajes_order_error[$orderError])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i><?= htmlspecialchars($mensajes_order_error[$orderError]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>
        <?php if ($avisoProducto !== ''): ?>
            <div class="alert alert-warning"><?= htmlspecialchars($avisoProducto) ?></div>
        <?php endif; ?>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
            <div>
                <h2 class="fw-bolder mb-1">Panel de administración</h2>
                <p class="text-muted mb-0">Gestiona categorías, productos y pedidos.</p>
            </div>
        </div>

        <?php include 'admin-dashboard.php'; ?>

        <!-- ===================== CUPONES ===================== -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h3 class="fw-bolder mb-1">Cupones de descuento</h3>
                        <p class="text-muted mb-0">Crea y gestiona cupones aplicables al pedido (validación en servidor).</p>
                    </div>
                    <span class="badge bg-dark fs-6"><?= count($cupones) ?> <?= count($cupones) === 1 ? 'cupón' : 'cupones' ?></span>
                </div>

                <?php if (isset($mensajes_coupon_ok[$couponOk])): ?>
                    <div class="alert alert-success py-2"><?= htmlspecialchars($mensajes_coupon_ok[$couponOk]) ?></div>
                <?php endif; ?>
                <?php if (isset($mensajes_coupon_error[$couponError])): ?>
                    <div class="alert alert-danger py-2"><?= htmlspecialchars($mensajes_coupon_error[$couponError]) ?></div>
                <?php endif; ?>

                <div class="row g-4">
                    <div class="col-12 col-lg-5">
                        <div class="border rounded p-3 p-lg-4 bg-white h-100">
                            <h5 class="fw-bold mb-3"><?= $cuponEdit ? 'Editar cupón' : 'Nuevo cupón' ?></h5>
                            <form action="actions.php" method="POST">
                                <input type="hidden" name="action" value="coupon_save">
                                <input type="hidden" name="id" value="<?= (int)$editCoupon ?>">
                                <div class="mb-3">
                                    <label class="form-label">Código</label>
                                    <input type="text" class="form-control" name="codigo" maxlength="50" required value="<?= htmlspecialchars($cuponEdit['codigo'] ?? '', ENT_QUOTES) ?>" placeholder="XAXES10">
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Tipo</label>
                                        <select class="form-select" name="tipo">
                                            <option value="porcentaje" <?= (($cuponEdit['tipo'] ?? 'porcentaje') === 'porcentaje') ? 'selected' : '' ?>>Porcentaje (%)</option>
                                            <option value="fijo" <?= (($cuponEdit['tipo'] ?? '') === 'fijo') ? 'selected' : '' ?>>Importe fijo (€)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Valor</label>
                                        <input type="number" step="0.01" min="0.01" class="form-control" name="valor" required value="<?= htmlspecialchars((string)($cuponEdit['valor'] ?? ''), ENT_QUOTES) ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Compra mínima (€)</label>
                                    <input type="number" step="0.01" min="0" class="form-control" name="minimo_compra" value="<?= htmlspecialchars((string)($cuponEdit['minimo_compra'] ?? '0.00'), ENT_QUOTES) ?>">
                                </div>
                                <div class="row g-2">
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fecha inicio</label>
                                        <input type="date" class="form-control" name="fecha_inicio" value="<?= htmlspecialchars((string)($cuponEdit['fecha_inicio'] ?? ''), ENT_QUOTES) ?>">
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label class="form-label">Fecha fin</label>
                                        <input type="date" class="form-control" name="fecha_fin" value="<?= htmlspecialchars((string)($cuponEdit['fecha_fin'] ?? ''), ENT_QUOTES) ?>">
                                    </div>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Usos máximos (vacío = ilimitado)</label>
                                    <input type="number" min="1" class="form-control" name="usos_maximos" value="<?= htmlspecialchars((string)($cuponEdit['usos_maximos'] ?? ''), ENT_QUOTES) ?>">
                                </div>
                                <div class="form-check mb-3">
                                    <input class="form-check-input" type="checkbox" name="activo" id="cupon-activo" <?= ((int)($cuponEdit['activo'] ?? 1) === 1) ? 'checked' : '' ?>>
                                    <label class="form-check-label" for="cupon-activo">Cupón activo</label>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-dark" type="submit"><?= $cuponEdit ? 'Guardar cambios' : 'Crear cupón' ?></button>
                                    <?php if ($cuponEdit): ?><a class="btn btn-outline-secondary" href="index.php?p=admin">Cancelar</a><?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-12 col-lg-7">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead><tr><th>Código</th><th>Tipo</th><th>Valor</th><th>Mín.</th><th>Vigencia</th><th>Usos</th><th>Estado</th><th>Acciones</th></tr></thead>
                                <tbody>
                                <?php foreach ($cupones as $c): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= htmlspecialchars($c['codigo']) ?></td>
                                        <td class="small"><?= htmlspecialchars($c['tipo']) ?></td>
                                        <td><?= $c['tipo'] === 'porcentaje' ? number_format((float)$c['valor'],2).' %' : number_format((float)$c['valor'],2).' €' ?></td>
                                        <td><?= number_format((float)$c['minimo_compra'],2) ?> €</td>
                                        <td class="small text-muted"><?= htmlspecialchars(($c['fecha_inicio'] ?: '—') . ' / ' . ($c['fecha_fin'] ?: '—')) ?></td>
                                        <td class="small"><?= (int)$c['usos_actuales'] ?> / <?= $c['usos_maximos'] !== null ? (int)$c['usos_maximos'] : '∞' ?></td>
                                        <td><?= ((int)$c['activo']===1) ? '<span class="badge bg-success">Activo</span>' : '<span class="badge bg-secondary">Inactivo</span>' ?></td>
                                        <td class="text-nowrap">
                                            <a class="link" href="index.php?p=admin&edit_coupon=<?= (int)$c['id'] ?>">Editar</a>
                                            |
                                            <form action="actions.php" method="POST" class="d-inline">
                                                <input type="hidden" name="action" value="coupon_toggle">
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="btn btn-link p-0 align-baseline"><?= ((int)$c['activo']===1)?'Desactivar':'Activar' ?></button>
                                            </form>
                                            |
                                            <form action="actions.php" method="POST" class="d-inline" onsubmit="return confirm('¿Eliminar este cupón?');">
                                                <input type="hidden" name="action" value="coupon_delete">
                                                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                                                <button type="submit" class="btn btn-link p-0 align-baseline text-danger">Eliminar</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($cupones)): ?><tr><td colspan="8" class="text-center text-muted py-4">Todavía no hay cupones.</td></tr><?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ===================== CATEGORíAS ===================== -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h3 class="fw-bolder mb-1">Categorías</h3>
                        <p class="text-muted mb-0">Gestiona categorías y controla qué hacer cuando contienen productos.</p>
                    </div>
                    <span class="badge bg-dark fs-6"><?= count($categorias) ?> categoría<?= count($categorias) === 1 ? '' : 's' ?></span>
                </div>

                <div class="row g-4">
                    <div class="col-12 col-lg-5">
                        <div class="border rounded p-3 p-lg-4 bg-white h-100">
                            <h5 class="fw-bold mb-3"><?= $categoriaEdit ? 'Editar categoría' : 'Nueva categoría' ?></h5>
                            <form action="actions.php" method="POST">
                                <input type="hidden" name="action" value="category_save">
                                <input type="hidden" name="id" value="<?= $editCat ?>">
                                <label for="cat-nombre" class="form-label">Nombre</label>
                                <input type="text" class="form-control" id="cat-nombre" name="nombre" maxlength="100" required
                                       placeholder="Ej: Ropa"
                                       value="<?= htmlspecialchars($categoriaEdit['nombre'] ?? '', ENT_QUOTES) ?>">
                                <div class="small text-muted mt-2">El slug se genera automáticamente.</div>
                                <?php if ($categoriaEdit): ?>
                                    <div class="small text-muted mt-1">Slug actual: <code><?= htmlspecialchars($categoriaEdit['slug']) ?></code></div>
                                    <div class="small text-muted mt-1">Productos asociados: <strong><?= (int) ($categoriaEdit['total_productos'] ?? 0) ?></strong></div>
                                <?php endif; ?>
                                <div class="d-flex gap-2 mt-3">
                                    <button type="submit" class="btn btn-dark"><?= $categoriaEdit ? 'Guardar cambios' : 'Crear categoría' ?></button>
                                    <?php if ($categoriaEdit): ?>
                                        <a href="index.php?p=admin<?= $pedidoSeleccionadoId > 0 ? '&pedido='.(int)$pedidoSeleccionadoId : '' ?><?= $edit > 0 ? '&edit='.(int)$edit : '' ?>" class="btn btn-outline-secondary">Cancelar</a>
                                    <?php endif; ?>
                                </div>
                            </form>
                        </div>
                    </div>
                    <div class="col-12 col-lg-7">
                        <div class="table-responsive">
                            <table class="table align-middle">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nombre</th>
                                        <th>Slug</th>
                                        <th>Productos</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($categorias as $cat): ?>
                                        <?php $catTotal = (int) ($cat['total_productos'] ?? 0); ?>
                                        <tr>
                                            <td><?= (int) $cat['id'] ?></td>
                                            <td class="fw-semibold"><?= htmlspecialchars($cat['nombre']) ?></td>
                                            <td class="small text-muted"><?= htmlspecialchars($cat['slug']) ?></td>
                                            <td>
                                                <?php if ($catTotal > 0): ?>
                                                    <span class="badge bg-warning text-dark"><?= $catTotal ?></span>
                                                <?php else: ?>
                                                    <span class="badge bg-success">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-nowrap">
                                                <a class="link" href="index.php?p=admin&edit_cat=<?= (int)$cat['id'] ?><?= $pedidoSeleccionadoId > 0 ? '&pedido='.(int)$pedidoSeleccionadoId : '' ?><?= $edit > 0 ? '&edit='.(int)$edit : '' ?>">Editar</a>
                                                |
                                                <form action="actions.php" method="POST" class="d-inline" onsubmit="return confirm('Â¿Eliminar esta categorÃ­a? Si contiene productos, el sistema bloquearÃ¡ la eliminaciÃ³n.');">
                                                    <input type="hidden" name="action" value="category_delete">
                                                    <input type="hidden" name="id" value="<?= (int)$cat['id'] ?>">
                                                    <button type="submit" class="btn btn-link p-0 align-baseline text-danger">Eliminar</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($categorias)): ?>
                                        <tr><td colspan="5" class="text-center text-muted py-4">Todavía no hay categorías.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="small text-muted">
                            Si una categoría tiene productos, la eliminación se bloquea. Puedes reasignar los productos o usar la acción de desasignarlos.
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- ===================== PEDIDOS ===================== -->
        <div class="card border-0 shadow-sm mb-5">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                    <div>
                        <h3 class="fw-bolder mb-1">Pedidos</h3>
                        <p class="text-muted mb-0">Consulta pedidos y líneas, identifica al comprador y actualiza el estado.</p>
                    </div>
                    <span class="badge bg-dark fs-6"><?= count($pedidos) ?> pedido<?= count($pedidos) === 1 ? '' : 's' ?></span>
                </div>

                <?php if (empty($pedidos)): ?>
                    <div class="alert alert-info mb-0">Todavía no hay pedidos registrados.</div>
                <?php else: ?>
                    <div class="row g-4">
                        <div class="col-12 col-xl-7">
                            <div class="table-responsive">
                                <table class="table align-middle table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Fecha</th>
                                            <th>Comprador</th>
                                            <th>Total</th>
                                            <th>Estado</th>
                                            <th>Líneas</th>
                                            <th></th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($pedidos as $p): ?>
                                            <?php $activo = ((int)$p['id'] === $pedidoSeleccionadoId); ?>
                                            <tr class="<?= $activo ? 'table-active' : '' ?>">
                                                <td class="fw-semibold">#<?= (int)$p['id'] ?></td>
                                                <td class="small"><?= htmlspecialchars($p['fecha']) ?></td>
                                                <td>
                                                    <div class="fw-semibold"><?= htmlspecialchars($p['cliente_nombre'] ?: $p['nombre_envio'] . ' ' . $p['apellidos_envio']) ?></div>
                                                    <div class="small text-muted"><?= htmlspecialchars($p['cliente_email'] ?: $p['email_envio']) ?></div>
                                                </td>
                                                <td class="fw-semibold"><?= number_format((float)$p['total'], 2) ?> &euro;</td>
                                                <td><span class="badge bg-<?= badge_estado_pedido((string)$p['estado']) ?>"><?= htmlspecialchars($p['estado']) ?></span></td>
                                                <td class="small text-muted"><?= (int)$p['num_lineas'] ?> / <?= (int)$p['unidades'] ?> uds.</td>
                                                <td class="text-end">
                                                    <a class="btn btn-sm <?= $activo ? 'btn-dark' : 'btn-outline-dark' ?>" href="index.php?p=admin&pedido=<?= (int)$p['id'] ?><?= $edit > 0 ? '&edit='.(int)$edit : '' ?><?= $editCat > 0 ? '&edit_cat='.(int)$editCat : '' ?>">Ver</a>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <div class="col-12 col-xl-5">
                            <div class="border rounded p-3 p-lg-4 bg-white h-100">
                                <?php if (!$pedidoDetalle): ?>
                                    <div class="text-muted">Selecciona un pedido para ver el detalle.</div>
                                <?php else: ?>
                                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                                        <div>
                                            <h5 class="fw-bolder mb-1">Pedido #<?= (int)$pedidoDetalle['id'] ?></h5>
                                            <div class="small text-muted"><?= htmlspecialchars($pedidoDetalle['fecha']) ?></div>
                                        </div>
                                        <span class="badge bg-<?= badge_estado_pedido((string)$pedidoDetalle['estado']) ?> fs-6"><?= htmlspecialchars($pedidoDetalle['estado']) ?></span>
                                    </div>

                                    <div class="mb-3">
                                        <div class="small text-muted mb-1">Comprador</div>
                                        <div class="fw-semibold"><?= htmlspecialchars($pedidoDetalle['cliente_nombre'] ?: ($pedidoDetalle['nombre_envio'] . ' ' . $pedidoDetalle['apellidos_envio'])) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($pedidoDetalle['cliente_email'] ?: $pedidoDetalle['email_envio']) ?></div>
                                        <div class="small text-muted">ID cliente: <?= (int)$pedidoDetalle['cliente_id'] ?><?= !empty($pedidoDetalle['cliente_rol']) ? ' &middot; Rol: ' . htmlspecialchars($pedidoDetalle['cliente_rol']) : '' ?></div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="small text-muted mb-1">Envío / contacto</div>
                                        <div class="small"><?= htmlspecialchars($pedidoDetalle['nombre_envio'] . ' ' . $pedidoDetalle['apellidos_envio']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($pedidoDetalle['direccion_envio']) ?>, <?= htmlspecialchars($pedidoDetalle['cp_envio']) ?> <?= htmlspecialchars($pedidoDetalle['ciudad_envio']) ?></div>
                                        <div class="small text-muted"><?= htmlspecialchars($pedidoDetalle['email_envio']) ?> &middot; <?= htmlspecialchars($pedidoDetalle['telefono_envio']) ?></div>
                                    </div>

                                    <div class="mb-3">
                                        <div class="small text-muted mb-1">Pago / total</div>
                                        <div class="small">Método: <span class="fw-semibold"><?= htmlspecialchars($pedidoDetalle['metodo_pago']) ?></span></div>
                                                                                <div class="small text-muted">Subtotal: <?= number_format((float)($pedidoDetalle['subtotal_pedido'] ?? $pedidoDetalle['total']), 2) ?> &euro;</div>
                                        <?php if ((float)($pedidoDetalle['descuento_cupon'] ?? 0) > 0): ?>
                                            <div class="small text-success">Cupón <?= htmlspecialchars((string)($pedidoDetalle['cupon_codigo'] ?? '')) ?>: -<?= number_format((float)$pedidoDetalle['descuento_cupon'], 2) ?> &euro;</div>
                                        <?php elseif (!empty($pedidoDetalle['cupon_codigo'])): ?>
                                            <div class="small text-muted">Cupón: <?= htmlspecialchars((string)$pedidoDetalle['cupon_codigo']) ?></div>
                                        <?php endif; ?>
                                        <div class="fs-5 fw-bold text-danger">Total: <?= number_format((float)$pedidoDetalle['total'], 2) ?> &euro;</div>
                                    </div>

                                    <form action="actions.php" method="POST" class="border rounded p-3 mb-3 bg-light">
                                        <input type="hidden" name="action" value="order_status_update">
                                        <input type="hidden" name="pedido_id" value="<?= (int)$pedidoDetalle['id'] ?>">
                                        <label for="estado" class="form-label fw-semibold mb-2">Actualizar estado</label>
                                        <div class="d-flex gap-2">
                                            <select class="form-select" id="estado" name="estado">
                                                <?php
                                                $estadoActual = (string)$pedidoDetalle['estado'];
                                                $permitidos = $transiciones[$estadoActual] ?? $estadosPermitidos;
                                                $opciones = array_values(array_unique(array_merge([$estadoActual], $permitidos)));
                                                foreach ($opciones as $estadoOpt):
                                                    $esActual = ($estadoOpt === $estadoActual);
                                                ?>
                                                    <option value="<?= htmlspecialchars($estadoOpt) ?>" <?= $esActual ? 'selected' : '' ?>>
                                                        <?= htmlspecialchars($estadoOpt) ?><?= $esActual ? ' (actual)' : '' ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <button type="submit" class="btn btn-dark">Guardar</button>
                                        </div>
                                        <div class="small text-muted mt-2">
                                            Transiciones permitidas: pendiente &rarr; confirmado/cancelado, confirmado &rarr; enviado/cancelado, enviado &rarr; entregado.
                                        </div>
                                    </form>

                                    <h6 class="fw-bold mb-2">Lí­neas del pedido</h6>
                                    <div class="table-responsive">
                                        <table class="table table-sm align-middle mb-0">
                                            <thead>
                                                <tr>
                                                    <th>Producto</th>
                                                    <th>Talla</th>
                                                    <th class="text-center">Cant.</th>
                                                    <th class="text-end">Subtotal</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($lineasPedido as $ln): ?>
                                                    <tr>
                                                        <td>
                                                            <div class="small fw-semibold"><?= htmlspecialchars($ln['nombre_producto']) ?></div>
                                                            <div class="small text-muted">
                                                                ID prod: <?= (int)$ln['producto_id'] ?>
                                                                <?php if (!empty($ln['referencia_actual'])): ?> &middot; Ref: <?= htmlspecialchars($ln['referencia_actual']) ?><?php endif; ?>
                                                            </div>
                                                        </td>
                                                        <td class="small"><?= htmlspecialchars($ln['talla']) ?></td>
                                                        <td class="text-center small"><?= (int)$ln['cantidad'] ?></td>
                                                        <td class="text-end small fw-semibold"><?= number_format((float)$ln['subtotal'], 2) ?> &euro;</td>
                                                    </tr>
                                                <?php endforeach; ?>
                                                <?php if (empty($lineasPedido)): ?>
                                                    <tr><td colspan="4" class="text-muted small">Este pedido no tiene lí­neas.</td></tr>
                                                <?php endif; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ===================== PRODUCTOS ===================== -->
        <h3 class="fw-bolder mb-3"><?= $edit > 0 ? 'Editar producto' : 'Nuevo producto' ?></h3>
        <form class="justify-content-center mb-5" action="actions.php" method="POST">
            <input type="hidden" name="action" value="product_save">
            <input type="hidden" name="id" value="<?= $edit ?>">

            <label for="nombre">Nombre</label>
            <input class="form-control" type="text" id="nombre" name="nombre" maxlength="150"
                   placeholder="Nombre del producto *" required
                   value="<?= htmlspecialchars($produedit['nombre'] ?? '', ENT_QUOTES) ?>">
            <br>

            <label for="categoria_id">Categoría</label>
            <select class="form-select" id="categoria_id" name="categoria_id">
                <option value="0">Sin categoría</option>
                <?php foreach ($categorias as $cat): ?>
                    <option value="<?= (int)$cat['id'] ?>" <?= ((int)($produedit['categoria_id'] ?? 0) === (int)$cat['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($cat['nombre']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <br>

            <label for="precio">Precio</label>
            <input class="form-control" type="number" step="0.01" min="0" id="precio" name="precio"
                   placeholder="Precio en euros, IVA incluido *" required
                   value="<?= htmlspecialchars($produedit['precio'] ?? '', ENT_QUOTES) ?>">
            <br>

            <label for="precio_rebajado">Precio rebajado</label>
            <input class="form-control" type="number" step="0.01" min="0" id="precio_rebajado" name="precio_rebajado"
                   placeholder="Precio rebajado en euros, IVA incluido (opcional)"
                   value="<?= htmlspecialchars($produedit['precio_rebajado'] ?? '', ENT_QUOTES) ?>">
            <br>

            <label for="stock">Stock (unidades disponibles)</label>
            <input class="form-control" type="number" step="1" min="0" max="999999" id="stock" name="stock"
                   placeholder="0 = agotado" required
                   value="<?= htmlspecialchars((string) ($produedit['stock'] ?? '0'), ENT_QUOTES) ?>">
            <div class="form-text">Se reserva una unidad al crear el pedido y se devuelve si el pago falla o se cancela.</div>
            <br>

            <label for="descripcion">Descripción</label>
            <textarea class="form-control" id="descripcion" name="descripcion"
                      placeholder="Incluye aquí la descripción."><?= htmlspecialchars($produedit['descripcion'] ?? '') ?></textarea>
            <br>

            <p><b>Envía los datos</b>:</p>
            <div>
                <div class="d-flex gap-2">
                    <button class="form-control" type="submit" title="Enviar">
                        <i class="bi bi-arrow-right"></i> Enviar
                    </button>
                    <?php if ($edit > 0): ?>
                        <a class="btn btn-outline-secondary" href="index.php?p=admin<?= $pedidoSeleccionadoId > 0 ? '&pedido='.(int)$pedidoSeleccionadoId : '' ?><?= $editCat > 0 ? '&edit_cat='.(int)$editCat : '' ?>">Cancelar</a>
                    <?php endif; ?>
                </div>
                <br><div class="small mb-1">Repasa bien los datos antes de Enviar.</div>
            </div>
        </form>

        <h3 class="fw-bolder mb-4">Todos los productos</h3>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Referencia</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Categoría</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Rebajado</th>
                        <th scope="col">Valoración</th>
                        <th scope="col">Stock</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <?php $esta_rebajado = !is_null($producto['precio_rebajado']) && (float)$producto['precio_rebajado'] > 0; ?>
                        <tr>
                            <th scope="row"><?= (int) $producto['id'] ?></th>
                            <td><?= htmlspecialchars($producto['referencia']) ?></td>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td><?= htmlspecialchars($producto['categoria_nombre'] ?? 'Sin categoría') ?></td>
                            <td><?= number_format((float) $producto['precio'], 2) ?> €</td>
                            <td><?= $esta_rebajado ? number_format((float) $producto['precio_rebajado'], 2) . ' €' : '---' ?></td>
                            <td><?= number_format((float) $producto['valoracion'], 1) ?> / 5</td>
                            <td class="text-nowrap">
                                <?php $stockProductoFila = (int) $producto['stock']; ?>
                                <?php if ($stockProductoFila <= 0): ?>
                                    <span class="badge bg-danger">Agotado</span>
                                <?php elseif ($stockProductoFila <= 5): ?>
                                    <span class="badge bg-warning text-dark"><?= $stockProductoFila ?> uds.</span>
                                <?php else: ?>
                                    <span class="badge bg-success"><?= $stockProductoFila ?> uds.</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <a href="index.php?p=admin&edit=<?= (int) $producto['id'] ?><?= $pedidoSeleccionadoId > 0 ? '&pedido='.(int)$pedidoSeleccionadoId : '' ?><?= $editCat > 0 ? '&edit_cat='.(int)$editCat : '' ?>" class="link">Editar</a>
                                <br>
                                <form action="actions.php" method="POST" class="d-inline-flex align-items-center gap-1 mt-1">
                                    <input type="hidden" name="action" value="stock_replenish">
                                    <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                                    <input type="number" class="form-control form-control-sm" style="width: 72px;" name="cantidad"
                                           min="1" max="9999" value="10" required
                                           aria-label="Unidades a reponer de <?= htmlspecialchars($producto['nombre'], ENT_QUOTES) ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-success" title="Reponer stock">
                                        <i class="bi bi-box-seam me-1"></i>Reponer
                                    </button>
                                </form>
                                <br>
                                <form action="actions.php" method="POST" class="d-inline mt-1" onsubmit="return confirm('¿Seguro que quieres eliminar este producto? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="action" value="product_delete">
                                    <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                                    <button type="submit" class="btn btn-link p-0 align-baseline text-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($productos)): ?>
                        <tr><td colspan="9" class="text-center text-muted py-4">Todavía no hay productos.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

