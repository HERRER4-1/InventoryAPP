<?php
// Configuración de conexión PostgreSQL en Render
$host = 'dpg-d546ljf5r7bs73e885b0-a.virginia-postgres.render.com';
$db = 'inventoryapp_q3ec';
$user = 'fabian';
$pass = 'oam6aMov1IylO4l0RVRK6NayvcKwauCV';
$port = '5432';

$dsn = "pgsql:host=$host;port=$port;dbname=$db;";

try {
    $base_de_datos = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Error fatal con la base de datos: " . $e->getMessage());
}

// Ahora puedes usar $base_de_datos en usuarios.php

function change_password($rowid, $new_password)
{
    if ((int) $rowid === 1)
        return true;
    global $base_de_datos;
    $statement = $base_de_datos->prepare("UPDATE usuarios SET palabra_secreta = ? WHERE rowid = ?;");
    $new_password = password_hash($new_password, PASSWORD_DEFAULT);
    return $statement->execute([$new_password, $rowid]);
}

function comprobar_datos($nombre, $palabra_secreta)
{
    global $base_de_datos;
    $nombre = strtolower($nombre);
    $sentencia = $base_de_datos->prepare("SELECT palabra_secreta, (administrador + 0) AS administrador FROM usuarios WHERE nombre = ?;");
    $sentencia->execute([$nombre]);
    $fila = $sentencia->fetch();
    if (!$fila) {
        return false;
    }
    $palabra_secreta_encriptada = $fila["palabra_secreta"];
    if (password_verify($palabra_secreta, $palabra_secreta_encriptada)) {
        $administrador = $fila["administrador"];
        propaga_datos_sesion($nombre, $administrador);
        return true;
    } else {
        return false;
    }

}


function usuario_existe($nombre_de_usuario)
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT count(nombre) AS count FROM usuarios WHERE nombre = ?;");
    $sentencia->execute([$nombre_de_usuario]);
    $fila = $sentencia->fetch();
    return ($fila["count"] >= 1);
}


function consultar_nombres_usuarios()
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT nombre FROM usuarios;");
    $sentencia->execute();
    return $sentencia->fetchAll();
}

function eliminar_usuario($rowid)
{
    if ((int) $rowid === 1)
        return false;
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("DELETE FROM usuarios WHERE rowid = ?;");
    return $sentencia->execute([$rowid]);
}

function consultar_todos_los_usuarios()
{
    global $base_de_datos;
    $sentencia = $base_de_datos->prepare("SELECT rowid, nombre, (administrador + 0) AS administrador FROM usuarios;");
    $sentencia->execute();
    return $sentencia->fetchAll();
}

function insertar_usuario($nombre, $palabra_secreta, $administrador = false)
{
    if (usuario_existe($nombre))
        return "El usuario ya existe";
    $nombre = strtolower($nombre);
    global $base_de_datos;
    $palabra_secreta_encriptada = password_hash($palabra_secreta, PASSWORD_DEFAULT);
    $sentencia = $base_de_datos->prepare("
		INSERT INTO usuarios
		(nombre, palabra_secreta, administrador)
		VALUES
		(?,?,?)");
    // Normalizar administrador a 0/1 y bindear como entero explícito
    $administrador = intval($administrador) === 1 ? 1 : 0;
    $sentencia->bindValue(1, $nombre, PDO::PARAM_STR);
    $sentencia->bindValue(2, $palabra_secreta_encriptada, PDO::PARAM_STR);
    $sentencia->bindValue(3, $administrador, PDO::PARAM_INT);
    return $sentencia->execute();
}

function propaga_datos_sesion($nombre_de_usuario, $administrador)
{
    inicia_sesion_segura();
    $_SESSION["sesion_iniciada"] = true;
    $_SESSION["nombre_de_usuario"] = $nombre_de_usuario;
    $_SESSION["administrador"] = intval($administrador);
    $_SESSION["hora_de_inicio"] = time();
}
