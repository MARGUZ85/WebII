<?php 
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.html');
    exit;
}


/* =============================
   🔵 OBTENER FOTO DEL ADMIN
   ============================= */
$idUsuario = intval($_SESSION['id_usuario']);
$stmtFoto = $pdo->prepare("SELECT usuario, foto FROM usuarios WHERE id = ?");
$stmtFoto->execute([$idUsuario]);
$adminData = $stmtFoto->fetch(PDO::FETCH_ASSOC);

$fotoAdmin = (!empty($adminData['foto'])) ? $adminData['foto'] : "img/default.png";



/* ====================================
   🔵 SIGUE TODO TU CÓDIGO IGUALITO
   ==================================== */

if(isset($_POST['agregar_materia'])){
    $nombre = trim($_POST['nombre_materia']);
    if($nombre !== ""){
        $stmt = $pdo->prepare("INSERT INTO materias(nombre) VALUES(?)");
        $stmt->execute([$nombre]);
        header("Location: admin.php"); exit;
    }
}

if(isset($_POST['asignar_materia'])){
    $alumno = intval($_POST['alumno_id']);
    $materia = intval($_POST['materia_id']);
    $estado = isset($_POST['estado']) ? trim($_POST['estado']) : null;

    if($estado === "Finalizada" || $estado === "Reprobada"){
        $calificacion = isset($_POST['calificacion']) ? floatval($_POST['calificacion']) : NULL;
    } else {
        $calificacion = NULL;
    }

    $pdo->prepare("INSERT INTO calificaciones(alumno_id, materia_id, estado, calificacion)
                   VALUES(?,?,?,?)")
        ->execute([$alumno,$materia,$estado,$calificacion]);

    header("Location: admin.php"); exit;
}

if(isset($_POST['actualizar_usuario'])){
    $id = intval($_POST['usuario_id']);
    $usuario = trim($_POST['usuario']);
    $rol = trim($_POST['rol']);

    $pdo->prepare("UPDATE usuarios SET usuario=?, rol=? WHERE id=?")
        ->execute([$usuario,$rol,$id]);

    if($rol == "alumno"){
        $pdo->prepare("
            UPDATE alumnos
            SET nombre=?, apellido=?, matricula=?, correo=?, telefono=?
            WHERE usuario_id=?
        ")->execute([
            trim($_POST['nombre']),
            trim($_POST['apellido']),
            trim($_POST['matricula']),
            trim($_POST['correo']),
            trim($_POST['telefono']),
            $id
        ]);
    }

    header("Location: admin.php"); exit;
}

$filtro_rol = isset($_GET['filtro_rol']) ? trim($_GET['filtro_rol']) : '';
$filtro_texto = isset($_GET['filtro_texto']) ? trim($_GET['filtro_texto']) : '';

$sql = "
    SELECT u.id AS usuario_id, u.usuario, u.rol,
           a.id AS alumno_id, a.nombre, a.apellido, a.matricula,
           a.correo, a.telefono
    FROM usuarios u
    LEFT JOIN alumnos a ON a.usuario_id = u.id
    WHERE 1
";

$params = [];

if($filtro_rol !== '' && in_array($filtro_rol, ['alumno','docente','admin'])){
    $sql .= " AND u.rol = ?";
    $params[] = $filtro_rol;
}

if($filtro_texto !== ''){
    $sql .= " AND (u.usuario LIKE ? OR a.nombre LIKE ? OR a.apellido LIKE ?)";
    $params[] = "%$filtro_texto%";
    $params[] = "%$filtro_texto%";
    $params[] = "%$filtro_texto%";
}

$sql .= " ORDER BY u.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

$materias = $pdo->query("SELECT * FROM materias ORDER BY nombre ASC")
                ->fetchAll(PDO::FETCH_ASSOC);

