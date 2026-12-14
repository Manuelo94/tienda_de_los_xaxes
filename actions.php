<?php
// Controlador de acciones del panel de administración.
// Recibe los formularios por POST, ejecuta la operación en la base de datos
// y redirige al panel (patrón POST/Redirect/GET).
session_start();
require_once 'conexion.php';
require_once 'stock-helper.php';

function volver_al_panel(string $tipo, string $codigo, array $extra = []): void
{
    $params = array_merge(['p' => 'admin', $tipo => $codigo], $extra);
    header('Location: index.php?' . http_build_query($params), true, 303);
    exit;
}

function requiere_admin(): void
{
    if (!isset($_SESSION['user_id']) || ($_SESSION['user_rol'] ?? '') !== 'admin') {
        header('Location: index.php?p=admin&admin_error=1', true, 303);
        exit;
    }
}

function slugify(string $text): string
{
    $text = trim(mb_strtolower($text, 'UTF-8'));
    $map = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'];
    $text = strtr($text, $map);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    $text = trim((string) $text, '-');
    return $text !== '' ? substr($text, 0, 100) : 'categoria';
}

function slug_unico_categoria(mysqli $conexion, string $baseSlug, int $ignorarId = 0): string
{
    $slug = $baseSlug;
    $n = 2;
    while (true) {
        if ($ignorarId > 0) {
            $stmt = $conexion->prepare("SELECT id FROM categorias WHERE slug = ? AND id <> ? LIMIT 1");
            $stmt->bind_param('si', $slug, $ignorarId);
        } else {
            $stmt = $conexion->prepare("SELECT id FROM categorias WHERE slug = ? LIMIT 1");
            $stmt->bind_param('s', $slug);
        }
        $stmt->execute();
        $existe = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$existe) {
            return $slug;
        }
        $sufijo = '-' . $n;
        $slug = substr($baseSlug, 0, max(1, 100 - strlen($sufijo))) . $sufijo;
        $n++;
    }
}

function categoria_existe(mysqli $conexion, int $categoriaId): bool
{
    $stmt = $conexion->prepare("SELECT id FROM categorias WHERE id = ? LIMIT 1");
    if (!$stmt) return false;
    $stmt->bind_param('i', $categoriaId);
    $stmt->execute();
    $ok = (bool) $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return $ok;
}

function normalizar_codigo_cupon(string $codigo): string
{
    $codigo = strtoupper(trim($codigo));
    $codigo = preg_replace('/[^A-Z0-9_-]/', '', $codigo);
    return substr((string) $codigo, 0, 50);
}

requiere_admin();
$action = $_POST['action'] ?? '';

