<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    echo json_encode(["success" => false, "message" => "Acceso denegado"]);
    exit;
}

$usuario   = trim($_POST['usuario']);
$password  = trim($_POST['password']);
$rol       = strtolower(trim($_POST['rol'] ?? 'alumno'));
$nombre    = trim($_POST['nombre'] ?? '');
$apellido  = trim($_POST['apellido'] ?? '');
$matricula = trim($_POST['matricula'] ?? '');
$correo    = trim($_POST['correo'] ?? '');
$telefono  = trim($_POST['telefono'] ?? '');

if ($usuario === '' || $password === '' || $rol === '') {
    echo json_encode(["success" => false, "message" => "Faltan datos obligatorios"]);
    exit;
}

$stmt = $pdo->prepare("SELECT COUNT(*) FROM usuarios WHERE usuario = ?");
$stmt->execute([$usuario]);
if ($stmt->fetchColumn() > 0) {
    echo json_encode(["success" => false, "message" => "El usuario ya existe"]);
    exit;
}

try {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare("INSERT INTO usuarios (usuario, password, rol) VALUES (?, ?, ?)");
    $stmt->execute([$usuario, $password, $rol]);
    $userId = $pdo->lastInsertId();

    if ($rol === 'alumno') {
        $stmt2 = $pdo->prepare("INSERT INTO alumnos (nombre, apellido, matricula, usuario_id, correo, telefono) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt2->execute([$nombre, $apellido, $matricula, $userId, $correo, $telefono]);
    }

    $pdo->commit();
    echo json_encode(["success" => true, "message" => "Usuario creado correctamente"]);
} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(["success" => false, "message" => "ERROR: " . $e->getMessage()]);
}
?>
