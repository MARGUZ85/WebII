<?php
session_start();
include "conexion.php";

$id = intval($_GET['id']);
$grupo = $pdo->prepare("SELECT * FROM grupos WHERE id=?");
$grupo->execute([$id]);
$grupo = $grupo->fetch(PDO::FETCH_ASSOC);

$alumnos = $pdo->query("SELECT * FROM alumnos WHERE grupo_id IS NULL ORDER BY nombre")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['asignar'])) {
    $al = intval($_POST['alumno_id']);
    $pdo->prepare("UPDATE alumnos SET grupo_id=? WHERE id=?")->execute([$id, $al]);

    header("Location: grupo_agregar_alumnos.php?id=".$id);
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Agregar alumnos</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="topbar">Agregar alumnos a <?= htmlspecialchars($grupo['nombre']) ?></div>

<div class="content">

<a href="grupos.php" class="btn-regresar">← Regresar</a>

<div class="card">

<form method="post">
<select name="alumno_id" required>
<option value="">Selecciona alumno</option>
<?php foreach ($alumnos as $a): ?>
<option value="<?= $a['id'] ?>"><?= htmlspecialchars($a['nombre'].' '.$a['apellido']) ?></option>
<?php endforeach; ?>
</select>
<button type="submit" name="asignar">Agregar</button>
</form>

</div>

</div>
</body>
</html>