switch ($action) {
    case 'product_save':
        $id              = (int) ($_POST['id'] ?? 0);
        $nombre          = trim($_POST['nombre'] ?? '');
        $precio          = trim($_POST['precio'] ?? '');
        $precio_rebajado = trim($_POST['precio_rebajado'] ?? '');
        $descripcion     = trim($_POST['descripcion'] ?? '');
        $categoriaId     = (int) ($_POST['categoria_id'] ?? 0);
        $categoriaIdDb   = $categoriaId > 0 ? $categoriaId : null;
        $stockRaw        = trim((string) ($_POST['stock'] ?? '0'));

        if ($nombre === '' || !is_numeric($precio) || (float) $precio < 0) {
            volver_al_panel('error', 'datos', $id > 0 ? ['edit' => $id] : []);
        }
        if ($stockRaw === '' || !ctype_digit($stockRaw) || (int) $stockRaw > 999999) {
            volver_al_panel('error', 'datos', $id > 0 ? ['edit' => $id] : []);
        }
        $stock = (int) $stockRaw;
        if ($categoriaIdDb !== null && !categoria_existe($conexion, $categoriaIdDb)) {
            volver_al_panel('error', 'categoria_no_existe', $id > 0 ? ['edit' => $id] : []);
        }

        $precio = (float) $precio;
        $precio_rebajado = ($precio_rebajado !== '' && is_numeric($precio_rebajado) && (float) $precio_rebajado > 0)
            ? (float) $precio_rebajado
            : null;
        if ($precio_rebajado !== null && $precio_rebajado >= $precio) {
            volver_al_panel('error', 'datos', $id > 0 ? ['edit' => $id] : []);
        }

        if ($id > 0) {
            $sql = "UPDATE productos
                    SET nombre = ?, precio = ?, precio_rebajado = ?, descripcion = ?, categoria_id = ?, stock = ?
                    WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            if (!$stmt) {
                volver_al_panel('error', 'bd', ['edit' => $id]);
            }
            $stmt->bind_param("sddsiii", $nombre, $precio, $precio_rebajado, $descripcion, $categoriaIdDb, $stock, $id);
            if (!$stmt->execute()) {
                $stmt->close();
                volver_al_panel('error', 'bd', ['edit' => $id]);
            }
            $stmt->close();
            volver_al_panel('ok', 'actualizado');
        }

        $sql = "INSERT INTO productos (nombre, referencia, descripcion, precio, precio_rebajado, categoria_id, stock)
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            volver_al_panel('error', 'bd');
        }
        $referencia_temporal = 'TMP-' . bin2hex(random_bytes(6));
        $stmt->bind_param("sssddii", $nombre, $referencia_temporal, $descripcion, $precio, $precio_rebajado, $categoriaIdDb, $stock);
        if (!$stmt->execute()) {
            $stmt->close();
            volver_al_panel('error', 'bd');
        }
        $nuevo_id = $conexion->insert_id;
        $stmt->close();

        $referencia = 'XAX-' . str_pad((string) $nuevo_id, 3, '0', STR_PAD_LEFT);
        $update = $conexion->prepare("UPDATE productos SET referencia = ? WHERE id = ?");
        if ($update) {
            $update->bind_param("si", $referencia, $nuevo_id);
            $update->execute();
            $update->close();
        }
        volver_al_panel('ok', 'creado');

    case 'product_delete':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            volver_al_panel('error', 'datos');
        }
        $stmt = $conexion->prepare("DELETE FROM productos WHERE id = ?");
        if (!$stmt) {
            volver_al_panel('error', 'bd');
        }
        $stmt->bind_param("i", $id);
        if (!$stmt->execute()) {
            $stmt->close();
            volver_al_panel('error', 'bd');
        }
        $stmt->close();
        volver_al_panel('ok', 'borrado');

    case 'stock_replenish':
        // Reposición de stock: se suman unidades al producto indicado.
        $id = (int) ($_POST['id'] ?? 0);
        $cantidad = (int) ($_POST['cantidad'] ?? 0);
        if ($id <= 0 || $cantidad < 1 || $cantidad > 9999) {
            volver_al_panel('stock_error', 'datos');
        }

        $stmtNombre = $conexion->prepare("SELECT nombre FROM productos WHERE id = ? LIMIT 1");
        if (!$stmtNombre) {
            volver_al_panel('stock_error', 'bd');
        }
        $stmtNombre->bind_param('i', $id);
        $stmtNombre->execute();
        $filaNombre = $stmtNombre->get_result()->fetch_assoc();
        $stmtNombre->close();
        if (!$filaNombre) {
            volver_al_panel('stock_error', 'producto_no_encontrado');
        }

        $stmt = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
        if (!$stmt) {
            volver_al_panel('stock_error', 'bd');
        }
        $stmt->bind_param('ii', $cantidad, $id);
        if (!$stmt->execute()) {
            $stmt->close();
            volver_al_panel('stock_error', 'bd');
        }
        $stmt->close();
        volver_al_panel('stock_ok', 'repuesto', ['producto' => $filaNombre['nombre'], 'unidades' => $cantidad]);

    case 'category_save':
        $id = (int) ($_POST['id'] ?? 0);
        $nombre = trim((string) ($_POST['nombre'] ?? ''));
        if ($nombre === '' || mb_strlen($nombre) > 100) {
            volver_al_panel('cat_error', 'datos', $id > 0 ? ['edit_cat' => $id] : []);
        }
        $slug = slug_unico_categoria($conexion, slugify($nombre), $id);

        if ($id > 0) {
            $stmt = $conexion->prepare("UPDATE categorias SET nombre = ?, slug = ? WHERE id = ?");
            if (!$stmt) {
                volver_al_panel('cat_error', 'bd', ['edit_cat' => $id]);
            }
            $stmt->bind_param('ssi', $nombre, $slug, $id);
            if (!$stmt->execute()) {
                $stmt->close();
                volver_al_panel('cat_error', 'bd', ['edit_cat' => $id]);
            }
            $stmt->close();
            volver_al_panel('cat_ok', 'actualizada', ['edit_cat' => $id]);
        }

        $stmt = $conexion->prepare("INSERT INTO categorias (nombre, slug) VALUES (?, ?)");
        if (!$stmt) {
            volver_al_panel('cat_error', 'bd');
        }
        $stmt->bind_param('ss', $nombre, $slug);
        if (!$stmt->execute()) {
            $codigo = ($conexion->errno === 1062) ? 'duplicada' : 'bd';
            $stmt->close();
            volver_al_panel('cat_error', $codigo);
        }
        $stmt->close();
        volver_al_panel('cat_ok', 'creada');

    case 'category_delete':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            volver_al_panel('cat_error', 'datos');
        }

        $stmtCount = $conexion->prepare("SELECT COUNT(*) AS total FROM productos WHERE categoria_id = ?");
        if (!$stmtCount) {
            volver_al_panel('cat_error', 'bd');
        }
        $stmtCount->bind_param('i', $id);
        $stmtCount->execute();
        $rowCount = $stmtCount->get_result()->fetch_assoc();
        $stmtCount->close();
        $totalProductos = (int) ($rowCount['total'] ?? 0);

        if ($totalProductos > 0) {
            volver_al_panel('cat_error', 'tiene_productos', ['cat_total' => $totalProductos, 'cat_id' => $id]);
        }

        $stmt = $conexion->prepare("DELETE FROM categorias WHERE id = ?");
        if (!$stmt) {
            volver_al_panel('cat_error', 'bd');
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            volver_al_panel('cat_error', 'bd');
        }
        $stmt->close();
        volver_al_panel('cat_ok', 'eliminada');

    case 'category_detach_products':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) {
            volver_al_panel('cat_error', 'datos');
        }
        $stmt = $conexion->prepare("UPDATE productos SET categoria_id = NULL WHERE categoria_id = ?");
        if (!$stmt) {
            volver_al_panel('cat_error', 'bd', ['cat_id' => $id]);
        }
        $stmt->bind_param('i', $id);
        if (!$stmt->execute()) {
            $stmt->close();
            volver_al_panel('cat_error', 'bd', ['cat_id' => $id]);
        }
        $afectados = $stmt->affected_rows;
        $stmt->close();
        volver_al_panel('cat_ok', 'desasignada', ['cat_id' => $id, 'cat_total' => $afectados]);

    case 'coupon_save':
        $id = (int) ($_POST['id'] ?? 0);
        $codigo = normalizar_codigo_cupon((string) ($_POST['codigo'] ?? ''));
        $tipo = (string) ($_POST['tipo'] ?? 'porcentaje');
        $valor = (float) ($_POST['valor'] ?? 0);
        $minimo = (float) ($_POST['minimo_compra'] ?? 0);
        $fechaInicio = trim((string) ($_POST['fecha_inicio'] ?? ''));
        $fechaFin = trim((string) ($_POST['fecha_fin'] ?? ''));
        $usosMaximosRaw = trim((string) ($_POST['usos_maximos'] ?? ''));
        $activo = isset($_POST['activo']) ? 1 : 0;

        $tiposPermitidos = ['porcentaje', 'fijo'];
        if ($codigo === '' || !in_array($tipo, $tiposPermitidos, true) || $valor <= 0 || $minimo < 0) {
            volver_al_panel('coupon_error', 'datos', $id > 0 ? ['edit_coupon' => $id] : []);
        }
        if ($tipo === 'porcentaje' && $valor > 100) {
            volver_al_panel('coupon_error', 'datos', $id > 0 ? ['edit_coupon' => $id] : []);
        }
        $fechaInicioDb = $fechaInicio !== '' ? $fechaInicio : null;
        $fechaFinDb = $fechaFin !== '' ? $fechaFin : null;
        if ($fechaInicioDb && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaInicioDb)) $fechaInicioDb = null;
        if ($fechaFinDb && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaFinDb)) $fechaFinDb = null;
        if ($fechaInicioDb && $fechaFinDb && $fechaFinDb < $fechaInicioDb) {
            volver_al_panel('coupon_error', 'fechas', $id > 0 ? ['edit_coupon' => $id] : []);
        }
        $usosMaximos = null;
        if ($usosMaximosRaw !== '') {
            $usosMaximos = (int) $usosMaximosRaw;
            if ($usosMaximos < 1) {
                volver_al_panel('coupon_error', 'datos', $id > 0 ? ['edit_coupon' => $id] : []);
            }
        }

        if ($id > 0) {
            $stmt = $conexion->prepare("UPDATE cupones SET codigo=?, tipo=?, valor=?, minimo_compra=?, fecha_inicio=?, fecha_fin=?, usos_maximos=?, activo=? WHERE id=?");
            if (!$stmt) volver_al_panel('coupon_error', 'bd', ['edit_coupon' => $id]);
            $stmt->bind_param('ssddsssii', $codigo, $tipo, $valor, $minimo, $fechaInicioDb, $fechaFinDb, $usosMaximos, $activo, $id);
            if (!$stmt->execute()) {
                $err = ($conexion->errno === 1062) ? 'duplicado' : 'bd';
                $stmt->close();
                volver_al_panel('coupon_error', $err, ['edit_coupon' => $id]);
            }
            $stmt->close();
            volver_al_panel('coupon_ok', 'actualizado', ['edit_coupon' => $id]);
        }

        $stmt = $conexion->prepare("INSERT INTO cupones (codigo,tipo,valor,minimo_compra,fecha_inicio,fecha_fin,usos_maximos,activo) VALUES (?,?,?,?,?,?,?,?)");
        if (!$stmt) volver_al_panel('coupon_error', 'bd');
        $stmt->bind_param('ssddsssi', $codigo, $tipo, $valor, $minimo, $fechaInicioDb, $fechaFinDb, $usosMaximos, $activo);
        if (!$stmt->execute()) {
            $err = ($conexion->errno === 1062) ? 'duplicado' : 'bd';
            $stmt->close();
            volver_al_panel('coupon_error', $err);
        }
        $stmt->close();
        volver_al_panel('coupon_ok', 'creado');

    case 'coupon_toggle':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) volver_al_panel('coupon_error', 'datos');
        $stmt = $conexion->prepare("UPDATE cupones SET activo = IF(activo=1,0,1) WHERE id=?");
        if (!$stmt) volver_al_panel('coupon_error', 'bd');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        volver_al_panel('coupon_ok', 'actualizado');

    case 'coupon_delete':
        $id = (int) ($_POST['id'] ?? 0);
        if ($id <= 0) volver_al_panel('coupon_error', 'datos');
        $stmt = $conexion->prepare("DELETE FROM cupones WHERE id=?");
        if (!$stmt) volver_al_panel('coupon_error', 'bd');
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $stmt->close();
        volver_al_panel('coupon_ok', 'eliminado');

    case 'order_status_update':
        $pedidoId = (int) ($_POST['pedido_id'] ?? 0);
        $nuevoEstado = trim((string) ($_POST['estado'] ?? ''));
        $estadosPermitidos = ['pendiente_pago', 'confirmado', 'enviado', 'entregado', 'cancelado', 'pago_error'];
        $transiciones = [
            'pendiente_pago' => ['confirmado', 'cancelado', 'pago_error'],
            'confirmado'     => ['enviado', 'cancelado'],
            'enviado'        => ['entregado'],
            'entregado'      => [],
            'cancelado'      => [],
            'pago_error'     => ['cancelado'],
        ];

        if ($pedidoId <= 0 || !in_array($nuevoEstado, $estadosPermitidos, true)) {
            volver_al_panel('order_error', 'estado_invalido', ['pedido' => $pedidoId]);
        }

        $stmt = $conexion->prepare("SELECT id, estado FROM pedidos WHERE id = ? LIMIT 1");
        if (!$stmt) {
            volver_al_panel('order_error', 'bd', ['pedido' => $pedidoId]);
        }
        $stmt->bind_param('i', $pedidoId);
        $stmt->execute();
        $pedido = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$pedido) {
            volver_al_panel('order_error', 'pedido_no_encontrado');
        }

        $estadoActual = (string) $pedido['estado'];
        if (!isset($transiciones[$estadoActual])) {
            if ($estadoActual === $nuevoEstado) {
                volver_al_panel('order_ok', 'sin_cambios', ['pedido' => $pedidoId]);
            }
        } else {
            if ($estadoActual === $nuevoEstado) {
                volver_al_panel('order_ok', 'sin_cambios', ['pedido' => $pedidoId]);
            }
            if (!in_array($nuevoEstado, $transiciones[$estadoActual], true)) {
                volver_al_panel('order_error', 'transicion_no_permitida', ['pedido' => $pedidoId]);
            }
        }

        $upd = $conexion->prepare("UPDATE pedidos SET estado = ? WHERE id = ?");
        if (!$upd) {
            volver_al_panel('order_error', 'bd', ['pedido' => $pedidoId]);
        }
        $upd->bind_param('si', $nuevoEstado, $pedidoId);
        if (!$upd->execute()) {
            $upd->close();
            volver_al_panel('order_error', 'bd', ['pedido' => $pedidoId]);
        }
        $upd->close();

        // Cancelar un pedido pendiente libera las unidades que se reservaron.
        if ($nuevoEstado === 'cancelado') {
            stock_devolver_pedido($conexion, $pedidoId);
        }
        volver_al_panel('order_ok', 'estado_actualizado', ['pedido' => $pedidoId]);

    default:
        volver_al_panel('error', 'accion');
}
