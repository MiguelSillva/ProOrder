<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome'])) {
    http_response_code(403); 
    echo json_encode(['erro' => 'Acesso negado']);
    exit();
}

if (!isset($_GET['date']) || empty($_GET['date'])) {
    http_response_code(400); 
    echo json_encode(['erro' => 'Nenhuma data fornecida.']);
    exit();
}

$data_selecionada = $_GET['date'];

try {
    $stmt = $con->prepare("SELECT COUNT(id) as total_vendas, SUM(valor) as faturamento FROM vendas WHERE DATE(data) = ?");
    $stmt->bind_param("s", $data_selecionada);
    $stmt->execute();
    $resultado = $stmt->get_result()->fetch_assoc();

    $dados_vendas = [
        'total_vendas' => $resultado['total_vendas'] ?? 0,
        'faturamento' => $resultado['faturamento'] ?? 0
    ];

    header('Content-Type: application/json');
    echo json_encode($dados_vendas);

} catch (Exception $e) {
    http_response_code(500); 
    echo json_encode(['erro' => 'Erro ao consultar o banco de dados.']);
}

$con->close();
?>