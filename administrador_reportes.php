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


if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.html");
    exit;
}


$accion = isset($_GET['accion']) ? $_GET['accion'] : '';
$alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : 0;
$materia_id = isset($_GET['materia_id']) ? intval($_GET['materia_id']) : 0;


$alumnos = $pdo->query("SELECT * FROM alumnos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);


if ($accion === "calificaciones_pdf") {

    $sql = "
        SELECT a.nombre, a.apellido, a.matricula, m.nombre AS materia, c.calificacion
        FROM calificaciones c
        INNER JOIN alumnos a ON a.id = c.alumno_id
        INNER JOIN materias m ON m.id = c.materia_id
    ";
    $where = [];
    $params = [];

    if ($alumno_id) { $where[] = "a.id = ?"; $params[] = $alumno_id; }
    if ($materia_id) { $where[] = "m.id = ?"; $params[] = $materia_id; }
    if ($where) $sql .= " WHERE " . implode(" AND ", $where);

    $sql .= " ORDER BY a.nombre";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte de Calificaciones</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;font-size:12px}
        h1{text-align:center}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #333;padding:6px;text-align:left}
        th{background:#f0f0f0}
    </style></head><body>';
    $html .= '<h1>Reporte de Calificaciones</h1>';
    $html .= '<table><thead><tr><th>Alumno</th><th>Matricula</th><th>Materia</th><th>Calificacion</th></tr></thead><tbody>';
    foreach ($report as $r) {
        $nombre = htmlspecialchars($r['nombre'].' '.$r['apellido']);
        $matricula = htmlspecialchars($r['matricula']);
        $materia = htmlspecialchars($r['materia']);
        $cal = is_null($r['calificacion']) ? 'N/A' : htmlspecialchars($r['calificacion']);
        $html .= "<tr><td>{$nombre}</td><td>{$matricula}</td><td>{$materia}</td><td>{$cal}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';

    generarPdfConPdfShift($html, "reporte_calificaciones.pdf", $api_key);
}


if ($accion === "asistencia_pdf") {

    $sql = "
        SELECT a.nombre, a.apellido, a.matricula, m.nombre AS materia, asi.fecha, asi.estado
        FROM asistencias asi
        INNER JOIN alumnos a ON a.id = asi.alumno_id
        INNER JOIN materias m ON m.id = asi.materia_id
    ";
    $where = [];
    $params = [];

    if ($alumno_id) { $where[] = "a.id = ?"; $params[] = $alumno_id; }
    if ($materia_id) { $where[] = "m.id = ?"; $params[] = $materia_id; }
    if ($where) $sql .= " WHERE " . implode(" AND ", $where);

    $sql .= " ORDER BY asi.fecha DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $report = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $html = '<!doctype html><html><head><meta charset="utf-8"><title>Reporte de Asistencia</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;font-size:12px}
        h1{text-align:center}
        table{width:100%;border-collapse:collapse;margin-top:15px}
        th,td{border:1px solid #333;padding:6px;text-align:left}
        th{background:#f0f0f0}
    </style></head><body>';
    $html .= '<h1>Reporte de Asistencia</h1>';
    $html .= '<table><thead><tr><th>Alumno</th><th>Matricula</th><th>Materia</th><th>Fecha</th><th>Estado</th></tr></thead><tbody>';
    foreach ($report as $r) {
        $nombre = htmlspecialchars($r['nombre'].' '.$r['apellido']);
        $matricula = htmlspecialchars($r['matricula']);
        $materia = htmlspecialchars($r['materia']);
        $fecha = htmlspecialchars($r['fecha']);
        $estado = htmlspecialchars($r['estado']);
        $html .= "<tr><td>{$nombre}</td><td>{$matricula}</td><td>{$materia}</td><td>{$fecha}</td><td>{$estado}</td></tr>";
    }
    $html .= '</tbody></table></body></html>';

    generarPdfConPdfShift($html, "reporte_asistencia.pdf", $api_key);
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Reportes Administrador</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Reportes - Administrador</div>
<div class="content">

<div class="card">
<h3>Generar Reporte</h3>

<form method="get">
<select name="alumno_id">
<option value="">-- Todos los alumnos --</option>
<?php foreach ($alumnos as $a): ?>
<option value="<?=$a['id']?>" <?=isset($_GET['alumno_id']) && $_GET['alumno_id']==$a['id']?'selected':''?>><?=$a['nombre'].' '.$a['apellido']?></option>
<?php endforeach; ?>
</select>

<select name="materia_id">
<option value="">-- Todas las materias --</option>
<?php foreach ($materias as $m): ?>
<option value="<?=$m['id']?>" <?=isset($_GET['materia_id']) && $_GET['materia_id']==$m['id']?'selected':''?>><?=$m['nombre']?></option>
<?php endforeach; ?>
</select>

<select name="accion">
<option value="calificaciones_pdf">Calificaciones</option>
<option value="asistencia_pdf">Asistencia</option>
</select>

<button type="submit">Generar PDF</button>
</form>
</div>

</div>
</body>
</html>
