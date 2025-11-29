<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: index.html");
    exit;
}

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id <= 0) {
    header("Location: admin.php");
    exit;
}

$stmt = $pdo->prepare("SELECT id, usuario, rol FROM usuarios WHERE id = ?");
$stmt->execute([$id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    header("Location: admin.php");
    exit;
}

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nueva = trim($_POST['nueva'] ?? '');

    if ($nueva === '') {
        $message = " La contraseña no puede estar vacía";
    } else {
        $upd = $pdo->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
        $upd->execute([$nueva, $id]);

        header("Location: admin.php?msg=" . urlencode("Contraseña actualizada para {$user['usuario']}"));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Restablecer Contraseña</title>
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            background: linear-gradient(135deg, #74ABE2, #5563DE);
            height: 100vh;
            margin: 0;
            display: flex;
            justify-content: center;
            align-items: center;
        }
        .container {
            background: #fff;
            padding: 25px 30px;
            border-radius: 10px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
            width: 360px;
            text-align: center;
        }
        h2 {
            margin-bottom: 15px;
            color: #333;
        }
        .label {
            font-size: 14px;
            color: #555;
            margin-bottom: 8px;
            text-align: left;
        }
        input[type="password"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 15px;
            outline: none;
            transition: border-color 0.3s;
        }
        input[type="password"]:focus {
            border-color: #5563DE;
        }
        button {
            margin-top: 15px;
            width: 100%;
            padding: 10px;
            background-color: #5563DE;
            color: white;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            cursor: pointer;
            transition: background 0.3s;
        }
        button:hover {
            background-color: #3e4ac1;
        }
        .message {
            margin-top: 12px;
            color: #b03;
            font-size: 14px;
        }
        .cancel {
            display: block;
            margin-top: 10px;
            color: #333;
            text-decoration: none;
            font-size: 14px;
            transition: color 0.3s;
        }
        .cancel:hover {
            color: #5563DE;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>Restablecer Contraseña</h2>
        <p><strong>Usuario:</strong> <?php echo htmlspecialchars($user['usuario']); ?></p>

        <?php if ($message): ?>
            <div class="message"><?php echo htmlspecialchars($message); ?></div>
        <?php endif; ?>

        <form method="post">
            <label class="label" for="nueva">Nueva contraseña</label>
            <input id="nueva" type="password" name="nueva" placeholder="Escribe una nueva contraseña" required>
            <button type="submit">Guardar cambios</button>
        </form>

        <a class="cancel" href="admin.php">Cancelar</a>
    </div>
</body>
</html>
