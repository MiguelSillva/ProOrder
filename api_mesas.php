<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    http_response_code(403); 
    echo json_encode(['erro' => 'Acesso negado']);
    exit();
}

try {
    $sql = "SELECT id_mesa, status_mesa, garcom_mesa, nome_cliente FROM mesa ORDER BY id_mesa ASC";
    $resultado = $con->query($sql);

    $mesas = [];
    if ($resultado) {
        while ($row = $resultado->fetch_assoc()) {
            $mesas[] = $row;
        }
    }

    header('Content-Type: application/json');
    echo json_encode($mesas);

} catch (Exception $e) {
    http_response_code(500); 
    echo json_encode(['erro' => 'Erro ao consultar o banco de dados.']);
}

$con->close();
?>