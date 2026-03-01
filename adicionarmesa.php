<?php
session_start();
include 'Bd.php'; 

// 1. Verificação de sessão simplificada e robusta
if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit;
}

/**
 * LOGICA DE PROCESSAMENTO - PRO ORDER
 * Este script apenas cria uma nova mesa com status 'Livre' (1) 
 * e redireciona o usuário.
 */

try {
    // 2. Uso de Prepared Statements para evitar qualquer falha de execução
    // Assume-se que 'status_mesa' = 1 significa 'Livre/Disponível'
    $status_inicial = 1;
    $sql_insert = "INSERT INTO mesa (status_mesa) VALUES (?)";
    $stmt = $con->prepare($sql_insert);
    $stmt->bind_param("i", $status_inicial);
    
    $stmt->execute();

    if ($stmt->affected_rows > 0) {
        // Sucesso: Redireciona com parâmetro para o SweetAlert no index.php
        header('Location: index.php?adicao=sucesso');
    } else {
        header('Location: index.php?adicao=erro');
    }

    $stmt->close();
    
} catch (Exception $e) {
    // Log de erro pode ser adicionado aqui futuramente
    header('Location: index.php?adicao=erro');
}

// 3. Garante o fechamento da conexão
$con->close(); 
exit; // Sempre use exit após header('Location')
?>