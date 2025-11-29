<?php
session_start();
include "conexion.php";

$api_key = 'sk_f30398a8180c33add20cf58c157ee2ccc756487b';

function generarPdfConPdfShift($html, $filename = "reporte.pdf", $api_key) {
    $payload = json_encode(["source" => $html]);

    $ch = curl_init("https://api.pdfshift.io/v3/convert");
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_USERPWD, $api_key . ":");
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "Content-Type: application/json",
        "Accept: application/pdf"
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_TIMEOUT, 60);

    $response = curl_exec($ch);
    $err = curl_error($ch);
    $http_status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err || $http_status < 200 || $http_status >= 300 || !$response) {
        header("Content-Type: text/plain; charset=utf-8");
        echo "Error generando PDF (PDFShift). HTTP status: {$http_status}\n";
        if ($err) echo "cURL error: " . htmlspecialchars($err) . "\n";
        if ($response) echo "Respuesta: " . htmlspecialchars(substr($response,0,1000)) . "\n";
        exit;
    }

    header("Content-Type: application/pdf");
    header('Content-Disposition: inline; filename="'.$filename.'"');
    echo $response;
    exit;
}


if (!isset($_SESSION['rol']) || ($_SESSION['rol'] !== 'admin' && $_SESSION['rol'] !== 'docente')) {
    header("Location: index.html");
    exit;
}

$accion = isset($_GET['accion']) ? $_GET['accion'] : '';


