<?php
// Incluir conexión a base de datos
require_once 'modulos/db.php';

// Verificar que la conexión existe
if (!isset($base_de_datos)) {
    die("Error: No se pudo establecer conexión con la base de datos");
}

if (!isset($_SESSION))
    exit("<script>window.location.href = '../';</script>");

if ($_SESSION["administrador"] !== 1)
    exit('<h1 class="text-center">Lo sentimos, solamente el administrador puede ver esta sección<br><br><i class="fa fa-hand-paper-o fa-4x"></i></h1>');

// Clase mejorada para manejo de múltiples APIs
class MultiExchangeRateAPI
{
    private $apis = [];

    public function __construct()
    {
        // Configurar múltiples APIs gratuitas
        $this->apis = [
            'exchangerate-api' => [
                'url' => 'https://api.exchangerate-api.com/v4/latest/',
                'free' => true
            ],
            'frankfurter' => [
                'url' => 'https://api.frankfurter.app/latest?base=',
                'free' => true
            ],
            'currency-api' => [
                'url' => 'https://cdn.jsdelivr.net/gh/fawazahmed0/currency-api@1/latest/currencies/',
                'free' => true,
                'format' => 'json'
            ]
        ];
    }

    public function getRates($base_currency = 'USD')
    {
        // Intentar con cada API hasta que una funcione
        foreach ($this->apis as $name => $api) {
            $rates = $this->callAPI($name, $base_currency);
            if ($rates && !empty($rates)) {
                error_log("API exitosa: $name");
                return $rates;
            }
        }

        // Si todas fallan, usar tasas por defecto
        error_log("Todas las APIs fallaron, usando tasas por defecto");
        return $this->getDefaultRates();
    }

    private function callAPI($api_name, $base_currency)
    {
        $api = $this->apis[$api_name];

        try {
            $ch = curl_init();

            switch ($api_name) {
                case 'exchangerate-api':
                    $url = $api['url'] . $base_currency;
                    break;

                case 'frankfurter':
                    $url = $api['url'] . $base_currency;
                    break;

                case 'currency-api':
                    $url = $api['url'] . strtolower($base_currency) . '.json';
                    break;

                default:
                    return null;
            }

            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 8);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

            $response = curl_exec($ch);
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($http_code === 200 && $response) {
                $data = json_decode($response, true);
                return $this->parseResponse($api_name, $data, $base_currency);
            }

        } catch (Exception $e) {
            error_log("Error en API $api_name: " . $e->getMessage());
        }

        return null;
    }

    private function parseResponse($api_name, $data, $base_currency)
    {
        switch ($api_name) {
            case 'exchangerate-api':
                return isset($data['rates']) ? $data['rates'] : null;

            case 'frankfurter':
                return isset($data['rates']) ? $data['rates'] : null;

            case 'currency-api':
                if (isset($data[strtolower($base_currency)])) {
                    $rates = [];
                    foreach ($data[strtolower($base_currency)] as $currency => $rate) {
                        $rates[strtoupper($currency)] = $rate;
                    }
                    return $rates;
                }
                return null;

            default:
                return null;
        }
    }

    private function getDefaultRates()
    {
        // Tasas por defecto razonables
        return [
            'USD' => 1,
            'VES' => 36.50,
            'EUR' => 0.92,
            'PEN' => 3.78,
            'COP' => 3950,
            'CLP' => 880,
            'ARS' => 365,
            'GTQ' => 7.82,
            'BRL' => 5.05,
            'MXN' => 17.25
        ];
    }
}

// Función para obtener configuración de moneda
function obtenerConfiguracionMoneda()
{
    global $base_de_datos;

    $query = "SELECT 
                (SELECT moneda FROM tasas_cambio WHERE es_principal = 1 LIMIT 1) as moneda_principal,
                (SELECT moneda FROM tasas_cambio WHERE es_local = 1 LIMIT 1) as moneda_local";

    $stmt = $base_de_datos->query($query);

    if ($stmt && $stmt->rowCount() > 0) {
        $config = $stmt->fetch();
        return [
            'moneda_principal' => $config['moneda_principal'] ?: 'USD',
            'moneda_local' => $config['moneda_local'] ?: 'VES'
        ];
    }

    return [
        'moneda_principal' => 'USD',
        'moneda_local' => 'VES'
    ];
}

