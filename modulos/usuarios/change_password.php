<?php
if (!isset($_POST["data"])) exit("Permission denied");
#Definimos la raíz del directorio
if (!defined("RAIZ")) define("RAIZ", dirname(dirname(dirname(__FILE__))));
include RAIZ . "/modulos/db.php";
include RAIZ . "/modulos/usuarios/usuarios.php";
include RAIZ . "/modulos/funciones.php";
inicia_sesion_segura();
if ($_SESSION["administrador"] !== 1) {
    echo json_encode("Tú no eres administrador.");
    exit();
}
$data = json_decode($_POST["data"]);

//Validaciones para la contraseña
$new_password = $data->new_password;
if (preg_match("/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/", $new_password) !== 1) {
    echo json_encode("La contraseña debe tener al menos 8 caracteres, una mayúscula, una minúscula y un número.");
    exit();
}

$resultado = change_password($data->rowid, $data->new_password);
echo json_encode($resultado);
?>