<?php
session_start();
include 'Bd.php'; 

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login_mobile.php');
    exit();
}

if (!isset($_GET['numero']) || !is_numeric($_GET['numero'])) {
    header('Location: garcom_mesas.php?adicao=erro_invalido'); 
    exit();
}

$id_mesa_escolhido = (int)$_GET['numero'];

if ($id_mesa_escolhido <= 0) {
    header('Location: garcom_mesas.php?adicao=erro_invalido');
    exit();
}

try {
    $stmt_verifica = $con->prepare("SELECT id_mesa FROM mesa WHERE id_mesa = ?");
    $stmt_verifica->bind_param("i", $id_mesa_escolhido);
    $stmt_verifica->execute();
    $resultado_verifica = $stmt_verifica->get_result();

    if ($resultado_verifica->num_rows > 0) {
        $stmt_verifica->close();
        header('Location: garcom_mesas.php?adicao=erro_existe');
        exit();
    }
    $stmt_verifica->close();

    $stmt_insert = $con->prepare("INSERT INTO mesa (id_mesa, status_mesa) VALUES (?, 1)");
    $stmt_insert->bind_param("i", $id_mesa_escolhido);
    
    if ($stmt_insert->execute()) {
        $stmt_insert->close();
        header('Location: garcom_mesas.php?adicao=sucesso');
        exit();
    } else {
        throw new Exception("Erro ao inserir a mesa no banco de dados.");
    }

} catch (Exception $e) {
    header('Location: garcom_mesas.php?adicao=erro'); 
    exit();
}

$con->close(); 
?>