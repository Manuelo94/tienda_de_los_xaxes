<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = filter_var(trim($_POST['email'] ?? ''), FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 6) {
        header("Location: index.php?auth_error=datos_invalidos&tab=register");
        exit;
    }

    if ($password !== $passwordConfirm) {
        header("Location: index.php?auth_error=no_coinciden&tab=register");
        exit;
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    require_once 'conexion.php';

    try {
        $stmt = $conexion->prepare("INSERT INTO usuarios (email, password, rol) VALUES (?, ?, 'cliente')");
        $stmt->bind_param("ss", $email, $passwordHash);

        if ($stmt->execute()) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $conexion->insert_id;
            $_SESSION['user_email'] = $email;
            $_SESSION['user_rol'] = 'cliente';
            $stmt->close();

            header("Location: index.php?registro=ok");
            exit;
        } else {
            $codigoError = ($conexion->errno === 1062) ? 'email_duplicado' : 'servidor';
            $stmt->close();
            header("Location: index.php?auth_error=$codigoError&tab=register");
            exit;
        }
    } catch (Exception $e) {
        $codigoError = ($e->getCode() === 1062) ? 'email_duplicado' : 'servidor';
        header("Location: index.php?auth_error=$codigoError&tab=register");
        exit;
    }
}

header("Location: index.php");
exit;