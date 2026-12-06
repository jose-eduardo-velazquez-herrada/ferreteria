<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$basePath = rtrim(str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
$basePath = dirname($basePath);
$basePath = str_replace('\\', '/', $basePath);
if ($basePath === '' || $basePath === '.' || $basePath === '/') {
    $basePath = '/ferreteria';
}

if (empty($_SESSION['usuario']) || !is_array($_SESSION['usuario'])) {
    header('Location: ' . $basePath . '/modules/auth/login.php');
    exit;
}

$rol = strtolower(trim((string)($_SESSION['usuario']['rol'] ?? '')));

if ($rol === '') {
    header('Location: ' . $basePath . '/modules/auth/login.php');
    exit;
}

if ($rol === 'cliente') {
    header('Location: ' . $basePath . '/modules/portal/catalogo.php');
} elseif ($rol === 'proveedor') {
    header('Location: ' . $basePath . '/modules/ordenes.php');
} elseif ($rol === 'auditor') {
    header('Location: ' . $basePath . '/modules/reportes.php');
} else {
    header('Location: ' . $basePath . '/modules/productos.php');
}
exit;