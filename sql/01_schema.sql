DROP DATABASE IF EXISTS ferreteria;
CREATE DATABASE ferreteria
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_0900_ai_ci;

USE ferreteria;

CREATE TABLE paises (
    id_pais      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    iso2         CHAR(2)     NOT NULL,
    iso3         CHAR(3)     NOT NULL,
    nombre       VARCHAR(80) NOT NULL,
    nacionalidad VARCHAR(60) NOT NULL,
    codigo_tel   VARCHAR(10) NOT NULL,
    activo       TINYINT(1)  NOT NULL DEFAULT 1,
    CONSTRAINT uq_paises_iso2 UNIQUE (iso2),
    CONSTRAINT uq_paises_iso3 UNIQUE (iso3),
    CONSTRAINT chk_paises_iso2_upper CHECK (iso2 COLLATE utf8mb4_0900_as_cs REGEXP '^[A-Z]{2}$'),
    CONSTRAINT chk_paises_iso3_upper CHECK (iso3 COLLATE utf8mb4_0900_as_cs REGEXP '^[A-Z]{3}$')
) ENGINE=InnoDB;

CREATE TABLE roles (
    id_rol       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(40)  NOT NULL,
    descripcion  VARCHAR(150) NOT NULL,
    nivel_acceso TINYINT UNSIGNED NOT NULL DEFAULT 1,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_roles_nombre UNIQUE (nombre),
    CONSTRAINT chk_roles_nivel CHECK (nivel_acceso BETWEEN 1 AND 10)
) ENGINE=InnoDB;

CREATE TABLE categorias (
    id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre       VARCHAR(80)  NOT NULL,
    descripcion  VARCHAR(200) NULL,
    activa       TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_categorias_nombre UNIQUE (nombre)
) ENGINE=InnoDB;

CREATE TABLE marcas (
    id_marca  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre    VARCHAR(80)  NOT NULL,
    id_pais   INT UNSIGNED NOT NULL,
    sitio_web VARCHAR(120) NULL,
    activa    TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_marcas_nombre UNIQUE (nombre),
    CONSTRAINT fk_marcas_pais FOREIGN KEY (id_pais)
        REFERENCES paises (id_pais)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE proveedores (
    id_proveedor INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    razon_social VARCHAR(120) NOT NULL,
    contacto     VARCHAR(100) NULL,
    telefono     VARCHAR(25)  NULL,
    email        VARCHAR(120) NULL,
    id_pais      INT UNSIGNED NOT NULL,
    activo       TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_proveedores_email UNIQUE (email),
    CONSTRAINT fk_proveedores_pais FOREIGN KEY (id_pais)
        REFERENCES paises (id_pais)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_proveedores_email CHECK (email IS NULL OR email LIKE '%@%.%')
) ENGINE=InnoDB;

CREATE TABLE clientes (
    id_cliente     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre         VARCHAR(80)  NOT NULL,
    apellido       VARCHAR(80)  NOT NULL,
    email          VARCHAR(120) NULL,
    telefono       VARCHAR(25)  NULL,
    id_pais        INT UNSIGNED NOT NULL,
    puntos_lealtad INT UNSIGNED NOT NULL DEFAULT 0,
    fecha_registro DATE         NOT NULL DEFAULT (CURRENT_DATE),
    activo         TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT uq_clientes_email UNIQUE (email),
    CONSTRAINT fk_clientes_pais FOREIGN KEY (id_pais)
        REFERENCES paises (id_pais)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_clientes_email CHECK (email IS NULL OR email LIKE '%@%.%')
) ENGINE=InnoDB;

CREATE TABLE usuarios (
    id_usuario      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username        VARCHAR(50)  NOT NULL,
    password_hash   VARCHAR(255) NOT NULL,
    nombre_completo VARCHAR(120) NOT NULL,
    email           VARCHAR(120) NOT NULL,
    id_rol          INT UNSIGNED NOT NULL,
    id_cliente      INT UNSIGNED NULL,
    id_proveedor    INT UNSIGNED NULL,
    activo          TINYINT(1)   NOT NULL DEFAULT 1,
    fecha_creacion  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    ultimo_login    DATETIME     NULL,
    CONSTRAINT uq_usuarios_username UNIQUE (username),
    CONSTRAINT uq_usuarios_email UNIQUE (email),
    CONSTRAINT uq_usuarios_cliente UNIQUE (id_cliente),
    CONSTRAINT uq_usuarios_proveedor UNIQUE (id_proveedor),
    CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol)
        REFERENCES roles (id_rol)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_usuarios_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes (id_cliente)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_usuarios_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores (id_proveedor)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT chk_usuarios_email CHECK (email LIKE '%@%.%')
) ENGINE=InnoDB;

