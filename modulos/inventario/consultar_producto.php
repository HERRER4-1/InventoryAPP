<?php
// Accept either 'rowid' or 'codigo_producto'
if(!isset($_POST["codigo_producto"]) && !isset($_POST["rowid"])) exit();
#Definimos la raíz del directorio
if(!defined("RAIZ")) 
{
    define("RAIZ", dirname(dirname(dirname(__FILE__))));
}
// Prefer rowid if provided
if (isset($_POST["rowid"])) {
    $rowid = $_POST["rowid"];
} else {
    $codigo_producto = $_POST["codigo_producto"];
}
require_once RAIZ . "/modulos/db.php";
require_once RAIZ . "/modulos/inventario/inventario.php";

// Buscar por rowid o por código según lo recibido
global $base_de_datos;
if (isset($rowid)) {
    $sentencia = $base_de_datos->prepare("SELECT * FROM inventario WHERE rowid = ? LIMIT 1;");
    $sentencia->execute([$rowid]);
} else {
    $sentencia = $base_de_datos->prepare("SELECT * FROM inventario WHERE codigo = ? LIMIT 1;");
    $sentencia->execute([$codigo_producto]);
}
$producto = $sentencia->fetch();

if($producto) {
    if(!isset($producto['unidad_stock'])) {
        $producto['unidad_stock'] = $producto['unidad'];
    }
    echo json_encode($producto);
} else {
    echo json_encode(false);
}
?>