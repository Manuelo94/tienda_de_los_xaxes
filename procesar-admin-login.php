<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    require_once 'conexion.php';

    $stmt = $conexion->prepare("SELECT id, email, password, rol FROM usuarios WHERE email = ? AND rol = 'admin'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $admin = $resultado->fetch_assoc();
    $stmt->close();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $admin['id'];
        $_SESSION['user_email'] = $admin['email'];
        $_SESSION['user_rol'] = $admin['rol'];

        header("Location: index.php?p=admin");
        exit;
    } else {
        header("Location: index.php?p=admin&admin_error=1");
        exit;
    }
}

header("Location: index.php?p=admin");
exit;