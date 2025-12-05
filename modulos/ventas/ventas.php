<?php
// Agregar esta función al inicio del archivo
function obtenerMonedaLocal()
{
    global $base_de_datos;
    $query = "SELECT moneda FROM tasas_cambio WHERE es_local = 1 LIMIT 1";
    $stmt = $base_de_datos->query($query);

    if ($stmt && $stmt->rowCount() > 0) {
        $data = $stmt->fetch();
        return $data['moneda'];
    }
    return 'USD';
}

// Símbolos de moneda
function obtenerSimboloMoneda($moneda)
{
    $simbolos = [
        'USD' => '$',
        'VES' => 'Bs.',
        'PEN' => 'S/',
        'COP' => '$',
        'MXN' => '$',
        'ARS' => '$',
        'BRL' => 'R$',
        'CLP' => '$',
        'GTQ' => 'Q',
        'EUR' => '€'
    ];
    return $simbolos[$moneda] ?? '$';
}

function consultar_todas_las_ventas_por_familia($fecha_inicio, $fecha_fin)
{
    global $base_de_datos;
        // Normalizar fechas recibidas desde inputs tipo datetime-local (YYYY-MM-DDTHH:MM)
        $fecha_inicio = str_replace('T', ' ', $fecha_inicio);
        $fecha_fin = str_replace('T', ' ', $fecha_fin);
        // Añadir segundos si faltan (p. ej. "YYYY-MM-DD HH:MM")
        if (strlen($fecha_inicio) === 16) $fecha_inicio .= ":00";
        if (strlen($fecha_fin) === 16) $fecha_fin .= ":00";

        $sql = 'SELECT
  familia,
  sum(total)    AS `total`,
  sum(utilidad) AS `utilidad`
FROM ventas
WHERE fecha >= ? AND fecha <= ?
GROUP BY familia;';
    $sentencia = $base_de_datos->prepare($sql);
    $sentencia->execute(array($fecha_inicio, $fecha_fin));
    return $sentencia->fetchAll();
}

function consultar_todas_las_ventas($fecha_inicio, $fecha_fin, $familia)
{
    global $base_de_datos;
    // Normalizar fechas recibidas desde inputs tipo datetime-local (YYYY-MM-DDTHH:MM)
    $fecha_inicio = str_replace('T', ' ', $fecha_inicio);
    $fecha_fin = str_replace('T', ' ', $fecha_fin);
    // Añadir segundos si faltan (p. ej. "YYYY-MM-DD HH:MM")
    if (strlen($fecha_inicio) === 16) $fecha_inicio .= ":00";
    if (strlen($fecha_fin) === 16) $fecha_fin .= ":00";
    if ($_SESSION["administrador"] === 1) {
        if ($familia === "*") {
            $sql = "SELECT * FROM ventas WHERE fecha >= ? AND fecha <= ? ORDER BY numero_venta DESC;";
        } else {
            $sql = "SELECT * FROM ventas WHERE fecha >= ? AND fecha <= ? AND familia = ? ORDER BY numero_venta DESC;";
        }
    } else {
        if ($familia === "*") {
            $sql = "SELECT * FROM ventas WHERE fecha >= ? AND fecha <= ? AND usuario = ? ORDER BY numero_venta DESC;";
        } else {
            $sql = "SELECT * FROM ventas WHERE fecha >= ? AND fecha <= ? AND familia = ? AND usuario = ? ORDER BY numero_venta DESC;";
        }
    }
    $sentencia = $base_de_datos->prepare($sql);
    if ($_SESSION["administrador"] === 1) {
        if ($familia === "*") {
            $sentencia->execute([$fecha_inicio, $fecha_fin]);
        } else {
            $sentencia->execute([$fecha_inicio, $fecha_fin, $familia]);
        }
    } else {
        if ($familia === "*") {
            $sentencia->execute([$fecha_inicio, $fecha_fin, $_SESSION["nombre_de_usuario"]]);
        } else {
            $sentencia->execute([$fecha_inicio, $fecha_fin, $familia, $_SESSION["nombre_de_usuario"]]);
        }
    }
    return $sentencia->fetchAll();
}


function hacer_venta($productos, $total, $metodo_pago, $ticket, $cambio)
{
    #Definir Zona Horaria
    date_default_timezone_set('America/Caracas');

    global $base_de_datos;
    require_once "../inventario/inventario.php";
    $numero_venta = ultimo_numero_de_venta();
    $todo_correcto = true;

    // Obtener moneda local
    $moneda_local = obtenerMonedaLocal();

    foreach ($productos as $producto) {
        $todo_correcto = $todo_correcto and quitar_piezas($producto->cantidad, $producto->rowid);

        $sentencia = $base_de_datos->prepare("INSERT INTO ventas(
            numero_venta, 
            codigo_producto, 
            nombre_producto, 
            total, 
            precio_venta,
            fecha, 
            numero_productos, 
            metodo_pago, 
            usuario, 
            familia, 
            utilidad, 
            moneda
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?);");

        $resultado_sentencia = $sentencia->execute(array(
            $numero_venta,
            $producto->codigo,
            $producto->nombre,
            $producto->cantidad * $producto->precio_venta,
            $producto->precio_venta,
            date("Y-m-d H:i:s"),
            $producto->cantidad,
            $metodo_pago,
            $_SESSION["nombre_de_usuario"],
            $producto->familia,
            $producto->utilidad * $producto->cantidad,
            $moneda_local
        ));
        $todo_correcto = $todo_correcto and $resultado_sentencia;
    }
    $todo_correcto = $todo_correcto and ingresar_dinero_venta_caja($total, $numero_venta);
    if ($ticket === TRUE) {
        include "../ticket.php";
        imprime_ticket($productos, $numero_venta, $cambio);
    }
    return $todo_correcto;
}

