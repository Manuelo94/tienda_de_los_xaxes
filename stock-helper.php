<?php
// Gestión centralizada de la devolución de stock.
// La reserva se descuenta al crear el pedido en procesar-checkout.php;
// aquí se devuelve solo si el pedido no llega a pagarse o se cancela.
// El flag pedidos.stock_devuelto evita sumar dos veces las mismas unidades.

function stock_devolver_pedido(mysqli $conexion, int $pedidoId, bool $transaccionPropia = true): bool
{
    if ($pedidoId <= 0) {
        return false;
    }

    if ($transaccionPropia) {
        $conexion->begin_transaction();
    }

    try {
        // Marcar primero: solo el pedido que todavía no se ha devuelto pasa.
        $marca = $conexion->prepare("UPDATE pedidos SET stock_devuelto = 1 WHERE id = ? AND stock_devuelto = 0");
        if (!$marca) {
            throw new Exception('prepare_marca');
        }
        $marca->bind_param('i', $pedidoId);
        $marca->execute();
        $marcadas = $marca->affected_rows;
        $marca->close();

        if ($marcadas > 0) {
            $stmt = $conexion->prepare("SELECT producto_id, SUM(cantidad) AS unidades
                FROM lineas_pedido WHERE pedido_id = ? GROUP BY producto_id");
            if (!$stmt) {
                throw new Exception('prepare_lineas');
            }
            $stmt->bind_param('i', $pedidoId);
            $stmt->execute();
            $res = $stmt->get_result();
            $unidades = [];
            while ($fila = $res->fetch_assoc()) {
                $unidades[(int) $fila['producto_id']] = (int) $fila['unidades'];
            }
            $stmt->close();

            $devolucion = $conexion->prepare("UPDATE productos SET stock = stock + ? WHERE id = ?");
            if (!$devolucion) {
                throw new Exception('prepare_devolucion');
            }
            foreach ($unidades as $productoId => $cantidad) {
                if ($cantidad <= 0) {
                    continue;
                }
                $devolucion->bind_param('ii', $cantidad, $productoId);
                if (!$devolucion->execute()) {
                    $devolucion->close();
                    throw new Exception('exec_devolucion');
                }
            }
            $devolucion->close();
        }

        if ($transaccionPropia) {
            $conexion->commit();
        }
        return true;
    } catch (Throwable $e) {
        if ($transaccionPropia) {
            $conexion->rollback();
        }
        return false;
    }
}
