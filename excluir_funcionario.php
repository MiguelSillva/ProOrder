<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['cargo']) || strtolower($_SESSION['cargo']) !== 'gerente') {
    header('Location: index.php');
    exit();
}

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: configuracao_geral.php?status=exclusao_erro');
    exit();
}

$id_para_excluir = (int)$_GET['id'];
$id_gerente_logado = (int)$_SESSION['id'];

if ($id_para_excluir === $id_gerente_logado) {
    header('Location: configuracao_geral.php?status=exclusao_erro');
    exit();
}

try {
    $stmt = $con->prepare("DELETE FROM usuarios WHERE id = ? AND cargo = 'funcionario'");
    $stmt->bind_param("i", $id_para_excluir);
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        header('Location: configuracao_geral.php?status=exclusao_sucesso');
    } else {
        header('Location: configuracao_geral.php?status=exclusao_erro');
    }
    
    $stmt->close();
    $con->close();

} catch (Exception $e) {
    header('Location: configuracao_geral.php?status=exclusao_erro');
}
exit();
?>