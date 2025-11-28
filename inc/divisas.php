<?php
// Incluir conexión a base de datos
require_once 'modulos/db.php';

// DEBUG: Mostrar errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "<!-- DEBUG: Script iniciado -->";

// Incluir conexión a base de datos
$ruta_db = RAIZ . "/modulos/db.php";
echo "<!-- DEBUG: Ruta DB: $ruta_db -->";

if (file_exists($ruta_db)) {
    require_once $ruta_db;
    echo "<!-- DEBUG: DB incluída -->";
} else {
    echo "<!-- DEBUG: ERROR - No existe: $ruta_db -->";
    die("Error: No se puede cargar la base de datos");
}

// Verificar que la conexión existe
if (!isset($base_de_datos)) {
    die("Error: No se pudo establecer conexión con la base de datos");
}

if (!isset($_SESSION))
    exit("<script>window.location.href = '../';</script>");

if ($_SESSION["administrador"] !== 1)
    exit('<h1 class="text-center">Lo sentimos, solamente el administrador puede ver esta sección<br><br><i class="fa fa-hand-paper-o fa-4x"></i></h1>');

// Función para formatear números (eliminar ceros decimales innecesarios)
function formatearNumero($numero, $decimales = 4)
{
    // Convertir a float y formatear
    $numero_float = floatval($numero);

    // Si es un número entero, mostrar sin decimales
    if (is_int($numero_float + 0) && $numero_float == (int) $numero_float) {
        return number_format($numero_float, 0);
    }

    // Si tiene decimales, mostrar máximo 4 decimales
    return rtrim(rtrim(number_format($numero_float, $decimales, '.', ''), '0'), '.');
}

// Función para obtener tasas actuales de la base de datos
function obtenerTasasDeBaseDeDatos()
{
    global $base_de_datos;

    // Valores por defecto
    $tasas = [
        'VES' => 36.50,
        'PEN' => 3.75,
        'COP' => 3900,
        'CLP' => 850,
        'ARS' => 350,
        'GTQ' => 7.80,
        'BRL' => 5.20,
        'MXN' => 20.50
    ];

    // Intentar obtener de la base de datos
    $query = "SELECT moneda, tasa, DATE(actualizado) as fecha_actualizacion FROM tasas_cambio";
    $result = $base_de_datos->query($query);

    if ($result && $result->rowCount() > 0) {
        while ($row = $result->fetch()) {
            $tasas[$row['moneda']] = $row['tasa'];
            // Guardar la fecha de actualización más reciente
            if (!isset($GLOBALS['fecha_actualizacion']) || $row['fecha_actualizacion'] > $GLOBALS['fecha_actualizacion']) {
                $GLOBALS['fecha_actualizacion'] = $row['fecha_actualizacion'];
            }
        }
    }

    return $tasas;
}

// Obtener tasas actuales
$tasas_actuales = obtenerTasasDeBaseDeDatos();
$precio_dolar = $tasas_actuales['VES'];

// Asegurar que tenemos una fecha válida
if (!isset($GLOBALS['fecha_actualizacion']) || empty($GLOBALS['fecha_actualizacion'])) {
    $fecha_actualizacion = date('Y-m-d');
} else {
    $fecha_actualizacion = $GLOBALS['fecha_actualizacion'];
}

// Función para obtener histórico de una moneda
function obtenerHistoricoMoneda($moneda, $dias = 7)
{
    global $base_de_datos;

    try {
        $query = "SELECT DATE(actualizado) as fecha, tasa 
                  FROM tasas_cambio 
                  WHERE moneda = :moneda 
                  AND DATE(actualizado) >= DATE_SUB(CURDATE(), INTERVAL :dias DAY)
                  ORDER BY actualizado DESC";
        $stmt = $base_de_datos->prepare($query);
        $stmt->execute([
            ':moneda' => $moneda,
            ':dias' => $dias
        ]);

        return $stmt->fetchAll();
    } catch (Exception $e) {
        return [];
    }
}

