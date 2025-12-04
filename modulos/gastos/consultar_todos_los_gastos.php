<?php
if( !isset( $_POST["fecha_inicio"] ) ) exit();
#Definimos la raíz del directorio
if ( !defined( "RAIZ" ) ) 
{
    define( "RAIZ", dirname( dirname( dirname( __FILE__ ) ) ) );
} 

$fecha_inicio = $_POST["fecha_inicio"];
$fecha_fin = $_POST["fecha_fin"];

// Activar errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once RAIZ . "/modulos/db.php";
require_once RAIZ . "/modulos/gastos/gastos.php";

// Debug: mostrar fechas recibidas
error_log("Fechas recibidas: $fecha_inicio a $fecha_fin");

$todos_los_gastos = consultar_todos_los_gastos( $fecha_inicio, $fecha_fin );

// Debug: mostrar cuántos registros encontró
error_log("Registros encontrados: " . count($todos_los_gastos));

// Debug: mostrar primeros registros
if (count($todos_los_gastos) > 0) {
    error_log("Primer registro: " . print_r($todos_los_gastos[0], true));
}

// Verificar si hay errores en la consulta
if ($todos_los_gastos === false) {
    error_log("Error en consulta de gastos");
}

echo json_encode( $todos_los_gastos );
?>