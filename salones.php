<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.html');
    exit;
}


if (isset($_POST['agregar_salon'])) {
    $codigo = trim($_POST['codigo']);
    $nombre = trim($_POST['nombre']);
    if ($codigo !== "" && $nombre !== "") {
        $stmt = $pdo->prepare("INSERT INTO salones(codigo, nombre) VALUES(?, ?)");
        $stmt->execute([$codigo, $nombre]);
        header("Location: salones.php");
        exit;
    }
}


if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    $pdo->prepare("DELETE FROM salones WHERE id=?")->execute([$id]);
    header("Location: salones.php");
    exit;
}


if (isset($_POST['editar_salon'])) {
    $id = intval($_POST['id']);
    $codigo = trim($_POST['codigo']);
    $nombre = trim($_POST['nombre']);

    $stmt = $pdo->prepare("UPDATE salones SET codigo=?, nombre=? WHERE id=?");
    $stmt->execute([$codigo, $nombre, $id]);
    header("Location: salones.php");
    exit;
}

$salones = $pdo->query("SELECT * FROM salones ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Salones</title>
<link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="content">

<a href="admin.php" class="btn btn-secondary">⮜ Regresar</a>

<div class="card">
    <div class="card-header">
        <h2>Gestión de Salones</h2>
    </div>

    <div class="card-body">

       
        <form method="POST" class="form-group">
            <input type="text" name="codigo" class="input" placeholder="Código del salón" required>
            <input type="text" name="nombre" class="input" placeholder="Nombre del salón" required>
            <button class="btn btn-primary" name="agregar_salon">Agregar Salón</button>
        </form>

        <hr>

      
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Acciones</th>
                </tr>
            </thead>

            <tbody>
            <?php foreach ($salones as $s): ?>
                <tr>
                    <td><?= $s['id'] ?></td>
                    <td><?= htmlspecialchars($s['codigo']) ?></td>
                    <td><?= htmlspecialchars($s['nombre']) ?></td>

                    <td class="table-actions">

                        <button 
                            class="btn btn-warning"
                            onclick="editar(<?= $s['id'] ?>,'<?= $s['codigo'] ?>','<?= $s['nombre'] ?>')">
                            Modificar
                        </button>

                        <a 
                            class="btn btn-danger"
                            href="salones.php?eliminar=<?= $s['id'] ?>"
                            onclick="return confirm('¿Eliminar salón?');">
                            Eliminar
                        </a>

                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</div>


<div id="editarCard" class="card" style="display:none;">
    <div class="card-header"><h3>Editar Salón</h3></div>
    <div class="card-body">

        <form method="POST">

            <input type="hidden" name="id" id="edit_id">

            <input type="text" name="codigo" id="edit_codigo" class="input" required>

            <input type="text" name="nombre" id="edit_nombre" class="input" required>

            <button class="btn btn-primary" name="editar_salon">Guardar Cambios</button>
            <button type="button" class="btn btn-secondary" onclick="cerrarEdicion()">Cancelar</button>

        </form>

    </div>
</div>

</div>

<script>
function editar(id, codigo, nombre) {
    document.getElementById("editarCard").style.display = "block";
    document.getElementById("edit_id").value = id;
    document.getElementById("edit_codigo").value = codigo;
    document.getElementById("edit_nombre").value = nombre;
}

function cerrarEdicion() {
    document.getElementById("editarCard").style.display = "none";
}
</script>

</body>
</html>