// Función para guardar configuración de moneda
function guardarConfiguracionMoneda($moneda_principal, $moneda_local)
{
    global $base_de_datos;

    // Primero, quitar todas las banderas principales y locales
    $query_reset = "UPDATE tasas_cambio SET es_principal = 0, es_local = 0";
    $base_de_datos->exec($query_reset);

    // Establecer nueva moneda principal
    $query_principal = "UPDATE tasas_cambio SET es_principal = 1 WHERE moneda = :moneda_principal";
    $stmt_principal = $base_de_datos->prepare($query_principal);
    $stmt_principal->execute([':moneda_principal' => $moneda_principal]);

    // Establecer nueva moneda local
    $query_local = "UPDATE tasas_cambio SET es_local = 1 WHERE moneda = :moneda_local";
    $stmt_local = $base_de_datos->prepare($query_local);
    return $stmt_local->execute([':moneda_local' => $moneda_local]);
}

// Función para actualizar tasas automáticamente desde API
function actualizarTasasDesdeAPI()
{
    global $base_de_datos;

    $config = obtenerConfiguracionMoneda();
    $api = new MultiExchangeRateAPI();
    $rates = $api->getRates($config['moneda_principal']);

    if ($rates) {
        foreach ($rates as $moneda => $tasa) {
            // Solo actualizar monedas que nos interesan
            $monedas_soportadas = ['USD', 'VES', 'PEN', 'COP', 'CLP', 'ARS', 'GTQ', 'BRL', 'MXN', 'EUR'];

            if (in_array($moneda, $monedas_soportadas)) {
                // Verificar si existe la moneda
                $check_query = "SELECT id, es_principal, es_local FROM tasas_cambio WHERE moneda = :moneda";
                $stmt = $base_de_datos->prepare($check_query);
                $stmt->execute([':moneda' => $moneda]);

                // Preservar las banderas si ya existe
                $es_principal = 0;
                $es_local = 0;

                if ($stmt->rowCount() > 0) {
                    $existing = $stmt->fetch();
                    $es_principal = $existing['es_principal'];
                    $es_local = $existing['es_local'];

                    // Actualizar
                    $query = "UPDATE tasas_cambio SET tasa = :tasa, actualizado = NOW(), 
                              es_principal = :es_principal, es_local = :es_local 
                              WHERE moneda = :moneda";
                } else {
                    // Insertar
                    $query = "INSERT INTO tasas_cambio (moneda, tasa, es_principal, es_local) 
                              VALUES (:moneda, :tasa, :es_principal, :es_local)";
                }

                $stmt = $base_de_datos->prepare($query);
                $stmt->execute([
                    ':tasa' => $tasa,
                    ':moneda' => $moneda,
                    ':es_principal' => $es_principal,
                    ':es_local' => $es_local
                ]);
            }
        }
        return true;
    }

    return false;
}

// Función para obtener tasas actuales
function obtenerTasasActuales()
{
    global $base_de_datos;

    $tasas = [];
    $query = "SELECT moneda, tasa, actualizado, es_principal, es_local FROM tasas_cambio ORDER BY moneda";
    $result = $base_de_datos->query($query);

    if ($result && $result->rowCount() > 0) {
        while ($row = $result->fetch()) {
            $tasas[$row['moneda']] = [
                'tasa' => $row['tasa'],
                'fecha' => $row['actualizado'],
                'es_principal' => $row['es_principal'],
                'es_local' => $row['es_local']
            ];
        }
    }

    return $tasas;
}

// Función para formatear números
function formatearNumero($numero, $decimales = 4)
{
    $numero_float = floatval($numero);

    if (is_int($numero_float + 0) && $numero_float == (int) $numero_float) {
        return number_format($numero_float, 0);
    }

    return rtrim(rtrim(number_format($numero_float, $decimales, '.', ''), '0'), '.');
}

// Función para verificar si necesita actualización (evitar actualizar muy seguido)
function necesitaActualizacion()
{
    global $base_de_datos;

    $query = "SELECT MAX(actualizado) as ultima_actualizacion FROM tasas_cambio";
    $stmt = $base_de_datos->query($query);

    if ($stmt && $stmt->rowCount() > 0) {
        $result = $stmt->fetch();
        if ($result['ultima_actualizacion']) {
            $ultima_actualizacion = strtotime($result['ultima_actualizacion']);
            $ahora = time();

            // Actualizar máximo una vez cada 4 horas
            return ($ahora - $ultima_actualizacion) > (4 * 3600);
        }
    }

    return true;
}

// Procesar actualización automática
if (isset($_POST['actualizar_auto'])) {
    $resultado = actualizarTasasDesdeAPI();
    if ($resultado) {
        $mensaje = "success|Tasas actualizadas automáticamente";
    } else {
        $mensaje = "warning|Las tasas se mantienen (las APIs pueden estar temporalmente no disponibles)";
    }
}

