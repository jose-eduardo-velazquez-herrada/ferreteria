USE ferreteria;

DROP TRIGGER IF EXISTS tr_usuarios_vinculo_bi;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_usuarios_vinculo_bi
BEFORE INSERT ON usuarios
FOR EACH ROW
BEGIN
    IF NEW.id_cliente IS NOT NULL AND NEW.id_proveedor IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un usuario no puede vincularse a cliente y proveedor al mismo tiempo.';
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS tr_usuarios_vinculo_bu;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_usuarios_vinculo_bu
BEFORE UPDATE ON usuarios
FOR EACH ROW
BEGIN
    IF NEW.id_cliente IS NOT NULL AND NEW.id_proveedor IS NOT NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Un usuario no puede vincularse a cliente y proveedor al mismo tiempo.';
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS tr_detalle_ventas_validar_bi;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_detalle_ventas_validar_bi
BEFORE INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    DECLARE v_stock     INT UNSIGNED;
    DECLARE v_nombre    VARCHAR(120);
    DECLARE v_activo    TINYINT(1);
    DECLARE v_msg       VARCHAR(255);
    DECLARE v_not_found TINYINT(1) DEFAULT 0;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_not_found = 1;

    SELECT nombre, stock, activo
      INTO v_nombre, v_stock, v_activo
      FROM productos
     WHERE id_producto = NEW.id_producto;

    IF v_not_found = 1 OR v_nombre IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El producto indicado en el detalle de venta no existe.';
    END IF;

    IF v_activo = 0 THEN
        SET v_msg = CONCAT('El producto "', v_nombre, '" está inactivo y no puede venderse.');
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = v_msg;
    END IF;

    IF v_stock < NEW.cantidad THEN
        SET v_msg = CONCAT('Stock insuficiente para "', v_nombre, '". Disponible: ', v_stock);
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = v_msg;
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS tr_detalle_ventas_descontar_ai;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_detalle_ventas_descontar_ai
AFTER INSERT ON detalle_ventas
FOR EACH ROW
BEGIN
    DECLARE v_stock_nuevo  INT UNSIGNED;
    DECLARE v_stock_minimo INT UNSIGNED;
    DECLARE v_nombre       VARCHAR(120);
    DECLARE v_folio        VARCHAR(30);

    UPDATE productos
       SET stock = stock - NEW.cantidad
     WHERE id_producto = NEW.id_producto;

    SELECT nombre, stock, stock_minimo
      INTO v_nombre, v_stock_nuevo, v_stock_minimo
      FROM productos
     WHERE id_producto = NEW.id_producto;

    SELECT folio
      INTO v_folio
      FROM ventas
     WHERE id_venta = NEW.id_venta;

    INSERT INTO auditoria (usuario_bd, tabla_afectada, accion, id_registro, detalle)
    VALUES (
        USER(),
        'productos',
        'DESCUENTO_VENTA',
        CAST(NEW.id_producto AS CHAR),
        CONCAT('Venta ', COALESCE(v_folio, NEW.id_venta), ': -', NEW.cantidad, ' en "', v_nombre, '" (stock actual: ', v_stock_nuevo, ')')
    );

    IF v_stock_nuevo <= v_stock_minimo THEN
        INSERT INTO alertas_stock (id_producto, stock_actual, stock_minimo, atendida)
        VALUES (NEW.id_producto, v_stock_nuevo, v_stock_minimo, 0);
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS tr_ventas_cancelar_devolver_stock_au;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_ventas_cancelar_devolver_stock_au
AFTER UPDATE ON ventas
FOR EACH ROW
BEGIN
    IF OLD.estado <> 'cancelada' AND NEW.estado = 'cancelada' THEN
        UPDATE productos p
        INNER JOIN detalle_ventas dv ON p.id_producto = dv.id_producto
           SET p.stock = p.stock + dv.cantidad
         WHERE dv.id_venta = NEW.id_venta;

        INSERT INTO auditoria (usuario_bd, tabla_afectada, accion, id_registro, detalle)
        VALUES (
            USER(),
            'ventas',
            'CANCELACION_VENTA',
            CAST(NEW.id_venta AS CHAR),
            CONCAT('Venta ', NEW.folio, ' cancelada; stock devuelto a productos asociados.')
        );
    END IF;
END$$
DELIMITER ;

DROP TRIGGER IF EXISTS tr_productos_auditar_precio_au;
DELIMITER $$
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER tr_productos_auditar_precio_au
AFTER UPDATE ON productos
FOR EACH ROW
BEGIN
    IF OLD.precio_venta <> NEW.precio_venta OR OLD.precio_compra <> NEW.precio_compra THEN
        INSERT INTO auditoria (usuario_bd, tabla_afectada, accion, id_registro, detalle)
        VALUES (
            USER(),
            'productos',
            'CAMBIO_PRECIO',
            CAST(NEW.id_producto AS CHAR),
            CONCAT(
                'Producto "', NEW.nombre, '": compra ', OLD.precio_compra, ' -> ', NEW.precio_compra,
                ', venta ', OLD.precio_venta, ' -> ', NEW.precio_venta
            )
        );
    END IF;
END$$
DELIMITER ;

SELECT TRIGGER_NAME, EVENT_MANIPULATION, ACTION_TIMING, EVENT_OBJECT_TABLE, DEFINER
  FROM information_schema.TRIGGERS
 WHERE TRIGGER_SCHEMA = 'ferreteria'
 ORDER BY EVENT_OBJECT_TABLE, ACTION_TIMING;