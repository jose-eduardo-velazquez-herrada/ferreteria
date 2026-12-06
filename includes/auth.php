<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function requireLogin(): array
{
    if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
        header('Location: /ferreteria/modules/auth/login.php');
        exit;
    }

    return $_SESSION['usuario'];
}

function requireRol(array $usuario, array $rolesPermitidos): void
{
    $rol = $usuario['rol'] ?? '';

    if (!in_array($rol, $rolesPermitidos, true)) {
        http_response_code(403);
        die('Acceso denegado para el rol: ' . htmlspecialchars((string)$rol, ENT_QUOTES, 'UTF-8'));
    }
}