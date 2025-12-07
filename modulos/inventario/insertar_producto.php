<?php
if (!isset($_POST["datos_producto"]))
	exit();
#Definimos la raíz del directorio
if (!defined("RAIZ")) {
	define("RAIZ", dirname(dirname(dirname(__FILE__))));
}
$datos_producto = $_POST["datos_producto"];
require_once RAIZ . "/modulos/db.php";
require_once RAIZ . "/modulos/inventario/inventario.php";

// DEBUG
error_log("=== INSERTAR PRODUCTO ===");
error_log("Número de datos: " . count($datos_producto));

// Verifica que haya suficientes parámetros (ahora son 10)
if (count($datos_producto) < 10) {
	error_log("ERROR: Datos insuficientes para insertar. Se esperaban 10");
	echo json_encode(1);
	exit();
}

$resultado = insertar_producto(
	$datos_producto[0],  // código
	$datos_producto[1],  // nombre
	$datos_producto[2],  // precio_compra
	$datos_producto[3],  // precio_venta
	$datos_producto[4],  // utilidad
	$datos_producto[5],  // inventario_inicial (existencia)
	$datos_producto[6],  // unidad
	$datos_producto[7],  // stock
	$datos_producto[8],  // unidad_stock
	$datos_producto[9]   // rubro
);

error_log("Resultado inserción: " . $resultado);
echo json_encode($resultado);
?>