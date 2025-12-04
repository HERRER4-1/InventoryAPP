<?php
// Incluir la función de moneda local DESDE EL DIRECTORIO CORRECTO
require_once __DIR__ . '/../ventas/ventas.php';

function registrar_gasto($importe, $concepto, $descripcion, $no_remision, $usuario)
{
	global $base_de_datos;

	// Obtener moneda local actual (USD, VES, COP, etc.)
	$moneda_local = obtenerMonedaLocal();

	$sentencia = $base_de_datos->prepare("INSERT INTO gastos 
        (importe, concepto, descripcion, numero_remision, fecha, usuario, moneda)
        VALUES (?,?,?,?,?,?,?)");

	return $sentencia->execute([
		$importe,
		$concepto,
		$descripcion,
		$no_remision,
		date("Y-m-d H:i:s"),
		$usuario,
		$moneda_local
	]) and registrar_gasto_caja($importe, $usuario);
}

function consultar_todos_los_gastos($fecha_inicio, $fecha_fin)
{
	global $base_de_datos;
	$sentencia = $base_de_datos->prepare("SELECT * FROM gastos WHERE fecha > ? AND fecha < ?;");
	$sentencia->execute([$fecha_inicio, $fecha_fin]);
	return $sentencia->fetchAll();
}

function registrar_gasto_caja($gasto, $usuario)
{
	global $base_de_datos;

	// Obtener moneda local actual
	$moneda_local = obtenerMonedaLocal();

	$sentencia = $base_de_datos->prepare("INSERT INTO caja 
        (caja_chica, ventas, gastos, fecha, no_venta, usuario, moneda) 
        VALUES (?,?,?,?,?,?,?)");

	return $sentencia->execute([
		0,
		0,
		$gasto,
		date("Y-m-d H:i:s"),
		"null",
		$usuario,
		$moneda_local
	]);
}
?>