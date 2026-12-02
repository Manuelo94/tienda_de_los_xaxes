<?php
// Vista del panel de administración de productos.
// Se incluye desde index.php, que ya ha creado $conexion y ha definido $edit.

$edit = isset($edit) ? (int) $edit : 0;

// Listado de todos los productos
$resultado = $conexion->query(
    "SELECT id, referencia, nombre, precio, precio_rebajado, descripcion, valoracion
     FROM productos ORDER BY id"
);

if (!$resultado) {
    echo '<div class="container py-5"><div class="alert alert-danger">'
        . 'Error al consultar productos: ' . htmlspecialchars($conexion->error)
        . '</div></div>';
    return;
}

$productos = $resultado->fetch_all(MYSQLI_ASSOC);

// Si llega ?edit=ID, cargamos ese producto para el formulario
$produedit = [];
$avisoProducto = '';
if ($edit > 0) {
    $stmt = $conexion->prepare("SELECT * FROM productos WHERE id = ?");
    $stmt->bind_param("i", $edit);
    $stmt->execute();
    $produedit = $stmt->get_result()->fetch_assoc() ?: [];
    $stmt->close();

    if (!$produedit) {
        $edit = 0; // El ID no existe: mostramos el formulario de alta
        $avisoProducto = 'El producto que intentas editar no existe.';
    }
}

// Mensajes de resultado que llegan desde actions.php
$mensajes_ok = [
    'creado'       => 'Producto creado correctamente.',
    'actualizado'  => 'Producto actualizado correctamente.',
    'borrado'      => 'Producto eliminado correctamente.',
];
$mensajes_error = [
    'datos'  => 'Revisa los datos: el nombre es obligatorio y el precio debe ser un número válido.',
    'bd'     => 'No se pudo completar la operación en la base de datos.',
    'accion' => 'Acción no reconocida.',
];

$ok    = $_GET['ok'] ?? '';
$error = $_GET['error'] ?? '';
?>
<!-- Administración de productos -->
<section class="py-5 bg-light">
    <div class="container px-4 px-lg-5 mt-5">

        <?php if (isset($mensajes_ok[$ok])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle-fill me-1"></i>
                <?= htmlspecialchars($mensajes_ok[$ok]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if (isset($mensajes_error[$error])): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-1"></i>
                <?= htmlspecialchars($mensajes_error[$error]) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Cerrar"></button>
            </div>
        <?php endif; ?>

        <?php if ($avisoProducto !== ''): ?>
            <div class="alert alert-warning"><?= htmlspecialchars($avisoProducto) ?></div>
        <?php endif; ?>

        <h2 class="fw-bolder mb-4"><?= $edit > 0 ? 'Editar producto' : 'Nuevo producto' ?></h2>

        <form class="justify-content-center" action="actions.php" method="POST">
            <input type="hidden" name="action" value="product_save">
            <input type="hidden" name="id" value="<?= $edit ?>">

            <!-- input NOMBRE -->
            <label for="nombre">Nombre</label>
            <input class="form-control" type="text" id="nombre" name="nombre" maxlength="150"
                   placeholder="Nombre del producto *" required
                   value="<?= htmlspecialchars($produedit['nombre'] ?? '', ENT_QUOTES) ?>">
            <br>

            <!-- input PRECIO -->
            <label for="precio">Precio</label>
            <input class="form-control" type="number" step="0.01" min="0" id="precio" name="precio"
                   placeholder="Precio en dólares, IVA incluido *" required
                   value="<?= htmlspecialchars($produedit['precio'] ?? '', ENT_QUOTES) ?>">
            <br>

            <!-- input PRECIO REBAJADO -->
            <label for="precio_rebajado">Precio rebajado</label>
            <input class="form-control" type="number" step="0.01" min="0" id="precio_rebajado" name="precio_rebajado"
                   placeholder="Precio rebajado en dólares, IVA incluido (opcional)"
                   value="<?= htmlspecialchars($produedit['precio_rebajado'] ?? '', ENT_QUOTES) ?>">
            <br>

            <!-- textarea DESCRIPCIÓN -->
            <label for="descripcion">Descripción</label>
            <textarea class="form-control" id="descripcion" name="descripcion"
                      placeholder="Incluye aquí la descripción."><?= htmlspecialchars($produedit['descripcion'] ?? '') ?></textarea>
            <br>

            <p><b>Envía los datos</b>:</p>
            <div>
                <div class="d-flex gap-2">
                    <button class="form-control" type="submit" title="Enviar">
                        <i class="bi bi-arrow-right"></i> Enviar
                    </button>
                    <?php if ($edit > 0): ?>
                        <a class="btn btn-outline-secondary" href="index.php?p=admin">Cancelar</a>
                    <?php endif; ?>
                </div>
                <!-- Letra pequeña -->
                <br><div class="small mb-1">Repasa bien los datos antes de Enviar.</div>
            </div>
        </form><br>

        <h2 class="fw-bolder mb-4">Todos los productos</h2>
        <div class="table-responsive">
            <table class="table align-middle">
                <thead>
                    <tr>
                        <th scope="col">ID</th>
                        <th scope="col">Referencia</th>
                        <th scope="col">Nombre</th>
                        <th scope="col">Precio</th>
                        <th scope="col">Rebajado</th>
                        <th scope="col">Valoración</th>
                        <th scope="col">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($productos as $producto): ?>
                        <?php
                        // Evaluamos si el producto está rebajado
                        $esta_rebajado = !is_null($producto['precio_rebajado']) && $producto['precio_rebajado'] > 0;
                        ?>
                        <tr>
                            <th scope="row"><?= (int) $producto['id'] ?></th>
                            <td><?= htmlspecialchars($producto['referencia']) ?></td>
                            <td><?= htmlspecialchars($producto['nombre']) ?></td>
                            <td>$<?= number_format((float) $producto['precio'], 2) ?></td>
                            <td>
                                <?php if ($esta_rebajado): ?>
                                    $<?= number_format((float) $producto['precio_rebajado'], 2) ?>
                                <?php else: ?>
                                    ---
                                <?php endif; ?>
                            </td>
                            <td><?= number_format((float) $producto['valoracion'], 1) ?> / 5</td>
                            <td class="text-nowrap">
                                <a href="index.php?p=admin&edit=<?= (int) $producto['id'] ?>" class="link">Editar</a>
                                |
                                <form action="actions.php" method="POST" class="d-inline"
                                      onsubmit="return confirm('¿Seguro que quieres eliminar este producto? Esta acción no se puede deshacer.');">
                                    <input type="hidden" name="action" value="product_delete">
                                    <input type="hidden" name="id" value="<?= (int) $producto['id'] ?>">
                                    <button type="submit" class="btn btn-link p-0 align-baseline text-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <?php if (empty($productos)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Todavía no hay productos.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
