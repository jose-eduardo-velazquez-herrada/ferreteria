<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

$error = '';
$exito = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre          = trim($_POST['nombre'] ?? '');
    $apellido        = trim($_POST['apellido'] ?? '');
    $username        = trim($_POST['username'] ?? '');
    $email           = trim($_POST['email'] ?? '');
    $telefono        = trim($_POST['telefono'] ?? '');
    $password        = $_POST['password'] ?? '';
    $passwordConfirm = $_POST['password_confirm'] ?? '';

    if ($nombre === '' || $apellido === '' || $username === '' || $email === '' || $password === '') {
        $error = 'Completa todos los campos obligatorios.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'El correo electrónico no tiene un formato válido.';
    } elseif ($password !== $passwordConfirm) {
        $error = 'Las contraseñas no coinciden.';
    } elseif (strlen($password) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } else {
        $pdo = null;
        try {
            $pdo = conectarParaLogin();
            $pdo->beginTransaction();

            $stmtPais = $pdo->query("SELECT id_pais FROM paises WHERE iso2 = 'MX' LIMIT 1");
            $idPais = (int)$stmtPais->fetchColumn();

            $stmtRol = $pdo->query("SELECT id_rol FROM roles WHERE nombre = 'cliente' LIMIT 1");
            $idRolCliente = (int)$stmtRol->fetchColumn();

            if ($idPais <= 0 || $idRolCliente <= 0) {
                throw new RuntimeException('Faltan datos iniciales de país o rol cliente en la base de datos.');
            }

            $insCliente = $pdo->prepare(
                "INSERT INTO clientes (nombre, apellido, email, telefono, id_pais, activo)
                 VALUES (:nombre, :apellido, :email, :telefono, :id_pais, 1)"
            );
            $insCliente->execute([
                ':nombre'   => $nombre,
                ':apellido' => $apellido,
                ':email'    => $email,
                ':telefono' => $telefono !== '' ? $telefono : null,
                ':id_pais'  => $idPais,
            ]);
            $idCliente = (int)$pdo->lastInsertId();

            $hash = password_hash($password, PASSWORD_BCRYPT);
            $insUsuario = $pdo->prepare(
                "INSERT INTO usuarios (username, password_hash, nombre_completo, email, id_rol, id_cliente, id_proveedor, activo)
                 VALUES (:username, :hash, :nombre_completo, :email, :id_rol, :id_cliente, NULL, 1)"
            );
            $insUsuario->execute([
                ':username'        => $username,
                ':hash'            => $hash,
                ':nombre_completo' => $nombre . ' ' . $apellido,
                ':email'           => $email,
                ':id_rol'          => $idRolCliente,
                ':id_cliente'      => $idCliente,
            ]);

            $pdo->commit();
            $exito = 'Cuenta creada correctamente. Ya puedes iniciar sesión.';
        } catch (PDOException $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ((int)$e->getCode() === 23000) {
                $error = 'Ese nombre de usuario o correo electrónico ya está registrado.';
            } else {
                $error = 'Error al registrar la cuenta: ' . $e->getMessage();
            }
        } catch (Throwable $e) {
            if ($pdo instanceof PDO && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $error = 'Error inesperado: ' . $e->getMessage();
        }
    }
}

$tituloPagina = 'Registro de Cliente — Ferretería';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-lg mx-auto bg-white p-6 rounded-xl shadow border border-slate-200">
  <h1 class="text-2xl font-bold text-slate-900 mb-1">Crear Cuenta de Cliente</h1>
  <p class="text-sm text-slate-500 mb-5">Regístrate para comprar en línea en la ferretería.</p>

  <?php if ($error !== ''): ?>
    <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
      <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <?php if ($exito !== ''): ?>
    <div class="mb-4 p-3 rounded-lg bg-emerald-50 border border-emerald-200 text-emerald-700 text-sm">
      <?= htmlspecialchars((string)$exito, ENT_QUOTES, 'UTF-8') ?>
      <a href="/ferreteria/modules/auth/login.php" class="font-semibold underline ml-1">Ir a login</a>
    </div>
  <?php endif; ?>

  <form method="POST" class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nombre *</label>
        <input type="text" name="nombre" required value="<?= htmlspecialchars((string)($_POST['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Apellido *</label>
        <input type="text" name="apellido" required value="<?= htmlspecialchars((string)($_POST['apellido'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Usuario *</label>
        <input type="text" name="username" required value="<?= htmlspecialchars((string)($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Teléfono</label>
        <input type="text" name="telefono" value="<?= htmlspecialchars((string)($_POST['telefono'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Correo electrónico *</label>
      <input type="email" name="email" required value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2">
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña *</label>
        <input type="password" name="password" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
      <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Confirmar contraseña *</label>
        <input type="password" name="password_confirm" required class="w-full rounded-lg border border-slate-300 px-3 py-2">
      </div>
    </div>

    <button type="submit"
            class="w-full bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold py-2.5 rounded-lg transition">
      Registrarme
    </button>
  </form>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>