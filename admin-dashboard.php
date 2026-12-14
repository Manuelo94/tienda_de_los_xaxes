<?php
// Dashboard admin (incluido desde admin-products.php). Usa $conexion.

function db_scalar(mysqli $conexion, string $sql, string $types = '', array $params = []) {
    $stmt = $conexion->prepare($sql);
    if (!$stmt) return 0;
    if ($types !== '' && !empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_row() : null;
    $stmt->close();
    return $row[0] ?? 0;
}
function db_rows(mysqli $conexion, string $sql, string $types = '', array $params = []): array {
    $stmt = $conexion->prepare($sql);
    if (!$stmt) return [];
    if ($types !== '' && !empty($params)) $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $res = $stmt->get_result();
    $rows = $res ? $res->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return $rows;
}

$condVenta = "(p.pago_estado = 'pagado' OR (p.pago_estado = 'no_iniciado' AND p.estado IN ('confirmado','enviado','entregado')))";
$condVentaNoCancelada = $condVenta . " AND p.estado <> 'cancelado'";

$totalPedidos = (int) db_scalar($conexion, "SELECT COUNT(*) FROM pedidos");
$totalUsuarios = (int) db_scalar($conexion, "SELECT COUNT(*) FROM usuarios WHERE rol='cliente'");
$totalProductos = (int) db_scalar($conexion, "SELECT COUNT(*) FROM productos");
$productosSinStock = (int) db_scalar($conexion, "SELECT COUNT(*) FROM productos WHERE stock <= 0");
$productosStockBajo = (int) db_scalar($conexion, "SELECT COUNT(*) FROM productos WHERE stock > 0 AND stock <= 5");
$totalCategorias = (int) db_scalar($conexion, "SELECT COUNT(*) FROM categorias");

$ingresosTotales = (float) db_scalar($conexion, "SELECT COALESCE(SUM(p.total),0) FROM pedidos p WHERE $condVentaNoCancelada");
$pedidosPagados = (int) db_scalar($conexion, "SELECT COUNT(*) FROM pedidos p WHERE $condVentaNoCancelada");
$ticketMedio = $pedidosPagados > 0 ? ($ingresosTotales / $pedidosPagados) : 0.0;
$descuentosTotales = (float) db_scalar($conexion, "SELECT COALESCE(SUM(p.descuento_cupon),0) FROM pedidos p WHERE p.descuento_cupon > 0 AND $condVentaNoCancelada");

$hoy = (int) db_scalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE DATE(fecha)=CURDATE()");
$ultimos7 = (int) db_scalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE fecha >= DATE_SUB(NOW(), INTERVAL 7 DAY)");
$mes = (int) db_scalar($conexion, "SELECT COUNT(*) FROM pedidos WHERE YEAR(fecha)=YEAR(CURDATE()) AND MONTH(fecha)=MONTH(CURDATE())");

$estados = db_rows($conexion, "SELECT estado, COUNT(*) AS total FROM pedidos GROUP BY estado ORDER BY total DESC");
$pagos = db_rows($conexion, "SELECT pago_estado, COUNT(*) AS total FROM pedidos GROUP BY pago_estado ORDER BY total DESC");

$topProductos = db_rows($conexion, "SELECT lp.producto_id, lp.nombre_producto, SUM(lp.cantidad) AS unidades, SUM(lp.subtotal) AS importe
    FROM lineas_pedido lp
    INNER JOIN pedidos p ON p.id = lp.pedido_id
    WHERE $condVentaNoCancelada
    GROUP BY lp.producto_id, lp.nombre_producto
    ORDER BY unidades DESC, importe DESC
    LIMIT 5");

$ultimosPedidos = db_rows($conexion, "SELECT p.id, p.fecha, p.estado, p.pago_estado, p.total, p.cupon_codigo, u.email AS cliente_email
    FROM pedidos p LEFT JOIN usuarios u ON u.id = p.cliente_id
    ORDER BY p.fecha DESC, p.id DESC LIMIT 5");
?>
<div class="card border-0 shadow-sm mb-5">
  <div class="card-body p-4 p-lg-5">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
      <div>
        <h3 class="fw-bolder mb-1"><i class="bi bi-speedometer2 me-2"></i>Dashboard</h3>
        <p class="text-muted mb-0">Indicadores obtenidos en tiempo real desde la base de datos.</p>
      </div>
      <span class="badge bg-success">Actualizado al cargar la página</span>
    </div>

    <div class="row g-3 mb-4">
      <div class="col-6 col-lg-3">
        <div class="border rounded p-3 bg-white h-100">
          <div class="small text-muted">Ingresos (ventas válidas)</div>
          <div class="fs-4 fw-bold"><?= number_format($ingresosTotales, 2) ?> &euro;</div>
          <div class="small text-muted">Ticket medio: <?= number_format($ticketMedio, 2) ?> &euro;</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="border rounded p-3 bg-white h-100">
          <div class="small text-muted">Pedidos</div>
          <div class="fs-4 fw-bold"><?= $totalPedidos ?></div>
          <div class="small text-muted"><?= $pedidosPagados ?> pagados/confirmados</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="border rounded p-3 bg-white h-100">
          <div class="small text-muted">Actividad</div>
          <div class="fs-4 fw-bold"><?= $hoy ?> hoy</div>
          <div class="small text-muted"><?= $ultimos7 ?> en 7 días &middot; <?= $mes ?> este mes</div>
        </div>
      </div>
      <div class="col-6 col-lg-3">
        <div class="border rounded p-3 bg-white h-100">
          <div class="small text-muted">Catálogo / clientes</div>
          <div class="fs-4 fw-bold"><?= $totalUsuarios ?> clientes</div>
          <div class="small text-muted"><?= $totalProductos ?> productos &middot; <?= $totalCategorias ?> categorías</div>
          <div class="small <?= $productosSinStock > 0 ? 'text-danger fw-bold' : 'text-muted' ?>">
            <i class="bi bi-box-seam me-1"></i><?= $productosSinStock ?> sin stock &middot; <?= $productosStockBajo ?> con stock bajo
          </div>
        </div>
      </div>
    </div>

    <div class="row g-4">
      <div class="col-12 col-lg-4">
        <div class="border rounded p-3 bg-white h-100">
          <h6 class="fw-bold mb-3">Pedidos por estado</h6>
          <?php if (empty($estados)): ?>
            <div class="text-muted small">Sin datos.</div>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($estados as $e): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                  <span><?= htmlspecialchars((string)$e['estado']) ?></span>
                  <span class="badge bg-dark rounded-pill"><?= (int)$e['total'] ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <h6 class="fw-bold mt-4 mb-3">Estados de pago</h6>
          <?php if (empty($pagos)): ?>
            <div class="text-muted small">Sin datos.</div>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($pagos as $pago): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center px-0">
                  <span><?= htmlspecialchars((string)$pago['pago_estado']) ?></span>
                  <span class="badge bg-secondary rounded-pill"><?= (int)$pago['total'] ?></span>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
          <div class="small text-muted mt-3">Descuentos aplicados (ventas válidas): <strong><?= number_format($descuentosTotales, 2) ?> &euro;</strong></div>
        </div>
      </div>

      <div class="col-12 col-lg-4">
        <div class="border rounded p-3 bg-white h-100">
          <h6 class="fw-bold mb-3">Top productos vendidos</h6>
          <?php if (empty($topProductos)): ?>
            <div class="text-muted small">Aún no hay ventas registradas.</div>
          <?php else: ?>
            <div class="table-responsive">
              <table class="table table-sm align-middle mb-0">
                <thead><tr><th>Producto</th><th class="text-center">Uds.</th><th class="text-end">Importe</th></tr></thead>
                <tbody>
                  <?php foreach ($topProductos as $tp): ?>
                    <tr>
                      <td class="small"><?= htmlspecialchars((string)$tp['nombre_producto']) ?></td>
                      <td class="text-center small fw-semibold"><?= (int)$tp['unidades'] ?></td>
                      <td class="text-end small"><?= number_format((float)$tp['importe'], 2) ?> &euro;</td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </div>

      <div class="col-12 col-lg-4">
        <div class="border rounded p-3 bg-white h-100">
          <h6 class="fw-bold mb-3">Últimos pedidos</h6>
          <?php if (empty($ultimosPedidos)): ?>
            <div class="text-muted small">No hay pedidos.</div>
          <?php else: ?>
            <ul class="list-group list-group-flush">
              <?php foreach ($ultimosPedidos as $up): ?>
                <li class="list-group-item px-0">
                  <div class="d-flex justify-content-between">
                    <span class="fw-semibold">#<?= (int)$up['id'] ?></span>
                    <span class="small"><?= number_format((float)$up['total'], 2) ?> &euro;</span>
                  </div>
                  <div class="small text-muted"><?= htmlspecialchars((string)$up['cliente_email']) ?></div>
                  <div class="small text-muted"><?= htmlspecialchars((string)$up['estado']) ?> / <?= htmlspecialchars((string)$up['pago_estado']) ?><?= !empty($up['cupon_codigo']) ? ' &middot; Cupón: '.htmlspecialchars((string)$up['cupon_codigo']) : '' ?></div>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
</div>
