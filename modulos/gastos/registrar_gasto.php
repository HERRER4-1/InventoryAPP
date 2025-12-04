<?php
// ACTIVAR REPORTE DE ERRORES
error_reporting(E_ALL);
ini_set('display_errors', 1);

if( !isset( $_POST["datos_gasto"] ) ) exit();

#Definimos la raíz del directorio
if ( !defined( "RAIZ" ) ) 
{
    define( "RAIZ", dirname( dirname( dirname( __FILE__ ) ) ) );
} 

require_once RAIZ . "/modulos/funciones.php";
require_once RAIZ . "/modulos/db.php";
require_once RAIZ . "/modulos/gastos/gastos.php";

$datos_gasto = $_POST["datos_gasto"];
inicia_sesion_segura();

$resultado = registrar_gasto(
    $datos_gasto[0],  // importe
    $datos_gasto[1],  // concepto
    $datos_gasto[2],  // descripcion
    $datos_gasto[3],  // no_remision
    $_SESSION["nombre_de_usuario"]  // usuario
);

echo json_encode($resultado);
?>