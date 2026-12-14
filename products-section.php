<?php
// ====== Catálogo dinámico con filtros, búsqueda, ordenación y paginación ======
$busqueda = isset($_GET['q']) ? trim((string) $_GET['q']) : '';
$categoriaId = isset($_GET['categoria']) ? (int) $_GET['categoria'] : 0;
$ofertas = isset($_GET['ofertas']) && $_GET['ofertas'] === '1';
$orden = isset($_GET['orden']) ? (string) $_GET['orden'] : 'novedades';
$paginaActual = isset($_GET['pagina']) ? max(1, (int) $_GET['pagina']) : 1;
$porPagina = 8;

$ordenesPermitidos = [
    'novedades' => 'p.id DESC',
    'precio_asc' => 'precio_final ASC, p.id DESC',
    'precio_desc' => 'precio_final DESC, p.id DESC',
    'nombre_asc' => 'p.nombre ASC',
    'valoracion_desc' => 'p.valoracion DESC, p.id DESC',
];
if (!isset($ordenesPermitidos[$orden])) {
    $orden = 'novedades';
}

// Categorías dinámicas (solo las que existen en BD)
$categorias = [];
$resCategorias = $conexion->query("SELECT c.id, c.nombre, c.slug, COUNT(p.id) AS total
    FROM categorias c
    LEFT JOIN productos p ON p.categoria_id = c.id
    GROUP BY c.id, c.nombre, c.slug
    ORDER BY c.nombre ASC");
if ($resCategorias) {
    $categorias = $resCategorias->fetch_all(MYSQLI_ASSOC);
}

$categoriaSeleccionada = null;
foreach ($categorias as $cat) {
    if ((int) $cat['id'] === $categoriaId) {
        $categoriaSeleccionada = $cat;
        break;
    }
}
if ($categoriaSeleccionada === null) {
    $categoriaId = 0;
}

// Producto más vendido real: se calcula con las unidades de lineas_pedido
// de ventas válidas (mismo criterio que el dashboard). En caso de empate gana
// el producto con menor id para que el resultado sea estable.
$mas_vendido = null;
$condVentaDestacado = "(pe.pago_estado = 'pagado' OR (pe.pago_estado = 'no_iniciado' AND pe.estado IN ('confirmado','enviado','entregado')))";
$resDestacado = $conexion->query("
    SELECT p.*, c.nombre AS categoria_nombre, COALESCE(v.unidades_vendidas, 0) AS unidades_vendidas
    FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria_id
    LEFT JOIN (
        SELECT lp.producto_id, SUM(lp.cantidad) AS unidades_vendidas
        FROM lineas_pedido lp
        INNER JOIN pedidos pe ON pe.id = lp.pedido_id
        WHERE $condVentaDestacado
        GROUP BY lp.producto_id
    ) v ON v.producto_id = p.id
    ORDER BY unidades_vendidas DESC, p.id ASC
    LIMIT 1
");
if ($resDestacado) {
    $mas_vendido = $resDestacado->fetch_assoc() ?: null;
}
// Si no hay ninguna venta válida, no se muestra un "más vendido" inventado.
if ($mas_vendido && (int) ($mas_vendido['unidades_vendidas'] ?? 0) <= 0) {
    $mas_vendido = null;
}

// Construcción dinámica de filtros
$where = [];
$params = [];
$types = '';

if ($busqueda !== '') {
    $where[] = '(p.nombre LIKE ? OR p.descripcion LIKE ? OR p.referencia LIKE ?)';
    $like = '%' . $busqueda . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $types .= 'sss';
}
if ($categoriaId > 0) {
    $where[] = 'p.categoria_id = ?';
    $params[] = $categoriaId;
    $types .= 'i';
}
if ($ofertas) {
    $where[] = '(p.precio_rebajado IS NOT NULL AND p.precio_rebajado > 0)';
}

$whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
$orderSql = $ordenesPermitidos[$orden];

// Total para paginación
$totalProductos = 0;
$sqlCount = "SELECT COUNT(*) AS total FROM productos p $whereSql";
$stmtCount = $conexion->prepare($sqlCount);
if ($stmtCount) {
    if ($types !== '') {
        $stmtCount->bind_param($types, ...$params);
    }
    $stmtCount->execute();
    $rowCount = $stmtCount->get_result()->fetch_assoc();
    $totalProductos = (int) ($rowCount['total'] ?? 0);
    $stmtCount->close();
}

$totalPaginas = max(1, (int) ceil($totalProductos / $porPagina));
if ($paginaActual > $totalPaginas) {
    $paginaActual = $totalPaginas;
}
$offset = ($paginaActual - 1) * $porPagina;

// Listado de productos filtrado
$productos = [];
$sqlLista = "SELECT p.*, c.nombre AS categoria_nombre,
    COALESCE(NULLIF(p.precio_rebajado, 0), p.precio) AS precio_final
    FROM productos p
    LEFT JOIN categorias c ON c.id = p.categoria_id
    $whereSql
    ORDER BY $orderSql
    LIMIT ? OFFSET ?";
$stmtLista = $conexion->prepare($sqlLista);
if ($stmtLista) {
    $typesLista = $types . 'ii';
    $paramsLista = array_merge($params, [$porPagina, $offset]);
    $stmtLista->bind_param($typesLista, ...$paramsLista);
    $stmtLista->execute();
    $resLista = $stmtLista->get_result();
    $productos = $resLista ? $resLista->fetch_all(MYSQLI_ASSOC) : [];
    $stmtLista->close();
}

$hayFiltros = ($busqueda !== '' || $categoriaId > 0 || $ofertas || $orden !== 'novedades');
function url_catalogo(array $extra = []): string {
    $params = $_GET;
    unset($params['p']);
    foreach ($extra as $k => $v) {
        if ($v === null || $v === '' || $v === 0 || $v === false) {
            unset($params[$k]);
        } else {
            $params[$k] = $v;
        }
    }
    $query = http_build_query($params);
    return 'index.php' . ($query ? ('?' . $query) : '');
}
?>

<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5">
        <!-- ================= CATEGORÍAS DINÁMICAS ================= -->
        <div class="mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-end gap-2 mb-3">
                <div>
                    <h2 class="fw-bolder mb-1">Explora la tienda</h2>
                    <p class="text-muted mb-0">Categorías y productos cargados dinámicamente desde la base de datos.</p>
                </div>
                <span class="badge bg-dark fs-6"><?= $totalProductos ?> producto<?= $totalProductos === 1 ? '' : 's' ?></span>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn <?= $categoriaId === 0 ? 'btn-dark' : 'btn-outline-dark' ?> btn-sm" href="<?= htmlspecialchars(url_catalogo(['categoria' => null, 'pagina' => 1])) ?>">
                    Todas
                </a>
                <?php foreach ($categorias as $cat): ?>
                    <a class="btn <?= $categoriaId === (int)$cat['id'] ? 'btn-dark' : 'btn-outline-dark' ?> btn-sm"
                       href="<?= htmlspecialchars(url_catalogo(['categoria' => (int)$cat['id'], 'pagina' => 1])) ?>">
                        <?= htmlspecialchars($cat['nombre']) ?>
                        <span class="badge bg-secondary ms-1"><?= (int) $cat['total'] ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- ================= PRODUCTO DESTACADO ================= -->
        <?php if ($mas_vendido && !$hayFiltros): ?>
            <?php
                $foto_top = (!empty($mas_vendido['imagen']) && file_exists('assets/productos/' . $mas_vendido['imagen']))
                    ? 'assets/productos/' . $mas_vendido['imagen']
                    : 'https://dummyimage.com/600x400/dee2e6/6c757d.jpg';
                $rebajado_top = !is_null($mas_vendido['precio_rebajado']) && (float)$mas_vendido['precio_rebajado'] > 0;
            ?>
            <div class="card border-0 shadow-sm mb-5 overflow-hidden">
                <div class="row g-0 align-items-center">
                    <div class="col-md-6 text-center bg-white p-3">
                        <img src="<?= htmlspecialchars($foto_top) ?>"
                             alt="<?= htmlspecialchars($mas_vendido['nombre']) ?>"
                             class="img-fluid rounded"
                             style="max-height: 380px; object-fit: cover;" />
                    </div>
                    <div class="col-md-6 p-4 p-lg-5">
                        <span class="badge bg-danger mb-2 px-3 py-2 text-uppercase">Más vendido</span>
                        <div class="small text-success fw-bold mb-2">
                            <i class="bi bi-fire me-1"></i><?= (int) $mas_vendido['unidades_vendidas'] ?> unidades vendidas
                        </div>
                        <?php if (!empty($mas_vendido['categoria_nombre'])): ?>
                            <div class="small text-muted mb-2">Categoría: <?= htmlspecialchars($mas_vendido['categoria_nombre']) ?></div>
                        <?php endif; ?>
                        <h2 class="fw-bolder"><?= htmlspecialchars($mas_vendido['nombre']) ?></h2>
                        <p class="text-muted small">Ref: <?= htmlspecialchars($mas_vendido['referencia']) ?></p>
                        <p class="text-secondary"><?= htmlspecialchars($mas_vendido['descripcion']) ?></p>
                        <div class="fs-4 mb-4">
                            <?php if ($rebajado_top): ?>
                                <span class="text-muted text-decoration-line-through me-2"><?= number_format((float)$mas_vendido['precio'], 2) ?> €</span>
                                <span class="text-danger fw-bold"><?= number_format((float)$mas_vendido['precio_rebajado'], 2) ?> €</span>
                            <?php else: ?>
                                <span class="fw-bold"><?= number_format((float)$mas_vendido['precio'], 2) ?> €</span>
                            <?php endif; ?>
                        </div>
                        <a class="btn btn-dark btn-lg" href="index.php?p=informacion-producto&id=<?= (int)$mas_vendido['id'] ?>">Ver producto</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- ================= BUSCADOR Y FILTROS ================= -->
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <form method="GET" action="index.php" class="row g-3 align-items-end">
                    <div class="col-12 col-md-4">
                        <label for="q" class="form-label fw-semibold">Buscar producto</label>
                        <input type="text" class="form-control" id="q" name="q" value="<?= htmlspecialchars($busqueda) ?>" placeholder="Nombre, descripción o referencia...">
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="categoria" class="form-label fw-semibold">Categoría</label>
                        <select class="form-select" id="categoria" name="categoria">
                            <option value="0">Todas las categorías</option>
                            <?php foreach ($categorias as $cat): ?>
                                <option value="<?= (int)$cat['id'] ?>" <?= $categoriaId === (int)$cat['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6 col-md-3">
                        <label for="orden" class="form-label fw-semibold">Ordenar por</label>
                        <select class="form-select" id="orden" name="orden">
                            <option value="novedades" <?= $orden === 'novedades' ? 'selected' : '' ?>>Novedades</option>
                            <option value="precio_asc" <?= $orden === 'precio_asc' ? 'selected' : '' ?>>Precio: menor a mayor</option>
                            <option value="precio_desc" <?= $orden === 'precio_desc' ? 'selected' : '' ?>>Precio: mayor a menor</option>
                            <option value="nombre_asc" <?= $orden === 'nombre_asc' ? 'selected' : '' ?>>Nombre (A-Z)</option>
                            <option value="valoracion_desc" <?= $orden === 'valoracion_desc' ? 'selected' : '' ?>>Mejor valorados</option>
                        </select>
                    </div>
                    <div class="col-12 col-md-2">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" value="1" id="ofertas" name="ofertas" <?= $ofertas ? 'checked' : '' ?>>
                            <label class="form-check-label" for="ofertas">Solo ofertas</label>
                        </div>
                        <button type="submit" class="btn btn-dark w-100"><i class="bi bi-search me-1"></i>Aplicar</button>
                    </div>
                </form>

                <?php if ($hayFiltros): ?>
                    <div class="mt-3 small text-muted d-flex flex-wrap gap-2 align-items-center">
                        <span>Filtros activos:</span>
                        <?php if ($busqueda !== ''): ?><span class="badge text-bg-light border">Búsqueda: "<?= htmlspecialchars($busqueda) ?>"</span><?php endif; ?>
                        <?php if ($categoriaSeleccionada): ?><span class="badge text-bg-light border">Categoría: <?= htmlspecialchars($categoriaSeleccionada['nombre']) ?></span><?php endif; ?>
                        <?php if ($ofertas): ?><span class="badge text-bg-light border">Solo ofertas</span><?php endif; ?>
                        <?php if ($orden !== 'novedades'): ?><span class="badge text-bg-light border">Orden: <?= htmlspecialchars($orden) ?></span><?php endif; ?>
                        <a class="ms-auto text-decoration-none" href="index.php">Limpiar filtros</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- ================= LISTADO DE PRODUCTOS ================= -->
        <div class="d-flex justify-content-between align-items-center mb-4">
            <h3 class="fw-bolder mb-0">Nuestra colección</h3>
            <div class="text-muted small">
                <?php if ($totalProductos > 0): ?>
                    Mostrando <?= $offset + 1 ?>-<?= min($offset + count($productos), $totalProductos) ?> de <?= $totalProductos ?>
                <?php else: ?>
                    0 resultados
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($productos)): ?>
            <div class="alert alert-warning border-0 shadow-sm p-4">
                <h5 class="fw-bold mb-2"><i class="bi bi-search me-2"></i>No se han encontrado productos</h5>
                <p class="mb-3">No hay resultados para los filtros o la búsqueda seleccionada.</p>
                <div class="small text-muted mb-3">
                    Prueba a quitar algún filtro, buscar por otra palabra (por ejemplo, "sudadera" o "XAX-001") o volver a ver todas las categorías.
                </div>
                <a href="index.php" class="btn btn-outline-dark btn-sm">Ver todo el catálogo</a>
            </div>
        <?php else: ?>
            <div class="row gx-4 gx-lg-5 row-cols-2 row-cols-md-3 row-cols-xl-4 justify-content-center">
                <?php foreach ($productos as $producto): ?>
                    <?php
                        $esta_rebajado = !is_null($producto['precio_rebajado']) && (float)$producto['precio_rebajado'] > 0;
                        $estrellas = (int) round((float)($producto['valoracion'] ?? 0));
                        $foto = (!empty($producto['imagen']) && file_exists('assets/productos/' . $producto['imagen']))
                            ? 'assets/productos/' . $producto['imagen']
                            : 'https://dummyimage.com/450x300/dee2e6/6c757d.jpg';
                    ?>
                    <div class="col mb-5">
                        <div class="card h-100 shadow-sm">
                            <?php if ($esta_rebajado): ?>
                                <div class="badge bg-danger text-white position-absolute" style="top: 0.5rem; right: 0.5rem">Oferta</div>
                            <?php endif; ?>

                            <img class="card-img-top"
                                 src="<?= htmlspecialchars($foto) ?>"
                                 alt="<?= htmlspecialchars($producto['nombre']) ?>"
                                 style="height: 200px; object-fit: cover;" />

                            <div class="card-body p-4">
                                <div class="text-center">
                                    <?php if (!empty($producto['categoria_nombre'])): ?>
                                        <div class="small text-muted mb-1"><?= htmlspecialchars($producto['categoria_nombre']) ?></div>
                                    <?php endif; ?>
                                    <h5 class="fw-bolder"><?= htmlspecialchars($producto['nombre']) ?></h5>
                                    <div class="d-flex justify-content-center small text-warning mb-2">
                                        <?php
                                        for ($i = 1; $i <= 5; $i++) {
                                            echo ($i <= $estrellas) ? '<i class="bi-star-fill"></i>' : '<i class="bi-star"></i>';
                                        }
                                        ?>
                                    </div>
                                    <?php if ($esta_rebajado): ?>
                                        <span class="text-muted text-decoration-line-through me-1"><?= number_format((float)$producto['precio'], 2) ?> €</span>
                                        <span class="fw-bold"><?= number_format((float)$producto['precio_rebajado'], 2) ?> €</span>
                                    <?php else: ?>
                                        <span class="fw-bold"><?= number_format((float)$producto['precio'], 2) ?> €</span>
                                    <?php endif; ?>
                                    <?php if ((int) ($producto['stock'] ?? 0) <= 0): ?>
                                        <div class="small text-danger fw-bold mt-1"><i class="bi bi-x-octagon me-1"></i>Agotado</div>
                                    <?php elseif ((int) $producto['stock'] <= 5): ?>
                                        <div class="small text-warning fw-bold mt-1"><i class="bi bi-exclamation-circle me-1"></i>Últimas <?= (int) $producto['stock'] ?> unidades</div>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <div class="card-footer p-4 pt-0 border-top-0 bg-transparent">
                                <div class="text-center">
                                    <a class="btn btn-outline-dark mt-auto" href="index.php?p=informacion-producto&id=<?= (int)$producto['id'] ?>">Ver producto</a>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- ================= PAGINACIÓN ================= -->
            <?php if ($totalPaginas > 1): ?>
                <nav aria-label="Paginación de productos">
                    <ul class="pagination justify-content-center">
                        <?php
                            $prevDisabled = $paginaActual <= 1;
                            $nextDisabled = $paginaActual >= $totalPaginas;
                        ?>
                        <li class="page-item <?= $prevDisabled ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(url_catalogo(['pagina' => max(1, $paginaActual - 1)])) ?>" aria-label="Anterior">&laquo;</a>
                        </li>
                        <?php for ($i = 1; $i <= $totalPaginas; $i++): ?>
                            <li class="page-item <?= $i === $paginaActual ? 'active' : '' ?>">
                                <a class="page-link" href="<?= htmlspecialchars(url_catalogo(['pagina' => $i])) ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        <li class="page-item <?= $nextDisabled ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= htmlspecialchars(url_catalogo(['pagina' => min($totalPaginas, $paginaActual + 1)])) ?>" aria-label="Siguiente">&raquo;</a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>
