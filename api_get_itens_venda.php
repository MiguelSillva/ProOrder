<?php
session_start();
include 'Bd.php';

// Proteção
if (!isset($_SESSION['Nome'])) {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado']);
    exit();
}

if (!isset($_GET['venda_id']) || !is_numeric($_GET['venda_id'])) {
    http_response_code(400);
    echo json_encode(['erro' => 'ID da venda inválido.']);
    exit();
}

$venda_id = (int)$_GET['venda_id'];

try {
    // Busca os itens vinculados àquele ID de venda
    $stmt = $con->prepare("
        SELECT p.nomeProduto, pp.quantidade, p.preco 
        FROM pedido_produtos pp
        JOIN produtos p ON pp.id_produto = p.id
        WHERE pp.venda_id = ?
    ");
    $stmt->bind_param("i", $venda_id);
    $stmt->execute();
    $resultado = $stmt->get_result();

    $itens = [];
    $total = 0;
    while ($item = $resultado->fetch_assoc()) {
        $subtotal = $item['preco'] * $item['quantidade'];
        $itens[] = [
            'nome' => $item['nomeProduto'],
            'quantidade' => $item['quantidade'],
            'preco_unit' => number_format($item['preco'], 2, ',', '.'),
            'subtotal' => number_format($subtotal, 2, ',', '.')
        ];
        $total += $subtotal;
    }

    header('Content-Type: application/json');
    echo json_encode(['itens' => $itens, 'total' => number_format($total, 2, ',', '.')]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro ao consultar o banco de dados.']);
}
$con->close();
?>