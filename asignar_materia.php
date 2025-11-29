<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.html');
    exit;
}

$grupo_id = isset($_GET['grupo']) ? intval($_GET['grupo']) : 0;

if ($grupo_id == 0) {
    header("Location: grupos.php");
    exit;
}

// ----------------------------------------------------
// Nota: Usaré 'asignar_materias.php' como el nombre base para los headers
// ----------------------------------------------------

// Asignar materia al grupo
if (isset($_POST['asignar'])) {
    $materia_id = intval($_POST['materia_id']);
    
    // Validación para evitar inserciones vacías o duplicadas (aunque la DB debería tener unique key)
    if ($materia_id > 0) {
        // Usamos una consulta preparada para insertar
        $stmt = $pdo->prepare("INSERT INTO grupo_materia(grupo_id, materia_id) VALUES(?, ?)");
        
        // Evitar duplicados (opcional si la tabla no tiene restricción UNIQUE)
        try {
            $stmt->execute([$grupo_id, $materia_id]);
            $_SESSION['msg_asignar'] = "Materia asignada con éxito.";
        } catch (PDOException $e) {
             // Por si falla por clave duplicada
             if ($e->getCode() == 23000) {
                 $_SESSION['msg_asignar'] = "Error: Esta materia ya está asignada al grupo.";
             } else {
                 $_SESSION['msg_asignar'] = "Error al asignar materia.";
             }
        }
    }

    header("Location: asignar_materias.php?grupo=" . $grupo_id);
    exit;
}

// Quitar materia del grupo
if (isset($_GET['quitar'])) {
    $id = intval($_GET['quitar']);
    
    // Además de borrar de grupo_materia, considera borrar calificaciones/cursos asociados
    // (Esta es una mejora de lógica de negocio, no implementada aquí para no romper tu código)
    
    $pdo->prepare("DELETE FROM grupo_materia WHERE id = ?")
        ->execute([$id]);

    $_SESSION['msg_asignar'] = "Materia quitada con éxito.";
    
    header("Location: asignar_materias.php?grupo=" . $grupo_id);
    exit;
}

// Datos del grupo
$grupo = $pdo->prepare("SELECT * FROM grupos WHERE id = ?");
$grupo->execute([$grupo_id]);
$grupo = $grupo->fetch(PDO::FETCH_ASSOC);

if (!$grupo) {
    header("Location: grupos.php");
    exit;
}

// ----------------------------------------------------
// !!! CONSULTA CORREGIDA !!!
// Materias que NO están asignadas al grupo (materias disponibles)
// ----------------------------------------------------
$stmtMaterias = $pdo->prepare("
    SELECT id, nombre 
    FROM materias 
    WHERE id NOT IN (
        SELECT materia_id FROM grupo_materia WHERE grupo_id = ?
    )
    ORDER BY nombre
");
$stmtMaterias->execute([$grupo_id]);
$materias = $stmtMaterias->fetchAll(PDO::FETCH_ASSOC);


// Materias asignadas al grupo (para la tabla)
$asignadas = $pdo->prepare("
    SELECT gm.id, m.nombre 
    FROM grupo_materia gm 
    JOIN materias m ON m.id = gm.materia_id 
    WHERE gm.grupo_id = ?
    ORDER BY m.nombre
");
$asignadas->execute([$grupo_id]);
$asignadas = $asignadas->fetchAll(PDO::FETCH_ASSOC);

// Manejo de mensajes de sesión
$mensaje = '';
if (isset($_SESSION['msg_asignar'])) {
    $mensaje = $_SESSION['msg_asignar'];
    unset($_SESSION['msg_asignar']);
}
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Asignar Materias a <?= htmlspecialchars($grupo['nombre']) ?></title>
<link rel="stylesheet" href="admin.css">
<style>
/* Estilo simple para el mensaje de notificación */
.notificacion { padding: 10px; border-radius: 5px; margin-bottom: 15px; background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
.error { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
</style>
</head>
<body>

<div class="topbar">Asignar Materias a <?= htmlspecialchars($grupo['nombre']) ?></div>

<div class="content">

<?php if ($mensaje): ?>
<div class="notificacion <?= strpos($mensaje, 'Error') !== false ? 'error' : '' ?>">
    <?= htmlspecialchars($mensaje) ?>
</div>
<?php endif; ?>

<div class="card">
<h3>Asignar nueva materia</h3>
<form method="post">
    <select name="materia_id" required>
        <option value="">Seleccionar materia</option>
        <?php foreach ($materias as $m): ?>
        <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nombre']) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" name="asignar" <?= empty($materias) ? 'disabled' : '' ?>>
        Asignar <?= empty($materias) ? '(No hay disponibles)' : '' ?>
    </button>
</form>
</div>

<div class="card">
<h3>Materias asignadas a <?= htmlspecialchars($grupo['nombre']) ?></h3>
<?php if (empty($asignadas)): ?>
    <p>Este grupo no tiene materias asignadas.</p>
<?php else: ?>
    <table class="table">
    <thead>
    <tr><th>ID</th><th>Materia</th><th>Acción</th></tr>
    </thead>
    <tbody>
    <?php foreach ($asignadas as $a): ?>
    <tr>
    <td><?= $a['id'] ?></td>
    <td><?= htmlspecialchars($a['nombre']) ?></td>
    <td>
        <a href="asignar_materias.php?grupo=<?= $grupo_id ?>&quitar=<?= $a['id'] ?>" 
            onclick="return confirm('¿Está seguro de quitar la materia <?= htmlspecialchars($a['nombre']) ?> del grupo? (Esto podría afectar calificaciones existentes)')">
            Quitar
        </a>
    </td>
    </tr>
    <?php endforeach; ?>
    </tbody>
    </table>
<?php endif; ?>

<p style="margin-top: 20px;"><a href="grupos.php">Volver a Grupos</a></p>
</div>

</div>
</body>
</html>