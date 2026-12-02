<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    require_once 'conexion.php';

    // Solo deja entrar por la tienda a usuarios con rol 'cliente'
    $stmt = $conexion->prepare("SELECT id, email, password, rol FROM usuarios WHERE email = ? AND rol = 'cliente'");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $resultado = $stmt->get_result();
    $user = $resultado->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);

        $_SESSION['user_id'] = $user['id'];
        $_SESSION['user_email'] = $user['email'];
        $_SESSION['user_rol'] = $user['rol'];

        header("Location: index.php");
        exit;
    } else {
        header("Location: index.php?auth_error=credenciales&tab=login");
        exit;
    }
}

header("Location: index.php");
exit;