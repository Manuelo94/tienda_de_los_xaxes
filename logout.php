<?php
session_start();
$_SESSION = [];
session_destroy();

if (($_GET['origen'] ?? '') === 'admin') {
    header("Location: admin-login.php");
} else {
    header("Location: index.php");
}
exit;