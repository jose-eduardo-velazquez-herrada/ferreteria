<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../config/database.php';

$usuario = requireLogin();
requireRol($usuario, ['cliente', 'admin', 'operador']);

$pdo = conectarSegunRol($usuario['rol']);
$puedeCrearProducto = in_array($usuario['rol'], ['admin', 'operador'], true);

if (!isset($_SESSION['carrito']) || !is_array($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}
if (!isset($_SESSION['facturas_pedidos']) || !is_array($_SESSION['facturas_pedidos'])) {
    $_SESSION['facturas_pedidos'] = [];
}

$mensaje = '';
$error   = '';
$idCliente = !empty($usuario['id_cliente']) ? (int)$usuario['id_cliente'] : null;
$nombreMostrar = (string)($usuario['nombre_completo'] ?? $usuario['nombre'] ?? $usuario['username'] ?? '');

if (isset($_GET['volver'])) {
    unset($_SESSION['ultimo_ticket']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'crear_producto') {
        if (!$puedeCrearProducto) {
            $error = 'No tienes permisos para registrar productos.';
        } else {
            $sku          = strtoupper(trim((string)($_POST['codigo_sku'] ?? '')));
            $nombreProd   = trim((string)($_POST['nombre_producto'] ?? ''));
            $unidadMedida = trim((string)($_POST['unidad_medida'] ?? 'pieza'));
            $idCatNuevo   = (int)($_POST['id_categoria_nuevo'] ?? 0);
            $idMarcaNuevo = (int)($_POST['id_marca_nuevo'] ?? 0);
            $precioCompra = (float)($_POST['precio_compra'] ?? 0);
            $precioVenta  = (float)($_POST['precio_venta'] ?? 0);
            $stockInicial = (int)($_POST['stock_inicial'] ?? 0);
            $stockMinimo  = (int)($_POST['stock_minimo'] ?? 5);
            $descripcion  = trim((string)($_POST['descripcion_producto'] ?? ''));

            if ($sku === '' || $nombreProd === '' || $idCatNuevo <= 0 || $idMarcaNuevo <= 0) {
                $error = 'Completa los campos obligatorios: Código SKU, Nombre, Categoría y Marca.';
            } elseif ($precioCompra <= 0 || $precioVenta <= $precioCompra) {
                $error = 'El precio de compra debe ser mayor a 0 y el precio de venta debe ser mayor al de compra.';
            } elseif ($stockInicial < 0 || $stockMinimo < 0) {
                $error = 'El stock inicial y el stock mínimo no pueden ser negativos.';
            } else {
                try {
                    $insProd = $pdo->prepare(
                        "INSERT INTO productos (
                            codigo_sku, nombre, descripcion, unidad_medida,
                            id_categoria, id_marca, precio_compra, precio_venta,
                            stock, stock_minimo, activo
                         ) VALUES (
                            :sku, :nombre, :descripcion, :unidad,
                            :id_categoria, :id_marca, :precio_compra, :precio_venta,
                            :stock, :stock_minimo, 1
                         )"
                    );
                    $insProd->execute([
                        ':sku'           => $sku,
                        ':nombre'        => $nombreProd,
                        ':descripcion'   => $descripcion !== '' ? $descripcion : null,
                        ':unidad'        => $unidadMedida !== '' ? $unidadMedida : 'pieza',
                        ':id_categoria'  => $idCatNuevo,
                        ':id_marca'      => $idMarcaNuevo,
                        ':precio_compra' => $precioCompra,
                        ':precio_venta'  => $precioVenta,
                        ':stock'         => $stockInicial,
                        ':stock_minimo'  => $stockMinimo,
                    ]);
                    $mensaje = "Producto '{$nombreProd}' ({$sku}) registrado correctamente.";
                } catch (Throwable $e) {
                    $error = 'No se pudo guardar el producto: ' . $e->getMessage();
                }
            }
        }
    }

    if ($accion === 'agregar_carrito') {
        $idProducto = (int)($_POST['id_producto'] ?? 0);
        $cantidad   = (int)($_POST['cantidad'] ?? 1);

        if ($idProducto <= 0 || $cantidad <= 0) {
            $error = 'Selecciona una cantidad válida.';
        } else {
            $stmtItem = $pdo->prepare(
                "SELECT id_producto, codigo_sku, nombre, precio_venta, stock
                 FROM productos
                 WHERE id_producto = :id AND activo = 1
                 LIMIT 1"
            );
            $stmtItem->execute([':id' => $idProducto]);
            $prodDb = $stmtItem->fetch();

            if (!$prodDb) {
                $error = 'El producto no existe o está inactivo.';
            } else {
                $actualEnCarrito = (int)($_SESSION['carrito'][$idProducto]['cantidad'] ?? 0);
                $nuevaCantidad   = $actualEnCarrito + $cantidad;

                if ($nuevaCantidad > (int)$prodDb['stock']) {
                    $error = "Stock insuficiente para {$prodDb['nombre']} (disponible: {$prodDb['stock']}).";
                } else {
                    $_SESSION['carrito'][$idProducto] = [
                        'id_producto'  => (int)$prodDb['id_producto'],
                        'codigo_sku'   => (string)$prodDb['codigo_sku'],
                        'nombre'       => (string)$prodDb['nombre'],
                        'precio_venta' => (float)$prodDb['precio_venta'],
                        'cantidad'     => $nuevaCantidad,
                    ];
                    $mensaje = "Se agregó '{$prodDb['nombre']}' al carrito.";
                }
            }
        }
    }

    if ($accion === 'quitar_carrito') {
        $idQuitar = (int)($_POST['id_producto'] ?? 0);
        unset($_SESSION['carrito'][$idQuitar]);
        $mensaje = 'Producto eliminado del carrito.';
    }

    if ($accion === 'vaciar_carrito') {
        $_SESSION['carrito'] = [];
        $mensaje = 'Carrito vaciado.';
    }

    if ($accion === 'confirmar_compra') {
        $metodoPago         = (string)($_POST['metodo_pago'] ?? 'tarjeta');
        $idDireccionElegida = (int)($_POST['id_direccion'] ?? 0);
        $nuevoPaisId        = (int)($_POST['nuevo_id_pais'] ?? 0);
        $nuevaCalle         = trim((string)($_POST['nueva_calle'] ?? ''));
        $nuevoNumExt        = preg_replace('/\D+/', '', (string)($_POST['nuevo_num_ext'] ?? ''));
        $nuevoNumInt        = trim((string)($_POST['nuevo_num_int'] ?? ''));
        $nuevaColonia       = trim((string)($_POST['nueva_colonia'] ?? ''));
        $nuevaEntreCalles   = trim((string)($_POST['nuevo_entre_calles'] ?? ''));
        $nuevaCiudad        = trim((string)($_POST['nueva_ciudad'] ?? ''));
        $nuevaCp            = preg_replace('/\D+/', '', (string)($_POST['nueva_cp'] ?? ''));
        $nuevaReferencia    = trim((string)($_POST['nuevo_referencia'] ?? ''));

        $idTarjetaElegida  = (int)($_POST['id_tarjeta'] ?? 0);
        $guardarTarjeta    = !empty($_POST['guardar_tarjeta']);
        $aliasTarjeta      = trim((string)($_POST['alias_tarjeta'] ?? 'Tarjeta principal'));
        $titularTarjeta    = trim((string)($_POST['titular_tarjeta'] ?? ''));
        $marcaTarjeta      = trim((string)($_POST['marca_tarjeta'] ?? 'Visa'));
        $numeroTarjetaRaw  = preg_replace('/\D+/', '', (string)($_POST['numero_tarjeta'] ?? ''));
        $expMes            = (int)($_POST['exp_mes'] ?? 0);
        $expAnio           = (int)($_POST['exp_anio'] ?? 0);
        $cvvRaw            = preg_replace('/\D+/', '', (string)($_POST['cvv_tarjeta'] ?? ''));

        $bancoOrigen       = trim((string)($_POST['banco_origen'] ?? ''));
        $refTransferencia  = trim((string)($_POST['ref_transferencia'] ?? ''));

        if (empty($_SESSION['carrito'])) {
            $error = 'Tu carrito está vacío.';
        } elseif ($usuario['rol'] === 'cliente' && $idCliente === null) {
            $error = 'Tu usuario no tiene un perfil de cliente vinculado.';
        } elseif ($idDireccionElegida <= 0) {
            if ($nuevoPaisId <= 0 || $nuevaCalle === '' || $nuevaCiudad === '') {
                $error = 'Selecciona una dirección de envío o elige el país y captura calle y ciudad.';
            } elseif ($nuevoNumExt === '' || !ctype_digit($nuevoNumExt)) {
                $error = 'El número exterior debe contener únicamente números.';
            } elseif ($nuevaCp === '' || strlen($nuevaCp) !== 5 || !ctype_digit($nuevaCp)) {
                $error = 'El código postal debe contener exactamente 5 dígitos numéricos.';
            }
        }

        if ($error === '' && $metodoPago === 'tarjeta' && $idTarjetaElegida <= 0) {
            if ($titularTarjeta === '' || strlen($numeroTarjetaRaw) < 12 || $expMes < 1 || $expMes > 12 || $expAnio < 2026 || strlen($cvvRaw) < 3 || strlen($cvvRaw) > 4) {
                $error = 'Selecciona una tarjeta guardada o completa titular, número, vencimiento y CVV (3 o 4 dígitos).';
            }
        } elseif ($error === '' && $metodoPago === 'transferencia') {
            if ($bancoOrigen === '' || $refTransferencia === '') {
                $error = 'Indica el banco emisor y el folio o referencia de tu transferencia.';
            }
        }

        if ($error === '') {
            try {
                $pdo->beginTransaction();

                $idDireccion = null;
                $resumenEnvio = 'Sin envío a domicilio';

                if ($idDireccionElegida > 0 && $idCliente !== null) {
                    $stmtDirVal = $pdo->prepare(
                        "SELECT d.id_direccion, d.calle, d.numero_exterior, d.colonia, d.ciudad, d.codigo_postal, p.nombre AS pais
                         FROM direcciones_cliente d
                         INNER JOIN paises p ON d.id_pais = p.id_pais
                         WHERE d.id_direccion = :id_dir AND d.id_cliente = :id_cli AND d.activa = 1
                         LIMIT 1"
                    );
                    $stmtDirVal->execute([
                        ':id_dir' => $idDireccionElegida,
                        ':id_cli' => $idCliente,
                    ]);
                    $rowDir = $stmtDirVal->fetch();
                    if (!$rowDir) {
                        throw new RuntimeException('La dirección seleccionada no es válida.');
                    }
                    $idDireccion = (int)$rowDir['id_direccion'];
                    $resumenEnvio = $rowDir['calle'] . ' #' . $rowDir['numero_exterior'] . ', ' . $rowDir['colonia'] . ', ' . $rowDir['ciudad'] . ', ' . $rowDir['pais'] . ' CP ' . $rowDir['codigo_postal'];
                } elseif ($nuevaCalle !== '' && $nuevaCiudad !== '' && $idCliente !== null) {
                    $coloniaFinal = $nuevaColonia !== '' ? $nuevaColonia : 'Centro';
                    $paisIdUso    = $nuevoPaisId > 0 ? $nuevoPaisId : 1;

                    $insDir = $pdo->prepare(
                        "INSERT INTO direcciones_cliente (id_cliente, id_pais, calle, numero_exterior, colonia, ciudad, codigo_postal, activa)
                         VALUES (:id_cliente, :id_pais, :calle, :num_ext, :colonia, :ciudad, :cp, 1)"
                    );
                    $insDir->execute([
                        ':id_cliente' => $idCliente,
                        ':id_pais'    => $paisIdUso,
                        ':calle'      => $nuevaCalle,
                        ':num_ext'    => $nuevoNumExt,
                        ':colonia'    => $coloniaFinal,
                        ':ciudad'     => $nuevaCiudad,
                        ':cp'         => $nuevaCp,
                    ]);
                    $idDireccion = (int)$pdo->lastInsertId();

                    $stmtNomPais = $pdo->prepare("SELECT nombre FROM paises WHERE id_pais = :id LIMIT 1");
                    $stmtNomPais->execute([':id' => $paisIdUso]);
                    $nombrePais = ($stmtNomPais->fetchColumn() ?: 'México');

                    $extrasDir = [];
                    if ($nuevoNumInt !== '') {
                        $extrasDir[] = 'Int. ' . $nuevoNumInt;
                    }
                    if ($nuevoEntreCalles !== '') {
                        $extrasDir[] = 'Entre ' . $nuevoEntreCalles;
                    }
                    if ($nuevaReferencia !== '') {
                        $extrasDir[] = 'Ref: ' . $nuevaReferencia;
                    }
                    $resumenEnvio = $nuevaCalle . ' #' . $nuevoNumExt . ', ' . $coloniaFinal . ', ' . $nuevaCiudad . ', ' . $nombrePais . ' CP ' . $nuevaCp;
                    if (!empty($extrasDir)) {
                        $resumenEnvio .= ' (' . implode(' | ', $extrasDir) . ')';
                    }
                }

                $etiquetaTarjeta = '';
                if ($metodoPago === 'tarjeta') {
                    if ($idTarjetaElegida > 0 && $idCliente !== null) {
                        $stmtTar = $pdo->prepare(
                            "SELECT id_tarjeta, alias, marca, ultimos_4
                             FROM tarjetas_cliente
                             WHERE id_tarjeta = :id_tar AND id_cliente = :id_cli AND activa = 1
                             LIMIT 1"
                        );
                        $stmtTar->execute([
                            ':id_tar' => $idTarjetaElegida,
                            ':id_cli' => $idCliente,
                        ]);
                        $rowTar = $stmtTar->fetch();
                        if (!$rowTar) {
                            throw new RuntimeException('La tarjeta guardada seleccionada no es válida.');
                        }
                        $etiquetaTarjeta = $rowTar['alias'] . ' (' . $rowTar['marca'] . ' *' . $rowTar['ultimos_4'] . ')';
                    } else {
                        $ultimos4 = substr($numeroTarjetaRaw, -4);
                        $etiquetaTarjeta = $marcaTarjeta . ' *' . $ultimos4;
                        if ($guardarTarjeta && $idCliente !== null) {
                            $insTar = $pdo->prepare(
                                "INSERT INTO tarjetas_cliente (
                                    id_cliente, alias, titular, marca, ultimos_4, mes_exp, anio_exp, predeterminada, activa
                                 ) VALUES (
                                    :id_cliente, :alias, :titular, :marca, :ultimos_4, :mes_exp, :anio_exp, 0, 1
                                 )"
                            );
                            $insTar->execute([
                                ':id_cliente' => $idCliente,
                                ':alias'      => $aliasTarjeta !== '' ? $aliasTarjeta : $etiquetaTarjeta,
                                ':titular'    => $titularTarjeta,
                                ':marca'      => $marcaTarjeta,
                                ':ultimos_4'  => $ultimos4,
                                ':mes_exp'    => $expMes,
                                ':anio_exp'   => $expAnio,
                            ]);
                        }
                    }
                }

                $subtotal = 0.0;
                $itemsValidados = [];

                $stmtCheck = $pdo->prepare(
                    "SELECT id_producto, codigo_sku, nombre, precio_venta, stock
                     FROM productos
                     WHERE id_producto = :id AND activo = 1"
                );

                foreach ($_SESSION['carrito'] as $item) {
                    $stmtCheck->execute([':id' => (int)$item['id_producto']]);
                    $pActual = $stmtCheck->fetch();

                    if (!$pActual || (int)$pActual['stock'] < (int)$item['cantidad']) {
                        throw new RuntimeException("Stock insuficiente para: " . ($item['nombre'] ?? 'producto'));
                    }

                    $precioUnit = (float)$pActual['precio_venta'];
                    $cant       = (int)$item['cantidad'];
                    $subLinea   = round($precioUnit * $cant, 2);
                    $subtotal  += $subLinea;

                    $itemsValidados[] = [
                        'id_producto'     => (int)$pActual['id_producto'],
                        'codigo_sku'      => (string)$pActual['codigo_sku'],
                        'nombre'          => (string)$pActual['nombre'],
                        'cantidad'        => $cant,
                        'precio_unitario' => $precioUnit,
                        'subtotal'        => $subLinea,
                    ];
                }

                $costoEnvio = ($idDireccion !== null) ? 50.00 : 0.00;
                $totalVenta = round($subtotal + $costoEnvio, 2);
                $folio      = 'V-WEB-' . date('ymdHis') . '-' . random_int(10, 99);
                $fechaTicket = date('Y-m-d H:i:s');

                $insVenta = $pdo->prepare(
                    "INSERT INTO ventas (
                        folio, canal, id_cliente, id_direccion_envio, id_usuario,
                        subtotal, costo_envio, total, estado
                     ) VALUES (
                        :folio, 'en_linea', :id_cliente, :id_direccion, :id_usuario,
                        :subtotal, :costo_envio, :total, 'completada'
                     )"
                );
                $insVenta->execute([
                    ':folio'        => $folio,
                    ':id_cliente'   => $idCliente,
                    ':id_direccion' => $idDireccion,
                    ':id_usuario'   => (int)$usuario['id_usuario'],
                    ':subtotal'     => $subtotal,
                    ':costo_envio'  => $costoEnvio,
                    ':total'        => $totalVenta,
                ]);
                $idVenta = (int)$pdo->lastInsertId();

                $insDet = $pdo->prepare(
                    "INSERT INTO detalle_ventas (id_venta, id_producto, cantidad, precio_unitario, subtotal)
                     VALUES (:id_venta, :id_producto, :cantidad, :precio_unitario, :subtotal)"
                );
                foreach ($itemsValidados as $linea) {
                    $insDet->execute([
                        ':id_venta'        => $idVenta,
                        ':id_producto'     => $linea['id_producto'],
                        ':cantidad'        => $linea['cantidad'],
                        ':precio_unitario' => $linea['precio_unitario'],
                        ':subtotal'        => $linea['subtotal'],
                    ]);
                }

                $referenciaPago = 'REF-' . $folio;
                $detallePagoTexto = ucfirst($metodoPago);
                if ($metodoPago === 'tarjeta' && $etiquetaTarjeta !== '') {
                    $referenciaPago .= ' - ' . $etiquetaTarjeta;
                    $detallePagoTexto .= ' · ' . $etiquetaTarjeta;
                } elseif ($metodoPago === 'transferencia') {
                    $referenciaPago = 'SPEI-' . $refTransferencia . ' [' . $bancoOrigen . ']';
                    $detallePagoTexto .= ' · ' . $bancoOrigen . ' (Ref: ' . $refTransferencia . ')';
                }

                $insPago = $pdo->prepare(
                    "INSERT INTO pagos (id_venta, metodo, monto, referencia)
                     VALUES (:id_venta, :metodo, :monto, :referencia)"
                );
                $insPago->execute([
                    ':id_venta'   => $idVenta,
                    ':metodo'     => $metodoPago,
                    ':monto'      => $totalVenta,
                    ':referencia' => $referenciaPago,
                ]);

                $guiaGenerada = null;
                if ($idDireccion !== null) {
                    $guiaGenerada = 'GUIA-' . random_int(100000, 999999);
                    $insEnvio = $pdo->prepare(
                        "INSERT INTO envios (id_venta, id_direccion, numero_guia, estado)
                         VALUES (:id_venta, :id_direccion, :guia, 'pendiente')"
                    );
                    $insEnvio->execute([
                        ':id_venta'     => $idVenta,
                        ':id_direccion' => $idDireccion,
                        ':guia'         => $guiaGenerada,
                    ]);
                }

                $pdo->commit();
                $_SESSION['carrito'] = [];
                $_SESSION['ultimo_ticket'] = [
                    'id_venta'     => $idVenta,
                    'folio'        => $folio,
                    'fecha'        => $fechaTicket,
                    'cliente'      => $nombreMostrar,
                    'metodo_pago'  => $detallePagoTexto,
                    'referencia'   => $referenciaPago,
                    'envio'        => $resumenEnvio,
                    'guia'         => $guiaGenerada,
                    'items'        => $itemsValidados,
                    'subtotal'     => $subtotal,
                    'costo_envio'  => $costoEnvio,
                    'total'        => $totalVenta,
                ];
                $mensaje = "Pedido {$folio} confirmado correctamente.";
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $error = 'No se pudo procesar el carrito: ' . $e->getMessage();
            }
        }
    }

    if ($accion === 'guardar_factura') {
        $folioFac = trim((string)($_POST['folio_factura'] ?? ''));
        $rfcFac   = strtoupper(trim((string)($_POST['rfc_factura'] ?? '')));
        $razonFac = trim((string)($_POST['razon_social'] ?? ''));
        $cpFac    = preg_replace('/\D+/', '', (string)($_POST['cp_fiscal'] ?? ''));
        $usoCfdi  = trim((string)($_POST['uso_cfdi'] ?? 'G03'));

        if ($folioFac === '' || strlen($rfcFac) < 12 || $razonFac === '' || strlen($cpFac) !== 5) {
            $error = 'Completa RFC válido, razón social y código postal fiscal de 5 dígitos para facturar.';
        } else {
            $_SESSION['facturas_pedidos'][$folioFac] = [
                'rfc'          => $rfcFac,
                'razon_social' => $razonFac,
                'cp_fiscal'    => $cpFac,
                'uso_cfdi'     => $usoCfdi,
                'emitida_en'   => date('Y-m-d H:i:s'),
            ];
            if (!empty($_SESSION['ultimo_ticket']) && $_SESSION['ultimo_ticket']['folio'] === $folioFac) {
                $_SESSION['ultimo_ticket']['factura'] = $_SESSION['facturas_pedidos'][$folioFac];
            }
            $mensaje = "Factura solicitada y vinculada al folio {$folioFac} (RFC: {$rfcFac}).";
        }
    }

    if ($accion === 'ver_ticket_historial') {
        $idVentaVer = (int)($_POST['id_venta'] ?? 0);
        if ($idVentaVer > 0) {
            $stmtV = $pdo->prepare(
                "SELECT v.id_venta, v.folio, v.fecha_venta, v.subtotal, v.costo_envio, v.total,
                        d.calle, d.numero_exterior, d.colonia, d.ciudad, d.codigo_postal, pa.nombre AS pais
                 FROM ventas v
                 LEFT JOIN direcciones_cliente d ON d.id_direccion = v.id_direccion_envio
                 LEFT JOIN paises pa ON pa.id_pais = d.id_pais
                 WHERE v.id_venta = :id_venta
                 LIMIT 1"
            );
            $stmtV->execute([':id_venta' => $idVentaVer]);
            $vRow = $stmtV->fetch();

            if ($vRow) {
                $stmtD = $pdo->prepare(
                    "SELECT dv.cantidad, dv.precio_unitario, dv.subtotal, pr.codigo_sku, pr.nombre
                     FROM detalle_ventas dv
                     INNER JOIN productos pr ON pr.id_producto = dv.id_producto
                     WHERE dv.id_venta = :id_venta"
                );
                $stmtD->execute([':id_venta' => $idVentaVer]);
                $detRows = $stmtD->fetchAll();

                $envTexto = 'Sin envío a domicilio';
                if (!empty($vRow['calle'])) {
                    $envTexto = $vRow['calle'] . ' #' . $vRow['numero_exterior'] . ', ' . $vRow['colonia'] . ', ' . $vRow['ciudad'] . ', ' . ($vRow['pais'] ?? 'México') . ' CP ' . $vRow['codigo_postal'];
                }

                $folioHist = (string)$vRow['folio'];
                $_SESSION['ultimo_ticket'] = [
                    'id_venta'    => (int)$vRow['id_venta'],
                    'folio'       => $folioHist,
                    'fecha'       => (string)($vRow['fecha_venta'] ?? date('Y-m-d H:i:s')),
                    'cliente'     => $nombreMostrar,
                    'metodo_pago' => 'Registrado en venta',
                    'referencia'  => 'REF-' . $folioHist,
                    'envio'       => $envTexto,
                    'guia'        => null,
                    'items'       => $detRows,
                    'subtotal'    => (float)$vRow['subtotal'],
                    'costo_envio' => (float)$vRow['costo_envio'],
                    'total'       => (float)$vRow['total'],
                    'factura'     => $_SESSION['facturas_pedidos'][$folioHist] ?? null,
                ];
            }
        }
    }
}

