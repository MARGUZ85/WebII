<?php
session_start();
include "conexion.php";

if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header('Location: index.html');
    exit;
}

$idUsuario = intval($_SESSION['id_usuario']);

if(isset($_FILES['foto'])){
    $archivo = $_FILES['foto'];
    $ext = pathinfo($archivo['name'], PATHINFO_EXTENSION);
    $nombreArchivo = 'uploads/admin_'.$idUsuario.'.'.$ext;

    if(!is_dir('uploads')){
        mkdir('uploads', 0777, true);
    }

    if(move_uploaded_file($archivo['tmp_name'], $nombreArchivo)){
        $stmt = $pdo->prepare("UPDATE usuarios SET foto=? WHERE id=?");
        $stmt->execute([$nombreArchivo, $idUsuario]);
        header("Location: admin.php");
        exit;
    } else {
        echo "Error al subir la foto.";
    }
}
?>
