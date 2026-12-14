<?php
// Endpoint de retorno de la pasarela simulada.
// Comprueba el resultado en servidor (firma + pedido + importe + estado) y actualiza el pedido.
session_start();
require_once 'conexion.php';
require_once 'pago-simulado.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?p=checkout&checkout_error=login');
    exit;
}

$pedidoId = isset($_GET['pedido']) ? (int) $_GET['pedido'] : 0;
$resultado = pago_sim_normalizar_resultado((string) ($_GET['resultado'] ?? ''));
$ref = trim((string) ($_GET['ref'] ?? ''));
$firma = trim((string) ($_GET['firma'] ?? ''));
$clienteId = (int) $_SESSION['user_id'];

if ($pedidoId <= 0 || $resultado === '' || $ref === '' || $firma === '') {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=error&motivo=datos_invalidos');
    exit;
}

$stmt = $conexion->prepare("SELECT id, cliente_id, estado, total, pago_estado, pago_referencia FROM pedidos WHERE id = ? AND cliente_id = ? LIMIT 1");
if (!$stmt) {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=error&motivo=servidor');
    exit;
}
$stmt->bind_param('ii', $pedidoId, $clienteId);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pedido) {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=error&motivo=pedido_no_encontrado');
    exit;
}

// Si ya estaba procesado, mostramos el estado real guardado.
if (($pedido['pago_estado'] ?? '') !== 'pendiente' || ($pedido['estado'] ?? '') !== 'pendiente_pago') {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=' . urlencode((string) $pedido['pago_estado']));
    exit;
}

// Comprobación server-side de la "respuesta" de pasarela
$totalFmt = number_format((float) $pedido['total'], 2, '.', '');
$firmaEsperada = pago_sim_firma($pedidoId, $clienteId, $totalFmt, (string) $pedido['pago_referencia'], $resultado);
$referenciaCoincide = hash_equals((string) $pedido['pago_referencia'], $ref);
$firmaCoincide = hash_equals($firmaEsperada, $firma);

if (!$referenciaCoincide || !$firmaCoincide) {
    $upd = $conexion->prepare("UPDATE pedidos SET pago_estado='error', estado='pago_error', pago_mensaje='Firma o referencia de pago inválida (verificación servidor fallida).' WHERE id=? AND cliente_id=? AND pago_estado='pendiente'");
    if ($upd) {
        $upd->bind_param('ii', $pedidoId, $clienteId);
        $upd->execute();
        $upd->close();
    }
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=error&motivo=firma_invalida');
    exit;
}

if ($resultado === 'success') {
    $nuevoPagoEstado = 'pagado';
    $nuevoEstadoPedido = 'confirmado';
    $mensaje = 'Pago confirmado por la pasarela simulada (sandbox).';
    $redirectEstado = 'success';
} elseif ($resultado === 'cancel') {
    $nuevoPagoEstado = 'cancelado';
    $nuevoEstadoPedido = 'cancelado';
    $mensaje = 'Pago cancelado por el usuario en la pasarela simulada.';
    $redirectEstado = 'cancel';
} else {
    $nuevoPagoEstado = 'error';
    $nuevoEstadoPedido = 'pago_error';
    $mensaje = 'La pasarela simulada devolvió un error en el pago.';
    $redirectEstado = 'error';
}

$upd = $conexion->prepare("UPDATE pedidos SET pago_estado = ?, estado = ?, pago_mensaje = ? WHERE id = ? AND cliente_id = ? AND pago_estado = 'pendiente'");
if (!$upd) {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=error&motivo=servidor');
    exit;
}
$upd->bind_param('sssii', $nuevoPagoEstado, $nuevoEstadoPedido, $mensaje, $pedidoId, $clienteId);
$upd->execute();
$upd->close();

header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=' . $redirectEstado);
exit;
