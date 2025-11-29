<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: index.html');
    exit;
}

$userId = intval($_SESSION['id_usuario']);

// Obtener ID del alumno a partir del usuario
$stmt = $pdo->prepare("
    SELECT a.id 
    FROM alumnos a 
    JOIN usuarios u ON a.usuario_id = u.id 
    WHERE u.id = ?
");
$stmt->execute([$userId]);
$al = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$al) {
    echo "No se encontró información del alumno.";
    exit;
}

// Obtener materias cursadas y calificaciones
$stmt2 = $pdo->prepare("
    SELECT m.nombre AS materia, c.calificacion 
    FROM calificaciones c
    JOIN materias m ON m.id = c.materia_id
    WHERE c.alumno_id = ?
");
$stmt2->execute([$al['id']]);
$materias = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Materias Cursadas</title>
<link rel="stylesheet" href="alumno.css"> 
</head>
<body>

<div class="topbar">
    <div>Materias cursadas</div>
    <div><?php echo htmlspecialchars($_SESSION['usuario']); ?> | 
        <a href="Cerrarsesion.php">Cerrar sesión</a>
    </div>
</div>

<div class="content">
    <div class="card">
        <h3>Materias Cursadas</h3>

        <table class="table">
            <thead>
                <tr>
                    <th>Materia</th>
                    <th>Calificación Final</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($materias as $m): ?>
                <tr>
                    <td><?php echo htmlspecialchars($m['materia']); ?></td>
                    <td><?php echo htmlspecialchars($m['calificacion']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="text-align:center; margin-top:20px;">
            <a href="alumno.php">
                <button class="action-btn edit-btn" style="padding:12px 20px; font-size:16px;">
                    Volver al panel
                </button>
            </a>
        </div>

    </div>
</div>

<script>
document.getElementById("logout").addEventListener("click", function(e){
    e.preventDefault();
    fetch('Cerrarsesion.php').then(() => {
        window.location.href = 'index.html';
    });
});
</script>

</body>
</html>
