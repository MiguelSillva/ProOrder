<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php'; 

// Validações de segurança e sessão
if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) { header('Location: login.php'); exit(); }
$Logado = $_SESSION['Nome'];
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header('Location: garcom_mesas.php'); exit(); }
$id_mesa = (int)$_GET['id'];

// Lógica de salvamento (Mantida original para garantir funcionalidade)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $garcom = $_POST['garcom'];
    $cliente = $_POST['cliente'];
    $produtos_selecionados_novos = $_POST['produtos'] ?? [];
    $observacoes_novas = $_POST['observacoes'] ?? [];

    $con->begin_transaction();
    try {
        $sql_itens_antigos = "SELECT id_produto, quantidade FROM pedido_produtos WHERE id_mesa = ?";
        $stmt_antigos = $con->prepare($sql_itens_antigos);
        $stmt_antigos->bind_param("i", $id_mesa);
        $stmt_antigos->execute();
        $resultado_antigos = $stmt_antigos->get_result();
        
        $stmt_devolve_estoque = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque + ? WHERE id = ?");
        while ($item = $resultado_antigos->fetch_assoc()) {
            $stmt_devolve_estoque->bind_param("ii", $item['quantidade'], $item['id_produto']);
            $stmt_devolve_estoque->execute();
        }
        
        $stmt_delete_itens = $con->prepare("DELETE FROM pedido_produtos WHERE id_mesa = ?");
        $stmt_delete_itens->bind_param("i", $id_mesa);
        $stmt_delete_itens->execute();
        
        $sql_update_mesa = "UPDATE mesa SET garcom_mesa = ?, nome_cliente = ? WHERE id_mesa = ?";
        $stmt_mesa = $con->prepare($sql_update_mesa);
        $stmt_mesa->bind_param("ssi", $garcom, $cliente, $id_mesa);
        $stmt_mesa->execute();
        
        $stmt_insert_item = $con->prepare("INSERT INTO pedido_produtos (id_mesa, id_produto, quantidade, observacao) VALUES (?, ?, ?, ?)");
        $stmt_baixa_estoque = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque - ? WHERE id = ?");
        
        foreach ($produtos_selecionados_novos as $produto_id => $quantidade) {
            $qtd = (int)$quantidade;
            if ($qtd > 0) {
                $obs = $observacoes_novas[$produto_id] ?? '';
                $stmt_insert_item->bind_param("iiis", $id_mesa, $produto_id, $qtd, $obs);
                $stmt_insert_item->execute();
                
                $stmt_baixa_estoque->bind_param("ii", $qtd, $produto_id);
                $stmt_baixa_estoque->execute();
            }
        }
        
        $con->commit();
        header('Location: garcom_mesas.php?edicao=sucesso');
        exit();
    } catch (Exception $e) {
        $con->rollback();
        header('Location: editar_mesa_mobile.php?id=' . $id_mesa . '&erro=salvar');
        exit();
    }
}

// Busca dados atuais
$stmt_mesa_atual = $con->prepare("SELECT garcom_mesa, nome_cliente FROM mesa WHERE id_mesa = ?");
$stmt_mesa_atual->bind_param("i", $id_mesa); $stmt_mesa_atual->execute();
$resultado_mesa_atual = $stmt_mesa_atual->get_result()->fetch_assoc();
$garcom_atual = $resultado_mesa_atual['garcom_mesa'] ?? '';
$cliente_atual = $resultado_mesa_atual['nome_cliente'] ?? '';

$stmt_produtos_atuais = $con->prepare("SELECT id_produto, quantidade, observacao FROM pedido_produtos WHERE id_mesa = ?");
$stmt_produtos_atuais->bind_param("i", $id_mesa); $stmt_produtos_atuais->execute();
$resultado_produtos_atuais = $stmt_produtos_atuais->get_result();
$produtos_selecionados = [];
while ($row = $resultado_produtos_atuais->fetch_assoc()) { 
    $produtos_selecionados[$row['id_produto']] = [
        'quantidade' => $row['quantidade'],
        'observacao' => $row['observacao']
    ];
}

