<?php
// Validación/cálculo de cupones. Usa $conexion (mysqli).

function cupon_normalizar_codigo(string $codigo): string {
    return strtoupper(trim($codigo));
}

function cupon_buscar_por_codigo(mysqli $conexion, string $codigo): ?array {
    $codigo = cupon_normalizar_codigo($codigo);
    if ($codigo === '') return null;
    $stmt = $conexion->prepare("SELECT * FROM cupones WHERE codigo = ? LIMIT 1");
    if (!$stmt) return null;
    $stmt->bind_param('s', $codigo);
    $stmt->execute();
    $res = $stmt->get_result();
    $row = $res ? $res->fetch_assoc() : null;
    $stmt->close();
    return $row ?: null;
}

/**
 * Valida un cupón para un subtotal dado.
 * @return array{ok:bool,codigo:string,tipo?:string,valor?:float,minimo_compra?:float,descuento?:float,total?:float,mensaje:string}
 */
function cupon_validar_y_calcular(mysqli $conexion, string $codigo, float $subtotal): array {
    $codigo = cupon_normalizar_codigo($codigo);
    if ($codigo === '') {
        return ['ok' => false, 'codigo' => '', 'mensaje' => 'Introduce un código de cupón.'];
    }
    $cupon = cupon_buscar_por_codigo($conexion, $codigo);
    if (!$cupon) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'El cupón no existe.'];
    }

    $activo = (int)($cupon['activo'] ?? 0) === 1;
    $tipo = (string)($cupon['tipo'] ?? '');
    $valor = (float)($cupon['valor'] ?? 0);
    $minimo = (float)($cupon['minimo_compra'] ?? 0);
    $usosMax = $cupon['usos_maximos'];
    $usosActuales = (int)($cupon['usos_actuales'] ?? 0);
    $hoy = date('Y-m-d');
    $inicio = $cupon['fecha_inicio'] ?? null;
    $fin = $cupon['fecha_fin'] ?? null;

    if (!$activo) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'Este cupón no está activo.'];
    }
    if (!in_array($tipo, ['porcentaje', 'fijo'], true) || $valor <= 0) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'El cupón está mal configurado.'];
    }
    if ($tipo === 'porcentaje' && $valor > 100) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'El cupón está mal configurado.'];
    }
    if (!empty($inicio) && $hoy < $inicio) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'Este cupón aún no está vigente.'];
    }
    if (!empty($fin) && $hoy > $fin) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'Este cupón ha caducado.'];
    }
    if ($usosMax !== null && $usosMax !== '' && $usosActuales >= (int)$usosMax) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'Este cupón ha agotado sus usos.'];
    }
    if ($subtotal < $minimo) {
        return ['ok' => false, 'codigo' => $codigo, 'mensaje' => 'La compra mínima para este cupón es ' . number_format($minimo, 2) . ' €.'];
    }

    $descuento = $tipo === 'porcentaje' ? ($subtotal * ($valor / 100)) : $valor;
    $descuento = round(min($subtotal, max(0, $descuento)), 2);
    $total = round(max(0, $subtotal - $descuento), 2);

    $msg = $tipo === 'porcentaje'
        ? "Cupón aplicado: {$valor}% de descuento."
        : "Cupón aplicado: " . number_format($valor, 2) . " € de descuento.";

    return [
        'ok' => true,
        'codigo' => $codigo,
        'tipo' => $tipo,
        'valor' => $valor,
        'minimo_compra' => $minimo,
        'descuento' => $descuento,
        'subtotal' => round($subtotal, 2),
        'total' => $total,
        'mensaje' => $msg,
    ];
}
