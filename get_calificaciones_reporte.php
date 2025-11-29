<?php
session_start();
include "conexion.php";

header('Content-Type: application/json');

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente') {
    echo json_encode(['success' => false, 'message' => 'Acceso denegado.']);
    exit;
}

$alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : 0;
$materia_id = isset($_GET['materia_id']) ? intval($_GET['materia_id']) : 0;

$sql = "
    SELECT c.id, a.nombre, a.apellido, a.matricula, m.nombre AS materia, c.calificacion
    FROM calificaciones c
    INNER JOIN alumnos a ON a.id = c.alumno_id
    INNER JOIN materias m ON m.id = c.materia_id
    WHERE 1=1 
";

$params = [];

if ($alumno_id > 0) {
    $sql .= " AND c.alumno_id = ?";
    $params[] = $alumno_id;
}

if ($materia_id > 0) {
    $sql .= " AND c.materia_id = ?";
    $params[] = $materia_id;
}

$sql .= " ORDER BY a.nombre, m.nombre";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'success' => true,
        'calificaciones' => $calificaciones
    ]);
} catch (PDOException $e) {
    error_log("Error al obtener calificaciones para reporte: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Error de base de datos.']);
}