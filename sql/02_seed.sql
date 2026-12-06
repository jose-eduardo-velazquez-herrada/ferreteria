USE ferreteria;

INSERT INTO paises (iso2, iso3, nombre, nacionalidad, codigo_tel, activo) VALUES
('MX', 'MEX', 'México', 'Mexicana', '+52', 1),
('US', 'USA', 'Estados Unidos', 'Estadounidense', '+1', 1),
('DE', 'DEU', 'Alemania', 'Alemana', '+49', 1),
('JP', 'JPN', 'Japón', 'Japonesa', '+81', 1);

INSERT INTO roles (nombre, descripcion, nivel_acceso, activo) VALUES
('admin', 'Administrador del sistema', 10, 1),
('operador', 'Operador de inventario y ventas', 7, 1),
('auditor', 'Auditor de reportes y bitacora', 5, 1),
('proveedor', 'Proveedor de insumos y ordenes', 4, 1),
('cliente', 'Cliente de tienda en linea', 1, 1);

INSERT INTO categorias (nombre, descripcion, activa) VALUES
('Herramientas Manuales', 'Martillos, llaves, desarmadores y pinzas', 1),
('Herramientas Electricas', 'Taladros, esmeriladoras y sierras', 1),
('Material Electrico', 'Cable, contactos, interruptores y cintas', 1),
('Plomeria', 'Tuberias, valvulas, coples y selladores', 1),
('Fijacion y Tornilleria', 'Tornillos, taquetes, pijas y anclas', 1),
('Pinturas y Recubrimientos', 'Pinturas vinilicas, esmaltes y brochas', 1);

INSERT INTO marcas (nombre, id_pais, sitio_web, activa) VALUES
('Truper', 1, 'https://www.truper.com', 1),
('Pretul', 1, 'https://www.pretul.com', 1),
('Bosch', 3, 'https://www.bosch.com', 1),
('Makita', 4, 'https://www.makita.com', 1),
('Coflex', 1, 'https://www.coflex.com.mx', 1);

INSERT INTO proveedores (razon_social, contacto, telefono, email, id_pais, activo) VALUES
('Distribuidora Ferretera Centro S.A.', 'Luis Ramirez', '4491112233', 'ventas@ferrecentro.mx', 1, 1),
('Suministros Industriales del Bajio S.A.', 'Ana Morales', '4494445566', 'contacto@suministrosbajio.mx', 1, 1);

INSERT INTO clientes (nombre, apellido, email, telefono, id_pais, puntos_lealtad, activo) VALUES
('Carlos', 'Hernandez', 'carlos.hernandez@correo.mx', '4492223344', 1, 120, 1),
('Sofia', 'Mendoza', 'sofia.mendoza@correo.mx', '4493334455', 1, 80, 1),
('Jose Eduardo', 'Velazquez Herrada', 'eduardo.velazquez@correo.mx', '4495556677', 1, 50, 1);

