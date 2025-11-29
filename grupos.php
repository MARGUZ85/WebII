<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.html");
    exit;
}

$docentes = $pdo->query("SELECT id, usuario FROM usuarios WHERE rol='docente' ORDER BY usuario")->fetchAll(PDO::FETCH_ASSOC);

if (isset($_POST['crear_grupo'])) {
    $nombre = trim($_POST['nombre_grupo']);
    if ($nombre !== "") {
        $pdo->prepare("INSERT INTO grupos(nombre) VALUES(?)")->execute([$nombre]);
    }
}

if (isset($_POST['asignar_docente'])) {
    $grupo_id = intval($_POST['grupo_id']);
    $docente_id = intval($_POST['docente_id']);

    $pdo->prepare("UPDATE grupos SET docente_id=? WHERE id=?")
        ->execute([$docente_id, $grupo_id]);
}

$grupos = $pdo->query("
    SELECT g.id, g.nombre, g.docente_id, u.usuario AS docente
    FROM grupos g
    LEFT JOIN usuarios u ON g.docente_id = u.id
    ORDER BY g.nombre
")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Grupos</title>
    <link rel="stylesheet" href="admin.css">
    <style>
    .btn-regresar {
        display: inline-block;
        background: #4a6cf7;
        color: white;
        padding: 10px 18px;
        border-radius: 8px;
        text-decoration: none;
        font-weight: bold;
        margin-bottom: 15px;
        transition: .2s;
    }
    .btn-regresar:hover {
        background: #3c57c5;
    }
    .btn-mini {
        padding: 6px 10px;
        border-radius: 6px;
        background: #4a6cf7;
        color: white;
        text-decoration: none;
        font-size: 13px;
    }
    .btn-mini:hover { background: #3c57c5; }
    .acciones { display:flex; gap:8px; }
    </style>
</head>
<body>

<div class="topbar">Gestión de Grupos</div>

<div class="content">

<a href="admin.php" class="btn-regresar">← Regresar</a>

<div class="card">
    <h3>Crear nuevo grupo</h3>
    <form method="post">
        <input type="text" name="nombre_grupo" placeholder="Nombre del grupo" required>
        <button type="submit" name="crear_grupo">Crear</button>
    </form>
</div>

<div class="card">
    <h3>Lista de Grupos</h3>

    <table class="table">
        <thead>
            <tr>
                <th>Grupo</th>
                <th>Docente Asignado</th>
                <th>Asignar Docente</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach ($grupos as $g): ?>
        <tr>
            <td><?= htmlspecialchars($g['nombre']) ?></td>
            <td><?= $g['docente'] ? htmlspecialchars($g['docente']) : '<b>Sin asignar</b>' ?></td>

            <td>
                <form method="post" style="display:flex; gap:10px;">
                    <input type="hidden" name="grupo_id" value="<?= $g['id'] ?>">

                    <select name="docente_id" required>
                        <option value="">Selecciona docente</option>
                        <?php foreach ($docentes as $d): ?>
                            <option value="<?= $d['id'] ?>" 
                                <?= $g['docente_id'] == $d['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($d['usuario']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button type="submit" name="asignar_docente">Guardar</button>
                </form>
            </td>

            <td class="acciones">
                <a class="btn-mini" href="grupo_agregar_alumnos.php?id=<?= $g['id'] ?>"> Agregar</a>
                <a class="btn-mini" href="grupo_ver_alumnos.php?id=<?= $g['id'] ?>"> Ver</a>
                <a class="btn-mini" href="grupo_modificar.php?id=<?= $g['id'] ?>"> Modificar</a>
            </td>

        </tr>
        <?php endforeach; ?>

        </tbody>
    </table>
</div>

</div>
</body>
</html>
