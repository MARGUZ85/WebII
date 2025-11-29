<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'docente' && $_SESSION['rol'] !== 'admin')) {
    echo json_encode(["success" => false, "message" => "Acceso denegado"]);
    exit;
}

$alumno_id = intval($_POST['alumno_id']);
$materia_id = intval($_POST['materia_id']);
$calificacion = floatval($_POST['calificacion']);


$check = $pdo->prepare("SELECT id FROM calificaciones WHERE alumno_id = ? AND materia_id = ?");
$check->execute([$alumno_id, $materia_id]);
$existe = $check->fetch(PDO::FETCH_ASSOC);

if ($existe) {
   
    $stmt = $pdo->prepare("UPDATE calificaciones SET calificacion = ? WHERE id = ?");
    $exito = $stmt->execute([$calificacion, $existe['id']]);

    echo json_encode([
        "success" => $exito,
        "message" => $exito ? "Calificación actualizada correctamente" : "Error al actualizar"
    ]);
    exit;
}

$stmt = $pdo->prepare("INSERT INTO calificaciones (alumno_id, materia_id, calificacion) VALUES (?, ?, ?)");
$exito = $stmt->execute([$alumno_id, $materia_id, $calificacion]);

echo json_encode([
    "success" => $exito,
    "message" => $exito ? "Calificación agregada correctamente" : "Error al agregar"
]);
?>
