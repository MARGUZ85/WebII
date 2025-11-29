<?php
session_start();
include "conexion.php";
if (!isset($_SESSION['rol']) || ($_SESSION['rol']!=='docente' && $_SESSION['rol']!=='admin')) { header('Location: index.html'); exit; }

$grupos = $pdo->query("SELECT * FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

$selected_grupo = isset($_GET['grupo'])?intval($_GET['grupo']):0;
$selected_materia = isset($_GET['materia'])?intval($_GET['materia']):0;
$fecha = isset($_GET['fecha'])?$_GET['fecha']:date('Y-m-d');

if(isset($_POST['guardar_asistencia'])){
    $fecha_p = $_POST['fecha'];
    $grupo_p = intval($_POST['grupo_id']);
    $materia_p = intval($_POST['materia_id']);

    foreach($_POST['estado'] as $alumno_id => $estado){
        $al = intval($alumno_id);
        $pdo->prepare("INSERT INTO asistencias(alumno_id,grupo_id,materia_id,fecha,estado) VALUES(?,?,?,?,?)")
            ->execute([$al,$grupo_p,$materia_p,$fecha_p,$estado]);
    }

    header("Location: asistencia.php?grupo=".$grupo_p."&materia=".$materia_p."&fecha=".$fecha_p);
    exit;
}

$alumnos = [];
if($selected_grupo){
    $stmt = $pdo->prepare("SELECT id,nombre,apellido,matricula FROM alumnos WHERE grupo_id=? ORDER BY nombre");
    $stmt->execute([$selected_grupo]);
    $alumnos = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Asistencia</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Asistencia</div>

<div class="content">

<div class="card" style="margin-bottom:15px;">
    <a href="admin.php" class="btn" style="text-decoration:none;">⬅ Regresar</a>
</div>

<div class="card">
<form method="get">
<select name="grupo">
<option value="">Grupo</option>
<?php foreach($grupos as $g): ?>
<option value="<?=$g['id']?>" <?= $selected_grupo==$g['id']?'selected':''?>><?=htmlspecialchars($g['nombre'])?></option>
<?php endforeach; ?>
</select>

<select name="materia">
<option value="">Materia</option>
<?php foreach($materias as $m): ?>
<option value="<?=$m['id']?>" <?= $selected_materia==$m['id']?'selected':''?>><?=htmlspecialchars($m['nombre'])?></option>
<?php endforeach; ?>
</select>

<input type="date" name="fecha" value="<?=$fecha?>">
<button type="submit">Cargar</button>
</form>
</div>

<?php if($alumnos): ?>
<div class="card">
<form method="post">
<input type="hidden" name="grupo_id" value="<?=$selected_grupo?>">
<input type="hidden" name="materia_id" value="<?=$selected_materia?>">
<input type="hidden" name="fecha" value="<?=$fecha?>">

<table class="table">
<thead>
<tr>
<th>Alumno</th>
<th>Matrícula</th>
<th>Estado</th>
</tr>
</thead>

<tbody>
<?php foreach($alumnos as $a): ?>
<tr>
<td><?=htmlspecialchars($a['nombre'].' '.$a['apellido'])?></td>
<td><?=htmlspecialchars($a['matricula'])?></td>
<td>
<select name="estado[<?=$a['id']?>]">
<option value="Asistencia">Asistencia</option>
<option value="Falta">Falta</option>
<option value="Retardo">Retardo</option>
</select>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<button type="submit" name="guardar_asistencia">Guardar Asistencia</button>
</form>
</div>
<?php endif; ?>

</div>
</body>
</html>
