<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

$usuario = trim($_POST['usuario'] ?? '');
$password = trim($_POST['password'] ?? '');

$stmt = $pdo->prepare("SELECT * FROM usuarios WHERE usuario=? AND password=?");
$stmt->execute([$usuario,$password]);
$fila = $stmt->fetch(PDO::FETCH_ASSOC);

if($fila){
    $_SESSION['usuario'] = $fila['usuario'];
    $_SESSION['rol'] = $fila['rol'];
    $_SESSION['id_usuario'] = $fila['id'];

    $redirect = $fila['rol']=='admin'?'admin.php':($fila['rol']=='docente'?'Docente.php':'alumno.php');

    echo json_encode(["success"=>true,"redirect"=>$redirect]);
} else {
    echo json_encode(["success"=>false,"message"=>"Usuario o contraseña incorrectos"]);
}
?>
