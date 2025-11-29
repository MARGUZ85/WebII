<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'docente') {
    header('Location: index.html');
    exit;
}

$userId = intval($_SESSION['id_usuario']);

$stmtDoc = $pdo->prepare("SELECT * FROM usuarios WHERE id = ?");
$stmtDoc->execute([$userId]);
$doc = $stmtDoc->fetch(PDO::FETCH_ASSOC);

if (!$doc) {
    echo "No se encontró información del docente.";
    exit;
}

if (isset($_POST['subir_foto']) && isset($_FILES['foto'])) {
    $archivo = $_FILES['foto'];

    if ($archivo['error'] === 0) {
        $ext = strtolower(pathinfo($archivo['name'], PATHINFO_EXTENSION));
        $permitidas = ['jpg', 'jpeg', 'png', 'gif'];

        if (!in_array($ext, $permitidas)) {
            $errorFoto = "Formato no permitido. Solo JPG, JPEG, PNG o GIF.";
        } else {
            if (!is_dir('uploads')) {
                mkdir('uploads', 0777, true);
            }

            $rutaArchivo = "uploads/docente_" . $doc['id'] . "." . $ext;

            if (move_uploaded_file($archivo['tmp_name'], $rutaArchivo)) {

                $update = $pdo->prepare("UPDATE usuarios SET foto = ? WHERE id = ?");
                $update->execute([$rutaArchivo, $doc['id']]);

                header("Location: Docente.php");
                exit;
            } else {
                $errorFoto = "Error al guardar la imagen. (Posible problema de permisos)";
            }
        }
    } else {
        $errorFoto = "No se recibió la imagen correctamente.";
    }
}

$stmtAlumnos = $pdo->prepare("SELECT id, nombre, apellido, matricula FROM alumnos ORDER BY nombre");
$stmtAlumnos->execute();
$alumnos = $stmtAlumnos->fetchAll(PDO::FETCH_ASSOC);

$stmtMaterias = $pdo->prepare("SELECT id, nombre FROM materias ORDER BY nombre");
$stmtMaterias->execute();
$mats = $stmtMaterias->fetchAll(PDO::FETCH_ASSOC);