// Procesar configuración de moneda
if (isset($_POST['guardar_configuracion'])) {
    $moneda_principal = $_POST['moneda_principal'] ?? 'USD';
    $moneda_local = $_POST['moneda_local'] ?? 'VES';

    $resultado = guardarConfiguracionMoneda($moneda_principal, $moneda_local);
    if ($resultado) {
        $mensaje = "success|Configuración guardada correctamente";
    } else {
        $mensaje = "error|Error al guardar la configuración";
    }
}

// Actualización automática silenciosa (solo si es necesario)
if (necesitaActualizacion() && !isset($_POST['actualizar_auto'])) {
    @actualizarTasasDesdeAPI(); // Silenciosa, no mostrar mensajes
}

// Procesar cambio de moneda via URL (sin guardar en BD)
if (isset($_GET['moneda_principal']) && isset($_GET['moneda_local'])) {
    $moneda_principal = $_GET['moneda_principal'];
    $moneda_local = $_GET['moneda_local'];

    // Validar que las monedas existen en nuestras tasas
    if (isset($tasas_actuales[$moneda_principal]) && isset($tasas_actuales[$moneda_local])) {
        $mensaje = "success|Monedas cambiadas temporalmente a $moneda_principal → $moneda_local";
    } else {
        $moneda_principal = $configuracion['moneda_principal'];
        $moneda_local = $configuracion['moneda_local'];
        $mensaje = "error|Una de las monedas seleccionadas no está disponible";
    }
}

// Obtener datos actuales
$configuracion = obtenerConfiguracionMoneda();
$tasas_actuales = obtenerTasasActuales();

