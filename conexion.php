<?php
$host = "sql211.infinityfree.com";
$usuario = "if0_40492789";
$password = "irkUKgmFnr7f";
$bd = "if0_40492789_ControlEscolar"; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$bd;charset=utf8", $usuario, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    error_log("Error de conexión a la base de datos: " . $e->getMessage()); 
    echo json_encode(['success' => false, 'message' => 'Error de conexión con la base de datos.']);
    exit;
}
 ?>