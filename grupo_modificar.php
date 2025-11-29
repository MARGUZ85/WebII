<?php
session_start();
include "conexion.php";

$id = intval($_GET['id']);

$grupo = $pdo->prepare("SELECT * FROM grupos WHERE id=?");
$grupo->execute([$id]);
$grupo = $grupo->fetch(PDO::FETCH_ASSOC);

if (isset($_POST['guardar'])) {
    $nombre = trim($_POST['nombre']);
    if ($nombre !== "") {
        $pdo->prepare("UPDATE grupos SET nombre=? WHERE id=?")->execute([$nombre, $id]);
    }
    header("Location: grupos.php");
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Modificar grupo</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="topbar">Modificar Grupo</div>

<div class="content">

<a href="grupos.php" class="btn-regresar">← Regresar</a>

<div class="card">
<form method="post">
<input type="text" name="nombre" value="<?= htmlspecialchars($grupo['nombre']) ?>" required>
<button type="submit" name="guardar">Guardar Cambios</button>
</form>
</div>

</div>
</body>
</html>
