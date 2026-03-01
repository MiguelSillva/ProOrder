<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) { header('Location: login.php'); exit(); }
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header('Location: index.php?finalizacao=erro_id'); exit(); }

$id_mesa = (int)$_GET['id'];
$usuario_id = (int)$_SESSION['id'];

$return_page = 'index.php';
if (isset($_GET['return_url']) && $_GET['return_url'] === 'garcom_mesas.php') {
    $return_page = 'garcom_mesas.php';
}

$con->begin_transaction();
try {
    // 1. Calcula o valor total ANTES de fazer qualquer coisa
    $sql_total = "SELECT SUM(pp.quantidade * p.preco) as valor_total FROM pedido_produtos pp JOIN produtos p ON pp.id_produto = p.id WHERE pp.id_mesa = ?";
    $stmt_total = $con->prepare($sql_total);
    $stmt_total->bind_param("i", $id_mesa);
    $stmt_total->execute();
    $valor_total_venda = $stmt_total->get_result()->fetch_assoc()['valor_total'] ?? 0;

    // 2. Registra a Venda na tabela 'vendas'
    if ($valor_total_venda > 0) {
        $sql_venda = "INSERT INTO vendas (data, valor, usuario_id) VALUES (NOW(), ?, ?)";
        $stmt_venda = $con->prepare($sql_venda);
        $stmt_venda->bind_param("di", $valor_total_venda, $usuario_id);
        $stmt_venda->execute();
        $nova_venda_id = $con->insert_id; // Pega o ID da venda que acabamos de criar

        // 3. (A MUDANÇA) Atualiza os itens com o ID da venda, em vez de apagar
        $stmt_update_itens = $con->prepare("UPDATE pedido_produtos SET venda_id = ?, id_mesa = NULL WHERE id_mesa = ?");
        $stmt_update_itens->bind_param("ii", $nova_venda_id, $id_mesa);
        $stmt_update_itens->execute();
    } else {
        // Se a mesa estava vazia, apenas limpa os itens (caso raro)
        $stmt_limpar_itens = $con->prepare("DELETE FROM pedido_produtos WHERE id_mesa = ?");
        $stmt_limpar_itens->bind_param("i", $id_mesa);
        $stmt_limpar_itens->execute();
    }
    
    // 4. Libera a mesa
    $sql_mesa = "UPDATE mesa SET status_mesa = 1, garcom_mesa = NULL, nome_cliente = NULL, n_pedido = NULL WHERE id_mesa = ?";
    $stmt_mesa = $con->prepare($sql_mesa);
    $stmt_mesa->bind_param("i", $id_mesa);
    $stmt_mesa->execute();

    $con->commit();
    header("Location: {$return_page}?finalizacao=sucesso");
    exit();

} catch (Exception $e) {
    $con->rollback();
    // error_log($e->getMessage()); // Descomente para depurar erros
    header("Location: {$return_page}?finalizacao=erro");
    exit();
}
?>