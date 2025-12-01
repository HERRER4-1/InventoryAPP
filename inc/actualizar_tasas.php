<?php
require_once 'modulos/db.php';

// Este script se puede ejecutar diariamente via CRON
function actualizarTasasAutomatico() {
    global $base_de_datos;
    
    // Tu código de actualización automática aquí
    // (usa las funciones del archivo divisas.php)
    
    error_log("Tasas actualizadas automáticamente: " . date('Y-m-d H:i:s'));
}

actualizarTasasAutomatico();
echo "Tasas actualizadas: " . date('Y-m-d H:i:s');
?>