function hacer_credito($nombre_cliente, $numero_cliente, $productos, $total, $metodo_pago, $ticket, $cambio)
{
    #Definir Zona Horaria
    date_default_timezone_set('America/Caracas');

    global $base_de_datos;
    require_once "../inventario/inventario.php";
    $numero_credito = ultimo_numero_de_credito();
    $numero_venta = ultimo_numero_de_venta();
    $delet = 0;
    $todo_correcto = true;

    foreach ($productos as $producto) {
        $todo_correcto = $todo_correcto and quitar_piezas($producto->cantidad, $producto->rowid);
        $sentencia = $base_de_datos->prepare("INSERT INTO creditos(delet, numero_credito, nombre_cliente, numero_cliente, codigo_producto, nombre_producto, total, totalR, fecha, numero_productos, metodo_pago, usuario, familia, utilidad) VALUES (?, ?, ?, ?, ?, ?,?,?,?, ?, ?, ?, ?, ?);");

        // Convertir número vacío a NULL
        $numero_cliente_valor = (empty($numero_cliente) || $numero_cliente === '') ? null : $numero_cliente;

        $resultado_sentencia = $sentencia->execute(array(
            $delet,
            $numero_credito,
            $nombre_cliente,
            $numero_cliente_valor,  // Usar el valor convertido
            $producto->codigo,
            $producto->nombre,
            $total,
            $total,
            date("Y-m-d H:i:s"),
            $producto->cantidad,
            $metodo_pago,
            $_SESSION["nombre_de_usuario"],
            $producto->familia,
            $producto->utilidad * $producto->cantidad
        ));
        $todo_correcto = $todo_correcto and $resultado_sentencia;
    }
    $todo_correcto = $todo_correcto and ingresar_dinero_venta_caja($total, $numero_venta);
    if ($ticket === TRUE) {
        include "../ticket.php";
        imprime_ticket($productos, $numero_venta, $cambio);
    }
    return $todo_correcto;
}

function ingresar_dinero_venta_caja($total, $numero_venta)
{
    #Definir Zona Horaria
    date_default_timezone_set('America/Caracas');

    global $base_de_datos;

    $sentencia = $base_de_datos->prepare("INSERT INTO caja (
        caja_chica, 
        ventas, 
        gastos, 
        fecha, 
        no_venta, 
        usuario
    ) VALUES (?,?,?,?,?,?)");

    $resultado_sentencia = $sentencia->execute([
        0,
        $total,
        0,
        date("Y-m-d H:i:s"),
        $numero_venta,
        $_SESSION["nombre_de_usuario"]
    ]);
    return $resultado_sentencia;
}


function comprueba_si_existe_codigo($codigo)
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT count(*) AS count FROM inventario WHERE codigo = ?;");
    $sentencia->execute([$codigo]);
    $fila = $sentencia->fetch();
    $numero_filas = $fila["count"];
    if ($numero_filas >= 1) {
        $sentencia = $base_de_datos->prepare("SELECT * FROM inventario WHERE codigo = ?;");
        $sentencia->execute([$codigo]);
        $producto = $sentencia->fetch();

        // Obtener moneda local para referencia
        $moneda_local = obtenerMonedaLocal();
        $simbolo_moneda = obtenerSimboloMoneda($moneda_local);

        // Agregar información de moneda al producto
        $producto['moneda_local'] = $moneda_local;
        $producto['simbolo_moneda'] = $simbolo_moneda;

        return $producto;
    }
    return false;
}


function devolver_datos_autocompletado($busqueda)
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT * FROM inventario WHERE codigo LIKE ? OR nombre LIKE ? LIMIT 10;");
    $sentencia->execute(["%$busqueda%", "%$busqueda%",]);
    $productos = $sentencia->fetchAll();

    // Obtener moneda local para referencia
    $moneda_local = obtenerMonedaLocal();
    $simbolo_moneda = obtenerSimboloMoneda($moneda_local);

    // Agregar información de moneda a cada producto
    foreach ($productos as &$producto) {
        $producto['moneda_local'] = $moneda_local;
        $producto['simbolo_moneda'] = $simbolo_moneda;
    }

    return $productos;
}


function ultimo_numero_de_venta()
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT numero_venta AS ultima_venta FROM ventas ORDER BY numero_venta DESC LIMIT 1;");
    $sentencia->execute();
    $fila = $sentencia->fetch();
    if ($fila === FALSE)
        return 1;
    return $fila["ultima_venta"] + 1;
}

function ultimo_numero_de_credito()
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT numero_credito AS ultimo_credito FROM creditos ORDER BY numero_credito DESC LIMIT 1;");
    $sentencia->execute();
    $fila = $sentencia->fetch();
    if ($fila === FALSE)
        return 1;
    return $fila["ultimo_credito"] + 1;
}

?>