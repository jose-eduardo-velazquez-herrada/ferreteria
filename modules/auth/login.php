<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../../config/database.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Ingresa tu usuario y contraseña.';
    } else {
        try {
            $pdo = conectarParaLogin();
            $sql = "SELECT u.id_usuario, u.username, u.password_hash, u.nombre_completo, u.email,
                           u.id_cliente, u.id_proveedor, u.activo, r.nombre AS rol
                    FROM usuarios u
                    INNER JOIN roles r ON u.id_rol = r.id_rol
                    WHERE u.username = :username
                    LIMIT 1";
            $stmt = $pdo->prepare($sql);
            $stmt->execute([':username' => $username]);
            $user = $stmt->fetch();

            if (!$user || (int)$user['activo'] !== 1 || !password_verify($password, (string)$user['password_hash'])) {
                $error = 'Usuario o contraseña incorrectos.';
            } else {
                session_regenerate_id(true);

                $upd = $pdo->prepare("UPDATE usuarios SET ultimo_login = NOW() WHERE id_usuario = :id");
                $upd->execute([':id' => (int)$user['id_usuario']]);

                $_SESSION['usuario'] = [
                    'id_usuario'      => (int)$user['id_usuario'],
                    'username'        => (string)$user['username'],
                    'nombre_completo' => (string)$user['nombre_completo'],
                    'email'           => (string)$user['email'],
                    'rol'             => (string)$user['rol'],
                    'id_cliente'      => $user['id_cliente'] ? (int)$user['id_cliente'] : null,
                    'id_proveedor'    => $user['id_proveedor'] ? (int)$user['id_proveedor'] : null,
                ];

                if ($user['rol'] === 'cliente') {
                    header('Location: /ferreteria/modules/portal/catalogo.php');
                } elseif ($user['rol'] === 'proveedor') {
                    header('Location: /ferreteria/modules/ordenes.php');
                } else {
                    header('Location: /ferreteria/modules/productos.php');
                }
                exit;
            }
        } catch (Throwable $e) {
            $error = 'Error al iniciar sesión: ' . $e->getMessage();
        }
    }
}

$tituloPagina = 'Iniciar Sesión — Ferretería';
require_once __DIR__ . '/../../includes/header.php';
?>

<div class="max-w-md mx-auto bg-white p-6 rounded-xl shadow border border-slate-200">
  <h1 class="text-2xl font-bold text-slate-900 mb-1">Iniciar Sesión</h1>
  <p class="text-sm text-slate-500 mb-5">Acceso para administradores, operadores, proveedores y clientes.</p>

  <?php if ($error !== ''): ?>
    <div class="mb-4 p-3 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-sm">
      <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?>
    </div>
  <?php endif; ?>

  <form method="POST" class="space-y-4">
    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Usuario</label>
      <input type="text" name="username" required
             value="<?= htmlspecialchars((string)($_POST['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
             class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500">
    </div>

    <div>
      <label class="block text-sm font-medium text-slate-700 mb-1">Contraseña</label>
      <input type="password" name="password" required
             class="w-full rounded-lg border border-slate-300 px-3 py-2 focus:outline-none focus:ring-2 focus:ring-amber-500">
    </div>

    <button type="submit"
            class="w-full bg-slate-900 hover:bg-slate-800 text-white font-semibold py-2.5 rounded-lg transition">
      Entrar
    </button>
  </form>

  <p class="mt-4 text-center text-sm text-slate-600">
    ¿No tienes cuenta de cliente?
    <a href="/ferreteria/modules/auth/registro.php" class="text-amber-600 font-semibold hover:underline">Regístrate aquí</a>
  </p>
</div>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>