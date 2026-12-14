<?php
// Pasarela simulada (modo pruebas). No cobra dinero real.
// Muestra el pedido pendiente y permite simular éxito, cancelación o error.
session_start();
require_once 'conexion.php';
require_once 'pago-simulado.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php?p=checkout&checkout_error=login');
    exit;
}

$pedidoId = isset($_GET['pedido']) ? (int) $_GET['pedido'] : 0;
$clienteId = (int) $_SESSION['user_id'];
if ($pedidoId <= 0) {
    header('Location: index.php?p=checkout&checkout_error=servidor');
    exit;
}

$stmt = $conexion->prepare("SELECT id, cliente_id, estado, metodo_pago, pago_estado, pago_referencia, total, nombre_envio, apellidos_envio, email_envio
    FROM pedidos WHERE id = ? AND cliente_id = ? LIMIT 1");
$stmt->bind_param('ii', $pedidoId, $clienteId);
$stmt->execute();
$pedido = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$pedido) {
    http_response_code(404);
    echo 'Pedido no encontrado.';
    exit;
}

if (($pedido['pago_estado'] ?? '') !== 'pendiente' || ($pedido['estado'] ?? '') !== 'pendiente_pago') {
    header('Location: index.php?p=pago-resultado&pedido=' . $pedidoId . '&estado=' . urlencode((string)$pedido['pago_estado']));
    exit;
}

$referencia = (string) $pedido['pago_referencia'];
$total = number_format((float) $pedido['total'], 2, '.', '');
$firmaSuccess = pago_sim_firma($pedidoId, $clienteId, $total, $referencia, 'success');
$firmaCancel = pago_sim_firma($pedidoId, $clienteId, $total, $referencia, 'cancel');
$firmaError = pago_sim_firma($pedidoId, $clienteId, $total, $referencia, 'error');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pasarela de pago (Sandbox) - Tienda de los Xaxes</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css" rel="stylesheet" />
    <link href="css/styles.css" rel="stylesheet" />
</head>
<body class="bg-light">
    <div class="container py-5">
        <div class="row justify-content-center">
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex align-items-center gap-2 mb-3">
                            <span class="badge bg-warning text-dark">SANDBOX</span>
                            <span class="text-muted small">Pasarela simulada (sin dinero real)</span>
                        </div>
                        <h1 class="h3 fw-bolder mb-3">Confirmar pago del pedido #<?= (int) $pedido['id'] ?></h1>
                        <p class="text-muted">Esta pantalla simula la pasarela de pago en modo pruebas. El resultado se confirmará en el servidor y actualizará el pedido.</p>

                        <div class="border rounded p-3 bg-white mb-4">
                            <div class="row g-2 small">
                                <div class="col-md-6"><span class="text-muted">Cliente:</span> <strong><?= htmlspecialchars($pedido['nombre_envio'] . ' ' . $pedido['apellidos_envio']) ?></strong></div>
                                <div class="col-md-6"><span class="text-muted">Email:</span> <?= htmlspecialchars($pedido['email_envio']) ?></div>
                                <div class="col-md-6"><span class="text-muted">Método:</span> <?= htmlspecialchars($pedido['metodo_pago']) ?></div>
                                <div class="col-md-6"><span class="text-muted">Referencia pago:</span> <code><?= htmlspecialchars($referencia) ?></code></div>
                                <div class="col-md-6"><span class="text-muted">Estado pedido:</span> <?= htmlspecialchars($pedido['estado']) ?></div>
                                <div class="col-md-6"><span class="text-muted">Estado pago:</span> <?= htmlspecialchars($pedido['pago_estado']) ?></div>
                            </div>
                            <hr>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold">Total a pagar</span>
                                <span class="fs-4 fw-bold text-danger"><?= number_format((float)$pedido['total'], 2) ?> €</span>
                            </div>
                        </div>

                        <div class="alert alert-info small">
                            <i class="bi bi-info-circle me-1"></i>
                            Elige un resultado para simular la respuesta de la pasarela.
                        </div>

                        <div class="d-grid gap-2 d-md-flex">
                            <a class="btn btn-success btn-lg" href="confirmar-pago.php?pedido=<?= $pedidoId ?>&resultado=success&ref=<?= urlencode($referencia) ?>&firma=<?= urlencode($firmaSuccess) ?>">
                                <i class="bi bi-check-circle me-1"></i>Simular pago correcto
                            </a>
                            <a class="btn btn-outline-secondary btn-lg" href="confirmar-pago.php?pedido=<?= $pedidoId ?>&resultado=cancel&ref=<?= urlencode($referencia) ?>&firma=<?= urlencode($firmaCancel) ?>">
                                <i class="bi bi-x-circle me-1"></i>Cancelar pago
                            </a>
                            <a class="btn btn-outline-danger btn-lg" href="confirmar-pago.php?pedido=<?= $pedidoId ?>&resultado=error&ref=<?= urlencode($referencia) ?>&firma=<?= urlencode($firmaError) ?>">
                                <i class="bi bi-exclamation-triangle me-1"></i>Simular error
                            </a>
                        </div>

                        <div class="mt-4">
                            <a href="index.php?p=carrito" class="small text-decoration-none">Volver al carrito</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
