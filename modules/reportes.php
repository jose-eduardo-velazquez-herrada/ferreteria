<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$usuario = requireLogin();
requireRol($usuario, ['admin', 'operador', 'auditor']);

$pdo = conectarSegunRol($usuario['rol']);

$fechaDesdeRaw = (string)($_GET['desde'] ?? date('Y-m-01'));
$fechaHastaRaw = (string)($_GET['hasta'] ?? date('Y-m-d'));

$dtDesde = DateTime::createFromFormat('Y-m-d', $fechaDesdeRaw);
$dtHasta = DateTime::createFromFormat('Y-m-d', $fechaHastaRaw);

$fechaDesde = ($dtDesde && $dtDesde->format('Y-m-d') === $fechaDesdeRaw) ? $fechaDesdeRaw : date('Y-m-01');
$fechaHasta = ($dtHasta && $dtHasta->format('Y-m-d') === $fechaHastaRaw) ? $fechaHastaRaw : date('Y-m-d');

$factorMin = (float)($_GET['factor'] ?? 1.00);
if ($factorMin <= 0) {
    $factorMin = 1.00;
}

$pdo->query("CALL sp_reporte_resumen_dashboard(@vh, @ih, @vm, @im, @ct, @sb, @tm)");
$resumen = $pdo->query(
    "SELECT @vh AS ventas_hoy, @ih AS ingreso_hoy, @vm AS ventas_mes,
            @im AS ingreso_mes, @ct AS clientes_total, @sb AS stock_bajo, @tm AS ticket_mes"
)->fetch();

$stmtTop = $pdo->prepare("CALL sp_reporte_top_productos(:limite)");
$stmtTop->execute([':limite' => 5]);
$topProductos = $stmtTop->fetchAll();
$stmtTop->closeCursor();

$stmtStock = $pdo->prepare("CALL sp_reporte_stock_bajo(:factor)");
$stmtStock->execute([':factor' => $factorMin]);
$stockBajo = $stmtStock->fetchAll();
$stmtStock->closeCursor();

$stmtPeriodo = $pdo->prepare("CALL sp_reporte_ventas_periodo(:desde, :hasta)");
$stmtPeriodo->execute([':desde' => $fechaDesde, ':hasta' => $fechaHasta]);
$ventasPeriodo = $stmtPeriodo->fetchAll();
$stmtPeriodo->closeCursor();

$stmtComp = $pdo->query("CALL sp_reporte_comparativa_mensual_categorias()");
$comparativa = $stmtComp->fetchAll();
$stmtComp->closeCursor();

