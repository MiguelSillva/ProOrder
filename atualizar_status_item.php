<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome'])) {
    http_response_code(403);
    echo json_encode(['status' => 'error', 'message' => 'Acesso negado']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!isset($data['item_id']) || !isset($data['novo_status'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Dados incompletos.']);
    exit();
}

$item_id = (int)$data['item_id'];
$novo_status = $data['novo_status'];

$status_permitidos = ['Pendente', 'Pronto', 'Entregue'];
if (!in_array($novo_status, $status_permitidos)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Status inválido.']);
    exit();
}

try {
    $stmt = $con->prepare("UPDATE pedido_produtos SET status_item = ? WHERE id = ?");
    $stmt->bind_param("si", $novo_status, $item_id);
    
    if ($stmt->execute()) {
        echo json_encode(['status' => 'success', 'message' => 'Status atualizado com sucesso.']);
    } else {
        throw new Exception("Falha ao atualizar o status.");
    }
    
    $stmt->close();
    $con->close();

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>