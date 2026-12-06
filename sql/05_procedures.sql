USE ferreteria;

DROP PROCEDURE IF EXISTS sp_reporte_resumen_dashboard;
DELIMITER $$
CREATE PROCEDURE sp_reporte_resumen_dashboard (
    OUT p_ventas_hoy     INT,
    OUT p_ingreso_hoy    DECIMAL(12,2),
    OUT p_ventas_mes     INT,
    OUT p_ingreso_mes    DECIMAL(12,2),
    OUT p_clientes_total INT,
    OUT p_stock_bajo     INT,
    OUT p_ticket_mes     DECIMAL(12,2)
)
BEGIN
    SELECT COUNT(*), COALESCE(SUM(total), 0.00)
      INTO p_ventas_hoy, p_ingreso_hoy
      FROM ventas
     WHERE DATE(fecha_venta) = CURDATE()
       AND estado = 'completada';

    SELECT COUNT(*), COALESCE(SUM(total), 0.00), COALESCE(AVG(total), 0.00)
      INTO p_ventas_mes, p_ingreso_mes, p_ticket_mes
      FROM ventas
     WHERE YEAR(fecha_venta) = YEAR(CURDATE())
       AND MONTH(fecha_venta) = MONTH(CURDATE())
       AND estado = 'completada';

    SELECT COUNT(*)
      INTO p_clientes_total
      FROM clientes
     WHERE activo = 1;

    SELECT COUNT(*)
      INTO p_stock_bajo
      FROM productos
     WHERE activo = 1
       AND stock <= stock_minimo;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_registrar_venta_transaccional;
DELIMITER $$
CREATE PROCEDURE sp_registrar_venta_transaccional (
    IN  p_folio              VARCHAR(30),
    IN  p_canal              VARCHAR(20),
    IN  p_id_cliente         INT UNSIGNED,
    IN  p_id_direccion_envio INT UNSIGNED,
    IN  p_id_usuario         INT UNSIGNED,
    IN  p_id_producto        INT UNSIGNED,
    IN  p_cantidad           INT UNSIGNED,
    IN  p_costo_envio        DECIMAL(10,2),
    IN  p_metodo_pago        VARCHAR(20),
    OUT p_id_venta_creada    INT UNSIGNED,
    OUT p_total_venta        DECIMAL(12,2)
)
BEGIN
    DECLARE v_precio_venta DECIMAL(10,2);
    DECLARE v_activo       TINYINT(1);
    DECLARE v_subtotal     DECIMAL(12,2);
    DECLARE v_not_found    TINYINT(1) DEFAULT 0;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_not_found = 1;

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_cantidad IS NULL OR p_cantidad = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La cantidad a vender debe ser mayor que cero.';
    END IF;

    IF p_costo_envio IS NULL OR p_costo_envio < 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El costo de envío no puede ser negativo.';
    END IF;

    IF p_canal NOT IN ('mostrador', 'en_linea', 'domicilio') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Canal de venta no válido.';
    END IF;

    IF p_metodo_pago NOT IN ('efectivo', 'tarjeta', 'transferencia') THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Método de pago no válido.';
    END IF;

    SELECT precio_venta, activo
      INTO v_precio_venta, v_activo
      FROM productos
     WHERE id_producto = p_id_producto;

    IF v_not_found = 1 OR v_precio_venta IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El producto solicitado no existe en el catálogo.';
    END IF;

    IF v_activo = 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El producto se encuentra inactivo.';
    END IF;

    SET v_subtotal = ROUND(v_precio_venta * p_cantidad, 2);
    SET p_total_venta = ROUND(v_subtotal + p_costo_envio, 2);

    START TRANSACTION;

        INSERT INTO ventas (
            folio, canal, id_cliente, id_direccion_envio, id_usuario,
            subtotal, costo_envio, total, estado
        ) VALUES (
            p_folio, p_canal, p_id_cliente, p_id_direccion_envio, p_id_usuario,
            v_subtotal, p_costo_envio, p_total_venta, 'completada'
        );

        SET p_id_venta_creada = LAST_INSERT_ID();

        INSERT INTO detalle_ventas (
            id_venta, id_producto, cantidad, precio_unitario, subtotal
        ) VALUES (
            p_id_venta_creada, p_id_producto, p_cantidad, v_precio_venta, v_subtotal
        );

        INSERT INTO pagos (
            id_venta, metodo, monto, referencia
        ) VALUES (
            p_id_venta_creada, p_metodo_pago, p_total_venta, CONCAT('AUTO-', p_folio)
        );

    COMMIT;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_reporte_ventas_periodo;