// Función para calcular variación
function calcularVariacion($moneda)
{
    global $base_de_datos;

    // Obtener tasa actual
    $query_actual = "SELECT tasa FROM tasas_cambio WHERE moneda = :moneda";
    $stmt_actual = $base_de_datos->prepare($query_actual);
    $stmt_actual->execute([':moneda' => $moneda]);
    $tasa_actual = $stmt_actual->fetchColumn();

    // Obtener tasa de ayer
    $query_ayer = "SELECT tasa FROM tasas_cambio 
                   WHERE moneda = :moneda 
                   AND DATE(actualizado) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)
                   ORDER BY actualizado DESC LIMIT 1";
    $stmt_ayer = $base_de_datos->prepare($query_ayer);
    $stmt_ayer->execute([':moneda' => $moneda]);
    $tasa_ayer = $stmt_ayer->fetchColumn();

    if ($tasa_actual && $tasa_ayer) {
        $variacion = (($tasa_actual - $tasa_ayer) / $tasa_ayer) * 100;
        return number_format($variacion, 2);
    }

    return null;
}

// Inicializar fecha de actualización
//$fecha_actualizacion = isset($GLOBALS['fecha_actualizacion']) ? $GLOBALS['fecha_actualizacion'] : date('Y-m-d');

// Obtener tasas actuales
$tasas_actuales = obtenerTasasDeBaseDeDatos();
$precio_dolar = $tasas_actuales['VES'];

// Procesar el formulario cuando se envía
if (isset($_POST['enviar'])) {
    // Mapeo de campos del formulario a códigos de moneda
    $mapeo_monedas = [
        'precio_dolar' => 'VES',
        'precio_sol' => 'PEN',
        'precio_peso_col' => 'COP',
        'precio_peso_chileno' => 'CLP',
        'precio_peso_arg' => 'ARS',
        'precio_quetzal' => 'GTQ',
        'precio_real' => 'BRL',
        'precio_peso_mex' => 'MXN'
    ];

    foreach ($mapeo_monedas as $campo => $moneda) {
        if (isset($_POST[$campo]) && !empty($_POST[$campo])) {
            $tasa = floatval($_POST[$campo]);

            // Verificar si existe la moneda (CON PDO Y PREPARED STATEMENTS)
            $check_query = "SELECT id, tasa FROM tasas_cambio WHERE moneda = :moneda";
            $stmt = $base_de_datos->prepare($check_query);
            $stmt->execute([':moneda' => $moneda]);

            if ($stmt->rowCount() > 0) {
                $tasa_anterior = $stmt->fetch()['tasa'];

                // Actualizar (CON PREPARED STATEMENT)
                $query = "UPDATE tasas_cambio SET tasa = :tasa, actualizado = NOW() WHERE moneda = :moneda";
                $stmt = $base_de_datos->prepare($query);
                $stmt->execute([
                    ':tasa' => $tasa,
                    ':moneda' => $moneda
                ]);
            } else {
                // Insertar (CON PREPARED STATEMENT)
                $query = "INSERT INTO tasas_cambio (moneda, tasa) VALUES (:moneda, :tasa)";
                $stmt = $base_de_datos->prepare($query);
                $stmt->execute([
                    ':moneda' => $moneda,
                    ':tasa' => $tasa
                ]);
            }
        }
    }

    // Recargar las tasas actualizadas
    $tasas_actuales = obtenerTasasDeBaseDeDatos();
    $precio_dolar = $tasas_actuales['VES'];

    echo "<script>alert('Todas las tasas se guardaron correctamente');</script>";
}

// Obtener histórico para mostrar variaciones
$variaciones = [];
foreach (['VES', 'PEN', 'COP', 'CLP', 'ARS', 'GTQ', 'BRL', 'MXN'] as $moneda) {
    $variaciones[$moneda] = calcularVariacion($moneda);
}