$tituloPagina = 'Reportes del Sistema — Ferretería';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Dashboard de Reportes</h1>
    <p class="text-sm text-slate-500">Resultados generados directamente desde procedimientos almacenados en MySQL.</p>
  </div>

  <form method="GET" class="flex flex-wrap items-center gap-2 text-sm">
    <input type="date" name="desde" value="<?= htmlspecialchars((string)$fechaDesde, ENT_QUOTES, 'UTF-8') ?>"
           class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
    <input type="date" name="hasta" value="<?= htmlspecialchars((string)$fechaHasta, ENT_QUOTES, 'UTF-8') ?>"
           class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5">
    <input type="number" step="0.1" min="0.1" name="factor" value="<?= htmlspecialchars((string)$factorMin, ENT_QUOTES, 'UTF-8') ?>"
           class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5" title="Factor mínimo">
    <button type="submit" class="bg-slate-900 text-white px-3.5 py-1.5 rounded-lg font-medium">
      Actualizar
    </button>
  </form>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
  <div class="bg-white p-4 rounded-xl border border-slate-200">
    <div class="text-xs text-slate-500">Ingreso hoy</div>
    <div class="text-2xl font-bold text-slate-900">$<?= number_format((float)($resumen['ingreso_hoy'] ?? 0), 2) ?></div>
    <div class="text-xs text-slate-400">Ventas hoy: <?= (int)($resumen['ventas_hoy'] ?? 0) ?></div>
  </div>
  <div class="bg-white p-4 rounded-xl border border-slate-200">
    <div class="text-xs text-slate-500">Ingreso del mes</div>
    <div class="text-2xl font-bold text-slate-900">$<?= number_format((float)($resumen['ingreso_mes'] ?? 0), 2) ?></div>
    <div class="text-xs text-slate-400">Ventas mes: <?= (int)($resumen['ventas_mes'] ?? 0) ?></div>
  </div>
  <div class="bg-white p-4 rounded-xl border border-slate-200">
    <div class="text-xs text-slate-500">Ticket promedio (mes)</div>
    <div class="text-2xl font-bold text-slate-900">$<?= number_format((float)($resumen['ticket_mes'] ?? 0), 2) ?></div>
    <div class="text-xs text-slate-400">Clientes activos: <?= (int)($resumen['clientes_total'] ?? 0) ?></div>
  </div>
  <div class="bg-white p-4 rounded-xl border border-slate-200">
    <div class="text-xs text-slate-500">Productos en stock bajo</div>
    <div class="text-2xl font-bold text-rose-700"><?= (int)($resumen['stock_bajo'] ?? 0) ?></div>
    <div class="text-xs text-slate-400">Revisión de inventario</div>
  </div>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
  <div class="bg-white p-5 rounded-xl border border-slate-200 overflow-x-auto">
    <h2 class="font-bold text-slate-900 mb-3">Top 5 Productos Vendidos</h2>
    <table class="w-full text-left text-sm">
      <thead class="border-b border-slate-200 text-slate-500">
        <tr>
          <th class="py-2 pr-3">Producto</th>
          <th class="py-2 px-3">Unidades</th>
          <th class="py-2 pl-3">Monto</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($topProductos as $tp): ?>
          <tr>
            <td class="py-2 pr-3"><?= htmlspecialchars((string)($tp['producto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="py-2 px-3"><?= (int)$tp['unidades_vendidas'] ?></td>
            <td class="py-2 pl-3 font-semibold">$<?= number_format((float)$tp['monto_vendido'], 2) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>

  <div class="bg-white p-5 rounded-xl border border-slate-200 overflow-x-auto">
    <h2 class="font-bold text-slate-900 mb-3">Stock Bajo y Reposición</h2>
    <table class="w-full text-left text-sm">
      <thead class="border-b border-slate-200 text-slate-500">
        <tr>
          <th class="py-2 pr-3">Producto</th>
          <th class="py-2 px-3">Actual / Mín.</th>
          <th class="py-2 pl-3">Reponer / Costo</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($stockBajo as $sb): ?>
          <tr>
            <td class="py-2 pr-3"><?= htmlspecialchars((string)($sb['producto'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
            <td class="py-2 px-3"><?= (int)$sb['stock_actual'] ?> / <?= (int)$sb['stock_minimo'] ?></td>
            <td class="py-2 pl-3 font-semibold">
              <?= (int)$sb['unidades_a_reponer'] ?> ($<?= number_format((float)$sb['inversion_estimada'], 2) ?>)
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<div class="bg-white p-5 rounded-xl border border-slate-200 overflow-x-auto mb-8">
  <h2 class="font-bold text-slate-900 mb-3">Ventas por Período (<?= htmlspecialchars((string)$fechaDesde, ENT_QUOTES, 'UTF-8') ?> a <?= htmlspecialchars((string)$fechaHasta, ENT_QUOTES, 'UTF-8') ?>)</h2>
  <table class="w-full text-left text-sm">
    <thead class="border-b border-slate-200 text-slate-500">
      <tr>
        <th class="py-2 pr-3">Fecha</th>
        <th class="py-2 px-3">Ventas</th>
        <th class="py-2 px-3">Mostrador</th>
        <th class="py-2 px-3">En línea</th>
        <th class="py-2 px-3">Domicilio</th>
        <th class="py-2 pl-3">Ingreso total</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($ventasPeriodo as $vp): ?>
        <tr>
          <td class="py-2 pr-3"><?= htmlspecialchars((string)($vp['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-2 px-3"><?= (int)$vp['num_ventas'] ?></td>
          <td class="py-2 px-3"><?= (int)$vp['ventas_mostrador'] ?></td>
          <td class="py-2 px-3"><?= (int)$vp['ventas_en_linea'] ?></td>
          <td class="py-2 px-3"><?= (int)$vp['ventas_domicilio'] ?></td>
          <td class="py-2 pl-3 font-semibold">$<?= number_format((float)$vp['ingreso_total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="bg-white p-5 rounded-xl border border-slate-200 overflow-x-auto">
  <h2 class="font-bold text-slate-900 mb-3">Comparativa Mensual por Categoría</h2>
  <table class="w-full text-left text-sm">
    <thead class="border-b border-slate-200 text-slate-500">
      <tr>
        <th class="py-2 pr-3">Categoría</th>
        <th class="py-2 px-3">Mes actual</th>
        <th class="py-2 px-3">Mes anterior</th>
        <th class="py-2 pl-3">Variación %</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($comparativa as $cm): ?>
        <tr>
          <td class="py-2 pr-3"><?= htmlspecialchars((string)($cm['categoria'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-2 px-3">$<?= number_format((float)$cm['mes_actual'], 2) ?></td>
          <td class="py-2 px-3">$<?= number_format((float)$cm['mes_anterior'], 2) ?></td>
          <td class="py-2 pl-3 font-semibold"><?= number_format((float)$cm['variacion_pct'], 2) ?>%</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>