INSERT INTO usuarios (username, password_hash, nombre_completo, email, id_rol, id_cliente, id_proveedor, activo) VALUES
('admin1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrador General', 'admin1@ferreteria.local', (SELECT id_rol FROM roles WHERE nombre = 'admin'), NULL, NULL, 1),
('operador1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Operador de Almacen', 'operador1@ferreteria.local', (SELECT id_rol FROM roles WHERE nombre = 'operador'), NULL, NULL, 1),
('auditor1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Auditor de Sistema', 'auditor1@ferreteria.local', (SELECT id_rol FROM roles WHERE nombre = 'auditor'), NULL, NULL, 1),
('prov_centro', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Proveedor Centro', 'prov_centro@ferreteria.local', (SELECT id_rol FROM roles WHERE nombre = 'proveedor'), NULL, (SELECT id_proveedor FROM proveedores WHERE email = 'ventas@ferrecentro.mx'), 1),
('prov_bajio', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Proveedor Bajio', 'prov_bajio@ferreteria.local', (SELECT id_rol FROM roles WHERE nombre = 'proveedor'), NULL, (SELECT id_proveedor FROM proveedores WHERE email = 'contacto@suministrosbajio.mx'), 1),
('cli_carlos', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Carlos Hernandez', 'carlos.hernandez@correo.mx', (SELECT id_rol FROM roles WHERE nombre = 'cliente'), (SELECT id_cliente FROM clientes WHERE email = 'carlos.hernandez@correo.mx'), NULL, 1),
('cli_sofia', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Sofia Mendoza', 'sofia.mendoza@correo.mx', (SELECT id_rol FROM roles WHERE nombre = 'cliente'), (SELECT id_cliente FROM clientes WHERE email = 'sofia.mendoza@correo.mx'), NULL, 1),
('jose_eduardo_velazquez_herrada', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Jose Eduardo Velazquez Herrada', 'eduardo.velazquez@correo.mx', (SELECT id_rol FROM roles WHERE nombre = 'cliente'), (SELECT id_cliente FROM clientes WHERE email = 'eduardo.velazquez@correo.mx'), NULL, 1);

INSERT INTO direcciones_cliente (id_cliente, alias, calle, numero_exterior, colonia, ciudad, codigo_postal, id_pais, es_predeterminada, activa) VALUES
((SELECT id_cliente FROM clientes WHERE email = 'carlos.hernandez@correo.mx'), 'Casa', 'Av. Adolfo Lopez Mateos', '410', 'Zona Centro', 'Aguascalientes', '20000', 1, 1, 1),
((SELECT id_cliente FROM clientes WHERE email = 'sofia.mendoza@correo.mx'), 'Oficina', 'Blvd. Jose Maria Chavez', '1205', 'Lindavista', 'Aguascalientes', '20270', 1, 1, 1),
((SELECT id_cliente FROM clientes WHERE email = 'eduardo.velazquez@correo.mx'), 'Principal', 'Calle Madero', '215', 'Centro', 'Aguascalientes', '20000', 1, 1, 1);

INSERT INTO productos (codigo_sku, nombre, descripcion, unidad_medida, id_categoria, id_marca, precio_compra, precio_venta, stock, stock_minimo, activo) VALUES
('FER-MAR-001', 'Martillo una 16 oz mango fibra', 'Martillo forjado en acero al carbono', 'pieza', 1, 1, 115.00, 169.00, 35, 8, 1),
('FER-TAL-002', 'Taladro rotomartillo 1/2 750W', 'Velocidad variable y reversible', 'pieza', 2, 3, 980.00, 1390.00, 14, 4, 1),
('FER-CAB-003', 'Rollo cable calibre 12 AWG 100m', 'Conductor de cobre multifilar', 'rollo', 3, 2, 1120.00, 1495.00, 18, 5, 1),
('FER-PLO-004', 'Valvula angular de esfera 1/2', 'Cuerpo de laton con conexion roscable', 'pieza', 4, 5, 68.00, 105.00, 45, 10, 1),
('FER-TOR-005', 'Caja taquete plastico 1/4 100 pzas', 'Incluye 100 taquetes y 100 pijas', 'caja', 5, 2, 52.00, 82.00, 50, 12, 1),
('FER-PIN-006', 'Cubeta pintura vinilica blanca 19L', 'Acabado mate lavable interiores', 'cubeta', 6, 1, 790.00, 1120.00, 12, 3, 1),
('FER-LLA-007', 'Llavenuda de 1/4', 'Excelente llavenuda para trabajos manuales', 'pieza', 1, 1, 55.00, 100.00, 50, 15, 1);

INSERT INTO tarjetas_cliente (id_cliente, alias, titular, marca, ultimos_4, mes_exp, anio_exp, predeterminada, activa) VALUES
((SELECT id_cliente FROM clientes WHERE email = 'carlos.hernandez@correo.mx'), 'BBVA Debito', 'Carlos Hernandez', 'Visa', '4512', 8, 2028, 1, 1),
((SELECT id_cliente FROM clientes WHERE email = 'eduardo.velazquez@correo.mx'), 'Principal', 'Jose Eduardo Velazquez Herrada', 'Mastercard', '8821', 11, 2029, 1, 1);