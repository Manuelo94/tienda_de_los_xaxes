<?php
// Controlador de acciones del panel de administración.
// Recibe los formularios por POST, ejecuta la operación en la base de datos
// y redirige al panel (patrón POST/Redirect/GET).
require_once 'conexion.php';

/**
 * Redirige al panel de administración con un aviso y detiene la ejecución.
 */
function volver_al_panel(string $tipo, string $codigo): void
{
    header('Location: index.php?p=admin&' . $tipo . '=' . urlencode($codigo), true, 303);
    exit;
}

$action = $_POST['action'] ?? '';

switch ($action) {
    case 'product_save':
        $id              = (int) ($_POST['id'] ?? 0);
        $nombre          = trim($_POST['nombre'] ?? '');
        $precio          = trim($_POST['precio'] ?? '');
        $precio_rebajado = trim($_POST['precio_rebajado'] ?? '');
        $descripcion     = trim($_POST['descripcion'] ?? '');

        // Validación básica
        if ($nombre === '' || !is_numeric($precio) || (float) $precio < 0) {
            volver_al_panel('error', 'datos');
        }

        $precio = (float) $precio;

        // Si no se indica precio rebajado (o es 0), guardamos NULL = sin rebaja
        $precio_rebajado = ($precio_rebajado !== '' && is_numeric($precio_rebajado) && (float) $precio_rebajado > 0)
            ? (float) $precio_rebajado
            : null;

        if ($id > 0) {
            // Actualización de un producto existente
            $sql = "UPDATE productos
                    SET nombre = ?, precio = ?, precio_rebajado = ?, descripcion = ?
                    WHERE id = ?";
            $stmt = $conexion->prepare($sql);
            if (!$stmt) {
                volver_al_panel('error', 'bd');
            }

            $stmt->bind_param("sddsi", $nombre, $precio, $precio_rebajado, $descripcion, $id);

            if (!$stmt->execute()) {
                volver_al_panel('error', 'bd');
            }

            $stmt->close();
            volver_al_panel('ok', 'actualizado');
        }

        // Alta de un nuevo producto
        $sql = "INSERT INTO productos (nombre, referencia, descripcion, precio, precio_rebajado)
                VALUES (?, ?, ?, ?, ?)";
        $stmt = $conexion->prepare($sql);
        if (!$stmt) {
            volver_al_panel('error', 'bd');
        }

        // Referencia temporal única: la definitiva se calcula con el ID recién creado
        $referencia_temporal = 'TMP-' . bin2hex(random_bytes(6));

        $stmt->bind_param("sssdd", $nombre, $referencia_temporal, $descripcion, $precio, $precio_rebajado);

        if (!$stmt->execute()) {
            volver_al_panel('error', 'bd');
        }

        $nuevo_id = $conexion->insert_id;
        $stmt->close();

        // Referencia definitiva con el mismo formato que el catálogo: XAX-009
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
            volver_al_panel('error', 'bd');
        }

        $stmt->close();
        volver_al_panel('ok', 'borrado');

    default:
        volver_al_panel('error', 'accion');
}
