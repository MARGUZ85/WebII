<?php
error_reporting(E_ALL);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/errores.log");

echo "Archivo de prueba OK<br>";

include "admin.php";

echo "<br>FINAL";

?>
