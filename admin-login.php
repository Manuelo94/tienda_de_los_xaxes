<div class="container py-5 my-4">
    <div class="row justify-content-center">
        <div class="col-12 col-sm-8 col-md-6 col-lg-4">
            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <div class="text-center mb-4">
                        <i class="bi bi-shield-lock fs-1 text-dark"></i>
                        <h4 class="fw-bold mt-2 mb-1">Panel de Administración</h4>
                        <p class="text-muted small mb-0">Acceso exclusivo para administradores registrados</p>
                    </div>

                    <?php if (isset($_GET['admin_error'])): ?>
                        <div class="alert alert-danger py-2 small" role="alert">
                            Acceso denegado. Credenciales incorrectas o usuario sin permisos de administrador.
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="procesar-admin-login.php">
                        <div class="mb-3">
                            <label for="admin-email" class="form-label">Correo electrónico</label>
                            <input type="email" class="form-control" id="admin-email" name="email" required>
                        </div>
                        <div class="mb-4">
                            <label for="admin-password" class="form-label">Contraseña</label>
                            <input type="password" class="form-control" id="admin-password" name="password" required>
                        </div>
                        <button type="submit" class="btn btn-dark w-100">Acceder al panel</button>
                    </form>

                    <div class="text-center mt-3">
                        <a href="index.php" class="text-decoration-none small text-muted">← Volver a la tienda</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>