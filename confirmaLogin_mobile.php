<?php
require_once "Bd.php";

session_start();


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Acesso inválido.');
}

$nomeUsuario = $_POST['Login'] ?? null;
$senhaDigitada = $_POST['Senha'] ?? null;

if (empty($nomeUsuario) || empty($senhaDigitada)) {
    header('Location: login.php?erro=campos_vazios');
    exit();
}

$sql = "SELECT id, nome, senha, cargo FROM usuarios WHERE nome = ?";
$stmt = $con->prepare($sql);

if (!$stmt) {
    die("Erro ao preparar a consulta de seleção: " . $con->error);
}

$stmt->bind_param("s", $nomeUsuario);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows === 1) {
    $usuario = $resultado->fetch_assoc();

    if (password_verify($senhaDigitada, $usuario['senha'])) {
        

        session_regenerate_id(true);

        $_SESSION['id'] = $usuario['id'];
        $_SESSION['Nome'] = $usuario['nome'];
        $_SESSION['Senha'] = $usuario['senha'];
        $_SESSION['cargo'] = $usuario['cargo'];
        
        header('Location: garcom_mesas.php');
        exit();
    }
}

header('Location: login.php?erro=credenciais_invalidas');
$stmt->close();
$con->close();
exit();
?>