DELIMITER $$
CREATE PROCEDURE sp_reporte_ventas_periodo (
    IN p_fecha_desde DATE,
    IN p_fecha_hasta DATE
)
BEGIN
    IF p_fecha_desde IS NULL OR p_fecha_hasta IS NULL OR p_fecha_desde > p_fecha_hasta THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Rango de fechas inválido: fecha_desde no puede ser mayor que fecha_hasta.';
    END IF;

    SELECT
        DATE(v.fecha_venta) AS fecha,
        COUNT(*) AS num_ventas,
        SUM(v.canal = 'mostrador') AS ventas_mostrador,
        SUM(v.canal = 'en_linea') AS ventas_en_linea,
        SUM(v.canal = 'domicilio') AS ventas_domicilio,
        COALESCE(SUM(v.subtotal), 0.00) AS subtotal_total,
        COALESCE(SUM(v.costo_envio), 0.00) AS envios_total,
        COALESCE(SUM(v.total), 0.00) AS ingreso_total
      FROM ventas v
     WHERE DATE(v.fecha_venta) BETWEEN p_fecha_desde AND p_fecha_hasta
       AND v.estado = 'completada'
     GROUP BY DATE(v.fecha_venta)
     ORDER BY fecha ASC;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_reporte_top_productos;
DELIMITER $$
CREATE PROCEDURE sp_reporte_top_productos (
    IN p_limite INT
)
BEGIN
    IF p_limite IS NULL OR p_limite <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El parámetro p_limite debe ser un número entero mayor que cero.';
    END IF;

    SELECT
        p.codigo_sku,
        p.nombre AS producto,
        c.nombre AS categoria,
        m.nombre AS marca,
        SUM(dv.cantidad) AS unidades_vendidas,
        COALESCE(SUM(dv.subtotal), 0.00) AS monto_vendido
      FROM detalle_ventas dv
     INNER JOIN ventas v     ON dv.id_venta = v.id_venta
     INNER JOIN productos p  ON dv.id_producto = p.id_producto
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     INNER JOIN marcas m     ON p.id_marca = m.id_marca
     WHERE v.estado = 'completada'
     GROUP BY p.id_producto, p.codigo_sku, p.nombre, c.nombre, m.nombre
     ORDER BY unidades_vendidas DESC, monto_vendido DESC
     LIMIT p_limite;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_reporte_stock_bajo;
DELIMITER $$
CREATE PROCEDURE sp_reporte_stock_bajo (
    IN p_factor_minimo DECIMAL(5,2)
)
BEGIN
    IF p_factor_minimo IS NULL OR p_factor_minimo <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El factor mínimo debe ser mayor que cero (ejemplo: 1.00).';
    END IF;

    SELECT
        p.id_producto,
        p.codigo_sku,
        p.nombre AS producto,
        c.nombre AS categoria,
        p.unidad_medida,
        p.stock AS stock_actual,
        p.stock_minimo,
        GREATEST(0, CEIL(p.stock_minimo * p_factor_minimo) - p.stock) AS unidades_a_reponer,
        p.precio_compra,
        ROUND(GREATEST(0, CEIL(p.stock_minimo * p_factor_minimo) - p.stock) * p.precio_compra, 2) AS inversion_estimada
      FROM productos p
     INNER JOIN categorias c ON p.id_categoria = c.id_categoria
     WHERE p.activo = 1
       AND p.stock <= CEIL(p.stock_minimo * p_factor_minimo)
     ORDER BY unidades_a_reponer DESC, p.nombre ASC;
