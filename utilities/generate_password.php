<?php
// utilities/generate_password.php
$passwords = [
    'admin1'      => 'Admin123!',
    'operador1'   => 'Operador123!',
    'auditor1'    => 'Auditor123!',
    'prov_centro' => 'ProvCentro123!',
    'prov_bajio'  => 'ProvBajio123!',
    'cli_carlos'  => 'Cliente123!',
    'cli_sofia'   => 'Cliente123!',
    'jose_eduardo_velazquez_herrada'   => 'mimamamemima',
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Generador de Hashes</title>
  <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-900 text-slate-100 p-8">
  <div class="max-w-3xl mx-auto bg-slate-800 p-6 rounded-xl border border-slate-700">
    <h1 class="text-xl font-bold mb-2">SQL para actualizar hashes en `usuarios`</h1>
    <p class="text-sm text-slate-300 mb-4">Copia y ejecuta estas sentencias en HeidiSQL sobre la base <strong>ferreteria</strong>:</p>
    <pre class="bg-slate-950 p-4 rounded-lg text-xs overflow-x-auto text-emerald-300">USE ferreteria;
<?php foreach ($passwords as $user => $plain): ?>
<?php $hash = password_hash($plain, PASSWORD_BCRYPT); ?>
UPDATE usuarios SET password_hash = '<?= htmlspecialchars($hash, ENT_QUOTES, 'UTF-8') ?>' WHERE username = '<?= htmlspecialchars($user, ENT_QUOTES, 'UTF-8') ?>';
<?php endforeach; ?></pre>
  </div>
</body>
</html>