$stmtCalificaciones = $pdo->prepare("
    SELECT c.id, a.nombre, a.apellido, a.matricula, m.nombre AS materia, c.calificacion
    FROM calificaciones c
    INNER JOIN alumnos a ON a.id = c.alumno_id
    INNER JOIN materias m ON m.id = c.materia_id
    ORDER BY a.nombre
");
$stmtCalificaciones->execute();
$calificaciones = $stmtCalificaciones->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<title>Panel Docente</title>
<link rel="stylesheet" href="docente.css">
<style>
.modal { display:none; position:fixed; left:0; top:0; width:100%; height:100%; background:rgba(0,0,0,0.4); z-index: 1000; }
.modal-content { background:#fff; width:400px; padding:25px; margin:7% auto; border-radius:10px; box-shadow:0 8px 25px rgba(0,0,0,0.2); }
.modal-content h3 { text-align:center; margin-top:0; margin-bottom:15px; }
.search-box { margin-bottom: 15px; width:100%; }
.search-box input { width:100%; padding:10px; font-size:16px; border-radius:6px; border:1px solid #ccc; }
.button-pdf { margin-bottom: 10px; padding: 8px 15px; background: #007bff; color: #fff; border: none; border-radius:5px; cursor:pointer; }
.button-pdf:hover { background: #0056b3; }
</style>
</head>
<body>

<div class="topbar">
    <div>Control Escolar - Docente</div>
    <div><?= htmlspecialchars($_SESSION['usuario']); ?> | <a href="#" id="logout">Cerrar sesión</a></div>
</div>

<div class="content">

    <div class="card" style="max-width:600px; text-align:center; margin:auto; margin-bottom:20px;">
        <h3>Mi Perfil</h3>

        <?php if (!empty($doc['foto'])): ?>
            <img src="<?= htmlspecialchars($doc['foto']) ?>" 
                 style="width:120px; height:120px; border-radius:50%; object-fit:cover;">
        <?php else: ?>
            <p>No tienes foto de perfil</p>
        <?php endif; ?>

        <form method="post" enctype="multipart/form-data" style="margin-top:10px;">
            <input type="file" name="foto" accept="image/*" required>
            <button type="submit" name="subir_foto">Subir foto</button>
        </form>

        <?php if(isset($errorFoto)): ?>
            <p style="color:red;"><?= $errorFoto ?></p>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>Agregar Calificación</h3>
        <form id="formAgregarCalificacion">
            <select name="alumno_id" required>
                <option value="">Seleccionar alumno</option>
                <?php foreach($alumnos as $a): ?>
                <option value="<?= $a['id']; ?>"><?= htmlspecialchars($a['nombre'].' '.$a['apellido'].' ('.$a['matricula'].')'); ?></option>
                <?php endforeach; ?>
            </select>

            <select name="materia_id" required>
                <option value="">Seleccionar materia</option>
                <?php foreach($mats as $m): ?>
                <option value="<?= $m['id']; ?>"><?= htmlspecialchars($m['nombre']); ?></option>
                <?php endforeach; ?>
            </select>

            <input type="number" step="0.01" name="calificacion" min="0" max="100" required placeholder="Calificación (0-100)">
            <button type="submit">Guardar</button>
        </form>
    </div>

    <div class="card">
        <h3>Calificaciones Registradas</h3>

        <div style="margin-bottom:10px;">
            <select id="filtro_alumno">
                <option value="">-- Todos los alumnos --</option>
                <?php foreach($alumnos as $a): ?>
                <option value="<?= $a['id']; ?>"><?= htmlspecialchars($a['nombre'].' '.$a['apellido']); ?></option>
                <?php endforeach; ?>
            </select>

            <select id="filtro_materia">
                <option value="">-- Todas las materias --</option>
                <?php foreach($mats as $m): ?>
                <option value="<?= $m['id']; ?>"><?= htmlspecialchars($m['nombre']); ?></option>
                <?php endforeach; ?>
            </select>

            <button class="button-pdf" id="btnGenerarPDF">Generar PDF</button>
        </div>

        <div class="search-box">
            <input type="text" id="buscador" placeholder="Buscar...">
        </div>

        <table class="table" id="tablaCalificaciones">
            <thead>
                <tr><th>Alumno</th><th>Matrícula</th><th>Materia</th><th>Calificación</th><th>Acción</th></tr>
            </thead>
            <tbody>
            <?php foreach($calificaciones as $c): ?>
                <tr>
                    <td><?= htmlspecialchars($c['nombre'].' '.$c['apellido']); ?></td>
                    <td><?= htmlspecialchars($c['matricula']); ?></td>
                    <td><?= htmlspecialchars($c['materia']); ?></td>
                    <td class="<?= ($c['calificacion'] < 6 ? 'reprobada' : '') ?>">
                        <?= htmlspecialchars($c['calificacion']); ?>
                    </td>
                    <td>
                        <button class="action-btn edit-btn"
                            onclick="abrirModal(
                                '<?= $c['id']; ?>',
                                '<?= htmlspecialchars($c['nombre'].' '.$c['apellido']); ?>',
                                '<?= htmlspecialchars($c['materia']); ?>',
                                '<?= htmlspecialchars($c['calificacion']); ?>'
                            )">
                            Editar
                        </button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

    </div>
</div>

<div id="modal" class="modal">
    <div class="modal-content">
        <h3>Editar Calificación</h3>
        <form id="formEditarCalificacion">
            <input type="hidden" name="id" id="calificacion_id">
            <p><b>Alumno:</b> <span id="nombre_alumno"></span></p>
            <p><b>Materia:</b> <span id="nombre_materia"></span></p>

            <label>Nueva Calificación:</label>
            <input type="number" name="nueva_calificacion" id="nueva_calificacion" min="0" max="100" step="0.01">
            <br><br>

            <button type="submit" class="action-btn edit-btn">Actualizar</button>
            <button type="button" class="action-btn delete-btn" onclick="cerrarModal()">Cancelar</button>
        </form>
    </div>
</div>

<div id="modalReporte" class="modal">
    <div class="modal-content" style="width:80%; max-width:800px; max-height: 90%; overflow-y: auto;">
        <h3 style="display: flex; justify-content: space-between; align-items: center;">
            Previsualización del Reporte
            <span style="font-size: 14px; font-weight: normal; margin-left: 10px;">
                <span id="contadorRegistros"></span>
            </span>
        </h3>
        <hr>
        <div id="contenidoReportePrev" style="max-height: 400px; overflow-y: auto;">
            <p style="text-align: center;">Cargando...</p>
        </div>
        <hr>
        <div style="text-align: right; margin-top: 15px;">
            <button type="button" class="action-btn delete-btn" onclick="cerrarModalReporte()">Cancelar</button>
            <button type="button" class="action-btn edit-btn" id="btnConfirmarGenerarPDF">Generar PDF con Seleccionados</button>
        </div>
    </div>
</div>

<script>
function abrirModal(id, nombre, materia, cal) {
    document.getElementById("modal").style.display = "block";
    document.getElementById("calificacion_id").value = id;
    document.getElementById("nombre_alumno").innerText = nombre;
    document.getElementById("nombre_materia").innerText = materia;
    document.getElementById("nueva_calificacion").value = cal;
}

function cerrarModal() {
    document.getElementById("modal").style.display = "none";
}

document.getElementById("formEditarCalificacion").addEventListener("submit", e => {
    e.preventDefault();
    fetch("actualizar_calificacion.php", { method: "POST", body: new FormData(e.target) })
    .then(r => r.json())
    .then(d => { alert(d.message); if (d.success) location.reload(); });
});

document.getElementById("formAgregarCalificacion").addEventListener("submit", e => {
    e.preventDefault();
    fetch("add_calificacion.php", { method: "POST", body: new FormData(e.target) })
    .then(r => r.json())
    .then(d => { alert(d.message); if (d.success) location.reload(); });
});

document.getElementById("logout").addEventListener("click", () => {
    fetch("Cerrarsesion.php").then(() => {
        window.location.href = "index.html";
    });
});

document.getElementById("buscador").addEventListener("keyup", function() {
    let filtro = this.value.toLowerCase();
    document.querySelectorAll("#tablaCalificaciones tbody tr").forEach(fila => {
        fila.style.display = fila.innerText.toLowerCase().includes(filtro) ? "" : "none";
    });
});


function cerrarModalReporte() {
    document.getElementById("modalReporte").style.display = "none";
}

document.getElementById("btnGenerarPDF").addEventListener("click", () => {
    const alumnoId = document.getElementById("filtro_alumno").value;
    const materiaId = document.getElementById("filtro_materia").value;

    let url = "get_calificaciones_reporte.php";
    const params = [];

    if (alumnoId) params.push("alumno_id=" + alumnoId);
    if (materiaId) params.push("materia_id=" + materiaId);

    if (params.length) url += "?" + params.join("&");
    
    document.getElementById("contenidoReportePrev").innerHTML = '<p style="text-align: center;">Cargando calificaciones...</p>';
    document.getElementById("modalReporte").style.display = "block";

    fetch(url)
        .then(response => response.json())
        .then(data => {
            if (data.success && data.calificaciones.length > 0) {
                renderTablaReporte(data.calificaciones);
            } else {
                document.getElementById("contenidoReportePrev").innerHTML = '<p style="text-align: center; color: red;">No se encontraron calificaciones con los filtros seleccionados.</p>';
                document.getElementById("contadorRegistros").innerText = '';
                document.getElementById("btnConfirmarGenerarPDF").style.display = 'none';
            }
        })
        .catch(error => {
            document.getElementById("contenidoReportePrev").innerHTML = '<p style="text-align: center; color: red;">Error al cargar los datos para la previsualización.</p>';
            document.getElementById("contadorRegistros").innerText = '';
        });
});

function renderTablaReporte(calificaciones) {
    let html = `
        <table class="table" id="tablaReportePrev" style="width: 100%;">
            <thead>
                <tr>
                    <th>Alumno</th>
                    <th>Matrícula</th>
                    <th>Materia</th>
                    <th>Calificación</th>
                    <th>Acción</th>
                </tr>
            </thead>
            <tbody>
    `;

    calificaciones.forEach(c => {
        html += `
            <tr data-id="${c.id}">
                <td>${c.nombre} ${c.apellido}</td>
                <td>${c.matricula}</td>
                <td>${c.materia}</td>
                <td style="color: ${c.calificacion < 6 ? 'red' : 'green'}; font-weight: bold;">${c.calificacion}</td>
                <td>
                    <button class="action-btn delete-btn btn-eliminar-prev" data-id="${c.id}" onclick="eliminarFilaPrev(this)">Eliminar</button>
                </td>
            </tr>
        `;
    });

    html += `
            </tbody>
        </table>
    `;

    document.getElementById("contenidoReportePrev").innerHTML = html;
    document.getElementById("btnConfirmarGenerarPDF").style.display = 'inline-block';
    actualizarContadorReporte();
}

function eliminarFilaPrev(btn) {
    const fila = btn.closest('tr');
    fila.classList.add('eliminado');
    fila.style.display = 'none';
    actualizarContadorReporte();
}

function actualizarContadorReporte() {
    const total = document.querySelectorAll('#tablaReportePrev tbody tr').length;
    const activos = document.querySelectorAll('#tablaReportePrev tbody tr:not(.eliminado)').length;
    document.getElementById("contadorRegistros").innerText = `Registros: ${activos} de ${total}`;
}

document.getElementById("btnConfirmarGenerarPDF").addEventListener("click", () => {
    const filasActivas = document.querySelectorAll('#tablaReportePrev tbody tr:not(.eliminado)');
    const idsSeleccionados = Array.from(filasActivas).map(fila => fila.getAttribute('data-id'));
    
    if (idsSeleccionados.length === 0) {
        alert("No hay calificaciones seleccionadas para generar el reporte.");
        return;
    }

    const url = "reporte_calificaciones.php?ids=" + idsSeleccionados.join(",");
    window.open(url, "_blank");
    cerrarModalReporte();
});
</script>

</body>
</html>