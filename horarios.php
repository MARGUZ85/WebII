<?php
session_start();
include "conexion.php";
if (!isset($_SESSION['rol']) || $_SESSION['rol']!=='admin') { header('Location: index.html'); exit; }
if(isset($_POST['crear_horario'])){
    $grupo_id = intval($_POST['grupo_id']);
    $materia_id = intval($_POST['materia_id']);
    $docente_id = intval($_POST['docente_id']);
    $salon_id = intval($_POST['salon_id'])?:null;
    $dia = trim($_POST['dia']);
    $hi = $_POST['hora_inicio'];
    $hf = $_POST['hora_fin'];
    $pdo->prepare("INSERT INTO horarios(grupo_id,materia_id,docente_id,salon_id,dia,hora_inicio,hora_fin) VALUES(?,?,?,?,?,?,?)")
        ->execute([$grupo_id,$materia_id,$docente_id,$salon_id,$dia,$hi,$hf]);
    header("Location: horarios.php"); exit;
}
if(isset($_GET['eliminar'])){
    $id = intval($_GET['eliminar']);
    $pdo->prepare("DELETE FROM horarios WHERE id=?")->execute([$id]);
    header("Location: horarios.php"); exit;
}
$grupos = $pdo->query("SELECT * FROM grupos ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$docentes = $pdo->query("SELECT id,usuario FROM usuarios WHERE rol='docente'")->fetchAll(PDO::FETCH_ASSOC);
$salones = $pdo->query("SELECT * FROM salones ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$horarios = $pdo->query("SELECT h.*, g.nombre AS grupo, m.nombre AS materia, u.usuario AS docente, s.nombre AS salon FROM horarios h LEFT JOIN grupos g ON g.id=h.grupo_id LEFT JOIN materias m ON m.id=h.materia_id LEFT JOIN usuarios u ON u.id=h.docente_id LEFT JOIN salones s ON s.id=h.salon_id ORDER BY h.dia, h.hora_inicio")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Horarios</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Horarios - Admin</div>
<div class="content">
<div class="card">
<h3>Crear Horario</h3>
<form method="post">
<select name="grupo_id">
<option value="">Grupo</option>
<?php foreach($grupos as $g): ?><option value="<?=$g['id']?>"><?=htmlspecialchars($g['nombre'])?></option><?php endforeach; ?>
</select>
<select name="materia_id">
<option value="">Materia</option>
<?php foreach($materias as $m): ?><option value="<?=$m['id']?>"><?=htmlspecialchars($m['nombre'])?></option><?php endforeach; ?>
</select>
<select name="docente_id">
<option value="">Docente</option>
<?php foreach($docentes as $d): ?><option value="<?=$d['id']?>"><?=htmlspecialchars($d['usuario'])?></option><?php endforeach; ?>
</select>
<select name="salon_id">
<option value="">Salón (opcional)</option>
<?php foreach($salones as $s): ?><option value="<?=$s['id']?>"><?=htmlspecialchars($s['nombre'])?></option><?php endforeach; ?>
</select>
<select name="dia">
<option value="Lunes">Lunes</option>
<option value="Martes">Martes</option>
<option value="Miercoles">Miercoles</option>
<option value="Jueves">Jueves</option>
<option value="Viernes">Viernes</option>
</select>
<input type="time" name="hora_inicio" required>
<input type="time" name="hora_fin" required>
<button type="submit" name="crear_horario">Crear</button>
</form>
</div>
<div class="card">
<h3>Horarios</h3>
<table class="table">
<thead><tr><th>Día</th><th>Hora</th><th>Grupo</th><th>Materia</th><th>Docente</th><th>Salón</th><th>Acción</th></tr></thead>
<tbody>
<?php foreach($horarios as $h): ?>
<tr>
<td><?=$h['dia']?></td>
<td><?=substr($h['hora_inicio'],0,5)?> - <?=substr($h['hora_fin'],0,5)?></td>
<td><?=htmlspecialchars($h['grupo'])?></td>
<td><?=htmlspecialchars($h['materia'])?></td>
<td><?=htmlspecialchars($h['docente'])?></td>
<td><?=htmlspecialchars($h['salon'])?></td>
<td><a href="horarios.php?eliminar=<?=$h['id']?>" onclick="return confirm('Eliminar?')">Eliminar</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
</div>
</div>
</body>
</html>
