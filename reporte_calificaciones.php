<?php
require 'fpdf/fpdf.php';
include "conexion.php";

session_start();
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente') {
    header('Location: index.html');
    exit;
}

// 1. Obtener los IDs de las calificaciones a reportar (enviados desde la previsualización)
$ids_reporte = isset($_GET['ids']) ? $_GET['ids'] : '';

if (empty($ids_reporte)) {
    // Si no se envían IDs, detenemos la ejecución.
    die("No se proporcionaron calificaciones válidas para generar el reporte.");
}

$ids_array = explode(',', $ids_reporte);
// Filtramos para asegurar que solo haya números enteros válidos
$validIds = array_filter($ids_array, 'is_numeric');

if (empty($validIds)) {
    die("IDs inválidos o no encontrados.");
}

// 2. Preparar la consulta SQL usando la cláusula IN con los IDs
$placeholders = implode(',', array_fill(0, count($validIds), '?'));

$sql = "
    SELECT a.nombre, a.apellido, a.matricula, m.nombre AS materia, c.calificacion
    FROM calificaciones c
    INNER JOIN alumnos a ON a.id = c.alumno_id
    INNER JOIN materias m ON m.id = c.materia_id
    WHERE c.id IN ($placeholders)
    ORDER BY a.nombre, m.nombre
";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($validIds); // Ejecutamos con el array de IDs validados
    $calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (PDOException $e) {
    error_log("Error de base de datos en reporte: " . $e->getMessage());
    die("Error de base de datos al generar reporte.");
}

// 3. Generación del PDF con FPDF
$pdf = new FPDF('P','mm','A4');
$pdf->AddPage();
$pdf->SetFont('Arial','B',16);
$pdf->Cell(0,10,'Reporte de Calificaciones',0,1,'C');
$pdf->Ln(5);

// Encabezados de la tabla
$pdf->SetFont('Arial','B',12);
$pdf->SetFillColor(200,200,200);
$pdf->Cell(60,10,'Alumno',1,0,'C',true);
$pdf->Cell(30,10,'Matricula',1,0,'C',true);
$pdf->Cell(60,10,'Materia',1,0,'C',true);
$pdf->Cell(30,10,'Calificacion',1,1,'C',true);

// Datos de la tabla
$pdf->SetFont('Arial','',12);
foreach($calificaciones as $c){
    $nombreCompleto = $c['nombre'].' '.$c['apellido'];
    $pdf->Cell(60,10,$nombreCompleto,1);
    $pdf->Cell(30,10,$c['matricula'],1);
    $pdf->Cell(60,10,$c['materia'],1);

    if($c['calificacion'] < 6){
        $pdf->SetTextColor(255,0,0);
    } else {
        $pdf->SetTextColor(0,0,0);
    }
    $pdf->Cell(30,10,$c['calificacion'],1,1,'C');
}

$pdf->SetTextColor(0,0,0);
$pdf->Output('D','Reporte_Calificaciones_Filtrado.pdf');