CREATE TABLE direcciones_cliente (
    id_direccion      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente        INT UNSIGNED NOT NULL,
    alias             VARCHAR(50)  NOT NULL DEFAULT 'Principal',
    calle             VARCHAR(120) NOT NULL,
    numero_exterior   VARCHAR(20)  NOT NULL,
    colonia           VARCHAR(100) NOT NULL,
    ciudad            VARCHAR(80)  NOT NULL,
    codigo_postal     VARCHAR(10)  NOT NULL,
    id_pais           INT UNSIGNED NOT NULL,
    es_predeterminada TINYINT(1)   NOT NULL DEFAULT 0,
    activa            TINYINT(1)   NOT NULL DEFAULT 1,
    CONSTRAINT fk_direcciones_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes (id_cliente)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_direcciones_pais FOREIGN KEY (id_pais)
        REFERENCES paises (id_pais)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE productos (
    id_producto   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_sku    VARCHAR(40)    NOT NULL,
    nombre        VARCHAR(120)   NOT NULL,
    descripcion   VARCHAR(255)   NULL,
    unidad_medida VARCHAR(20)    NOT NULL DEFAULT 'pieza',
    id_categoria  INT UNSIGNED   NOT NULL,
    id_marca      INT UNSIGNED   NOT NULL,
    precio_compra DECIMAL(10,2)  NOT NULL,
    precio_venta  DECIMAL(10,2)  NOT NULL,
    stock         INT UNSIGNED   NOT NULL DEFAULT 0,
    stock_minimo  INT UNSIGNED   NOT NULL DEFAULT 5,
    activo        TINYINT(1)     NOT NULL DEFAULT 1,
    CONSTRAINT uq_productos_sku UNIQUE (codigo_sku),
    CONSTRAINT fk_productos_categoria FOREIGN KEY (id_categoria)
        REFERENCES categorias (id_categoria)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_productos_marca FOREIGN KEY (id_marca)
        REFERENCES marcas (id_marca)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_productos_precio_compra CHECK (precio_compra > 0),
    CONSTRAINT chk_productos_precio_venta_mayor CHECK (precio_venta > precio_compra),
    CONSTRAINT chk_productos_stock_minimo CHECK (stock_minimo >= 0)
) ENGINE=InnoDB;

CREATE TABLE ventas (
    id_venta           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio              VARCHAR(30)   NOT NULL,
    canal              ENUM('mostrador', 'en_linea', 'domicilio') NOT NULL DEFAULT 'mostrador',
    id_cliente         INT UNSIGNED  NULL,
    id_direccion_envio INT UNSIGNED  NULL,
    id_usuario         INT UNSIGNED  NOT NULL,
    fecha_venta        DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    costo_envio        DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    total              DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado             ENUM('completada', 'cancelada') NOT NULL DEFAULT 'completada',
    CONSTRAINT uq_ventas_folio UNIQUE (folio),
    CONSTRAINT fk_ventas_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes (id_cliente)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_ventas_direccion FOREIGN KEY (id_direccion_envio)
        REFERENCES direcciones_cliente (id_direccion)
        ON DELETE SET NULL
        ON UPDATE CASCADE,
    CONSTRAINT fk_ventas_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_ventas_subtotal CHECK (subtotal >= 0),
    CONSTRAINT chk_ventas_envio CHECK (costo_envio >= 0),
    CONSTRAINT chk_ventas_total CHECK (total >= 0)
) ENGINE=InnoDB;

CREATE TABLE detalle_ventas (
    id_detalle_venta INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta         INT UNSIGNED  NOT NULL,
    id_producto      INT UNSIGNED  NOT NULL,
    cantidad         INT UNSIGNED  NOT NULL,
    precio_unitario  DECIMAL(10,2) NOT NULL,
    subtotal         DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detalle_ventas_venta FOREIGN KEY (id_venta)
        REFERENCES ventas (id_venta)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_ventas_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_detalle_ventas_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_ventas_precio CHECK (precio_unitario > 0),
    CONSTRAINT chk_detalle_ventas_subtotal CHECK (subtotal >= 0)
) ENGINE=InnoDB;

CREATE TABLE pagos (
    id_pago    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta   INT UNSIGNED  NOT NULL,
    metodo     ENUM('efectivo', 'tarjeta', 'transferencia') NOT NULL,
    monto      DECIMAL(12,2) NOT NULL,
    referencia VARCHAR(80)   NULL,
    fecha_pago DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pagos_venta FOREIGN KEY (id_venta)
        REFERENCES ventas (id_venta)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_pagos_monto CHECK (monto > 0)
) ENGINE=InnoDB;

CREATE TABLE envios (
    id_envio         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_venta         INT UNSIGNED NOT NULL,
    id_direccion     INT UNSIGNED NOT NULL,
    numero_guia      VARCHAR(60)  NULL,
    estado           ENUM('pendiente', 'en_camino', 'entregado', 'cancelado') NOT NULL DEFAULT 'pendiente',
    fecha_programada DATE         NULL,
    fecha_entrega    DATETIME     NULL,
    CONSTRAINT uq_envios_venta UNIQUE (id_venta),
    CONSTRAINT uq_envios_guia UNIQUE (numero_guia),
    CONSTRAINT fk_envios_venta FOREIGN KEY (id_venta)
        REFERENCES ventas (id_venta)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_envios_direccion FOREIGN KEY (id_direccion)
        REFERENCES direcciones_cliente (id_direccion)
        ON DELETE RESTRICT
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE compras (
    id_compra       INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    folio_compra    VARCHAR(30)   NOT NULL,
    id_proveedor    INT UNSIGNED  NOT NULL,
    id_usuario      INT UNSIGNED  NOT NULL,
    fecha_compra    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    fecha_recepcion DATETIME      NULL,
    total           DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    estado          ENUM('pendiente', 'recibida', 'cancelada') NOT NULL DEFAULT 'pendiente',
    CONSTRAINT uq_compras_folio UNIQUE (folio_compra),
    CONSTRAINT fk_compras_proveedor FOREIGN KEY (id_proveedor)
        REFERENCES proveedores (id_proveedor)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT fk_compras_usuario FOREIGN KEY (id_usuario)
        REFERENCES usuarios (id_usuario)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_compras_total CHECK (total >= 0)
) ENGINE=InnoDB;

CREATE TABLE detalle_compras (
    id_detalle_compra INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_compra         INT UNSIGNED  NOT NULL,
    id_producto       INT UNSIGNED  NOT NULL,
    cantidad          INT UNSIGNED  NOT NULL,
    precio_unitario   DECIMAL(10,2) NOT NULL,
    subtotal          DECIMAL(12,2) NOT NULL,
    CONSTRAINT fk_detalle_compras_compra FOREIGN KEY (id_compra)
        REFERENCES compras (id_compra)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_compras_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON DELETE RESTRICT
        ON UPDATE CASCADE,
    CONSTRAINT chk_detalle_compras_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_compras_precio CHECK (precio_unitario > 0),
    CONSTRAINT chk_detalle_compras_subtotal CHECK (subtotal >= 0)
) ENGINE=InnoDB;

CREATE TABLE auditoria (
    id_auditoria   BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    usuario_bd     VARCHAR(100) NOT NULL,
    tabla_afectada VARCHAR(60)  NOT NULL,
    accion         VARCHAR(40)  NOT NULL,
    id_registro    VARCHAR(60)  NULL,
    detalle        VARCHAR(255) NOT NULL,
    fecha_evento   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE alertas_stock (
    id_alerta    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_producto  INT UNSIGNED NOT NULL,
    stock_actual INT UNSIGNED NOT NULL,
    stock_minimo INT UNSIGNED NOT NULL,
    atendida     TINYINT(1)   NOT NULL DEFAULT 0,
    fecha_alerta DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_alertas_producto FOREIGN KEY (id_producto)
        REFERENCES productos (id_producto)
        ON DELETE CASCADE
        ON UPDATE CASCADE
) ENGINE=InnoDB;

CREATE TABLE tarjetas_cliente (
    id_tarjeta     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    id_cliente     INT UNSIGNED NOT NULL,
    alias          VARCHAR(60)  NOT NULL DEFAULT 'Tarjeta principal',
    titular        VARCHAR(120) NOT NULL,
    marca          VARCHAR(30)  NOT NULL DEFAULT 'Visa',
    ultimos_4      CHAR(4)      NOT NULL,
    mes_exp        TINYINT UNSIGNED NOT NULL,
    anio_exp       SMALLINT UNSIGNED NOT NULL,
    predeterminada TINYINT(1)   NOT NULL DEFAULT 0,
    activa         TINYINT(1)   NOT NULL DEFAULT 1,
    fecha_registro DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tarjetas_cliente FOREIGN KEY (id_cliente)
        REFERENCES clientes (id_cliente)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    CONSTRAINT chk_tarjetas_mes CHECK (mes_exp BETWEEN 1 AND 12),
    CONSTRAINT chk_tarjetas_anio CHECK (anio_exp >= 2020)
) ENGINE=InnoDB;

CREATE INDEX idx_productos_nombre ON productos (nombre);

CREATE INDEX idx_ventas_fecha ON ventas (fecha_venta);
CREATE INDEX idx_ventas_estado ON ventas (estado);
CREATE INDEX idx_ventas_canal ON ventas (canal);

CREATE INDEX idx_compras_estado ON compras (estado);

CREATE INDEX idx_auditoria_fecha ON auditoria (fecha_evento);
CREATE INDEX idx_auditoria_tabla ON auditoria (tabla_afectada);

CREATE INDEX idx_alertas_atendida ON alertas_stock (atendida);