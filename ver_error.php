<?php
error_reporting(E_ALL);
ini_set("display_errors", 1);
ini_set("log_errors", 1);
ini_set("error_log", __DIR__ . "/errores.log");

echo "<h2>Depuración activa</h2>";

require "Docente.php"; 
