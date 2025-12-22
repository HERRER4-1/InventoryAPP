<?php

$host = "dpg-d546ljf5r7bs73e885b0-a.virginia-postgres.render.com";
$port = "5432";
$dbname = "inventoryapp_q3ec";
$usuario = "fabian";
$contraseña = "oam6aMov1IylO4l0RVRK6NayvcKwauCV";

try {
    $base_de_datos = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $usuario,
        $contraseña,
        [
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    echo json_encode("Error fatal con la base de datos: " . $e->getMessage());
    exit;
}
