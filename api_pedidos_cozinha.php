<?php
session_start();
include 'Bd.php';

header('Content-Type: application/json');

if (!isset($_SESSION['Nome'])) {
    http_response_code(403);
    echo json_encode(['erro' => 'Acesso negado']);
    exit();
}

try {
    // ALTERAÇÃO 1: Adicionamos 'pp.observacao' na consulta SQL
    $sql = "
        SELECT 
            m.id_mesa, 
            m.garcom_mesa as garcom,
            pp.id as item_id, 
            p.nomeProduto as nome, 
            pp.quantidade, 
            pp.status_item as status,
            pp.observacao, -- Esta linha é nova
            pp.data_pedido
        FROM pedido_produtos pp
        JOIN produtos p ON pp.id_produto = p.id
        JOIN mesa m ON pp.id_mesa = m.id_mesa
        WHERE pp.status_item IN ('Pendente', 'Pronto')
        ORDER BY m.id_mesa ASC, pp.data_pedido ASC
    ";
    
    $resultado = $con->query($sql);
    if ($resultado === false) {
        throw new Exception("Erro na consulta SQL: " . $con->error);
    }

    $pedidosAgrupados = [];
    while ($item = $resultado->fetch_assoc()) {
        $id_mesa = $item['id_mesa'];
        
        if (!isset($pedidosAgrupados[$id_mesa])) {
            $pedidosAgrupados[$id_mesa] = [
                'id_mesa' => $id_mesa,
                'garcom' => $item['garcom'],
                'data_pedido_inicial' => $item['data_pedido'],
                'itens' => []
            ];
        }
        
        $pedidosAgrupados[$id_mesa]['itens'][] = [
            'item_id' => $item['item_id'],
            'nome' => $item['nome'],
            'quantidade' => $item['quantidade'],
            'status' => $item['status'],
            'observacao' => $item['observacao'] 
        ];
    }
    
    echo json_encode(array_values($pedidosAgrupados));

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['erro' => 'Erro interno do servidor: ' . $e->getMessage()]);
}

$con->close();
?>