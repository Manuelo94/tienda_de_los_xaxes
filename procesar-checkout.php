<?php
// Procesa el checkout: valida datos/carrito, recalcula importes desde BD, aplica cupón (servidor),
// crea pedido pendiente de pago y redirige a una pasarela simulada en modo pruebas.
session_start();
require_once 'conexion.php';
require_once 'coupon-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?p=checkout');
    exit;
}

function checkout_error(string $codigo): void
{
    header('Location: index.php?p=checkout&checkout_error=' . urlencode($codigo));
    exit;
}

if (!isset($_SESSION['user_id'])) {
    checkout_error('login');
}

$clienteId = (int) $_SESSION['user_id'];
$nombre = trim((string) ($_POST['nombre'] ?? ''));
$apellidos = trim((string) ($_POST['apellidos'] ?? ''));
$email = trim((string) ($_POST['email'] ?? ''));
$direccion = trim((string) ($_POST['direccion'] ?? ''));
$cp = trim((string) ($_POST['cp'] ?? ''));
$ciudad = trim((string) ($_POST['ciudad'] ?? ''));
$telefono = trim((string) ($_POST['telefono'] ?? ''));
$metodoPago = (string) ($_POST['metodo_pago'] ?? 'tarjeta');
$carritoJson = (string) ($_POST['carrito_json'] ?? '');
$codigoCupon = cupon_normalizar_codigo((string) ($_POST['codigo_cupon'] ?? ''));

$metodosPermitidos = ['tarjeta', 'bizum', 'paypal'];
if (!in_array($metodoPago, $metodosPermitidos, true)) {
    checkout_error('pago');
}

if ($nombre === '' || $apellidos === '' || $direccion === '' || $ciudad === '' || $telefono === '') {
    checkout_error('datos');
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    checkout_error('email');
}
if (!preg_match('/^[0-9]{5}$/', $cp)) {
    checkout_error('cp');
}
if (!preg_match('/^[0-9+\s]{9,15}$/', $telefono)) {
    checkout_error('telefono');
}

$carrito = json_decode($carritoJson, true);
if (!is_array($carrito) || empty($carrito)) {
    checkout_error('carrito_vacio');
}

$tallasPermitidas = ['S', 'M', 'L', 'XL', 'UNICA'];
$items = [];
foreach ($carrito as $clave => $cantidad) {
    if (!is_string($clave) || !preg_match('/^(\d+)-([A-Za-z0-9]+)$/', $clave, $m)) {
        checkout_error('carrito_invalido');
    }
    $productoId = (int) $m[1];
    $talla = strtoupper($m[2]);
    $cantidad = (int) $cantidad;
    if ($productoId <= 0 || !in_array($talla, $tallasPermitidas, true) || $cantidad < 1 || $cantidad > 10) {
        checkout_error('carrito_invalido');
    }
    $key = $productoId . '-' . $talla;
    if (!isset($items[$key])) {
        $items[$key] = ['producto_id' => $productoId, 'talla' => $talla, 'cantidad' => 0];
    }
    $items[$key]['cantidad'] += $cantidad;
    if ($items[$key]['cantidad'] > 10) {
        checkout_error('carrito_invalido');
    }
}

if (empty($items)) {
    checkout_error('carrito_vacio');
}

// Validar cliente
$stmtUser = $conexion->prepare('SELECT id FROM usuarios WHERE id = ? LIMIT 1');
if (!$stmtUser) {
    checkout_error('servidor');
}
$stmtUser->bind_param('i', $clienteId);
$stmtUser->execute();
$userRes = $stmtUser->get_result();
$usuario = $userRes ? $userRes->fetch_assoc() : null;
$stmtUser->close();
if (!$usuario) {
    checkout_error('login');
}

// Recalcular importes desde BD
$ids = array_values(array_unique(array_map(fn($i) => (int) $i['producto_id'], $items)));
$placeholders = implode(',', array_fill(0, count($ids), '?'));
$typesIds = str_repeat('i', count($ids));
$sqlProd = "SELECT id, nombre, precio, precio_rebajado FROM productos WHERE id IN ($placeholders)";
$stmtProd = $conexion->prepare($sqlProd);
if (!$stmtProd) {
    checkout_error('servidor');
}
$stmtProd->bind_param($typesIds, ...$ids);
$stmtProd->execute();
$resProd = $stmtProd->get_result();
$productosDb = [];
while ($row = $resProd->fetch_assoc()) {
    $productosDb[(int) $row['id']] = $row;
}
$stmtProd->close();