$ticketActivo = $_SESSION['ultimo_ticket'] ?? null;
if (is_array($ticketActivo) && !isset($ticketActivo['factura']) && isset($_SESSION['facturas_pedidos'][$ticketActivo['folio']])) {
    $ticketActivo['factura'] = $_SESSION['facturas_pedidos'][$ticketActivo['folio']];
}

$buscar    = trim((string)($_GET['q'] ?? ''));
$idCatFilt = (int)($_GET['categoria'] ?? 0);

$categorias = $pdo->query("SELECT id_categoria, nombre FROM categorias WHERE activa = 1 ORDER BY nombre")->fetchAll();
$marcas     = $pdo->query("SELECT id_marca, nombre FROM marcas WHERE activa = 1 ORDER BY nombre")->fetchAll();
$paises     = $pdo->query("SELECT id_pais, nombre FROM paises ORDER BY id_pais ASC")->fetchAll();

$direccionesCliente = [];
$tarjetasCliente    = [];
$historialVentas    = [];
if ($idCliente !== null) {
    $stmtDirs = $pdo->prepare(
        "SELECT d.id_direccion, d.calle, d.numero_exterior, d.colonia, d.ciudad, d.codigo_postal, p.nombre AS pais
         FROM direcciones_cliente d
         INNER JOIN paises p ON d.id_pais = p.id_pais
         WHERE d.id_cliente = :id_cliente AND d.activa = 1
         ORDER BY d.id_direccion DESC"
    );
    $stmtDirs->execute([':id_cliente' => $idCliente]);
    $direccionesCliente = $stmtDirs->fetchAll();

    $stmtTars = $pdo->prepare(
        "SELECT id_tarjeta, alias, marca, ultimos_4, mes_exp, anio_exp
         FROM tarjetas_cliente
         WHERE id_cliente = :id_cliente AND activa = 1
         ORDER BY predeterminada DESC, id_tarjeta DESC"
    );
    $stmtTars->execute([':id_cliente' => $idCliente]);
    $tarjetasCliente = $stmtTars->fetchAll();

    $stmtHist = $pdo->prepare(
        "SELECT v.id_venta, v.folio, v.fecha_venta, v.total, v.estado
         FROM ventas v
         WHERE v.id_cliente = :id_cliente
         ORDER BY v.id_venta DESC
         LIMIT 15"
    );
    $stmtHist->execute([':id_cliente' => $idCliente]);
    $historialVentas = $stmtHist->fetchAll();
}

