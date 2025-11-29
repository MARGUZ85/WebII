<?php
session_start();
include "conexion.php";
if (!isset($_SESSION['rol']) || $_SESSION['rol']!=='admin') { header('Location: index.html'); exit; }
$grupo_id = isset($_GET['grupo'])?intval($_GET['grupo']):0;
if($grupo_id==0){ header("Location: grupos.php"); exit; }
if(isset($_POST['asignar'])){
    $docente_id = intval($_POST['docente_id']);
    $pdo->prepare("INSERT INTO grupo_docente(grupo_id,docente_id) VALUES(?,?)")->execute([$grupo_id,$docente_id]);
    header("Location: asignar_docente_grupo.php?grupo=".$grupo_id); exit;
}
if(isset($_GET['quitar'])){
    $id = intval($_GET['quitar']);
    $pdo->prepare("DELETE FROM grupo_docente WHERE id=?")->execute([$id]);
    header("Location: asignar_docente_grupo.php?grupo=".$grupo_id); exit;
}
$grupo = $pdo->prepare("SELECT * FROM grupos WHERE id=?"); $grupo->execute([$grupo_id]); $grupo = $grupo->fetch(PDO::FETCH_ASSOC);
$docentes = $pdo->query("SELECT id,usuario FROM usuarios WHERE rol='docente' ORDER BY usuario")->fetchAll(PDO::FETCH_ASSOC);
$asignados = $pdo->prepare("SELECT gd.id, u.usuario FROM grupo_docente gd JOIN usuarios u ON u.id=gd.docente_id WHERE gd.grupo_id=?");
$asignados->execute([$grupo_id]); $asignados = $asignados->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Asignar Docentes</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Asignar Docentes a <?=$grupo['nombre']?></div>
<div class="content">
<div class="card">
<form method="post">
<select name="docente_id">
<option value="">Seleccionar docente</option>
<?php foreach($docentes as $d): ?>
<option value="<?=$d['id']?>"><?=htmlspecialchars($d['usuario'])?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="asignar">Asignar</button>
</form>
</div>
<div class="card">
<h3>Docentes asignados</h3>
<table class="table">
<thead><tr><th>ID</th><th>Docente</th><th>Acción</th></tr></thead>
<tbody>
<?php foreach($asignados as $a): ?>
<tr>
<td><?=$a['id']?></td>
<td><?=htmlspecialchars($a['usuario'])?></td>
<td><a href="asignar_docente_grupo.php?grupo=<?=$grupo_id?>&quitar=<?=$a['id']?>" onclick="return confirm('Quitar?')">Quitar</a></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<a href="grupos.php">Volver</a>
</div>
</div>
</body>
</html>
