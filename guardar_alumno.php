<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(["success"=>false,"message"=>"Acceso denegado"]);
    exit;
}

$usuario = trim($_POST['usuario']);
$password = trim($_POST['password']);
$nombre = trim($_POST['nombre']);
$apellido = trim($_POST['apellido']);
$matricula = trim($_POST['matricula']);
$correo = trim($_POST['correo']);

if ($usuario === '' || $password === '' || $nombre === '' || $apellido === '' || $matricula === '') {
    echo json_encode(["success"=>false,"message"=>"Faltan datos obligatorios"]);
    exit;
}

try {
    $pdo->beginTransaction();
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, rol) VALUES (?, ?, ?)");
    $stmt->execute([$usuario, $hash, 'alumno']);
    $userId = $pdo->lastInsertId();
    $stmt2 = $pdo->prepare("INSERT INTO alumnos (nombre, apellido, matricula, usuario_id) VALUES (?, ?, ?, ?)");
    $stmt2->execute([$nombre, $apellido, $matricula, $userId]);
    $pdo->commit();
    echo json_encode(["success"=>true,"message"=>"Alumno creado correctamente"]);
} catch(Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success"=>false,"message"=>"Error: ".$e->getMessage()]);
}
?>
