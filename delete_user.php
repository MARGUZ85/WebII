<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(["success"=>false, "message"=>"Acceso denegado"]);
    exit;
}

$id = intval($_GET['id']);
if($id){
    $pdo->prepare("DELETE FROM alumnos WHERE usuario_id=?")->execute([$id]);
    $pdo->prepare("DELETE FROM usuarios WHERE id=?")->execute([$id]);
    echo json_encode(["success"=>true,"message"=>"Usuario eliminado"]);
} else {
    echo json_encode(["success"=>false,"message"=>"ID inválido"]);
}
?>
