<?php
session_start();
include "conexion.php";
if (!isset($_SESSION['rol']) || $_SESSION['rol']!=='admin') { header('Location: index.html'); exit; }
$grupo_id = isset($_GET['grupo'])?intval($_GET['grupo']):0;
if($grupo_id==0){ header("Location: grupos.php"); exit; }
if(isset($_POST['asignar'])){
    $materia_id = intval($_POST['materia_id']);
    $pdo->prepare("INSERT INTO grupo_materia(grupo_id,materia_id) VALUES(?,?)")->execute([$grupo_id,$materia_id]);
    header("Location: asignar_materia_grupo.php?grupo=".$grupo_id); exit;
}
if(isset($_GET['quitar'])){
    $id = intval($_GET['quitar']);
    $pdo->prepare("DELETE FROM grupo_materia WHERE id=?")->execute([$id]);
    header("Location: asignar_materia_grupo.php?grupo=".$grupo_id); exit;
}
$grupo = $pdo->prepare("SELECT * FROM grupos WHERE id=?"); $grupo->execute([$grupo_id]); $grupo = $grupo->fetch(PDO::FETCH_ASSOC);
$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);
$asignadas = $pdo->prepare("SELECT gm.id, m.nombre FROM grupo_materia gm JOIN materias m ON m.id=gm.materia_id WHERE gm.grupo_id=?");
$asignadas->execute([$grupo_id]); $asignadas = $asignadas->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Asignar Materias</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Asignar Materias a <?=$grupo['nombre']?></div>
<div class="content">
<div class="card">
<form method="post">
<select name="materia_id">
<option value="">Seleccionar materia</option>
<?php foreach($materias as $m): ?>
<option value="<?=$m['id']?>"><?=htmlspecialchars($m['nombre'])?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="asignar">Asignar</button>
</form>
</div>
<div class="card">
<h3>Materias asignadas</h3>
<table class="table">
<thead><tr><th>ID</th><th>Materia</th><th>Acción</th></tr></thead>
<tbody>
<?php foreach($asignadas as $a): ?>
<tr>
<td><?=$a['id']?></td>
<td><?=htmlspecialchars($a['nombre'])?></td>
<td><a href="asignar_materia_grupo.php?grupo=<?=$grupo_id?>&quitar=<?=$a['id']?>" onclick="return confirm('Quitar?')">Quitar</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<a href="grupos.php">Volver</a>
</div>
</div>
</body>
</html>
