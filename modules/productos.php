<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$usuario = requireLogin();
requireRol($usuario, ['admin', 'operador', 'auditor']);

$pdo = conectarSegunRol($usuario['rol']);

$mensaje = '';
$error   = '';
$puedeEditar = in_array($usuario['rol'], ['admin', 'operador'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $puedeEditar && ($_POST['accion'] ?? '') === 'crear') {
    $sku          = trim($_POST['codigo_sku'] ?? '');
    $nombre       = trim($_POST['nombre'] ?? '');
    $descripcion  = trim($_POST['descripcion'] ?? '');
    $unidadMedida = trim($_POST['unidad_medida'] ?? 'pieza');
    $idCategoria  = (int)($_POST['id_categoria'] ?? 0);
    $idMarca      = (int)($_POST['id_marca'] ?? 0);
    $precioCompra = (float)($_POST['precio_compra'] ?? 0);
    $precioVenta  = (float)($_POST['precio_venta'] ?? 0);
    $stock        = (int)($_POST['stock'] ?? 0);
    $stockMinimo  = (int)($_POST['stock_minimo'] ?? 5);

    if ($sku === '' || $nombre === '' || $idCategoria <= 0 || $idMarca <= 0) {
        $error = 'Completa SKU, nombre, categoría y marca.';
    } elseif ($precioCompra <= 0 || $precioVenta <= $precioCompra) {
        $error = 'El precio de compra debe ser mayor a 0 y el precio de venta mayor al de compra.';
    } else {
        try {
            $sqlIns = "INSERT INTO productos (
                            codigo_sku, nombre, descripcion, unidad_medida,
                            id_categoria, id_marca, precio_compra, precio_venta,
                            stock, stock_minimo, activo
                       ) VALUES (
                            :sku, :nombre, :descripcion, :unidad_medida,
                            :id_categoria, :id_marca, :precio_compra, :precio_venta,
                            :stock, :stock_minimo, 1
                       )";
            $stmtIns = $pdo->prepare($sqlIns);
            $stmtIns->execute([
                ':sku'           => $sku,
                ':nombre'        => $nombre,
                ':descripcion'   => $descripcion !== '' ? $descripcion : null,
                ':unidad_medida' => $unidadMedida,
                ':id_categoria'  => $idCategoria,
                ':id_marca'      => $idMarca,
                ':precio_compra' => $precioCompra,
                ':precio_venta'  => $precioVenta,
                ':stock'         => max(0, $stock),
                ':stock_minimo'  => max(0, $stockMinimo),
            ]);
            $mensaje = "Producto '{$nombre}' agregado al inventario.";
        } catch (Throwable $e) {
            $error = 'Error al guardar producto: ' . $e->getMessage();
        }
    }
}

$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias WHERE activa = 1 ORDER BY nombre")->fetchAll();
$marcas     = $pdo->query("SELECT id_marca, nombre FROM marcas WHERE activa = 1 ORDER BY nombre")->fetchAll();

$sqlList = "SELECT p.id_producto, p.codigo_sku, p.nombre, p.unidad_medida,
                   p.precio_compra, p.precio_venta, p.stock, p.stock_minimo, p.activo,
                   c.nombre AS categoria, m.nombre AS marca
            FROM productos p
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria
            INNER JOIN marcas m     ON p.id_marca = m.id_marca
            ORDER BY p.id_producto DESC";
$productos = $pdo->query($sqlList)->fetchAll();

$tituloPagina = 'Inventario de Productos — Ferretería';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
  <h1 class="text-2xl font-bold text-slate-900">Inventario de Productos</h1>
  <p class="text-sm text-slate-500">Catálogo de artículos y niveles de stock de la ferretería.</p>
</div>

<?php if ($mensaje !== ''): ?>
  <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm">
    <?= htmlspecialchars((string)$mensaje, ENT_QUOTES, 'UTF-8') ?>
  </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
  <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm">
    <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?>
  </div>
<?php endif; ?>

<?php if ($puedeEditar): ?>
  <div class="bg-white p-6 rounded-xl border border-slate-200 shadow-sm mb-8">
    <h2 class="text-lg font-bold text-slate-900 mb-4">Nuevo Producto</h2>
    <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <input type="hidden" name="accion" value="crear">

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Código SKU *</label>
        <input type="text" name="codigo_sku" required placeholder="FER-NUE-011"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-slate-700 mb-1">Nombre *</label>
        <input type="text" name="nombre" required placeholder="Pinza electricista 8 pulg"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Unidad de medida</label>
        <select name="unidad_medida" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="pieza">pieza</option>
          <option value="caja">caja</option>
          <option value="metro">metro</option>
          <option value="kg">kg</option>
          <option value="litro">litro</option>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Categoría *</label>
        <select name="id_categoria" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Selecciona...</option>
          <?php foreach ($categorias as $c): ?>
            <option value="<?= (int)$c['id_categoria'] ?>"><?= htmlspecialchars((string)($c['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Marca *</label>
        <select name="id_marca" required class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
          <option value="">Selecciona...</option>
          <?php foreach ($marcas as $m): ?>
            <option value="<?= (int)$m['id_marca'] ?>"><?= htmlspecialchars((string)($m['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Precio compra *</label>
        <input type="number" step="0.01" min="0.01" name="precio_compra" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Precio venta *</label>
        <input type="number" step="0.01" min="0.01" name="precio_venta" required
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Stock inicial</label>
        <input type="number" min="0" name="stock" value="10"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div>
        <label class="block text-xs font-medium text-slate-700 mb-1">Stock mínimo</label>
        <input type="number" min="0" name="stock_minimo" value="5"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div class="sm:col-span-2">
        <label class="block text-xs font-medium text-slate-700 mb-1">Descripción</label>
        <input type="text" name="descripcion" placeholder="Detalle corto del producto"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
      </div>

      <div class="flex items-end">
        <button type="submit"
                class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold py-2 px-4 rounded-lg text-sm">
          Guardar producto
        </button>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-left text-sm">
    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
      <tr>
        <th class="py-3 px-4">SKU</th>
        <th class="py-3 px-4">Producto</th>
        <th class="py-3 px-4">Categoría</th>
        <th class="py-3 px-4">Marca</th>
        <th class="py-3 px-4">Compra</th>
        <th class="py-3 px-4">Venta</th>
        <th class="py-3 px-4">Stock</th>
        <th class="py-3 px-4">Estado</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($productos as $p): ?>
        <?php $bajo = (int)$p['stock'] <= (int)$p['stock_minimo']; ?>
        <tr>
          <td class="py-3 px-4 font-mono text-xs"><?= htmlspecialchars((string)($p['codigo_sku'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4 font-medium text-slate-900"><?= htmlspecialchars((string)($p['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4"><?= htmlspecialchars((string)($p['categoria'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4"><?= htmlspecialchars((string)($p['marca'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4">$<?= number_format((float)$p['precio_compra'], 2) ?></td>
          <td class="py-3 px-4 font-semibold">$<?= number_format((float)$p['precio_venta'], 2) ?></td>
          <td class="py-3 px-4 <?= $bajo ? 'text-rose-700 font-bold' : 'text-slate-800' ?>">
            <?= (int)$p['stock'] ?> <?= htmlspecialchars((string)($p['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
          </td>
          <td class="py-3 px-4">
            <?php if ((int)$p['activo'] === 1): ?>
              <span class="px-2 py-0.5 text-xs rounded bg-emerald-100 text-emerald-800">Activo</span>
            <?php else: ?>
              <span class="px-2 py-0.5 text-xs rounded bg-slate-200 text-slate-700">Inactivo</span>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
```[cite: 118]