<?php
session_start();
include "conexion.php"; 

header('Content-Type: application/json');

ini_set('display_errors', 0);
error_reporting(E_ALL);

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente' || !isset($_GET['alumno_id'])) {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado o ID de alumno no proporcionado.']);
    exit;
}

$userId = intval($_SESSION['id_usuario']);
$alumnoSeleccionado = intval($_GET['alumno_id']);

if ($alumnoSeleccionado <= 0) {
    echo json_encode(['success' => true, 'materias' => []]);
    exit;
}

------------------------------------------------------------------

$mats = [];
$tablaMC = $pdo->query("SHOW TABLES LIKE 'materias_cursadas'")->rowCount();

if ($tablaMC) {
    $stmtMaterias = $pdo->prepare("
        SELECT DISTINCT 
            m.id, 
            m.nombre
        FROM materias_cursadas mc
        INNER JOIN materias m ON m.id = mc.materia_id
        WHERE mc.alumno_id = ?
          AND mc.docente_id = ?
          AND mc.estado = 'en curso'
        ORDER BY m.nombre
    ");
    $stmtMaterias->execute([$alumnoSeleccionado, $userId]);
    $mats = $stmtMaterias->fetchAll(PDO::FETCH_ASSOC);
}

echo json_encode(['success' => true, 'materias' => $mats]);