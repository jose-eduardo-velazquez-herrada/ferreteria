<?php
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../config/database.php';

$usuario = requireLogin();
requireRol($usuario, ['admin', 'operador', 'auditor', 'proveedor']);

$pdo = conectarSegunRol($usuario['rol']);

$mensaje = '';
$error   = '';
$puedeActualizar = in_array($usuario['rol'], ['admin', 'operador', 'proveedor'], true);
$puedeCrear      = in_array($usuario['rol'], ['admin', 'operador'], true);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $puedeCrear && ($_POST['accion'] ?? '') === 'crear_orden') {
    $folioCompra = trim($_POST['folio_compra'] ?? '');
    $idProveedor = (int)($_POST['id_proveedor'] ?? 0);
    $total       = (float)($_POST['total'] ?? 0);

    if ($folioCompra === '' || $idProveedor <= 0 || $total <= 0) {
        $error = 'Completa el folio, el proveedor y un total mayor a 0.';
    } else {
        try {
            $sqlIns = "INSERT INTO compras (folio_compra, id_proveedor, id_usuario, fecha_compra, total, estado)
                       VALUES (:folio_compra, :id_proveedor, :id_usuario, NOW(), :total, 'pendiente')";
            $stmtIns = $pdo->prepare($sqlIns);
            $stmtIns->execute([
                ':folio_compra' => $folioCompra,
                ':id_proveedor' => $idProveedor,
                ':id_usuario'   => (int)$usuario['id_usuario'],
                ':total'        => $total,
            ]);
            $mensaje = 'Orden de compra creada correctamente.';
        } catch (Throwable $e) {
            $error = 'Error al crear orden: ' . $e->getMessage();
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $puedeActualizar && ($_POST['accion'] ?? '') === 'marcar_recibida') {
    $idCompra = (int)($_POST['id_compra'] ?? 0);

    if ($idCompra <= 0) {
        $error = 'Orden inválida.';
    } else {
        try {
            $sqlUpd = "UPDATE compras
                       SET estado = 'recibida', fecha_recepcion = NOW()
                       WHERE id_compra = :id_compra";
            $paramsUpd = [':id_compra' => $idCompra];

            if ($usuario['rol'] === 'proveedor') {
                if (empty($usuario['id_proveedor'])) {
                    throw new RuntimeException('Tu cuenta no tiene un proveedor vinculado.');
                }
                $sqlUpd .= " AND id_proveedor = :id_proveedor";
                $paramsUpd[':id_proveedor'] = (int)$usuario['id_proveedor'];
            }

            $stmtUpd = $pdo->prepare($sqlUpd);
            $stmtUpd->execute($paramsUpd);

            if ($stmtUpd->rowCount() > 0) {
                $mensaje = 'Orden marcada como recibida correctamente.';
            } else {
                $error = 'No se actualizó la orden (verifica que te corresponda o no esté ya modificada).';
            }
        } catch (Throwable $e) {
            $error = 'Error al actualizar orden: ' . $e->getMessage();
        }
    }
}

$proveedores = [];
if ($puedeCrear) {
    $stmtProv = $pdo->query("SELECT id_proveedor, razon_social FROM proveedores WHERE activo = 1 ORDER BY razon_social ASC");
    $proveedores = $stmtProv->fetchAll();
}

$sqlCompras = "SELECT c.id_compra, c.folio_compra, c.fecha_compra, c.fecha_recepcion,
                      c.total, c.estado, pr.razon_social AS proveedor
               FROM compras c
               INNER JOIN proveedores pr ON c.id_proveedor = pr.id_proveedor";
$paramsCompras = [];

if ($usuario['rol'] === 'proveedor') {
    $sqlCompras .= " WHERE c.id_proveedor = :id_proveedor";
    $paramsCompras[':id_proveedor'] = (int)($usuario['id_proveedor'] ?? 0);
}

$sqlCompras .= " ORDER BY c.id_compra DESC";

$stmtCompras = $pdo->prepare($sqlCompras);
$stmtCompras->execute($paramsCompras);
$ordenes = $stmtCompras->fetchAll();

$tituloPagina = 'Órdenes de Compra — Ferretería';
require_once __DIR__ . '/../includes/header.php';
?>

<div class="mb-6">
  <h1 class="text-2xl font-bold text-slate-900">
    <?= $usuario['rol'] === 'proveedor' ? 'Mis Órdenes de Compra Asignadas' : 'Órdenes de Compra a Proveedores' ?>
  </h1>
  <p class="text-sm text-slate-500">Seguimiento de pedidos y recepción de mercancía.</p>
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

<?php if ($puedeCrear): ?>
  <div class="mb-6 bg-white rounded-xl border border-slate-200 shadow-sm p-5">
    <h2 class="text-base font-semibold text-slate-900 mb-4">Nueva Orden de Compra</h2>
    <form method="POST" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
      <input type="hidden" name="accion" value="crear_orden">
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Folio de compra *</label>
        <input type="text" name="folio_compra" required placeholder="OC-2026-001"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Proveedor *</label>
        <select name="id_proveedor" required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900 bg-white">
          <option value="">Selecciona...</option>
          <?php foreach ($proveedores as $pr): ?>
            <option value="<?= (int)$pr['id_proveedor'] ?>">
              <?= htmlspecialchars((string)($pr['razon_social'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="block text-xs font-medium text-slate-600 mb-1">Total *</label>
        <input type="number" step="0.01" min="0.01" name="total" required placeholder="1250.00"
               class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm text-slate-900">
      </div>
      <div>
        <button type="submit"
                class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-4 py-2 rounded-lg text-sm">
          Crear orden
        </button>
      </div>
    </form>
  </div>
<?php endif; ?>

<div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-x-auto">
  <table class="w-full text-left text-sm">
    <thead class="bg-slate-50 border-b border-slate-200 text-slate-600">
      <tr>
        <th class="py-3 px-4">Folio</th>
        <th class="py-3 px-4">Proveedor</th>
        <th class="py-3 px-4">Fecha compra</th>
        <th class="py-3 px-4">Fecha recepción</th>
        <th class="py-3 px-4">Total</th>
        <th class="py-3 px-4">Estado</th>
        <?php if ($puedeActualizar): ?>
          <th class="py-3 px-4">Acción</th>
        <?php endif; ?>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($ordenes as $o): ?>
        <tr>
          <td class="py-3 px-4 font-mono text-xs"><?= htmlspecialchars((string)($o['folio_compra'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4 font-medium text-slate-900"><?= htmlspecialchars((string)($o['proveedor'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4"><?= htmlspecialchars((string)($o['fecha_compra'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4"><?= htmlspecialchars((string)($o['fecha_recepcion'] ?? 'Pendiente'), ENT_QUOTES, 'UTF-8') ?></td>
          <td class="py-3 px-4 font-semibold">$<?= number_format((float)$o['total'], 2) ?></td>
          <td class="py-3 px-4">
            <span class="px-2 py-0.5 text-xs rounded bg-amber-100 text-amber-800">
              <?= htmlspecialchars((string)($o['estado'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
            </span>
          </td>
          <?php if ($puedeActualizar): ?>
            <td class="py-3 px-4">
              <?php if ($o['estado'] === 'pendiente'): ?>
                <form method="POST" class="inline">
                  <input type="hidden" name="accion" value="marcar_recibida">
                  <input type="hidden" name="id_compra" value="<?= (int)$o['id_compra'] ?>">
                  <button type="submit"
                          class="bg-emerald-600 hover:bg-emerald-700 text-white px-3 py-1 rounded text-xs font-medium">
                    Marcar recibida
                  </button>
                </form>
              <?php else: ?>
                <span class="text-xs text-slate-400">Sin acción</span>
              <?php endif; ?>
            </td>
          <?php endif; ?>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>