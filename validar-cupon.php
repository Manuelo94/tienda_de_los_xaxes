<?php
// Endpoint AJAX para validar cupón en checkout (cálculo orientativo; el servidor recalcula en procesar-checkout).
session_start();
header('Content-Type: application/json; charset=utf-8');
require_once 'conexion.php';
require_once 'coupon-helper.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'mensaje' => 'Método no permitido.']);
    exit;
}

$codigo = cupon_normalizar_codigo((string)($_POST['codigo'] ?? ''));
$subtotal = (float)($_POST['subtotal'] ?? 0);
if ($subtotal < 0) $subtotal = 0;

$result = cupon_validar_y_calcular($conexion, $codigo, $subtotal);
// No exponemos datos sensibles, solo lo necesario para UI
echo json_encode([
    'ok' => $result['ok'],
    'codigo' => $result['codigo'],
    'descuento' => $result['descuento'] ?? 0,
    'total' => $result['total'] ?? round($subtotal, 2),
    'subtotal' => $result['subtotal'] ?? round($subtotal, 2),
    'mensaje' => $result['mensaje'],
    'tipo' => $result['tipo'] ?? null,
    'valor' => $result['valor'] ?? null,
]);
