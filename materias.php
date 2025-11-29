<?php
session_start();
include "conexion.php";

if(!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin'){
    header('Location: index.html');
    exit;
}

$alumno_id = isset($_GET['alumno_id']) ? intval($_GET['alumno_id']) : 0;
if($alumno_id <= 0){
    die("Alumno no válido.");
}

$stmt = $pdo->prepare("SELECT * FROM alumnos WHERE id = ?");
$stmt->execute([$alumno_id]);
$alumno = $stmt->fetch(PDO::FETCH_ASSOC);

if(!$alumno){
    die("Alumno no encontrado.");
}

if(isset($_POST['agregar_materia'])){
    $materia_id = intval($_POST['materia']);
    $calificacion = floatval($_POST['calificacion']);
    if($materia_id > 0 && $calificacion >= 0 && $calificacion <= 100){
        $stmt = $pdo->prepare("INSERT INTO calificaciones (alumno_id, materia_id, calificacion) VALUES (?, ?, ?)");
        $stmt->execute([$alumno_id, $materia_id, $calificacion]);
        header("Location: materias.php?alumno_id=$alumno_id");
        exit;
    } else {
        $error = "Datos de materia o calificación inválidos.";
    }
}

$stmt = $pdo->prepare("
    SELECT c.id as cal_id, m.nombre as materia, c.calificacion
    FROM calificaciones c
    JOIN materias m ON c.materia_id = m.id
    WHERE c.alumno_id = ?
");
$stmt->execute([$alumno_id]);
$calificaciones = $stmt->fetchAll(PDO::FETCH_ASSOC);

$matStmt = $pdo->query("SELECT * FROM materias");
$materias = $matStmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Materias del Alumno</title>
<link rel="stylesheet" href="materias.css">
</head>
<body>
<div class="topbar">
    <div>Control Escolar - Materias</div>
    <div><?= htmlspecialchars($_SESSION['usuario']); ?> | <a href="Cerrarsesion.php">Cerrar sesión</a></div>
</div>

<div class="content">

    <div class="card" style="max-width:700px; margin:auto; text-align:center;">
        <h2>Materias de <?= htmlspecialchars($alumno['nombre'].' '.$alumno['apellido']) ?></h2>
        <p>Matrícula: <?= htmlspecialchars($alumno['matricula']) ?></p>
    </div>

    <div class="card" style="max-width:700px; margin:auto;">
        <h3>Calificaciones</h3>
        <table class="table">
            <thead>
                <tr><th>Materia</th><th>Calificación</th></tr>
            </thead>
            <tbody>
            <?php foreach($calificaciones as $c): ?>
                <tr class="<?= $c['calificacion'] >= 7 ? 'aprobado' : 'reprobado' ?>">
                    <td><?= htmlspecialchars($c['materia']) ?></td>
                    <td><?= htmlspecialchars($c['calificacion']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="card" style="max-width:700px; margin:auto;">
        <h3>Agregar Materia al Alumno</h3>
        <?php if(isset($error)) echo "<p style='color:red;'>$error</p>"; ?>
        <form method="post" style="justify-content:center;">
            <label>Materia:
                <select name="materia" required>
                    <option value="">Seleccionar</option>
                    <?php foreach($materias as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Calificación:
                <input type="number" step="0.01" min="0" max="100" name="calificacion" required>
            </label>
            <button type="submit" name="agregar_materia">Agregar</button>
        </form>
    </div>

    <div style="text-align:center; margin-top:20px;">
        <a href="admin.php" class="action-btn reset-btn">← Volver al panel de administración</a>
    </div>

</div>
</body>
</html>
