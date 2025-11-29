<?php
session_start();
include "conexion.php";
header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente') {
    echo json_encode(["success" => false, "message" => "Acceso denegado"]);
    exit;
}

$id = intval($_POST['id']);
$nueva = floatval($_POST['nueva_calificacion']);

$stmt = $pdo->prepare("UPDATE calificaciones SET calificacion = ? WHERE id = ?");
$exito = $stmt->execute([$nueva, $id]);

echo json_encode([
    "success" => $exito,
    "message" => $exito ? "Calificación actualizada correctamente" : "Error al actualizar"
]);
?>
