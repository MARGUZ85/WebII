<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'alumno') {
    header('Location: index.html');
    exit;
}

$userId = intval($_SESSION['id_usuario']);

$stmt = $pdo->prepare("SELECT a.id, a.nombre, a.apellido, a.matricula, u.usuario, a.foto
                       FROM alumnos a 
                       JOIN usuarios u ON a.usuario_id = u.id 
                       WHERE u.id = ?");
$stmt->execute([$userId]);
$al = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$al) {
    echo "No se encontró información del alumno vinculada a este usuario.";
    exit;
}

if(isset($_POST['subir_foto']) && isset($_FILES['foto'])){
    $archivo = $_FILES['foto'];
    $ext = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    $nombreArchivo = 'uploads/alumno_'.$al['id'].'.'.$ext;

    if(!is_dir('uploads')){
        mkdir('uploads', 0777, true);
    }

    if(move_uploaded_file($archivo['tmp_name'], $nombreArchivo)){
        $stmtFoto = $pdo->prepare("UPDATE alumnos SET foto = ? WHERE id = ?");
        $stmtFoto->execute([$nombreArchivo, $al['id']]);
        header("Location: alumno.php");
        exit;
    } else {
        $errorFoto = "No se pudo subir la imagen.";
    }
}

$stmt2 = $pdo->prepare("SELECT m.nombre, c.calificacion, c.estado
                        FROM calificaciones c 
                        JOIN materias m ON m.id = c.materia_id 
                        WHERE c.alumno_id = ?");
$stmt2->execute([$al['id']]);
$calificaciones = $stmt2->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8">
<title>Panel del Alumno</title>
<link rel="stylesheet" href="alumno.css"> 
</head>
<body>

<div class="topbar">
    <div>Control Escolar - Alumno</div>
    <div><?= htmlspecialchars($_SESSION['usuario']); ?> | <a href="Cerrarsesion.php">Cerrar sesión</a></div>
</div>

<div class="content">

    <div class="card" style="max-width:700px; margin:auto; text-align:center;">
        <h3>Datos personales</h3>
        <?php if(!empty($al['foto'])): ?>
            <img src="<?= htmlspecialchars($al['foto']) ?>" alt="Foto de perfil" style="width:120px; height:120px; border-radius:50%; object-fit:cover; display:block; margin:auto;">
        <?php else: ?>
            <p>No tienes foto de perfil</p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" style="margin-top:10px;">
            <input type="file" name="foto" accept="image/*" required>
            <button type="submit" name="subir_foto">Subir foto</button>
        </form>
        <?php if(isset($errorFoto)) echo "<p style='color:red;'>$errorFoto</p>"; ?>
        <p><strong>Nombre:</strong> <?= htmlspecialchars($al['nombre'].' '.$al['apellido']); ?></p>
        <p><strong>Matrícula:</strong> <?= htmlspecialchars($al['matricula']); ?></p>
    </div>

    <div class="card" style="max-width:700px; margin:auto;">
        <h3>Calificaciones</h3>
        <table class="table">
            <thead>
                <tr><th>Materia</th><th>Calificación</th><th>Estado</th></tr>
            </thead>
            <tbody>
            <?php foreach ($calificaciones as $c): ?>
                <tr class="<?= ($c['calificacion'] !== null && $c['calificacion'] >= 70) ? 'aprobado' : 'reprobado' ?>">
                    <td><?= htmlspecialchars($c['nombre']); ?></td>
                    <td>
                        <?php if($c['calificacion'] === null): ?>
                            N/A
                        <?php else: ?>
                            <?= htmlspecialchars($c['calificacion']); ?>
                        <?php endif; ?>
                    </td>
                    <td><?= htmlspecialchars($c['estado']); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div style="text-align:center; margin-top:20px;">
        <a href="materias_cursadas.php">
            <button class="action-btn edit-btn" style="padding:12px 20px; font-size:16px;">
                Materias cursadas
            </button>
        </a>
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