$lineas = [];
$subtotalPedido = 0.0;
foreach ($items as $item) {
    $pid = (int) $item['producto_id'];
    if (!isset($productosDb[$pid])) {
        checkout_error('producto_no_existe');
    }
    $p = $productosDb[$pid];
    $precioUnitario = (!is_null($p['precio_rebajado']) && (float) $p['precio_rebajado'] > 0)
        ? (float) $p['precio_rebajado']
        : (float) $p['precio'];
    $cantidad = (int) $item['cantidad'];
    $subtotal = round($precioUnitario * $cantidad, 2);
    $subtotalPedido += $subtotal;
    $lineas[] = [
        'producto_id' => $pid,
        'nombre_producto' => (string) $p['nombre'],
        'talla' => $item['talla'],
        'cantidad' => $cantidad,
        'precio_unitario' => $precioUnitario,
        'subtotal' => $subtotal,
    ];
}
$subtotalPedido = round($subtotalPedido, 2);
if ($subtotalPedido <= 0 || empty($lineas)) {
    checkout_error('carrito_vacio');
}

// Cupón (validación server-side). Si viene código, debe ser válido.
$descuentoCupon = 0.0;
$cuponCodigoAplicado = null;
if ($codigoCupon !== '') {
    $cuponRes = cupon_validar_y_calcular($conexion, $codigoCupon, $subtotalPedido);
    if (!$cuponRes['ok']) {
        checkout_error('cupon');
    }
    $descuentoCupon = (float) $cuponRes['descuento'];
    $cuponCodigoAplicado = $cuponRes['codigo'];
}
$total = round(max(0, $subtotalPedido - $descuentoCupon), 2);
if ($total <= 0 && $subtotalPedido > 0) {
    $total = 0.00; // cupón 100%: permitido
}

$conexion->begin_transaction();
try {
    $estado = 'pendiente_pago';
    $pagoEstado = 'pendiente';
    $pagoReferencia = 'SIM-' . strtoupper(bin2hex(random_bytes(5)));
    $pagoMensaje = 'Pedido creado. Pendiente de confirmación en pasarela (sandbox).';

    $stmtPedido = $conexion->prepare("INSERT INTO pedidos
        (cliente_id, estado, metodo_pago, pago_estado, pago_referencia, pago_mensaje, nombre_envio, apellidos_envio, email_envio, direccion_envio, cp_envio, ciudad_envio, telefono_envio, subtotal_pedido, descuento_cupon, cupon_codigo, total)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmtPedido) {
        throw new Exception('prepare_pedido');
    }
    $stmtPedido->bind_param(
        'issssssssssssddsd',
        $clienteId,
        $estado,
        $metodoPago,
        $pagoEstado,
        $pagoReferencia,
        $pagoMensaje,
        $nombre,
        $apellidos,
        $email,
        $direccion,
        $cp,
        $ciudad,
        $telefono,
        $subtotalPedido,
        $descuentoCupon,
        $cuponCodigoAplicado,
        $total
    );
    if (!$stmtPedido->execute()) {
        throw new Exception('exec_pedido');
    }
    $pedidoId = (int) $conexion->insert_id;
    $stmtPedido->close();

    $stmtLinea = $conexion->prepare("INSERT INTO lineas_pedido
        (pedido_id, producto_id, nombre_producto, talla, cantidad, precio_unitario, subtotal)
        VALUES (?, ?, ?, ?, ?, ?, ?)");
    if (!$stmtLinea) {
        throw new Exception('prepare_linea');
    }

    foreach ($lineas as $l) {
        $pedidoIdLocal = $pedidoId;
        $productoId = $l['producto_id'];
        $nombreProducto = $l['nombre_producto'];
        $talla = $l['talla'];
        $cantidad = $l['cantidad'];
        $precioUnitario = $l['precio_unitario'];
        $subtotal = $l['subtotal'];
        $stmtLinea->bind_param('iissidd', $pedidoIdLocal, $productoId, $nombreProducto, $talla, $cantidad, $precioUnitario, $subtotal);
        if (!$stmtLinea->execute()) {
            throw new Exception('exec_linea');
        }
    }
    $stmtLinea->close();

    $conexion->commit();

    // Redirige a la pasarela simulada (modo pruebas)
    header('Location: pasarela-sim.php?pedido=' . $pedidoId);
    exit;
} catch (Throwable $e) {
    $conexion->rollback();
    checkout_error('servidor');
}
