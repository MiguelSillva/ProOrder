<?php
require_once "Bd.php";


if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    exit('Acesso inválido.');
}

$nomeUsuario = $_POST['Login'] ?? null;
$email = $_POST['email'] ?? null;
$senha = $_POST['Senha'] ?? null;
$confirmaSenha = $_POST['ConfirmaSenha'] ?? null;
$cargo = $_POST['cargo'] ?? 'funcionario';

$codigoGerente = $_POST['codigo_gerente'] ?? null;
$tokenFuncionario = $_POST['token_funcionario'] ?? null; 

if (empty($nomeUsuario) || empty($email) || empty($senha) || empty($confirmaSenha)) {
    header('Location: registrar_mobile.php?erro=campos_vazios');
    exit();
}
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    header('Location: registrar_mobile.php?erro=email_invalido');
    exit();
}
if (strlen($senha) < 8) {
    header('Location: registrar_mobile.php?erro=senha_curta');
    exit();
}
if ($senha !== $confirmaSenha) {
    header('Location: registrar_mobile.php?erro=senhas_nao_coincidem');
    exit();
}

$sqlCheck = "SELECT id FROM usuarios WHERE nome = ? OR email = ?";
$stmtCheck = $con->prepare($sqlCheck);
$stmtCheck->bind_param("ss", $nomeUsuario, $email);
$stmtCheck->execute();
$resultadoCheck = $stmtCheck->get_result();

if ($resultadoCheck->num_rows > 0) {
    $stmtCheck->close();
    header('Location: registrar_mobile.php?erro=usuario_existente');
    exit();
}
$stmtCheck->close();


$cargoFinal = '';
$token_id_para_usar = null; 

if ($cargo === 'gerente') {
    if (empty($codigoGerente)) {
        header('Location: registrar_mobile.php?erro=campos_vazios');
        exit();
    }

    $sqlCodigo = "SELECT id_codigo FROM codigos WHERE id_codigo = ? AND usado = 0";
    $stmtCodigo = $con->prepare($sqlCodigo);
    $stmtCodigo->bind_param("s", $codigoGerente);
    $stmtCodigo->execute();
    $resultadoCodigo = $stmtCodigo->get_result();

    if ($resultadoCodigo->num_rows === 1) {
        $cargoFinal = 'gerente';
    } else {
        $stmtCodigo->close();
        header('Location: registrar_mobile.php?erro=codigo_invalido');
        exit();
    }
    $stmtCodigo->close();

} elseif ($cargo === 'funcionario') {
    if (empty($tokenFuncionario)) {
        header('Location: registrar_mobile.php?erro=campos_vazios');
        exit();
    }

    $stmt = $con->prepare("SELECT id, data_expiracao FROM tokens_de_registro WHERE token = ? AND usado = FALSE");
    $stmt->bind_param("s", $tokenFuncionario);
    $stmt->execute();
    $result = $stmt->get_result();
    $token_valido = $result->fetch_assoc();
    $stmt->close();

    if (!$token_valido) {
        header("Location: registrar_mobile.php?erro=token_invalido");
        exit();
    }

    $agora = new DateTime();
    $expiracao = new DateTime($token_valido['data_expiracao']);

    if ($agora > $expiracao) {
        header("Location: registrar_mobile.php?erro=token_invalido"); 
        exit();
    }

    $cargoFinal = 'funcionario';
    $token_id_para_usar = $token_valido['id'];

} else {
    header('Location: registrar_mobile.php?erro=erro_desconhecido');
    exit();
}



$senhaHash = password_hash($senha, PASSWORD_DEFAULT);

$sqlInsert = "INSERT INTO usuarios (nome, email, senha, cargo) VALUES (?, ?, ?, ?)";
$stmtInsert = $con->prepare($sqlInsert);
$stmtInsert->bind_param("ssss", $nomeUsuario, $email, $senhaHash, $cargoFinal);

if ($stmtInsert->execute()) {
    
    if ($cargoFinal === 'funcionario' && $token_id_para_usar !== null) {
        $stmt_update = $con->prepare("UPDATE tokens_de_registro SET usado = TRUE WHERE id = ?");
        $stmt_update->bind_param("i", $token_id_para_usar);
        $stmt_update->execute();
        $stmt_update->close();
    }
    

    header('Location: login_mobile.php?sucesso=cadastro_ok');
} else {
    header('Location: registrar_mobile.php?erro=erro_desconhecido');
}

$stmtInsert->close();
$con->close();
exit();
?>