$sqlProd = "SELECT p.id_producto, p.codigo_sku, p.nombre, p.descripcion, p.unidad_medida,
                   p.precio_venta, p.stock, c.nombre AS categoria, m.nombre AS marca
            FROM productos p
            INNER JOIN categorias c ON p.id_categoria = c.id_categoria
            INNER JOIN marcas m     ON p.id_marca = m.id_marca
            WHERE p.activo = 1";
$params = [];

if ($buscar !== '') {
    $sqlProd .= " AND (p.nombre LIKE :buscar OR p.codigo_sku LIKE :buscar)";
    $params[':buscar'] = '%' . $buscar . '%';
}
if ($idCatFilt > 0) {
    $sqlProd .= " AND p.id_categoria = :id_cat";
    $params[':id_cat'] = $idCatFilt;
}
$sqlProd .= " ORDER BY p.nombre ASC";

$stmtProd = $pdo->prepare($sqlProd);
$stmtProd->execute($params);
$productos = $stmtProd->fetchAll();

$totalArticulosCarrito = 0;
$subtotalCarrito = 0.0;
foreach ($_SESSION['carrito'] as $it) {
    $totalArticulosCarrito += (int)$it['cantidad'];
    $subtotalCarrito += (float)$it['precio_venta'] * (int)$it['cantidad'];
}
$envioEstimadoCarrito = ($idCliente !== null) ? 50.00 : 0.00;
$totalCarrito = round($subtotalCarrito + $envioEstimadoCarrito, 2);