if ($accion === "general_pdf") {
    $query = $pdo->query("
        SELECT a.nombre AS nombre_alumno, a.apellido, a.matricula, m.nombre AS materia, c.estado, c.calificacion
        FROM calificaciones c
        JOIN alumnos a ON a.id = c.alumno_id
        JOIN materias m ON m.id = c.materia_id
        ORDER BY a.nombre ASC
    ");
    $datos = $query->fetchAll(PDO::FETCH_ASSOC);

    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte General de Calificaciones</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;font-size:12px}
        h1{text-align:center}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #333;padding:6px;text-align:left}
        th{background:#f0f0f0}
    </style></head><body>';
    $html .= '<h1>Reporte General de Calificaciones</h1>';
    $html .= '<table><thead><tr>
        <th>Matricula</th><th>Alumno</th><th>Materia</th><th>Estado</th><th>Calificacion</th>
    </tr></thead><tbody>';
    foreach ($datos as $row) {
        $mat = htmlspecialchars($row['matricula']);
        $al = htmlspecialchars($row['nombre_alumno'].' '.$row['apellido']);
        $matr = htmlspecialchars($row['materia']);
        $est = htmlspecialchars($row['estado']);
        $cal = ($row['calificacion'] !== null) ? htmlspecialchars($row['calificacion']) : '-';
        $html .= "<tr><td>{$mat}</td><td>{$al}</td><td>{$matr}</td><td>{$est}</td><td>{$cal}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';

    generarPdfConPdfShift($html, "reporte_general_calificaciones.pdf", $api_key);
}

if ($accion === "general_asistencia") {
    $query = $pdo->query("
        SELECT a.nombre, a.apellido, a.matricula, m.nombre AS materia, g.nombre AS grupo, asi.fecha, asi.estado
        FROM asistencias asi
        JOIN alumnos a ON asi.alumno_id = a.id
        JOIN materias m ON asi.materia_id = m.id
        JOIN grupos g ON asi.grupo_id = g.id
        ORDER BY asi.fecha DESC
    ");
    $datos = $query->fetchAll(PDO::FETCH_ASSOC);

    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte General de Asistencia</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;font-size:12px}
        h1{text-align:center}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #333;padding:6px;text-align:left}
        th{background:#f0f0f0}
    </style></head><body>';
    $html .= '<h1>Reporte General de Asistencia</h1>';
    $html .= '<table><thead><tr>
        <th>Fecha</th><th>Alumno</th><th>Matricula</th><th>Grupo</th><th>Materia</th><th>Estado</th>
    </tr></thead><tbody>';
    foreach ($datos as $row) {
        $fecha = htmlspecialchars($row['fecha']);
        $al = htmlspecialchars($row['nombre'].' '.$row['apellido']);
        $matr = htmlspecialchars($row['matricula']);
        $grupo = htmlspecialchars($row['grupo']);
        $materia = htmlspecialchars($row['materia']);
        $estado = htmlspecialchars($row['estado']);
        $html .= "<tr><td>{$fecha}</td><td>{$al}</td><td>{$matr}</td><td>{$grupo}</td><td>{$materia}</td><td>{$estado}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';

    generarPdfConPdfShift($html, "reporte_general_asistencia.pdf", $api_key);
}


$grupos = $pdo->query("SELECT * FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

$selected_grupo = isset($_GET['grupo']) ? intval($_GET['grupo']) : 0;
$selected_materia = isset($_GET['materia']) ? intval($_GET['materia']) : 0;

$report = [];

if ($accion === "ver_grupo" && $selected_grupo && $selected_materia) {
    $stmt = $pdo->prepare("
        SELECT a.id, a.nombre, a.apellido, c.calificacion
        FROM alumnos a
        LEFT JOIN calificaciones c 
            ON c.alumno_id = a.id 
            AND c.materia_id = ?
            AND c.grupo_id = ?
        WHERE a.grupo_id = ?
        ORDER BY a.nombre
    ");
    $stmt->execute([$selected_materia, $selected_grupo, $selected_grupo]);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

if ($accion === "ver_asistencia" && $selected_grupo && $selected_materia) {
    $stmt = $pdo->prepare("
        SELECT a.nombre, a.apellido, asi.fecha, asi.estado
        FROM asistencias asi
        JOIN alumnos a ON a.id = asi.alumno_id
        WHERE asi.grupo_id = ? AND asi.materia_id = ?
        ORDER BY asi.fecha DESC
    ");
    $stmt->execute([$selected_grupo, $selected_materia]);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
}


if ($accion === "grupo_pdf" && $selected_grupo && $selected_materia) {
    if (!$report) {
        $stmt = $pdo->prepare("
            SELECT a.id, a.nombre, a.apellido, c.calificacion
            FROM alumnos a
            LEFT JOIN calificaciones c 
                ON c.alumno_id = a.id 
                AND c.materia_id = ?
                AND c.grupo_id = ?
            WHERE a.grupo_id = ?
            ORDER BY a.nombre
        ");
        $stmt->execute([$selected_materia, $selected_grupo, $selected_grupo]);
        $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte por Grupo - Calificaciones</title>
    <style>body{font-family:Arial,Helvetica,sans-serif;font-size:12px} h1{text-align:center} table{width:100%;border-collapse:collapse;margin-top:15px} th,td{border:1px solid #333;padding:6px;text-align:left} th{background:#f0f0f0}</style></head><body>';
    $html .= '<h1>Reporte - Calificaciones por Grupo</h1>';
    $html .= '<table><thead><tr><th>Alumno</th><th>Calificación</th></tr></thead><tbody>';
    foreach ($report as $r) {
        $al = htmlspecialchars($r['nombre'].' '.$r['apellido']);
        $cal = is_null($r['calificacion']) ? 'N/A' : htmlspecialchars($r['calificacion']);
        $html .= "<tr><td>{$al}</td><td>{$cal}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';
    generarPdfConPdfShift($html, "reporte_grupo_calificaciones.pdf", $api_key);
}

if ($accion === "grupo_asistencia_pdf" && $selected_grupo && $selected_materia) {
    if (!$report) {
        $stmt = $pdo->prepare("
            SELECT a.nombre, a.apellido, asi.fecha, asi.estado
            FROM asistencias asi
            JOIN alumnos a ON a.id = asi.alumno_id
            WHERE asi.grupo_id = ? AND asi.materia_id = ?
            ORDER BY asi.fecha DESC
        ");
        $stmt->execute([$selected_grupo, $selected_materia]);
        $report = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte por Grupo - Asistencia</title>
    <style>body{font-family:Arial,Helvetica,sans-serif;font-size:12px} h1{text-align:center} table{width:100%;border-collapse:collapse;margin-top:15px} th,td{border:1px solid #333;padding:6px;text-align:left} th{background:#f0f0f0}</style></head><body>';
    $html .= '<h1>Reporte - Asistencia por Grupo</h1>';
    $html .= '<table><thead><tr><th>Alumno</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>';
    foreach ($report as $r) {
        $al = htmlspecialchars($r['nombre'].' '.$r['apellido']);
        $fecha = htmlspecialchars($r['fecha']);
        $estado = htmlspecialchars($r['estado']);
        $html .= "<tr><td>{$al}</td><td>{$fecha}</td><td>{$estado}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';
    generarPdfConPdfShift($html, "reporte_grupo_asistencia.pdf", $api_key);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Administrador - Reportes</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="topbar">Administrador - Reportes</div>

<div class="content">


<div class="card">
<h3>Reportes Generales</h3>
<p>Genera un reporte de todos los alumnos y todas las materias:</p>
<a class="btn" href="administrador_reportes.php?accion=general_pdf" target="_blank">Reporte General de Calificaciones</a>
<a class="btn" href="administrador_reportes.php?accion=general_asistencia" target="_blank">Reporte General de Asistencia</a>
</div>


<div class="card">
<h3>Generar Reporte por Grupo</h3>
<form method="get">
<select name="grupo">
<option value="">Seleccionar grupo</option>
<?php foreach ($grupos as $g): ?>
<option value="<?=$g['id']?>" <?=$selected_grupo==$g['id']?'selected':''?>><?=$g['nombre']?></option>
<?php endforeach; ?>
</select>

<select name="materia">
<option value="">Seleccionar materia</option>
<?php foreach ($materias as $m): ?>
<option value="<?=$m['id']?>" <?=$selected_materia==$m['id']?'selected':''?>><?=$m['nombre']?></option>
<?php endforeach; ?>
</select>

<select name="accion">
<option value="ver_grupo">Calificaciones</option>
<option value="ver_asistencia">Asistencia</option>
</select>

<button type="submit">Ver Reporte</button>
</form>
</div>


<?php if ($report && $selected_grupo && $selected_materia): ?>
<div class="card">
<h3>Resultados</h3>
<table class="table">
<thead>
<tr>
<?php if ($accion === "ver_grupo"): ?>
<th>Alumno</th><th>Calificación</th>
<?php else: ?>
<th>Alumno</th><th>Fecha</th><th>Estado</th>
<?php endif; ?>
</tr>
</thead>
<tbody>
<?php foreach($report as $r): ?>
<tr>
<?php if ($accion === "ver_grupo"): ?>
<td><?=$r['nombre']." ".$r['apellido']?></td>
<td><?=is_null($r['calificacion'])?'N/A':$r['calificacion']?></td>
<?php else: ?>
<td><?=$r['nombre']." ".$r['apellido']?></td>
<td><?=$r['fecha']?></td>
<td><?=$r['estado']?></td>
<?php endif; ?>
</tr>
<?php endforeach; ?>
</tbody>
</table>


<?php if ($accion === "ver_grupo"): ?>
<a class="btn" href="administrador_reportes.php?accion=grupo_pdf&grupo=<?=$selected_grupo?>&materia=<?=$selected_materia?>">Generar PDF</a>
<?php else: ?>
<a class="btn" href="administrador_reportes.php?accion=grupo_asistencia_pdf&grupo=<?=$selected_grupo?>&materia=<?=$selected_materia?>">Generar PDF</a>
<?php endif; ?>

</div>
<?php endif; ?>

</div>
</body>
</html>