END$$
DELIMITER ;

DROP PROCEDURE IF EXISTS sp_reporte_comparativa_mensual_categorias;
DELIMITER $$
CREATE PROCEDURE sp_reporte_comparativa_mensual_categorias ()
BEGIN
    DECLARE v_id_categoria INT UNSIGNED;
    DECLARE v_categoria    VARCHAR(80);
    DECLARE v_mes_actual   DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_mes_anterior DECIMAL(12,2) DEFAULT 0.00;
    DECLARE v_variacion    DECIMAL(10,2) DEFAULT 0.00;
    DECLARE v_fin          TINYINT(1) DEFAULT 0;

    DECLARE cur_categorias CURSOR FOR
        SELECT id_categoria, nombre
          FROM categorias
         WHERE activa = 1
         ORDER BY nombre;

    DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_fin = 1;

    DROP TEMPORARY TABLE IF EXISTS tmp_comparativa_categorias;
    CREATE TEMPORARY TABLE tmp_comparativa_categorias (
        id_categoria INT UNSIGNED NOT NULL,
        categoria    VARCHAR(80)  NOT NULL,
        mes_actual   DECIMAL(12,2) NOT NULL,
        mes_anterior DECIMAL(12,2) NOT NULL,
        variacion_pct DECIMAL(10,2) NOT NULL
    ) ENGINE=InnoDB;

    OPEN cur_categorias;

    read_loop: LOOP
        FETCH cur_categorias INTO v_id_categoria, v_categoria;
        IF v_fin = 1 THEN
            LEAVE read_loop;
        END IF;

        SELECT COALESCE(SUM(dv.subtotal), 0.00)
          INTO v_mes_actual
          FROM detalle_ventas dv
         INNER JOIN ventas v   ON dv.id_venta = v.id_venta
         INNER JOIN productos p ON dv.id_producto = p.id_producto
         WHERE p.id_categoria = v_id_categoria
           AND v.estado = 'completada'
           AND YEAR(v.fecha_venta) = YEAR(CURDATE())
           AND MONTH(v.fecha_venta) = MONTH(CURDATE());

        SELECT COALESCE(SUM(dv.subtotal), 0.00)
          INTO v_mes_anterior
          FROM detalle_ventas dv
         INNER JOIN ventas v    ON dv.id_venta = v.id_venta
         INNER JOIN productos p ON dv.id_producto = p.id_producto
         WHERE p.id_categoria = v_id_categoria
           AND v.estado = 'completada'
           AND YEAR(v.fecha_venta) = YEAR(DATE_SUB(CURDATE(), INTERVAL 1 MONTH))
           AND MONTH(v.fecha_venta) = MONTH(DATE_SUB(CURDATE(), INTERVAL 1 MONTH));

        IF v_mes_anterior = 0 THEN
            IF v_mes_actual > 0 THEN
                SET v_variacion = 100.00;
            ELSE
                SET v_variacion = 0.00;
            END IF;
        ELSE
            SET v_variacion = ROUND(((v_mes_actual - v_mes_anterior) / v_mes_anterior) * 100, 2);
        END IF;

        INSERT INTO tmp_comparativa_categorias (
            id_categoria, categoria, mes_actual, mes_anterior, variacion_pct
        ) VALUES (
            v_id_categoria, v_categoria, v_mes_actual, v_mes_anterior, v_variacion
        );
    END LOOP;

    CLOSE cur_categorias;

    SELECT id_categoria, categoria, mes_actual, mes_anterior, variacion_pct
      FROM tmp_comparativa_categorias
     ORDER BY mes_actual DESC, categoria ASC;

    DROP TEMPORARY TABLE IF EXISTS tmp_comparativa_categorias;
END$$
DELIMITER ;

SELECT ROUTINE_NAME, ROUTINE_TYPE, DEFINER, SQL_DATA_ACCESS
  FROM information_schema.ROUTINES
 WHERE ROUTINE_SCHEMA = 'ferreteria'
   AND ROUTINE_TYPE = 'PROCEDURE'
 ORDER BY ROUTINE_NAME;