$tituloPagina = 'Catálogo en Línea — Ferretería';
require_once __DIR__ . '/../../includes/header.php';
?>

<style>
@media print {
  .no-print { display: none !important; }
  body { background: #ffffff !important; }
}
</style>

<div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-6 no-print">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Catálogo de Ferretería en Línea</h1>
    <p class="text-sm text-slate-500">Agrega varios artículos al carrito y confirma tu pedido en una sola orden.</p>
  </div>

  <form method="GET" class="flex flex-wrap gap-2">
    <input type="text" name="q" placeholder="Buscar producto o SKU..."
           value="<?= htmlspecialchars((string)$buscar, ENT_QUOTES, 'UTF-8') ?>"
           class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
    <select name="categoria" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
      <option value="0">Todas las categorías</option>
      <?php foreach ($categorias as $cat): ?>
        <option value="<?= (int)$cat['id_categoria'] ?>" <?= $idCatFilt === (int)$cat['id_categoria'] ? 'selected' : '' ?>>
          <?= htmlspecialchars((string)($cat['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
        </option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="bg-slate-900 hover:bg-slate-800 text-white px-4 py-2 rounded-lg text-sm font-medium">
      Filtrar
    </button>
  </form>
</div>

<?php if ($mensaje !== ''): ?>
  <div class="mb-5 p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm no-print">
    <?= htmlspecialchars((string)$mensaje, ENT_QUOTES, 'UTF-8') ?>
  </div>
<?php endif; ?>

<?php if ($error !== ''): ?>
  <div class="mb-5 p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-sm no-print">
    <?= htmlspecialchars((string)$error, ENT_QUOTES, 'UTF-8') ?>
  </div>
<?php endif; ?>

<?php if ($puedeCrearProducto): ?>
  <section class="mb-8 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 no-print">
    <h2 class="text-lg font-bold text-slate-900 mb-4">Nuevo Producto</h2>
    <form method="POST" class="space-y-4">
      <input type="hidden" name="accion" value="crear_producto">

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Código SKU *</label>
          <input type="text" name="codigo_sku" required maxlength="40" placeholder="FER-LLA-007"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm uppercase">
        </div>
        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Nombre *</label>
          <input type="text" name="nombre_producto" required maxlength="120" placeholder="Llavenuda de 1/4"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Unidad de medida</label>
          <select name="unidad_medida" class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <option value="pieza">pieza</option>
            <option value="caja">caja</option>
            <option value="rollo">rollo</option>
            <option value="cubeta">cubeta</option>
            <option value="metro">metro</option>
            <option value="juego">juego</option>
          </select>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Categoría *</label>
          <select name="id_categoria_nuevo" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <?php foreach ($categorias as $cat): ?>
              <option value="<?= (int)$cat['id_categoria'] ?>">
                <?= htmlspecialchars((string)($cat['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Marca *</label>
          <select name="id_marca_nuevo" required class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
            <?php foreach ($marcas as $mar): ?>
              <option value="<?= (int)$mar['id_marca'] ?>">
                <?= htmlspecialchars((string)($mar['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Precio compra *</label>
          <input type="number" name="precio_compra" required step="0.01" min="0.01" placeholder="55.00"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Precio venta *</label>
          <input type="number" name="precio_venta" required step="0.01" min="0.02" placeholder="100.00"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Stock inicial</label>
          <input type="number" name="stock_inicial" min="0" value="0"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
        <div>
          <label class="block text-xs font-semibold text-slate-700 mb-1">Stock mínimo</label>
          <input type="number" name="stock_minimo" min="0" value="5"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
        <div class="md:col-span-2">
          <label class="block text-xs font-semibold text-slate-700 mb-1">Descripción</label>
          <input type="text" name="descripcion_producto" maxlength="255" placeholder="Excelente llavenuda para trabajos manuales"
                 class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm">
        </div>
      </div>

      <div>
        <button type="submit"
                class="bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold px-6 py-2.5 rounded-lg text-sm">
          Guardar producto
        </button>
      </div>
    </form>
  </section>
<?php endif; ?>

<?php if (is_array($ticketActivo)): ?>
  <section id="ticket_compra" class="mb-8 bg-white rounded-2xl border-2 border-slate-300 shadow-md p-6 max-w-3xl mx-auto">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 pb-4 border-b border-dashed border-slate-300">
      <div>
        <div class="text-xs uppercase tracking-wider font-semibold text-amber-600">Ticket de Compra · Ferretería Web</div>
        <h2 class="text-xl font-bold text-slate-900">Folio: <?= htmlspecialchars((string)($ticketActivo['folio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
        <p class="text-xs text-slate-500">Fecha: <?= htmlspecialchars((string)($ticketActivo['fecha'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · Cliente: <?= htmlspecialchars((string)($ticketActivo['cliente'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
      </div>
      <div class="text-sm text-slate-700">
        <div><span class="font-semibold">Pago:</span> <?= htmlspecialchars((string)($ticketActivo['metodo_pago'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        <?php if (!empty($ticketActivo['guia'])): ?>
          <div class="text-xs text-slate-500">Guía: <?= htmlspecialchars((string)$ticketActivo['guia'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
      </div>
    </div>

    <div class="py-3 border-b border-dashed border-slate-300 text-sm">
      <div class="font-semibold text-slate-800 mb-1">Datos de envío</div>
      <p class="text-slate-600"><?= htmlspecialchars((string)($ticketActivo['envio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
    </div>

    <div class="py-4 border-b border-dashed border-slate-300 overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead>
          <tr class="text-xs text-slate-500 border-b border-slate-200">
            <th class="py-1.5">SKU</th>
            <th class="py-1.5">Artículo</th>
            <th class="py-1.5 text-center">Cant.</th>
            <th class="py-1.5 text-right">P. Unit.</th>
            <th class="py-1.5 text-right">Importe</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($ticketActivo['items'] as $itTicket): ?>
            <tr>
              <td class="py-2 font-mono text-xs text-slate-500"><?= htmlspecialchars((string)($itTicket['codigo_sku'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-2 font-medium text-slate-900"><?= htmlspecialchars((string)($itTicket['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-2 text-center"><?= (int)$itTicket['cantidad'] ?></td>
              <td class="py-2 text-right">$<?= number_format((float)$itTicket['precio_unitario'], 2) ?></td>
              <td class="py-2 text-right font-semibold">$<?= number_format((float)$itTicket['subtotal'], 2) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="pt-4 flex flex-col items-end space-y-1 text-sm">
      <div class="flex justify-between w-56 text-slate-600">
        <span>Subtotal:</span>
        <span>$<?= number_format((float)$ticketActivo['subtotal'], 2) ?></span>
      </div>
      <div class="flex justify-between w-56 text-slate-600">
        <span>Envío:</span>
        <span>$<?= number_format((float)$ticketActivo['costo_envio'], 2) ?></span>
      </div>
      <div class="flex justify-between w-56 font-bold text-base text-slate-900 pt-1 border-t border-slate-200">
        <span>Total:</span>
        <span>$<?= number_format((float)$ticketActivo['total'], 2) ?> MXN</span>
      </div>
    </div>

    <?php if (!empty($ticketActivo['factura'])): ?>
      <div class="mt-4 p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-900 space-y-0.5">
        <div class="font-bold">Datos de Facturación Registrados</div>
        <div>RFC: <?= htmlspecialchars((string)($ticketActivo['factura']['rfc'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · Razón Social: <?= htmlspecialchars((string)($ticketActivo['factura']['razon_social'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
        <div>C.P. Fiscal: <?= htmlspecialchars((string)($ticketActivo['factura']['cp_fiscal'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · Uso CFDI: <?= htmlspecialchars((string)($ticketActivo['factura']['uso_cfdi'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
      </div>
    <?php endif; ?>

    <div id="panel_facturacion" class="hidden mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200 no-print">
      <h3 class="text-sm font-bold text-slate-900 mb-2">Solicitar Factura del Pedido <?= htmlspecialchars((string)($ticketActivo['folio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h3>
      <form method="POST" class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
        <input type="hidden" name="accion" value="guardar_factura">
        <input type="hidden" name="folio_factura" value="<?= htmlspecialchars((string)($ticketActivo['folio'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
        <input type="text" name="rfc_factura" maxlength="13" placeholder="RFC (ej. XAXX010101000)"
               value="<?= htmlspecialchars((string)($ticketActivo['factura']['rfc'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2 uppercase">
        <input type="text" name="razon_social" placeholder="Nombre o Razón Social"
               value="<?= htmlspecialchars((string)($ticketActivo['factura']['razon_social'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2">
        <input type="text" name="cp_fiscal" id="cp_fiscal_inp" inputmode="numeric" maxlength="5" placeholder="Código Postal Fiscal (5 dígitos)"
               value="<?= htmlspecialchars((string)($ticketActivo['factura']['cp_fiscal'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
               class="rounded-lg border border-slate-300 bg-white px-3 py-2">
        <select name="uso_cfdi" class="rounded-lg border border-slate-300 bg-white px-3 py-2">
          <option value="G03">G03 - Gastos en general</option>
          <option value="G01">G01 - Adquisición de mercancías</option>
          <option value="I08">I08 - Otra maquinaria y equipo</option>
          <option value="S01">S01 - Sin efectos fiscales</option>
        </select>
        <div class="sm:col-span-2 flex justify-end">
          <button type="submit" class="bg-blue-600 hover:bg-blue-700 text-white font-semibold px-4 py-2 rounded-lg">
            Generar factura en ticket
          </button>
        </div>
      </form>
    </div>

    <div class="mt-5 pt-4 border-t border-slate-200 flex flex-wrap gap-2 justify-between no-print">
      <div class="flex flex-wrap gap-2">
        <button type="button" onclick="window.print()"
                class="bg-slate-900 hover:bg-slate-800 text-white text-xs font-semibold px-4 py-2 rounded-lg">
          Imprimir / Guardar PDF
        </button>
        <button type="button" id="btn_toggle_factura"
                class="bg-amber-500 hover:bg-amber-600 text-slate-950 text-xs font-semibold px-4 py-2 rounded-lg">
          Facturar pedido
        </button>
      </div>
      <a href="?volver=1"
         class="bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold px-4 py-2 rounded-lg">
        Regresar a comprar
      </a>
    </div>
  </section>
<?php endif; ?>

<div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start no-print">
  <div class="lg:col-span-2">
    <?php if (empty($productos)): ?>
      <div class="bg-white p-8 rounded-xl border border-slate-200 text-center text-slate-500">
        No se encontraron productos con ese filtro.
      </div>
    <?php else: ?>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <?php foreach ($productos as $prod): ?>
          <?php $stockDisp = (int)$prod['stock']; ?>
          <div class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 flex flex-col justify-between">
            <div>
              <div class="flex items-center justify-between gap-2 text-xs text-slate-500 mb-2">
                <span class="font-mono bg-slate-100 px-2 py-0.5 rounded"><?= htmlspecialchars((string)($prod['codigo_sku'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                <span><?= htmlspecialchars((string)($prod['categoria'] ?? ''), ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string)($prod['marca'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
              </div>

              <h2 class="font-bold text-base text-slate-900 mb-1"><?= htmlspecialchars((string)($prod['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></h2>
              <p class="text-xs text-slate-600 mb-4"><?= htmlspecialchars((string)($prod['descripcion'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            </div>

            <div class="pt-3 border-t border-slate-100">
              <div class="flex items-baseline justify-between mb-3">
                <span class="text-lg font-bold text-slate-900">$<?= number_format((float)$prod['precio_venta'], 2) ?></span>
                <span class="text-xs <?= $stockDisp > 0 ? 'text-emerald-700' : 'text-rose-700' ?>">
                  Stock: <?= $stockDisp ?> <?= htmlspecialchars((string)($prod['unidad_medida'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </span>
              </div>

              <?php if ($stockDisp > 0): ?>
                <form method="POST" class="flex items-center gap-2">
                  <input type="hidden" name="accion" value="agregar_carrito">
                  <input type="hidden" name="id_producto" value="<?= (int)$prod['id_producto'] ?>">
                  <input type="number" name="cantidad" min="1" max="<?= $stockDisp ?>" value="1"
                         class="w-20 rounded-lg border border-slate-300 px-2 py-1.5 text-sm">
                  <button type="submit"
                          class="flex-1 bg-amber-500 hover:bg-amber-600 text-slate-950 font-semibold py-1.5 px-3 rounded-lg text-sm">
                    + Agregar al carrito
                  </button>
                </form>
              <?php else: ?>
                <button type="button" disabled class="w-full bg-slate-200 text-slate-500 py-1.5 rounded-lg text-sm cursor-not-allowed">
                  Sin stock
                </button>
              <?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <aside class="bg-white rounded-xl border border-slate-200 shadow-sm p-5 sticky top-4">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Mi Carrito</h2>
      <span class="text-xs font-semibold bg-amber-100 text-amber-800 px-2.5 py-1 rounded-full">
        <?= $totalArticulosCarrito ?> art.
      </span>
    </div>

    <?php if (empty($_SESSION['carrito'])): ?>
      <p class="text-sm text-slate-500 py-6 text-center">
        Aún no agregas productos. Selecciona artículos del catálogo para armar tu pedido.
      </p>
    <?php else: ?>
      <div class="divide-y divide-slate-100 mb-4 max-h-64 overflow-y-auto">
        <?php foreach ($_SESSION['carrito'] as $item): ?>
          <div class="py-2 flex items-start justify-between gap-2 text-sm">
            <div>
              <div class="font-medium text-slate-900"><?= htmlspecialchars((string)($item['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
              <div class="text-xs text-slate-500">
                <?= (int)$item['cantidad'] ?> x $<?= number_format((float)$item['precio_venta'], 2) ?>
              </div>
            </div>
            <div class="text-right">
              <div class="font-semibold text-slate-900">
                $<?= number_format((float)$item['precio_venta'] * (int)$item['cantidad'], 2) ?>
              </div>
              <form method="POST" class="inline">
                <input type="hidden" name="accion" value="quitar_carrito">
                <input type="hidden" name="id_producto" value="<?= (int)$item['id_producto'] ?>">
                <button type="submit" class="text-xs text-rose-600 hover:underline">Quitar</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <div class="border-t border-slate-200 pt-3 space-y-1 text-sm mb-4">
        <div class="flex justify-between text-slate-600">
          <span>Subtotal (IVA incluido)</span>
          <span id="carrito_subtotal" data-subtotal="<?= htmlspecialchars((string)$subtotalCarrito, ENT_QUOTES, 'UTF-8') ?>">
            $<?= number_format($subtotalCarrito, 2) ?>
          </span>
        </div>
        <div class="flex justify-between text-slate-600">
          <span>Envío</span>
          <span id="carrito_envio" data-envio="<?= htmlspecialchars((string)$envioEstimadoCarrito, ENT_QUOTES, 'UTF-8') ?>">
            $<?= number_format($envioEstimadoCarrito, 2) ?>
          </span>
        </div>
        <div class="flex justify-between font-bold text-base text-slate-900 pt-1">
          <span>Total a pagar</span>
          <span id="carrito_total">$<?= number_format($totalCarrito, 2) ?></span>
        </div>
      </div>

      <form method="POST" class="space-y-3 mb-2">
        <input type="hidden" name="accion" value="confirmar_compra">

        <div class="space-y-1.5">
          <label class="block text-xs font-semibold text-slate-700">Dirección de envío</label>
          <select name="id_direccion" id="id_direccion_sel" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="0">-- Capturar nueva dirección abajo --</option>
            <?php foreach ($direccionesCliente as $d): ?>
              <option value="<?= (int)$d['id_direccion'] ?>">
                <?= htmlspecialchars((string)(($d['calle'] ?? '') . ' #' . ($d['numero_exterior'] ?? '') . ', ' . ($d['colonia'] ?? '') . ', ' . ($d['ciudad'] ?? '') . ', ' . ($d['pais'] ?? '') . ' CP ' . ($d['codigo_postal'] ?? '')), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>

          <div id="bloque_nueva_direccion" class="space-y-1.5 pt-1">
            <select name="nuevo_id_pais" class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
              <?php foreach ($paises as $pais): ?>
                <option value="<?= (int)$pais['id_pais'] ?>">
                  <?= htmlspecialchars((string)($pais['nombre'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                </option>
              <?php endforeach; ?>
            </select>
            <input type="text" name="nueva_calle" placeholder="Calle (si es nueva)"
                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            <div class="grid grid-cols-2 gap-1.5">
              <input type="text" name="nuevo_num_ext" id="nuevo_num_ext_inp" inputmode="numeric" maxlength="10"
                     placeholder="Núm. ext. (solo números)"
                     class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
              <input type="text" name="nuevo_num_int" maxlength="20"
                     placeholder="Núm. int. (opcional)"
                     class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            </div>
            <div class="grid grid-cols-3 gap-1.5">
              <input type="text" name="nueva_colonia" placeholder="Colonia"
                     class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
              <input type="text" name="nueva_ciudad" placeholder="Ciudad"
                     class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
              <input type="text" name="nueva_cp" id="nuevo_cp_inp" inputmode="numeric" maxlength="5"
                     placeholder="C.P. (5 dígitos)"
                     class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            </div>
            <input type="text" name="nuevo_entre_calles" placeholder="Entre qué calles (ej. Av. Vallarta y Calle 5)"
                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
            <input type="text" name="nuevo_referencia" placeholder="Descripción / referencia (ej. es una frutería color verde)"
                   class="w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
          </div>
        </div>

        <div class="space-y-1.5 pt-2 border-t border-slate-100">
          <label class="block text-xs font-semibold text-slate-700">Método de pago</label>
          <select name="metodo_pago" id="metodo_pago_sel" class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm">
            <option value="tarjeta">Tarjeta</option>
            <option value="transferencia">Transferencia</option>
            <option value="efectivo">Efectivo</option>
          </select>
        </div>

        <div id="bloque_tarjeta" class="space-y-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
          <label class="block text-xs font-semibold text-slate-700">Tarjeta guardada</label>
          <select name="id_tarjeta" id="id_tarjeta_sel" class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <option value="0">-- Usar o registrar nueva tarjeta --</option>
            <?php foreach ($tarjetasCliente as $t): ?>
              <option value="<?= (int)$t['id_tarjeta'] ?>">
                <?= htmlspecialchars((string)(($t['alias'] ?? '') . ' · ' . ($t['marca'] ?? '') . ' *' . ($t['ultimos_4'] ?? '') . ' (' . sprintf('%02d', (int)($t['mes_exp'] ?? 0)) . '/' . (int)($t['anio_exp'] ?? 0) . ')'), ENT_QUOTES, 'UTF-8') ?>
              </option>
            <?php endforeach; ?>
          </select>

          <div id="bloque_nueva_tarjeta" class="space-y-2 pt-1">
            <div class="text-xs font-medium text-slate-600">Nueva tarjeta</div>
            <input type="text" name="alias_tarjeta" placeholder="Alias (ej. BBVA Débito)"
                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <input type="text" name="titular_tarjeta" placeholder="Nombre del titular"
                   class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            <div class="grid grid-cols-2 gap-1.5">
              <select name="marca_tarjeta" class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
                <option value="Visa">Visa</option>
                <option value="Mastercard">Mastercard</option>
                <option value="Amex">Amex</option>
              </select>
              <input type="text" name="numero_tarjeta" placeholder="Número de tarjeta"
                     class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
            </div>
            <div class="grid grid-cols-3 gap-1.5">
              <input type="number" name="exp_mes" min="1" max="12" placeholder="Mes (01-12)"
                     class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
              <input type="number" name="exp_anio" min="2026" max="2040" placeholder="Año (2028)"
                     class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
              <input type="password" name="cvv_tarjeta" maxlength="4" placeholder="CVV"
                     class="rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-xs">
            </div>
            <label class="flex items-center gap-1.5 text-xs text-slate-700 pt-1">
              <input type="checkbox" name="guardar_tarjeta" value="1" checked>
              Guardar tarjeta para futuras compras
            </label>
          </div>
        </div>

        <div id="bloque_transferencia" class="space-y-2 p-3 rounded-lg bg-slate-50 border border-slate-200">
          <div class="text-xs font-semibold text-slate-700">Datos para transferencia (SPEI)</div>
          <div class="text-xs text-slate-600 bg-white p-2 rounded border border-slate-200 space-y-0.5">
            <div><span class="font-medium">Banco:</span> BBVA México</div>
            <div><span class="font-medium">Titular:</span> Ferretería Web S.A. de C.V.</div>
            <div><span class="font-medium">CLABE:</span> 012010015849203194</div>
          </div>
          <input type="text" name="banco_origen" placeholder="Banco desde el que transfieres (ej. Santander)"
                 class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
          <input type="text" name="ref_transferencia" placeholder="Folio o referencia de transferencia"
                 class="w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs">
        </div>

        <button type="submit"
                class="w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 rounded-lg text-sm">
          Confirmar pedido
        </button>
      </form>

      <form method="POST">
        <input type="hidden" name="accion" value="vaciar_carrito">
        <button type="submit" class="w-full text-xs text-slate-500 hover:text-slate-800 py-1">
          Vaciar carrito
        </button>
      </form>
    <?php endif; ?>
  </aside>
</div>

<section id="historial_compras" class="mt-10 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 no-print">
  <h2 class="text-lg font-bold text-slate-900 mb-1">Historial de Compras</h2>
  <p class="text-xs text-slate-500 mb-4">Revisa tus tickets anteriores, imprime/guarda en PDF o solicita factura.</p>

  <?php if (empty($historialVentas)): ?>
    <p class="text-sm text-slate-500">Aún no tienes compras registradas.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-sm text-left">
        <thead>
          <tr class="text-xs text-slate-500 border-b border-slate-200">
            <th class="py-2">Folio</th>
            <th class="py-2">Fecha</th>
            <th class="py-2">Canal</th>
            <th class="py-2">Estado</th>
            <th class="py-2 text-right">Total</th>
            <th class="py-2 text-right">Ticket</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($historialVentas as $hv): ?>
            <tr>
              <td class="py-2.5 font-mono text-xs font-semibold text-slate-900"><?= htmlspecialchars((string)($hv['folio'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-2.5 text-xs text-slate-600"><?= htmlspecialchars((string)($hv['fecha_venta'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-2.5 text-xs text-slate-700">En línea</td>
              <td class="py-2.5 text-xs text-emerald-700 font-medium"><?= htmlspecialchars((string)($hv['estado'] ?? 'completada'), ENT_QUOTES, 'UTF-8') ?></td>
              <td class="py-2.5 text-right font-semibold">$<?= number_format((float)$hv['total'], 2) ?></td>
              <td class="py-2.5 text-right">
                <form method="POST" class="inline">
                  <input type="hidden" name="accion" value="ver_ticket_historial">
                  <input type="hidden" name="id_venta" value="<?= (int)$hv['id_venta'] ?>">
                  <button type="submit" class="bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-semibold px-3 py-1 rounded-lg">
                    Ver ticket
                  </button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<script>
(function () {
  var dirSel = document.getElementById('id_direccion_sel');
  var dirBox = document.getElementById('bloque_nueva_direccion');
  var paySel = document.getElementById('metodo_pago_sel');
  var payBox = document.getElementById('bloque_tarjeta');
  var trfBox = document.getElementById('bloque_transferencia');
  var tarSel = document.getElementById('id_tarjeta_sel');
  var tarBox = document.getElementById('bloque_nueva_tarjeta');
  var numExtInp = document.getElementById('nuevo_num_ext_inp');
  var cpInp = document.getElementById('nuevo_cp_inp');
  var cpFacInp = document.getElementById('cp_fiscal_inp');
  var btnFac = document.getElementById('btn_toggle_factura');
  var boxFac = document.getElementById('panel_facturacion');
  var subEl = document.getElementById('carrito_subtotal');
  var envEl = document.getElementById('carrito_envio');
  var totEl = document.getElementById('carrito_total');

  function soloDigitos(el) {
    if (!el) return;
    el.addEventListener('input', function () {
      this.value = this.value.replace(/\D+/g, '');
    });
  }

  function syncDireccion() {
    if (!dirSel || !dirBox) return;
    dirBox.style.display = (dirSel.value === '0') ? '' : 'none';
  }

  function syncPago() {
    if (!paySel) return;
    if (payBox) {
      payBox.style.display = (paySel.value === 'tarjeta') ? '' : 'none';
    }
    if (trfBox) {
      trfBox.style.display = (paySel.value === 'transferencia') ? '' : 'none';
    }
    syncTarjeta();
  }

  function syncTarjeta() {
    if (!tarSel || !tarBox) return;
    tarBox.style.display = (tarSel.value === '0') ? '' : 'none';
  }

  function syncTotales() {
    if (!subEl || !envEl || !totEl) return;
    var sub = parseFloat(subEl.getAttribute('data-subtotal')) || 0;
    var env = parseFloat(envEl.getAttribute('data-envio')) || 0;
    var tot = sub + env;
    totEl.textContent = '$' + tot.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
  }

  soloDigitos(numExtInp);
  soloDigitos(cpInp);
  soloDigitos(cpFacInp);

  if (dirSel) dirSel.addEventListener('change', syncDireccion);
  if (paySel) paySel.addEventListener('change', syncPago);
  if (tarSel) tarSel.addEventListener('change', syncTarjeta);

  if (btnFac && boxFac) {
    btnFac.addEventListener('click', function () {
      boxFac.classList.toggle('hidden');
    });
  }

  syncDireccion();
  syncPago();
  syncTotales();
})();
</script>

<?php require_once __DIR__ . '/../../includes/footer.php'; ?>