<?php
// Utilidad para la pasarela simulada (modo pruebas/sandbox).
// En un proyecto real, aquí irían credenciales y SDK del proveedor.

function pago_sim_secret(): string
{
    return 'xaxes_sandbox_secret_2026';
}

function pago_sim_firma(int $pedidoId, int $clienteId, string $total, string $referencia, string $resultado): string
{
    $data = $pedidoId . '|' . $clienteId . '|' . number_format((float) $total, 2, '.', '') . '|' . $referencia . '|' . $resultado;
    return hash_hmac('sha256', $data, pago_sim_secret());
}

function pago_sim_normalizar_resultado(string $resultado): string
{
    $resultado = strtolower(trim($resultado));
    return in_array($resultado, ['success', 'cancel', 'error'], true) ? $resultado : '';
}
