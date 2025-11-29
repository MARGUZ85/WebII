<?php
session_start();
include "conexion.php";

$id = intval($_GET['id']);

$grupo = $pdo->prepare("SELECT nombre FROM grupos WHERE id=?");
$grupo->execute([$id]);
$grupo = $grupo->fetchColumn();

$alumnos = $pdo->prepare("SELECT * FROM alumnos WHERE grupo_id=? ORDER BY nombre");
$alumnos->execute([$id]);
$alumnos = $alumnos->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Alumnos del grupo</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="topbar">Alumnos de <?= htmlspecialchars($grupo) ?></div>

<div class="content">

<a href="grupos.php" class="btn-regresar">← Regresar</a>

<div class="card">
<table class="table">
<thead><tr><th>Nombre</th><th>Matrícula</th></tr></thead>
<tbody>

<?php foreach ($alumnos as $a): ?>
<tr>
<td><?= htmlspecialchars($a['nombre'].' '.$a['apellido']) ?></td>
<td><?= htmlspecialchars($a['matricula']) ?></td>
</tr>
<?php endforeach; ?>

</tbody>
</table>
</div>

</div>
</body>
</html>