// Definir THEME si no está definido
if (!defined('THEME')) {
    define('THEME', 'skin-blue');
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Tasas de Cambio con Histórico</title>
    <!-- Bootstrap CSS -->
    <link rel="stylesheet" href="./public/bootstrap/css/bootstrap.min.css">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="./public/plugins/font-awesome/css/font-awesome.min.css">
    <!-- Theme style -->
    <link rel="stylesheet" href="./public/dist/css/AdminLTE.min.css">
    <!-- Skin style -->
    <link rel="stylesheet" href="./public/dist/css/skins/_all-skins.min.css">
</head>

<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">

        <!-- Right side column. Contains the navbar and content of the page -->
        <div class="content-wrapper" style="margin: 0;">
            <!-- Main content -->
            <section class="content">
                <div class="row">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-8">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title text-center">
                                    <i class="fa fa-exchange"></i> Sistema de Tasas de Cambio con Histórico
                                </h3>
                                <div class="pull-right">
                                    <small class="text-muted">
                                        <i class="fa fa-calendar"></i> Actualizado:
                                        <?php echo date('d/m/Y', strtotime($fecha_actualizacion)); ?>
                                    </small>
                                </div>
                            </div><!-- /.box-header -->
                            <div class="box-body">
                                <!-- Precio actual del dólar MEJORADO -->
                                <div class="row" style="margin-bottom: 20px;">
                                    <div class="col-sm-12">
                                        <div class="info-box bg-green">
                                            <span class="info-box-icon"><i class="fa fa-dollar"></i></span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Tasa de Cambio Actual</span>
                                                <span class="info-box-number">
                                                    1 USD = <?php echo formatearNumero($precio_dolar); ?> VES
                                                    <?php if ($variaciones['VES']): ?>
                                                        <small style="font-size: 14px; margin-left: 10px;">
                                                            <?php
                                                            $variacion = $variaciones['VES'];
                                                            $color = $variacion > 0 ? 'red' : ($variacion < 0 ? 'green' : 'gray');
                                                            $icono = $variacion > 0 ? 'fa-arrow-up' : ($variacion < 0 ? 'fa-arrow-down' : 'fa-minus');
                                                            ?>
                                                            <i class="fa <?php echo $icono; ?>"
                                                                style="color: <?php echo $color; ?>"></i>
                                                            <span style="color: <?php echo $color; ?>">
                                                                <?php echo abs($variacion); ?>%
                                                            </span>
                                                        </small>
                                                    <?php endif; ?>
                                                </span>
                                                <div class="progress">
                                                    <div class="progress-bar" style="width: 100%"></div>
                                                </div>
                                                <span class="progress-description">
                                                    Última actualización:
                                                    <?php echo date('d/m/Y', strtotime($fecha_actualizacion)); ?>
                                                    <?php if ($variaciones['VES']): ?>
                                                        | Variación 24h:
                                                        <span
                                                            style="color: <?php echo $variaciones['VES'] > 0 ? 'red' : 'green'; ?>">
                                                            <?php echo $variaciones['VES']; ?>%
                                                        </span>
                                                    <?php endif; ?>
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <form method="POST">
                                    <h4
                                        style="border-bottom: 1px solid #eee; padding-bottom: 10px; margin-bottom: 20px;">
                                        <i class="fa fa-cog"></i> Configurar Tasas vs Dólar
                                    </h4>

                                    <div class="alert alert-info">
                                        <i class="fa fa-info-circle"></i>
                                        Al guardar las tasas, se registrarán en el histórico para seguimiento de
                                        variaciones.
                                    </div>

                                    <div class="row">
                                        <!-- Monedas Latinoamericanas -->
                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="precio_dolar">
                                                    <i class="fa fa-usd"></i> Bolívar (VES)
                                                    <?php if ($variaciones['VES']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['VES'] > 0 ? 'danger' : ($variaciones['VES'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['VES'] > 0 ? 'up' : ($variaciones['VES'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['VES']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">Bs.</span>
                                                    <input class="form-control" type="number" name="precio_dolar"
                                                        step="0.0001" placeholder="1 USD en Bs."
                                                        value="<?php echo formatearNumero($tasas_actuales['VES']); ?>"
                                                        required>
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Tasa local de referencia</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_sol">
                                                    <i class="fa fa-sun-o"></i> Sol Peruano (PEN)
                                                    <?php if ($variaciones['PEN']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['PEN'] > 0 ? 'danger' : ($variaciones['PEN'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['PEN'] > 0 ? 'up' : ($variaciones['PEN'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['PEN']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">PEN</span>
                                                    <input class="form-control" type="number" name="precio_sol"
                                                        step="0.0001" placeholder="1 USD en PEN"
                                                        value="<?php echo formatearNumero($tasas_actuales['PEN']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 3.75 PEN = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_col">
                                                    <i class="fa fa-money"></i> Peso Colombiano (COP)
                                                    <?php if ($variaciones['COP']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['COP'] > 0 ? 'danger' : ($variaciones['COP'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['COP'] > 0 ? 'up' : ($variaciones['COP'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['COP']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">COP</span>
                                                    <input class="form-control" type="number" name="precio_peso_col"
                                                        step="0.0001" placeholder="1 USD en COP"
                                                        value="<?php echo formatearNumero($tasas_actuales['COP']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 3900 COP = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_chileno">
                                                    <i class="fa fa-money"></i> Peso Chileno (CLP)
                                                    <?php if ($variaciones['CLP']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['CLP'] > 0 ? 'danger' : ($variaciones['CLP'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['CLP'] > 0 ? 'up' : ($variaciones['CLP'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['CLP']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">CLP</span>
                                                    <input class="form-control" type="number" name="precio_peso_chileno"
                                                        step="0.0001" placeholder="1 USD en CLP"
                                                        value="<?php echo formatearNumero($tasas_actuales['CLP']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 850 CLP = 1 USD</small>
                                            </div>
                                        </div>

                                        <div class="col-sm-6">
                                            <div class="form-group">
                                                <label for="precio_peso_arg">
                                                    <i class="fa fa-money"></i> Peso Argentino (ARS)
                                                    <?php if ($variaciones['ARS']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['ARS'] > 0 ? 'danger' : ($variaciones['ARS'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['ARS'] > 0 ? 'up' : ($variaciones['ARS'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['ARS']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">ARS</span>
                                                    <input class="form-control" type="number" name="precio_peso_arg"
                                                        step="0.0001" placeholder="1 USD en ARS"
                                                        value="<?php echo formatearNumero($tasas_actuales['ARS']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 350 ARS = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_quetzal">
                                                    <i class="fa fa-money"></i> Quetzal Guatemalteco (GTQ)
                                                    <?php if ($variaciones['GTQ']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['GTQ'] > 0 ? 'danger' : ($variaciones['GTQ'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['GTQ'] > 0 ? 'up' : ($variaciones['GTQ'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['GTQ']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">GTQ</span>
                                                    <input class="form-control" type="number" name="precio_quetzal"
                                                        step="0.0001" placeholder="1 USD en GTQ"
                                                        value="<?php echo formatearNumero($tasas_actuales['GTQ']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 7.80 GTQ = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_real">
                                                    <i class="fa fa-money"></i> Real Brasileño (BRL)
                                                    <?php if ($variaciones['BRL']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['BRL'] > 0 ? 'danger' : ($variaciones['BRL'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['BRL'] > 0 ? 'up' : ($variaciones['BRL'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['BRL']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">BRL</span>
                                                    <input class="form-control" type="number" name="precio_real"
                                                        step="0.0001" placeholder="1 USD en BRL"
                                                        value="<?php echo formatearNumero($tasas_actuales['BRL']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 5.20 BRL = 1 USD</small>
                                            </div>

                                            <div class="form-group">
                                                <label for="precio_peso_mex">
                                                    <i class="fa fa-money"></i> Peso Mexicano (MXN)
                                                    <?php if ($variaciones['MXN']): ?>
                                                        <small
                                                            class="text-<?php echo $variaciones['MXN'] > 0 ? 'danger' : ($variaciones['MXN'] < 0 ? 'success' : 'muted'); ?>">
                                                            <i
                                                                class="fa fa-arrow-<?php echo $variaciones['MXN'] > 0 ? 'up' : ($variaciones['MXN'] < 0 ? 'down' : 'right'); ?>"></i>
                                                            <?php echo abs($variaciones['MXN']); ?>%
                                                        </small>
                                                    <?php endif; ?>
                                                </label>
                                                <div class="input-group">
                                                    <span class="input-group-addon">MXN</span>
                                                    <input class="form-control" type="number" name="precio_peso_mex"
                                                        step="0.0001" placeholder="1 USD en MXN"
                                                        value="<?php echo formatearNumero($tasas_actuales['MXN']); ?>">
                                                    <span class="input-group-addon">= 1 USD</span>
                                                </div>
                                                <small class="text-muted">Ej: 20.50 MXN = 1 USD</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-sm-12">
                                            <button type="submit" name="enviar"
                                                class="btn btn-success btn-block btn-lg">
                                                <i class="fa fa-save"></i> Guardar Todas las Tasas
                                            </button>
                                        </div>
                                    </div>
                                </form>

                                <!-- Resumen de tasas MEJORADO con histórico -->
                                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                    <h4>
                                        <i class="fa fa-list"></i> Resumen de Tasas Actuales con Variación
                                    </h4>
                                    <div class="table-responsive">
                                        <table class="table table-bordered table-striped">
                                            <thead>
                                                <tr class="bg-info">
                                                    <th>Moneda</th>
                                                    <th>Símbolo</th>
                                                    <th>Tasa vs USD</th>
                                                    <th>Variación 24h</th>
                                                    <th>Última Actualización</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php
                                                $monedas_info = [
                                                    'VES' => ['Bolívar Venezolano', 'Bs.'],
                                                    'PEN' => ['Sol Peruano', 'S/'],
                                                    'COP' => ['Peso Colombiano', '$'],
                                                    'CLP' => ['Peso Chileno', '$'],
                                                    'ARS' => ['Peso Argentino', '$'],
                                                    'GTQ' => ['Quetzal Guatemalteco', 'Q'],
                                                    'BRL' => ['Real Brasileño', 'R$'],
                                                    'MXN' => ['Peso Mexicano', '$']
                                                ];

                                                foreach ($monedas_info as $codigo => $info):
                                                    list($nombre, $simbolo) = $info;
                                                    $variacion = $variaciones[$codigo] ?? null;
                                                    ?>
                                                    <tr>
                                                        <td><?php echo $nombre; ?></td>
                                                        <td><strong><?php echo $codigo; ?></strong></td>
                                                        <td><?php echo $simbolo . ' ' . formatearNumero($tasas_actuales[$codigo]); ?>
                                                        </td>
                                                        <td>
                                                            <?php if ($variacion): ?>
                                                                <span
                                                                    class="label label-<?php echo $variacion > 0 ? 'danger' : ($variacion < 0 ? 'success' : 'default'); ?>">
                                                                    <i
                                                                        class="fa fa-arrow-<?php echo $variacion > 0 ? 'up' : ($variacion < 0 ? 'down' : 'right'); ?>"></i>
                                                                    <?php echo abs($variacion); ?>%
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="label label-default">Sin datos</span>
                                                            <?php endif; ?>
                                                        </td>
                                                        <td><?php echo date('d/m/Y', strtotime($fecha_actualizacion)); ?>
                                                        </td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Sección de Histórico -->
                                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                    <h4>
                                        <i class="fa fa-history"></i> Histórico de Tasas (Últimos 7 días)
                                    </h4>
                                    <div class="row">
                                        <?php
                                        // Mostrar histórico para las monedas principales
                                        $monedas_principales = ['VES', 'PEN', 'COP'];
                                        foreach ($monedas_principales as $moneda):
                                            $historico = obtenerHistoricoMoneda($moneda, 7);
                                            if (!empty($historico)):
                                                ?>
                                                <div class="col-sm-4">
                                                    <div class="box box-default">
                                                        <div class="box-header with-border">
                                                            <h3 class="box-title"><?php echo $moneda; ?></h3>
                                                        </div>
                                                        <div class="box-body">
                                                            <div class="table-responsive">
                                                                <table class="table table-condensed">
                                                                    <thead>
                                                                        <tr>
                                                                            <th>Fecha</th>
                                                                            <th>Tasa</th>
                                                                        </tr>
                                                                    </thead>
                                                                    <tbody>
                                                                        <?php foreach ($historico as $registro): ?>
                                                                            <tr>
                                                                                <td><?php echo date('d/m', strtotime($registro['fecha'])); ?>
                                                                                </td>
                                                                                <td><?php echo formatearNumero($registro['tasa']); ?>
                                                                                </td>
                                                                            </tr>
                                                                        <?php endforeach; ?>
                                                                    </tbody>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                                <?php
                                            endif;
                                        endforeach;
                                        ?>
                                    </div>
                                </div>

                                <!-- Calculadora de conversiones MEJORADA -->
                                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #eee;">
                                    <h4>
                                        <i class="fa fa-calculator"></i> Calculadora de Divisas
                                    </h4>
                                    <div class="row">
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>Cantidad:</label>
                                                <input type="number" class="form-control" id="cantidad_convertir"
                                                    placeholder="Ej: 100" value="1" step="0.01">
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>De:</label>
                                                <select class="form-control" id="moneda_origen">
                                                    <option value="USD">Dólar Americano (USD)</option>
                                                    <option value="VES" selected>Bolívar (VES)</option>
                                                    <option value="PEN">Sol Peruano (PEN)</option>
                                                    <option value="COP">Peso Colombiano (COP)</option>
                                                    <option value="CLP">Peso Chileno (CLP)</option>
                                                    <option value="ARS">Peso Argentino (ARS)</option>
                                                    <option value="GTQ">Quetzal (GTQ)</option>
                                                    <option value="BRL">Real Brasileño (BRL)</option>
                                                    <option value="MXN">Peso Mexicano (MXN)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>A:</label>
                                                <select class="form-control" id="moneda_destino">
                                                    <option value="USD" selected>Dólar Americano (USD)</option>
                                                    <option value="VES">Bolívar (VES)</option>
                                                    <option value="PEN">Sol Peruano (PEN)</option>
                                                    <option value="COP">Peso Colombiano (COP)</option>
                                                    <option value="CLP">Peso Chileno (CLP)</option>
                                                    <option value="ARS">Peso Argentino (ARS)</option>
                                                    <option value="GTQ">Quetzal (GTQ)</option>
                                                    <option value="BRL">Real Brasileño (BRL)</option>
                                                    <option value="MXN">Peso Mexicano (MXN)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="col-sm-3">
                                            <div class="form-group">
                                                <label>&nbsp;</label>
                                                <!-- ELIMINADO: Botón de calcular ya que es automático -->
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-sm-12">
                                            <div id="resultado_conversion"
                                                style="padding: 15px; background: #f8f9fa; border-radius: 4px; border-left: 4px solid #007bff;">
                                                <strong>Resultado: </strong><span id="texto_resultado">Los resultados se
                                                    calculan automáticamente</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div><!-- /.box-body -->
                        </div><!-- /.box -->
                    </div><!-- /.col -->
                    <div class="col-sm-2"></div>
                </div><!-- /.row -->
            </section><!-- /.content -->
        </div>
    </div>

    <!-- SCRIPTS -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
     <!-- jQuery 2.1.3 -->
    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <!-- Bootstrap 3.3.2 JS -->
    <script src="./public/bootstrap/js/bootstrap.min.js" type="text/javascript"></script>
    <!-- SlimScroll -->
    <script src="./public/plugins/slimScroll/jquery.slimscroll.min.js" type="text/javascript"></script>
    <!-- FastClick -->
    <script src='./public/plugins/fastclick/fastclick.min.js'></script>
    <!-- AdminLTE App -->
    <script src="./public/dist/js/app.min.js" type="text/javascript"></script>

    <script>
        // Tasas de cambio REALES desde PHP - TODAS funcionan
        var tasas = {
            'USD': 1,
            'VES': <?php echo $tasas_actuales['VES']; ?>,
            'PEN': <?php echo $tasas_actuales['PEN']; ?>,
            'COP': <?php echo $tasas_actuales['COP']; ?>,
            'CLP': <?php echo $tasas_actuales['CLP']; ?>,
            'ARS': <?php echo $tasas_actuales['ARS']; ?>,
            'GTQ': <?php echo $tasas_actuales['GTQ']; ?>,
            'BRL': <?php echo $tasas_actuales['BRL']; ?>,
            'MXN': <?php echo $tasas_actuales['MXN']; ?>
        };

        function calcularConversion() {
            var cantidad = parseFloat($('#cantidad_convertir').val()) || 0;
            var monedaOrigen = $('#moneda_origen').val();
            var monedaDestino = $('#moneda_destino').val();

            if (cantidad <= 0) {
                $('#texto_resultado').html('<span style="color: #dc3545;">Ingrese una cantidad válida</span>');
                return;
            }

            // Convertir a dólares primero
            var enDolares = cantidad / tasas[monedaOrigen];
            // Convertir de dólares a la moneda destino
            var resultado = enDolares * tasas[monedaDestino];

            // Formatear números para eliminar ceros innecesarios
            var cantidadFormateada = cantidad === Math.floor(cantidad) ? cantidad.toFixed(0) : cantidad.toFixed(2);
            var resultadoFormateado = resultado === Math.floor(resultado) ? resultado.toFixed(0) : resultado.toFixed(2);
            var dolaresFormateados = enDolares === Math.floor(enDolares) ? enDolares.toFixed(0) : enDolares.toFixed(2);

            var texto = cantidadFormateada + ' ' + monedaOrigen + ' = ' + resultadoFormateado + ' ' + monedaDestino;
            var textoDolares = ' (' + dolaresFormateados + ' USD)';

            $('#texto_resultado').html('<strong>' + texto + '</strong>' + textoDolares);
        }

        // Calcular automáticamente al cambiar valores
        $(document).ready(function () {
            $('#cantidad_convertir, #moneda_origen, #moneda_destino').on('input change', calcularConversion);
            calcularConversion(); // Calcular al cargar la página
        });
    </script>

    <!-- Estilos personalizados para los botones de opciones -->
    <style>
        /* Estilos modernos para botones de opciones - TAMAÑO PEQUEÑO */
        .btn-actions {
            display: flex;
            gap: 4px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR ESPACIADO ENTRE BOTONES */
            justify-content: center;
            flex-wrap: nowrap;
            padding: 2px;
        }

        .btn-action {
            border: none;
            border-radius: 6px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR REDONDEZ DE ESQUINAS */
            padding: 5px 6px;
            /* CAMBIAR ESTOS VALORES PARA AJUSTAR TAMAÑO INTERNO */
            font-size: 11px;
            /* CAMBIAR ESTE VALOR PARA AJUSTAR TAMAÑO DE TEXTO */
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
            min-width: 28px;
            /* CAMBIAR ESTE VALOR PARA ANCHO MÍNIMO */
            height: 28px;
            /* CAMBIAR ESTE VALOR PARA ALTURA */
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            position: relative;
            overflow: hidden;
        }

        .btn-action:hover {
            transform: translateY(-2px);
            /* CAMBIAR ESTE VALOR PARA AJUSTAR ELEVACIÓN EN HOVER */
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .btn-action:active {
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.15);
        }

        .btn-action::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.3), transparent);
            transition: left 0.5s;
        }

        .btn-action:hover::before {
            left: 100%;
        }

        /* SOBREESCRIBIR COLORES DE BOOTSTRAP CON NUESTROS GRADIENTES */
        .btn-action.btn-danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-warning {
            background: linear-gradient(135deg, #f39c12, #e67e22) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-success {
            background: linear-gradient(135deg, #27ae60, #229954) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-info {
            background: linear-gradient(135deg, #3498db, #2980b9) !important;
            color: white !important;
            border: none !important;
        }

        .btn-action.btn-danger:hover {
            background: linear-gradient(135deg, #c0392b, #a93226) !important;
        }

        .btn-action.btn-warning:hover {
            background: linear-gradient(135deg, #e67e22, #d35400) !important;
        }

        .btn-action.btn-success:hover {
            background: linear-gradient(135deg, #229954, #1e8449) !important;
        }

        .btn-action.btn-info:hover {
            background: linear-gradient(135deg, #2980b9, #2471a3) !important;
        }

        .btn-action i {
            font-size: 12px;
            /* CAMBIAR ESTE VALOR PARA TAMAÑO DE ICONOS */
            margin: 0;
            transition: transform 0.3s ease;
        }

        .btn-action:hover i {
            transform: scale(1.1);
        }

        /* Tooltip moderno */
        .btn-action[title] {
            position: relative;
        }

        .btn-action[title]:hover::after {
            content: attr(title);
            position: absolute;
            bottom: -40px;
            /* CAMBIAR ESTE VALOR PARA POSICIÓN DEL TOOLTIP */
            left: 50%;
            transform: translateX(-50%);
            background: rgba(51, 51, 51, 0.95);
            color: white;
            padding: 6px 12px;
            /* CAMBIAR ESTOS VALORES PARA TAMAÑO DEL TOOLTIP */
            border-radius: 4px;
            font-size: 11px;
            /* CAMBIAR ESTE VALOR PARA TEXTO DEL TOOLTIP */
            font-weight: 500;
            white-space: nowrap;
            z-index: 1000;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.3);
            backdrop-filter: blur(10px);
            animation: tooltipFade 0.3s ease;
        }

        .btn-action[title]:hover::before {
            content: '';
            position: absolute;
            bottom: -8px;
            /* CAMBIAR ESTE VALOR PARA POSICIÓN DE LA FLECHA */
            left: 50%;
            transform: translateX(-50%);
            border: 3px solid transparent;
            /* CAMBIAR ESTE VALOR PARA TAMAÑO DE FLECHA */
            border-bottom-color: rgba(214, 216, 223, 0.95);
            z-index: 1001;
        }

        @keyframes tooltipFade {
            from {
                opacity: 0;
                transform: translateX(-50%) translateY(10px);
            }

            to {
                opacity: 1;
                transform: translateX(-50%) translateY(0);
            }
        }

        /* Efecto de pulso al hacer hover */
        @keyframes pulseGlow {
            0% {
                box-shadow: 0 0 0 0 rgba(52, 152, 219, 0.4);
            }

            70% {
                box-shadow: 0 0 0 4px rgba(52, 152, 219, 0);
                /* CAMBIAR ESTE VALOR PARA TAMAÑO DEL GLOW */
            }

            100% {
                box-shadow: 0 0 0 0 rgba(52, 152, 219, 0);
            }
        }

        .btn-action:hover {
            animation: pulseGlow 1.5s infinite;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .btn-actions {
                gap: 3px;
                /* ESPACIADO MÁS PEQUEÑO EN MÓVILES */
            }

            .btn-action {
                min-width: 26px;
                /* TAMAÑO MÁS PEQUEÑO EN MÓVILES */
                height: 26px;
                padding: 4px 5px;
            }

            .btn-action i {
                font-size: 11px;
                /* ICONOS MÁS PEQUEÑOS EN MÓVILES */
            }

            .btn-action[title]:hover::after {
                font-size: 10px;
                /* TOOLTIP MÁS PEQUEÑO EN MÓVILES */
                padding: 4px 8px;
            }
        }
    </style>

    <script type="text/javascript" src="./js/inventarios.js"></script>
    <script type="text/javascript" src="./lib/np.js"></script>
</body>

</html>