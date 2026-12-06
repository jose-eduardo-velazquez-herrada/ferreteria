<?php

function conectarParaLogin(): PDO
{
    $dsn = 'mysql:host=localhost;dbname=ferreteria;charset=utf8mb4';

    return new PDO($dsn, 'app_login', 'L0g1n_Ferr3_2026!', [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}

function conectarSegunRol(string $rol): PDO
{
    $credenciales = [
        'admin'     => ['app_admin',     'Adm1n_Ferr3_2026!'],
        'operador'  => ['app_operador',  '0p3r_Ferr3_2026!'],
        'auditor'   => ['app_auditor',   'Aud1t_Ferr3_2026!'],
        'proveedor' => ['app_proveedor', 'Pr0v_Ferr3_2026!'],
        'cliente'   => ['app_cliente',   'Cl13_Ferr3_2026!'],
    ];

    if (!isset($credenciales[$rol])) {
        throw new RuntimeException("Rol no reconocido: $rol");
    }

    [$usuario, $password] = $credenciales[$rol];
    $dsn = 'mysql:host=localhost;dbname=ferreteria;charset=utf8mb4';

    return new PDO($dsn, $usuario, $password, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ]);
}