USE ferreteria;

DROP ROLE IF EXISTS 'rol_admin';
DROP ROLE IF EXISTS 'rol_operador';
DROP ROLE IF EXISTS 'rol_auditor';
DROP ROLE IF EXISTS 'rol_proveedor';
DROP ROLE IF EXISTS 'rol_cliente';

CREATE ROLE 'rol_admin';
CREATE ROLE 'rol_operador';
CREATE ROLE 'rol_auditor';
CREATE ROLE 'rol_proveedor';
CREATE ROLE 'rol_cliente';

GRANT ALL PRIVILEGES ON ferreteria.* TO 'rol_admin';

GRANT SELECT ON ferreteria.* TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.ventas TO 'rol_operador';
GRANT INSERT ON ferreteria.detalle_ventas TO 'rol_operador';
GRANT INSERT ON ferreteria.pagos TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.envios TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.compras TO 'rol_operador';
GRANT INSERT ON ferreteria.detalle_compras TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.productos TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.clientes TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.direcciones_cliente TO 'rol_operador';
GRANT INSERT, UPDATE ON ferreteria.tarjetas_cliente TO 'rol_operador';
GRANT UPDATE (atendida) ON ferreteria.alertas_stock TO 'rol_operador';
GRANT EXECUTE ON ferreteria.* TO 'rol_operador';

GRANT SELECT ON ferreteria.* TO 'rol_auditor';
GRANT EXECUTE ON ferreteria.* TO 'rol_auditor';

GRANT SELECT ON ferreteria.categorias TO 'rol_proveedor';
GRANT SELECT ON ferreteria.marcas TO 'rol_proveedor';
GRANT SELECT ON ferreteria.productos TO 'rol_proveedor';
GRANT SELECT ON ferreteria.proveedores TO 'rol_proveedor';
GRANT SELECT, UPDATE (estado, fecha_recepcion) ON ferreteria.compras TO 'rol_proveedor';
GRANT SELECT ON ferreteria.detalle_compras TO 'rol_proveedor';

GRANT SELECT ON ferreteria.paises TO 'rol_cliente';
GRANT SELECT ON ferreteria.categorias TO 'rol_cliente';
GRANT SELECT ON ferreteria.marcas TO 'rol_cliente';
GRANT SELECT ON ferreteria.productos TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE ON ferreteria.direcciones_cliente TO 'rol_cliente';
GRANT SELECT, INSERT, UPDATE ON ferreteria.tarjetas_cliente TO 'rol_cliente';
GRANT SELECT, INSERT ON ferreteria.ventas TO 'rol_cliente';
GRANT SELECT, INSERT ON ferreteria.detalle_ventas TO 'rol_cliente';
GRANT SELECT, INSERT ON ferreteria.pagos TO 'rol_cliente';
GRANT INSERT ON ferreteria.envios TO 'rol_cliente';

DROP USER IF EXISTS 'app_admin'@'localhost';
DROP USER IF EXISTS 'app_operador'@'localhost';
DROP USER IF EXISTS 'app_auditor'@'localhost';
DROP USER IF EXISTS 'app_proveedor'@'localhost';
DROP USER IF EXISTS 'app_cliente'@'localhost';

CREATE USER 'app_admin'@'localhost'     IDENTIFIED BY 'Adm1n_Ferr3_2026!';
CREATE USER 'app_operador'@'localhost'  IDENTIFIED BY '0p3r_Ferr3_2026!';
CREATE USER 'app_auditor'@'localhost'   IDENTIFIED BY 'Aud1t_Ferr3_2026!';
CREATE USER 'app_proveedor'@'localhost' IDENTIFIED BY 'Pr0v_Ferr3_2026!';
CREATE USER 'app_cliente'@'localhost'   IDENTIFIED BY 'Cl13_Ferr3_2026!';

GRANT 'rol_admin'     TO 'app_admin'@'localhost';
GRANT 'rol_operador'  TO 'app_operador'@'localhost';
GRANT 'rol_auditor'   TO 'app_auditor'@'localhost';
GRANT 'rol_proveedor' TO 'app_proveedor'@'localhost';
GRANT 'rol_cliente'   TO 'app_cliente'@'localhost';

SET DEFAULT ROLE 'rol_admin'     TO 'app_admin'@'localhost';
SET DEFAULT ROLE 'rol_operador'  TO 'app_operador'@'localhost';
SET DEFAULT ROLE 'rol_auditor'   TO 'app_auditor'@'localhost';
SET DEFAULT ROLE 'rol_proveedor' TO 'app_proveedor'@'localhost';
SET DEFAULT ROLE 'rol_cliente'   TO 'app_cliente'@'localhost';

DROP USER IF EXISTS 'app_login'@'localhost';
CREATE USER 'app_login'@'localhost' IDENTIFIED BY 'L0g1n_Ferr3_2026!';
GRANT SELECT ON ferreteria.usuarios TO 'app_login'@'localhost';
GRANT SELECT ON ferreteria.roles TO 'app_login'@'localhost';
GRANT SELECT ON ferreteria.paises TO 'app_login'@'localhost';
GRANT SELECT, INSERT ON ferreteria.clientes TO 'app_login'@'localhost';
GRANT INSERT ON ferreteria.usuarios TO 'app_login'@'localhost';
GRANT SELECT ON ferreteria.proveedores TO 'app_login'@'localhost';
GRANT UPDATE (ultimo_login) ON ferreteria.usuarios TO 'app_login'@'localhost';

DROP USER IF EXISTS 'trigger_runner'@'localhost';
CREATE USER 'trigger_runner'@'localhost' IDENTIFIED BY 'Tr1g_Ferr3_2026!';
GRANT SELECT, INSERT, UPDATE, TRIGGER ON ferreteria.* TO 'trigger_runner'@'localhost';

DROP USER IF EXISTS 'backup_user'@'localhost';
CREATE USER 'backup_user'@'localhost' IDENTIFIED BY 'B4ck_Ferr3_2026!';
GRANT SELECT, LOCK TABLES, SHOW VIEW, EVENT, TRIGGER ON ferreteria.* TO 'backup_user'@'localhost';

FLUSH PRIVILEGES;

SELECT user, host, account_locked
FROM mysql.user
WHERE user LIKE 'app_%' OR user IN ('trigger_runner', 'backup_user')
ORDER BY user;

SELECT TO_USER AS usuario, FROM_USER AS rol
FROM mysql.role_edges
ORDER BY usuario;