<?php
session_start();
include 'Bd.php';

header('Content-Type: application/json');

if (!isset($_SESSION['Nome']) || !isset($_GET['id']) || !is_numeric($_GET['id'])) {
    http_response_code(403);
    echo json_encode(['erro' => 'Requisição inválida']);
    exit();
}

$id_mesa = (int)$_GET['id'];
$dados_resumo = [
    'mesa_info' => null,
    'produtos' => [],
    'valor_total' => 0
];

$stmt_mesa = $con->prepare("SELECT garcom_mesa, nome_cliente FROM mesa WHERE id_mesa = ? AND status_mesa = 0");
$stmt_mesa->bind_param("i", $id_mesa);
$stmt_mesa->execute();
$mesa = $stmt_mesa->get_result()->fetch_assoc();
if ($mesa) {
    $dados_resumo['mesa_info'] = $mesa;
}
$stmt_mesa->close();

$stmt_produtos = $con->prepare("
    SELECT p.nomeProduto, pp.quantidade, p.preco
    FROM pedido_produtos pp
    JOIN produtos p ON pp.id_produto = p.id
    WHERE pp.id_mesa = ?
");
$stmt_produtos->bind_param("i", $id_mesa);
$stmt_produtos->execute();
$produtos_pedido = $stmt_produtos->get_result();

while ($produto = $produtos_pedido->fetch_assoc()) {
    $subtotal = $produto['quantidade'] * $produto['preco'];
    $dados_resumo['valor_total'] += $subtotal;
    $dados_resumo['produtos'][] = [
        'nome' => $produto['nomeProduto'],
        'quantidade' => $produto['quantidade'],
        'preco_unitario' => number_format($produto['preco'], 2, ',', '.'),
        'subtotal' => number_format($subtotal, 2, ',', '.')
    ];
}
$stmt_produtos->close();

$dados_resumo['valor_total'] = number_format($dados_resumo['valor_total'], 2, ',', '.');

echo json_encode($dados_resumo);

$con->close();
?>