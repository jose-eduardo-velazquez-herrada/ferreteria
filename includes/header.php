<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$usuarioActual = $_SESSION['usuario'] ?? null;
$rolActual     = $usuarioActual['rol'] ?? null;
$tituloPagina  = $tituloPagina ?? 'Ferretería Industrial y Hogar';
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars((string)$tituloPagina, ENT_QUOTES, 'UTF-8') ?></title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 text-slate-800 min-h-screen flex flex-col">
  <nav class="bg-slate-900 text-white shadow">
    <div class="max-w-7xl mx-auto px-4 py-3 flex flex-wrap items-center justify-between gap-4">
      <a href="/ferreteria/index.php" class="font-bold text-lg tracking-wide text-amber-400">
        Ferretería Web
      </a>

      <div class="flex flex-wrap items-center gap-4 text-sm">
        <?php if ($usuarioActual): ?>
          <?php if (in_array($rolActual, ['admin', 'operador', 'auditor'], true)): ?>
            <a href="/ferreteria/modules/productos.php" class="hover:text-amber-300">Inventario</a>
            <a href="/ferreteria/modules/ordenes.php" class="hover:text-amber-300">Órdenes</a>
            <a href="/ferreteria/modules/reportes.php" class="hover:text-amber-300">Reportes</a>
          <?php elseif ($rolActual === 'proveedor'): ?>
            <a href="/ferreteria/modules/ordenes.php" class="hover:text-amber-300">Mis Órdenes</a>
          <?php elseif ($rolActual === 'cliente'): ?>
            <a href="/ferreteria/modules/portal/catalogo.php" class="hover:text-amber-300">Tienda en Línea</a>
          <?php endif; ?>

          <span class="text-slate-300">
            <?= htmlspecialchars((string)($usuarioActual['nombre_completo'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            <span class="px-2 py-0.5 text-xs rounded bg-amber-500/20 text-amber-300 border border-amber-400/30">
              <?= htmlspecialchars((string)$rolActual, ENT_QUOTES, 'UTF-8') ?>
            </span>
          </span>
          <a href="/ferreteria/modules/auth/logout.php" class="bg-rose-600 hover:bg-rose-700 px-3 py-1.5 rounded text-xs font-medium">
            Salir
          </a>
        <?php else: ?>
          <a href="/ferreteria/modules/auth/login.php" class="hover:text-amber-300">Iniciar sesión</a>
          <a href="/ferreteria/modules/auth/registro.php" class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-3 py-1.5 rounded text-xs">
            Crear cuenta cliente
          </a>
        <?php endif; ?>
      </div>
    </div>
  </nav>

  <main class="flex-1 max-w-7xl w-full mx-auto px-4 py-8">