$editData = null;
if(isset($_GET['editar'])){
    foreach($usuarios as $u){
        if($u['usuario_id'] == intval($_GET['editar'])){
            $editData = $u;
            break;
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Panel Admin</title>
    <link rel="stylesheet" href="admin.css">

<style>
/* 🔵 FOTO ADMIN */
.perfil-admin {
    background: white;
    padding: 25px;
    margin: 20px auto;
    text-align:center;
    width: 60%;
    border-radius: 20px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}
.img-admin {
    width: 160px;
    height: 160px;
    border-radius: 50%;
    object-fit: cover;
    border: 4px solid #ddd;
    margin-bottom:15px;
}

/* ============================================
   ⭐⭐  DISEÑO PARA LOS BOTONES (separados) ⭐⭐
   ============================================ */

.btn-edit,
.btn-reset,
.btn-delete {
    display: inline-block;
    min-width: 140px;
    text-align: center;
    padding: 10px 14px;
    border-radius: 10px;
    font-weight: 600;
    color: white;
    text-decoration: none;
    transition: transform .12s ease, box-shadow .12s ease;
    box-shadow: 0 4px 8px rgba(0,0,0,0.08);
}

/* colores */
.btn-edit { background: linear-gradient(135deg,#28a745,#34ce57); }
.btn-reset { background: linear-gradient(135deg,#007bff,#3da9ff); }
.btn-delete { background: linear-gradient(135deg,#dc3545,#ff6b6b); }

/* hover */
.btn-edit:hover { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(34,197,94,0.18); }
.btn-reset:hover { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(0,123,255,0.18); }
.btn-delete:hover { transform: translateY(-3px); box-shadow: 0 8px 18px rgba(220,53,69,0.18); }

/* Alineación vertical (column) y separación real */
.td-acciones {
    display: flex;
    flex-direction: column;
    gap: 12px;
    align-items: flex-start;
}

/* Si quieres que en pantallas pequeñas se acomoden mejor */
@media (max-width:800px){
    .perfil-admin { width: 90%; }
    .btn-edit, .btn-reset, .btn-delete { min-width: 100%; }
    .td-acciones { align-items: stretch; }
}

/* Aseguramos que los botones dentro de .menu-modulos no se vean afectados */
.menu-modulos a {
    display:inline-block;
    padding:10px 15px;
    background:#1f3c88;
    color:white;
    text-decoration:none;
    border-radius:6px;
    margin-right:8px;
}
.menu-modulos a:hover{ background:#162d66; }
</style>

</head>
<body>

<div class="topbar">
    <div>Control Escolar - Admin</div>
    <div><?=htmlspecialchars($_SESSION['usuario'])?> |
        <a href="#" id="logout" style="color:white;text-decoration:none;">Cerrar sesión</a>
    </div>
</div>

<div class="content">

<!-- ============================================================
     🔵 BLOQUE: FOTO DEL ADMIN (mantener) 
     ============================================================ -->
<div class="perfil-admin">
    <h2>Datos personales</h2>

    <img src="<?= $fotoAdmin ?>" class="img-admin" alt="Foto admin">

    <form action="subir_foto_admin.php" method="POST" enctype="multipart/form-data">
        <input type="file" name="foto" required>
        <button type="submit">Subir foto</button>
    </form>

    <p><b>Usuario:</b> <?= htmlspecialchars($adminData['usuario']) ?></p>
</div>

<!-- ============================================================
     🔵 MENÚ DE MÓDULOS (incluye los enlaces que pediste)
     ============================================================ -->
<div class="menu-modulos" style="margin:18px 0 26px 0;">
    <a href="grupos.php">Asignar por grupos</a>
    <a href="horarios.php">Agregar horarios</a>
    <a href="salones.php">Agregar salón</a>
    <a href="asistencia.php">Pasar lista</a>
</div>

<?php if($editData): ?>
<div class="card" style="background:#fff3cd;">
    <h3>Actualizar Usuario</h3>
    <form method="post">
        <input type="hidden" name="usuario_id" value="<?=$editData['usuario_id']?>">
        <input type="text" name="usuario" value="<?=$editData['usuario']?>" placeholder="Usuario">

        <select name="rol" onchange="document.getElementById('editAlumnoFields').style.display=this.value=='alumno'?'block':'none';">
            <option value="alumno" <?=$editData['rol']=='alumno'?'selected':''?>>Alumno</option>
            <option value="docente" <?=$editData['rol']=='docente'?'selected':''?>>Docente</option>
            <option value="admin" <?=$editData['rol']=='admin'?'selected':''?>>Administrador</option>
        </select>

        <div id="editAlumnoFields" style="<?=$editData['rol']=='alumno'?'':'display:none;'?>">
            <input type="text" name="nombre" value="<?=$editData['nombre']?>" placeholder="Nombre">
            <input type="text" name="apellido" value="<?=$editData['apellido']?>" placeholder="Apellido">
            <input type="text" name="matricula" value="<?=$editData['matricula']?>" placeholder="Matrícula">
            <input type="email" name="correo" value="<?=$editData['correo']?>" placeholder="Correo">
            <input type="tel" name="telefono" value="<?=$editData['telefono']?>" placeholder="Teléfono">
        </div>

        <button type="submit" name="actualizar_usuario">Actualizar</button>
        
        <a href="admin.php">Cancelar</a>
    </form>
</div>
<?php endif; ?>

<div class="card">
    <h3>Crear Usuario</h3>
    <form id="formCrearUsuario">
        <input type="text" name="usuario" placeholder="Usuario">
        <div id="errorUsuario" class="error"></div>

        <input type="password" name="password" placeholder="Contraseña">
        <div id="errorPassword" class="error"></div>

        <select name="rol" id="rol" onchange="toggleAlumnoFields()">
            <option value="">Selecciona un rol</option>
            <option value="alumno">Alumno</option>
            <option value="docente">Docente</option>
            <option value="admin">Administrador</option>
        </select>
        <div id="errorRol" class="error"></div>

        <div id="alumnoFields" class="hidden">
            <input type="text" name="nombre" placeholder="Nombre">
            <input type="text" name="apellido" placeholder="Apellido">
            <input type="text" name="matricula" placeholder="Matrícula">
            <input type="email" name="correo" placeholder="Correo">
            <input type="tel" name="telefono" placeholder="Teléfono">
        </div>

        <button type="submit">Crear Usuario</button>
    </form>
</div>

<div class="card">
    <h3>Agregar Materia</h3>
    <form method="post">
        <input type="text" name="nombre_materia" placeholder="Nueva materia">
        <button type="submit" name="agregar_materia">Agregar</button>
    </form>
    <ul>
        <?php foreach($materias as $m){ ?>
            <li><?=htmlspecialchars($m['nombre'])?></li>
        <?php } ?>
    </ul>
</div>


<div class="card">
    <h3>Filtrar Usuarios</h3>
    <form method="get" style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
        <select name="filtro_rol">
            <option value="">Todos los roles</option>
            <option value="alumno" <?= $filtro_rol=='alumno'?'selected':'' ?>>Alumno</option>
            <option value="docente" <?= $filtro_rol=='docente'?'selected':'' ?>>Docente</option>
            <option value="admin" <?= $filtro_rol=='admin'?'selected':'' ?>>Administrador</option>
        </select>

        <input type="text" name="filtro_texto" placeholder="Buscar por nombre o usuario"
               value="<?= htmlspecialchars($filtro_texto) ?>">

        <button type="submit">Filtrar</button>
        <a href="admin.php" style="margin-left:10px;">Restablecer</a>
    </form>
</div>


<div class="card">
    <h3>Usuarios Registrados</h3>
    <table class="table">
        <thead>
            <tr>
                <th>ID</th><th>Usuario</th><th>Rol</th>
                <th>Nombre</th><th>Matrícula</th>
                <th>Asignar Materia</th><th>Acciones</th>
            </tr>
        </thead>
        <tbody>

        <?php foreach($usuarios as $u): ?>
            <tr>
                <td><?=$u['usuario_id']?></td>
                <td><?=htmlspecialchars($u['usuario'])?></td>
                <td><?=htmlspecialchars($u['rol'])?></td>
                <td><?=htmlspecialchars($u['nombre']." ".$u['apellido'])?></td>
                <td><?=htmlspecialchars($u['matricula'])?></td>

                <td>
                    <?php if($u['rol']=="alumno"): ?>
                    <form method="post" style="display:flex;gap:5px;flex-wrap:wrap;">
                        <input type="hidden" name="alumno_id" value="<?=$u['alumno_id']?>">

                        <select name="materia_id" required>
                            <option value="">Materia</option>
                            <?php foreach($materias as $m): ?>
                                <option value="<?=$m['id']?>"><?=$m['nombre']?></option>
                            <?php endforeach; ?>
                        </select>

                        <select name="estado" onchange="toggleCalificacion(this)" required>
                            <option value="">Estado</option>
                            <option value="En curso">En curso</option>
                            <option value="Finalizada">Finalizada</option>
                            <option value="Reprobada">Reprobada</option>
                        </select>

                        <input type="number" name="calificacion"
                               placeholder="Calif."
                               style="width:80px;display:none;"
                               min="0" max="100">

                        <button name="asignar_materia">Asignar</button>
                    </form>
                    <?php endif; ?>
                </td>

                <td class="td-acciones">
                    <a class="btn-edit" href="admin.php?editar=<?=$u['usuario_id']?>">Actualizar</a>
                    <a class="btn-reset" href="reset_password.php?id=<?=$u['usuario_id']?>" target="_blank">Resetear</a>
                    <a class="btn-delete" href="#" onclick="eliminarUsuario(<?=$u['usuario_id']?>)">Eliminar</a>
                </td>
            </tr>
        <?php endforeach; ?>

        </tbody>
    </table>
</div>

</div>

<script src="validar.js"></script>

<script>
function toggleAlumnoFields(){
    var rol = document.getElementById('rol').value;
    var div = document.getElementById('alumnoFields');
    if(rol === 'alumno'){
        div.classList.remove('hidden');
    } else {
        div.classList.add('hidden');
    }
}

function toggleCalificacion(select){
    var input = select.nextElementSibling;
    if(!input) return;
    if(select.value === 'Finalizada' || select.value === 'Reprobada'){
        input.style.display = 'inline-block';
    } else {
        input.style.display = 'none';
        input.value = '';
    }
}

function eliminarUsuario(id){
    if(confirm("¿Seguro que deseas eliminar este usuario?")){
        window.location = "eliminar_usuario.php?id=" + id;
    }
}
</script>

</body>
</html>
