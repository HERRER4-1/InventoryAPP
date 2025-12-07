<?php
if(!isset($_POST["datos_producto"])) exit();
#Definimos la raíz del directorio
if(!defined("RAIZ")) 
{
    define("RAIZ", dirname(dirname(dirname(__FILE__))));
}
$datos_producto = $_POST["datos_producto"];
require_once RAIZ . "/modulos/db.php";
require_once RAIZ . "/modulos/inventario/inventario.php";

// DEBUG: Ver qué datos llegan
error_log("=== EDITAR PRODUCTO ===");
error_log("Número de datos recibidos: " . count($datos_producto));
error_log("Datos recibidos: " . print_r($datos_producto, true));

// Verifica que haya suficientes parámetros (ahora son 11)
if(count($datos_producto) < 11) {
    error_log("ERROR: Datos insuficientes. Se esperaban 11, se recibieron: " . count($datos_producto));
    echo json_encode(1); // Error: datos insuficientes
    exit();
}

$resultado = editar_producto(
    $datos_producto[0],   // código
    $datos_producto[1],   // nombre
    $datos_producto[2],   // precio_compra
    $datos_producto[3],   // precio_venta
    $datos_producto[4],   // utilidad
    $datos_producto[5],   // existencia
    $datos_producto[6],   // unidad
    $datos_producto[7],   // stock
    $datos_producto[8],   // unidad_stock
    $datos_producto[9],   // rubro
    $datos_producto[10]   // rowid
);

error_log("Resultado de edición: " . $resultado);
echo json_encode($resultado);
?>