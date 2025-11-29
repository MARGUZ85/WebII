<?php
session_start();
include "conexion.php";
if (!isset($_SESSION['rol']) || $_SESSION['rol']!=='admin') { header('Location: index.html'); exit; }
$grupo_id = isset($_GET['grupo'])?intval($_GET['grupo']):0;
if($grupo_id==0){ header("Location: grupos.php"); exit; }

$cols = $pdo->query("SELECT COLUMN_NAME FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='alumnos'")->fetchAll(PDO::FETCH_COLUMN);
$idCol = null;
$groupCol = null;
$nameCol = null;
$apellidoCol = null;
$matriculaCol = null;
foreach($cols as $c){
    $lc = strtolower($c);
    if(!$idCol && in_array($lc, ['id','idprimaria','id_primaria','idalumno','alumno_id'])) $idCol = $c;
    if(!$groupCol && in_array($lc, ['grupo_id','grupo','id_grupo','grupoid','grupoid'])) $groupCol = $c;
    if(!$nameCol && strpos($lc,'nombre')!==false) $nameCol = $c;
    if(!$apellidoCol && strpos($lc,'apellido')!==false) $apellidoCol = $c;
    if(!$matriculaCol && (strpos($lc,'matricula')!==false || strpos($lc,'matr')!==false)) $matriculaCol = $c;
}
if(!$idCol && count($cols)) $idCol = $cols[0];
if(!$nameCol) $nameCol = (in_array('nombre',$cols)?'nombre':(in_array('first_name',$cols)?'first_name':null));
if(!$apellidoCol) $apellidoCol = (in_array('apellido',$cols)?'apellido':(in_array('last_name',$cols)?'last_name':null));
if(!$matriculaCol) $matriculaCol = (in_array('matricula',$cols)?'matricula':null);

$errorMsg = null;
if(!$groupCol){
    $errorMsg = "La tabla 'alumnos' no contiene una columna para asignar el grupo (p.ej. grupo_id). Ejecuta en tu base de datos: ALTER TABLE alumnos ADD COLUMN grupo_id INT NULL;";
}

if(isset($_POST['agregar_alumno']) && !$errorMsg){
    $alumno_id = intval($_POST['alumno_id']);
    $stmt = $pdo->prepare("UPDATE alumnos SET `$groupCol` = ? WHERE `$idCol` = ?");
    $stmt->execute([$grupo_id,$alumno_id]);
    header("Location: asignar_grupo.php?grupo=".$grupo_id); exit;
}
if(isset($_POST['quitar_alumno']) && !$errorMsg){
    $alumno_id = intval($_POST['alumno_id']);
    $stmt = $pdo->prepare("UPDATE alumnos SET `$groupCol` = NULL WHERE `$idCol` = ?");
    $stmt->execute([$alumno_id]);
    header("Location: asignar_grupo.php?grupo=".$grupo_id); exit;
}

$stmt = $pdo->prepare("SELECT * FROM grupos WHERE id=?");
$stmt->execute([$grupo_id]);
$grupo = $stmt->fetch(PDO::FETCH_ASSOC);

$sinGrupo = [];
$alumnos = [];
if(!$errorMsg){
    $selCols = "`$idCol`";
    if($nameCol) $selCols .= ",`$nameCol`";
    if($apellidoCol) $selCols .= ",`$apellidoCol`";
    if($matriculaCol) $selCols .= ",`$matriculaCol`";
    $sinGrupoQ = "SELECT $selCols FROM alumnos WHERE `$groupCol` IS NULL ORDER BY ".($nameCol?"`$nameCol`":"`$idCol`");
    $sinGrupo = $pdo->query($sinGrupoQ)->fetchAll(PDO::FETCH_ASSOC);
    $alumnosQ = "SELECT $selCols FROM alumnos WHERE `$groupCol` = ? ORDER BY ".($nameCol?"`$nameCol`":"`$idCol`");
    $alumnos = $pdo->prepare($alumnosQ);
    $alumnos->execute([$grupo_id]);
    $alumnos = $alumnos->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Asignar Grupo</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>
<div class="topbar">Asignar alumnos a <?=htmlspecialchars($grupo['nombre']??'')?> </div>
<div class="content">
<div class="card">
<h3>Agregar Alumno a <?=htmlspecialchars($grupo['nombre']??'')?></h3>
<?php if($errorMsg): ?>
<div style="padding:10px;background:#ffe6e6;border:1px solid #ffb3b3;">
<?=htmlspecialchars($errorMsg)?>
</div>
<?php else: ?>
<form method="post">
<select name="alumno_id" required>
<option value="">Seleccionar alumno</option>
<?php foreach($sinGrupo as $s): 
    $label = [];
    if(isset($s[$nameCol])) $label[] = $s[$nameCol];
    if(isset($s[$apellidoCol])) $label[] = $s[$apellidoCol];
    if(isset($s[$matriculaCol])) $label[] = '('.$s[$matriculaCol].')';
?>
<option value="<?=$s[$idCol]?>"><?=htmlspecialchars(implode(' ',$label))?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="agregar_alumno">Agregar</button>
</form>
<?php endif; ?>
</div>
<div class="card">
<h3>Alumnos en <?=htmlspecialchars($grupo['nombre']??'')?></h3>
<?php if($errorMsg): ?>
<div style="padding:10px;background:#fff7e6;border:1px solid #ffecb3;">
<?=htmlspecialchars($errorMsg)?>
</div>
<?php else: ?>
<table class="table">
<thead><tr><th>ID</th><th>Nombre</th><th>Matrícula</th><th>Acciones</th></tr></thead>
<tbody>
<?php foreach($alumnos as $a): ?>
<tr>
<td><?=htmlspecialchars($a[$idCol])?></td>
<td><?=htmlspecialchars((isset($a[$nameCol])?$a[$nameCol]:''). ' ' . (isset($a[$apellidoCol])?$a[$apellidoCol]:''))?></td>
<td><?=htmlspecialchars(isset($a[$matriculaCol])?$a[$matriculaCol]:'')?></td>
<td>
<form method="post" style="display:inline;">
<input type="hidden" name="alumno_id" value="<?=htmlspecialchars($a[$idCol])?>">
<button type="submit" name="quitar_alumno" onclick="return confirm('Quitar?')">Quitar</button>
</form>
</td>
</tr>
<?php endforeach; ?>
</tbody>
</table>
<?php endif; ?>
<a href="grupos.php">Volver</a>
</div>
</div>
</body>
</html>