$sql_todos_produtos = "SELECT p.id, p.nomeProduto, p.preco, c.nome as nome_categoria, p.quantidade_em_estoque FROM produtos p LEFT JOIN categoria c ON p.categoria_id = c.ID_CategoriaProd ORDER BY p.nomeProduto ASC";
$resultado_produtos_todos = $con->query($sql_todos_produtos);
$produtos_disponiveis = [];
if ($resultado_produtos_todos) { while($row = $resultado_produtos_todos->fetch_assoc()) { $produtos_disponiveis[] = $row; } }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Editar Mesa <?php echo $id_mesa; ?> - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; -webkit-tap-highlight-color: transparent; } 
        input[type=number]::-webkit-inner-spin-button, 
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        .product-row.active { background-color: #eff6ff; }
    </style>
</head>
<body class="bg-slate-50 pb-24">
    
    <main class="max-w-xl mx-auto min-h-screen">
        
        <header class="bg-[#0f172a] text-white p-6 sticky top-0 z-50 shadow-lg">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="garcom_mesas.php" class="p-2 hover:bg-slate-800 rounded-full transition">
                        <span class="material-icons">arrow_back</span>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold flex items-center gap-2">
                            Editar Mesa <span class="bg-blue-600 px-3 py-0.5 rounded-lg"><?php echo $id_mesa; ?></span>
                        </h1>
                        <p class="text-slate-400 text-[10px] uppercase tracking-widest font-bold">Alteração de Comanda</p>
                    </div>
                </div>
            </div>
        </header>

        <form id="editarForm" action="editar_mesa_mobile.php?id=<?php echo $id_mesa; ?>" method="POST" class="p-4 space-y-4">
            
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-4">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-icons text-blue-600 text-sm">edit</span>
                    <h2 class="text-xs font-bold text-slate-500 uppercase">Dados Atuais</h2>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Garçom</label>
                    <input type="text" name="garcom" value="<?php echo htmlspecialchars($garcom_atual); ?>" required 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-4 focus:ring-blue-50 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Cliente</label>
                    <input type="text" name="cliente" value="<?php echo htmlspecialchars($cliente_atual); ?>" 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-4 focus:ring-blue-50 outline-none transition">
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-100 bg-slate-50/50">
                    <h2 class="font-bold text-slate-800 flex items-center gap-2 italic">
                        <span class="material-icons text-blue-600">edit_note</span>
                        Ajustar Itens do Pedido
                    </h2>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php foreach ($produtos_disponiveis as $produto): 
                        $dados = $produtos_selecionados[$produto['id']] ?? ['quantidade' => 0, 'observacao' => ''];
                        $qtd = $dados['quantidade'];
                        $obs = $dados['observacao'];
                    ?>
                        <div class="product-row p-5 transition-colors <?php echo $qtd > 0 ? 'bg-blue-50/30' : ''; ?>" data-stock="<?php echo $produto['quantidade_em_estoque'] + $qtd; ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-bold text-slate-900"><?php echo htmlspecialchars($produto['nomeProduto']); ?></h3>
                                        <?php if ($produto['nome_categoria'] === 'Pratos'): ?>
                                            <span class="text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-bold italic">COZINHA</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-blue-600 font-bold text-sm">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                                </div>
                                
                                <div class="flex items-center bg-slate-100 rounded-xl p-1 border border-slate-200 shadow-inner">
                                    <button type="button" class="quantity-change w-10 h-10 rounded-lg hover:bg-white text-slate-600 flex items-center justify-center transition" data-action="decrement">
                                        <span class="material-icons">remove</span>
                                    </button>
                                    <input type="number" name="produtos[<?php echo $produto['id']; ?>]" value="<?php echo $qtd; ?>" min="0" readonly 
                                        class="quantity-input w-10 text-center font-bold text-slate-900 bg-transparent border-none focus:ring-0">
                                    <button type="button" class="quantity-change w-10 h-10 rounded-lg bg-blue-600 text-white shadow-md flex items-center justify-center transition" data-action="increment">
                                        <span class="material-icons">add</span>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="observation-wrapper mt-4 <?php echo $qtd > 0 ? '' : 'hidden'; ?>">
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 material-icons text-slate-400 text-sm">history_edu</span>
                                    <input type="text" name="observacoes[<?php echo $produto['id']; ?>]" value="<?php echo htmlspecialchars($obs); ?>" 
                                        placeholder="Observação salva..." 
                                        class="w-full text-xs pl-9 pr-3 py-2.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="fixed bottom-0 left-0 right-0 p-4 bg-white/80 backdrop-blur-md border-t border-slate-200 z-50">
                <button type="submit" class="w-full max-w-xl mx-auto flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-blue-200 active:scale-95 transition-all">
                    <span class="material-icons">save</span>
                    SALVAR ALTERAÇÕES
                </button>
            </div>
        </form>
    </main>

    <script>
    document.querySelectorAll('.quantity-change').forEach(button => {
        button.addEventListener('click', () => {
            const action = button.dataset.action;
            const row = button.closest('.product-row');
            const stockLimit = parseInt(row.dataset.stock);
            const input = row.querySelector('.quantity-input');
            let val = parseInt(input.value, 10);

            if (action === 'increment') {
                if (val < stockLimit) val++;
                else Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'Limite atingido!', showConfirmButton: false, timer: 1500 });
            } else if (action === 'decrement' && val > 0) {
                val--;
            }
            
            input.value = val;

            const obs = row.querySelector('.observation-wrapper');
            if (val > 0) {
                obs.classList.remove('hidden');
                row.classList.add('bg-blue-50/30');
            } else {
                obs.classList.add('hidden');
                row.classList.remove('bg-blue-50/30');
            }
        });
    });
    </script>
</body>
</html>