// Si no se cambiaron via URL, usar la configuración de la BD
if (!isset($_GET['moneda_principal'])) {
    $moneda_principal = $configuracion['moneda_principal'];
    $moneda_local = $configuracion['moneda_local'];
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
    <title>Sistema Automático de Tasas de Cambio</title>
    <link rel="stylesheet" href="./public/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="./public/plugins/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="./public/dist/css/AdminLTE.min.css">
    <link rel="stylesheet" href="./public/dist/css/skins/_all-skins.min.css">
</head>

<body class="<?php echo THEME ?> sidebar-collapse sidebar-open">
    <div class="wrapper" style="background-color: #ecf0f5;">
        <div class="content-wrapper" style="margin: 0;">
            <section class="content">
                <div class="row">
                    <div class="col-sm-2"></div>
                    <div class="col-sm-8">
                        <div class="box box-primary">
                            <div class="box-header with-border">
                                <h3 class="box-title text-center">
                                    <i class="fa fa-exchange"></i> Sistema Automático de Tasas de Cambio
                                </h3>
                            </div>
                            <div class="box-body">

                                <?php if (isset($mensaje)):
                                    list($tipo, $texto) = explode('|', $mensaje);
                                    ?>
                                    <div
                                        class="alert alert-<?php echo $tipo === 'success' ? 'success' : ($tipo === 'warning' ? 'warning' : 'danger'); ?>">
                                        <button type="button" class="close" data-dismiss="alert"
                                            aria-hidden="true">×</button>
                                        <i class="fa fa-<?php echo $tipo === 'success' ? 'check' : 'warning'; ?>"></i>
                                        <?php echo $texto; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Configuración Principal -->
                                <div class="box box-info">
                                    <div class="box-header with-border">
                                        <h3 class="box-title"><i class="fa fa-cog"></i> Configuración Principal</h3>
                                    </div>
                                    <div class="box-body">
                                        <form method="POST">
                                            <div class="row">
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label>Moneda Principal del Sistema:</label>
                                                        <select class="form-control" name="moneda_principal" required>
                                                            <option value="USD" <?php echo $moneda_principal == 'USD' ? 'selected' : ''; ?>>Dólar Americano (USD)</option>
                                                            <option value="EUR" <?php echo $moneda_principal == 'EUR' ? 'selected' : ''; ?>>Euro (EUR)</option>
                                                        </select>
                                                        <small class="text-muted">Moneda base para todas las
                                                            conversiones</small>
                                                    </div>
                                                </div>
                                                <div class="col-sm-6">
                                                    <div class="form-group">
                                                        <label>Moneda Local para Mostrar:</label>
                                                        <select class="form-control" name="moneda_local" required>
                                                            <?php
                                                            $monedas_locales = ['VES', 'PEN', 'COP', 'MXN', 'ARS', 'BRL', 'CLP', 'GTQ'];
                                                            foreach ($monedas_locales as $moneda):
                                                                if (isset($tasas_actuales[$moneda])):
                                                                    ?>
                                                                    <option value="<?php echo $moneda; ?>" <?php echo $moneda_local == $moneda ? 'selected' : ''; ?>>
                                                                        <?php echo $moneda; ?>
                                                                    </option>
                                                                <?php endif; endforeach; ?>
                                                        </select>
                                                        <small class="text-muted">Moneda que se mostrará en el
                                                            sistema</small>
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="submit" name="guardar_configuracion" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Guardar Configuración
                                            </button>
                                        </form>
                                    </div>
                                </div>

                                <!-- Panel de Control -->
                                <div class="row" style="margin-bottom: 20px;">
                                    <div class="col-sm-6">
                                        <div class="info-box bg-green">
                                            <span class="info-box-icon"><i class="fa fa-dollar"></i></span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Moneda Principal</span>
                                                <span class="info-box-number"><?php echo $moneda_principal; ?></span>
                                                <div class="progress">
                                                    <div class="progress-bar" style="width: 100%"></div>
                                                </div>
                                                <span class="progress-description">Base del sistema</span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-sm-6">
                                        <div class="info-box bg-blue">
                                            <span class="info-box-icon"><i class="fa fa-money"></i></span>
                                            <div class="info-box-content">
                                                <span class="info-box-text">Moneda Local</span>
                                                <span class="info-box-number"><?php echo $moneda_local; ?></span>
                                                <div class="progress">
                                                    <div class="progress-bar" style="width: 100%"></div>
                                                </div>
                                                <span class="progress-description">Mostrada al usuario</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Tasas Actuales Simplificadas -->
                                <div class="box box-success">
                                    <div class="box-header with-border">
                                        <h3 class="box-title"><i class="fa fa-list"></i> Tasa de Cambio Actual</h3>
                                        <div class="box-tools pull-right">
                                            <form method="POST" style="display: inline;">
                                                <button type="submit" name="actualizar_auto"
                                                    class="btn btn-success btn-xs">
                                                    <i class="fa fa-refresh"></i> Actualizar Ahora
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                    <div class="box-body">
                                        <div class="row">
                                            <div class="col-sm-12 text-center">
                                                <?php
                                                $tasa_principal = $tasas_actuales[$moneda_principal]['tasa'] ?? 1;
                                                $tasa_local = $tasas_actuales[$moneda_local]['tasa'] ?? 1;
                                                $tasa_conversion = $tasa_local / $tasa_principal;
                                                ?>
                                                <div class="info-box bg-gradient-green"
                                                    style="max-width: 500px; margin: 0 auto;">
                                                    <div class="info-box-content">
                                                        <span class="info-box-text"
                                                            style="font-size: 18px; font-weight: bold;">
                                                            TASA ACTUAL
                                                        </span>
                                                        <span class="info-box-number"
                                                            style="font-size: 32px; margin: 15px 0;">
                                                            1 <?php echo $moneda_principal; ?> =
                                                            <?php echo formatearNumero($tasa_conversion); ?>
                                                            <?php echo $moneda_local; ?>
                                                        </span>
                                                        <div class="progress">
                                                            <div class="progress-bar" style="width: 100%"></div>
                                                        </div>
                                                        <span class="progress-description">
                                                            <i class="fa fa-calendar"></i>
                                                            Actualizado:
                                                            <?php echo date('d/m/Y H:i', strtotime($tasas_actuales[$moneda_local]['fecha'])); ?>
                                                        </span>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Calculadora de Divisas Simplificada -->
                                <div class="box box-warning">
                                    <div class="box-header with-border">
                                        <h3 class="box-title"><i class="fa fa-calculator"></i> Calculadora de Divisas
                                        </h3>
                                    </div>
                                    <div class="box-body">
                                        <div class="row">
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>Cantidad en <?php echo $moneda_principal; ?>:</label>
                                                    <div class="input-group">
                                                        <span class="input-group-addon">
                                                            <i class="fa fa-dollar"></i>
                                                        </span>
                                                        <input type="number" class="form-control"
                                                            id="cantidad_principal" value="1" step="0.01"
                                                            placeholder="Ej: 100">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>Equivale a <?php echo $moneda_local; ?>:</label>
                                                    <div class="input-group">
                                                        <span class="input-group-addon">
                                                            <i class="fa fa-money"></i>
                                                        </span>
                                                        <input type="number" class="form-control" id="cantidad_local"
                                                            value="<?php echo formatearNumero($tasa_conversion); ?>"
                                                            step="0.01" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>&nbsp;</label>
                                                    <button type="button" onclick="intercambiarMonedas()"
                                                        class="btn btn-warning btn-block">
                                                        <i class="fa fa-exchange"></i> Intercambiar
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Conversión inversa -->
                                        <div class="row" style="margin-top: 20px;">
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>Cantidad en <?php echo $moneda_local; ?>:</label>
                                                    <div class="input-group">
                                                        <span class="input-group-addon">
                                                            <i class="fa fa-money"></i>
                                                        </span>
                                                        <input type="number" class="form-control"
                                                            id="cantidad_local_inv" value="1" step="0.01"
                                                            placeholder="Ej: 100">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>Equivale a <?php echo $moneda_principal; ?>:</label>
                                                    <div class="input-group">
                                                        <span class="input-group-addon">
                                                            <i class="fa fa-dollar"></i>
                                                        </span>
                                                        <input type="number" class="form-control"
                                                            id="cantidad_principal_inv"
                                                            value="<?php echo formatearNumero(1 / $tasa_conversion); ?>"
                                                            step="0.01" readonly>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-4">
                                                <div class="form-group">
                                                    <label>&nbsp;</label>
                                                    <button type="button" onclick="calcularTodo()"
                                                        class="btn btn-primary btn-block">
                                                        <i class="fa fa-refresh"></i> Recalcular
                                                    </button>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Resultados rápidos -->
                                        <div class="row" style="margin-top: 20px;">
                                            <div class="col-sm-12">
                                                <h5><i class="fa fa-bolt"></i> Conversiones Rápidas</h5>
                                                <div class="row text-center">
                                                    <div class="col-sm-3">
                                                        <div class="small-box bg-light-blue">
                                                            <div class="inner">
                                                                <h4>5 <?php echo $moneda_principal; ?></h4>
                                                                <p>= <?php echo formatearNumero(5 * $tasa_conversion); ?>
                                                                    <?php echo $moneda_local; ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-3">
                                                        <div class="small-box bg-green">
                                                            <div class="inner">
                                                                <h4>10 <?php echo $moneda_principal; ?></h4>
                                                                <p>= <?php echo formatearNumero(10 * $tasa_conversion); ?>
                                                                    <?php echo $moneda_local; ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-3">
                                                        <div class="small-box bg-yellow">
                                                            <div class="inner">
                                                                <h4>20 <?php echo $moneda_principal; ?></h4>
                                                                <p>= <?php echo formatearNumero(20 * $tasa_conversion); ?>
                                                                    <?php echo $moneda_local; ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="col-sm-3">
                                                        <div class="small-box bg-red">
                                                            <div class="inner">
                                                                <h4>50 <?php echo $moneda_principal; ?></h4>
                                                                <p>= <?php echo formatearNumero(50 * $tasa_conversion); ?>
                                                                    <?php echo $moneda_local; ?></p>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
            </section>
        </div>
    </div>

    <script src="./public/plugins/jQuery/jQuery-2.1.3.min.js"></script>
    <script src="./public/bootstrap/js/bootstrap.min.js"></script>

    <script>
        // Tasa de conversión actual
        var tasaConversion = <?php echo $tasa_conversion; ?>;
        var monedaPrincipal = '<?php echo $moneda_principal; ?>';
        var monedaLocal = '<?php echo $moneda_local; ?>';
        var intercambiado = false;

        function calcularConversion() {
            var cantidadPrincipal = parseFloat($('#cantidad_principal').val()) || 0;
            var resultado = cantidadPrincipal * tasaConversion;

            $('#cantidad_local').val(resultado.toFixed(2));
        }

        function calcularConversionInversa() {
            var cantidadLocal = parseFloat($('#cantidad_local_inv').val()) || 0;
            var resultado = cantidadLocal / tasaConversion;

            $('#cantidad_principal_inv').val(resultado.toFixed(2));
        }

        function intercambiarMonedas() {
            // Intercambiar valores entre los campos principales
            var valorPrincipal = $('#cantidad_principal').val();
            var valorLocal = $('#cantidad_local').val();

            $('#cantidad_principal').val(valorLocal);
            $('#cantidad_local').val(valorPrincipal);

            // Recalcular
            calcularConversion();
        }

        function calcularTodo() {
            calcularConversion();
            calcularConversionInversa();
        }

        // Calcular automáticamente al cambiar valores
        $(document).ready(function () {
            $('#cantidad_principal').on('input', calcularConversion);
            $('#cantidad_local_inv').on('input', calcularConversionInversa);

            // Calcular al cargar la página
            calcularTodo();
        });
    </script>
    <!-- SCRIPTS -->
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