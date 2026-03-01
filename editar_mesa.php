<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php';

// Validações de segurança e sessão
if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) { header('Location: login.php'); exit(); }
$Logado = $_SESSION['Nome'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php');
    exit();
}
$id_mesa = (int)$_GET['id'];

// Verifica se a mesa existe e se está ocupada
$stmt_status = $con->prepare("SELECT status_mesa FROM mesa WHERE id_mesa = ?");
$stmt_status->bind_param("i", $id_mesa);
$stmt_status->execute();
$mesa = $stmt_status->get_result()->fetch_assoc();
$stmt_status->close();

if (!$mesa || $mesa['status_mesa'] == 1) {
    header('Location: index.php?erro=mesa_nao_atendida');
    exit();
}

// Lógica para salvar as edições
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $garcom = $_POST['garcom'];
    $cliente = $_POST['cliente'];
    $produtos_selecionados_novos = $_POST['produtos'] ?? [];
    $observacoes_novas = $_POST['observacoes'] ?? [];

    $con->begin_transaction();
    try {
        // Devolve estoque antigo
        $stmt_antigos = $con->prepare("SELECT id_produto, quantidade FROM pedido_produtos WHERE id_mesa = ?");
        $stmt_antigos->bind_param("i", $id_mesa);
        $stmt_antigos->execute();
        $resultado_antigos = $stmt_antigos->get_result();
        
        $stmt_devolve = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque + ? WHERE id = ?");
        while ($item = $resultado_antigos->fetch_assoc()) {
            $stmt_devolve->bind_param("ii", $item['quantidade'], $item['id_produto']);
            $stmt_devolve->execute();
        }
        $stmt_antigos->close();

        // Remove itens antigos
        $stmt_delete = $con->prepare("DELETE FROM pedido_produtos WHERE id_mesa = ?");
        $stmt_delete->bind_param("i", $id_mesa);
        $stmt_delete->execute();
        $stmt_delete->close();

        // Atualiza cabeçalho da mesa
        $stmt_mesa = $con->prepare("UPDATE mesa SET garcom_mesa = ?, nome_cliente = ? WHERE id_mesa = ?");
        $stmt_mesa->bind_param("ssi", $garcom, $cliente, $id_mesa);
        $stmt_mesa->execute();

        // Insere novos itens com observações
        $stmt_insert = $con->prepare("INSERT INTO pedido_produtos (id_mesa, id_produto, quantidade, observacao) VALUES (?, ?, ?, ?)");
        $stmt_baixa = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque - ? WHERE id = ?");
        
        foreach ($produtos_selecionados_novos as $produto_id => $quantidade) {
            $qtd = (int)$quantidade;
            if ($qtd > 0) {
                $obs = $observacoes_novas[$produto_id] ?? '';
                $stmt_insert->bind_param("iiis", $id_mesa, $produto_id, $qtd, $obs);
                $stmt_insert->execute();
                
                $stmt_baixa->bind_param("ii", $qtd, $produto_id);
                $stmt_baixa->execute();
            }
        }
        $con->commit();
        header('Location: index.php?edicao=sucesso');
        exit();
    } catch (Exception $e) {
        $con->rollback();
        header('Location: editar_mesa.php?id=' . $id_mesa . '&erro=salvar');
        exit();
    }
}

// Busca dados atuais para preencher o formulário
$stmt_mesa_atual = $con->prepare("SELECT garcom_mesa, nome_cliente FROM mesa WHERE id_mesa = ?");
$stmt_mesa_atual->bind_param("i", $id_mesa);
$stmt_mesa_atual->execute();
$res_mesa = $stmt_mesa_atual->get_result()->fetch_assoc();
$garcom_atual = $res_mesa['garcom_mesa'] ?? '';
$cliente_atual = $res_mesa['nome_cliente'] ?? '';

$stmt_produtos_atuais = $con->prepare("SELECT id_produto, quantidade, observacao FROM pedido_produtos WHERE id_mesa = ?");
$stmt_produtos_atuais->bind_param("i", $id_mesa);
$stmt_produtos_atuais->execute();
$res_atuais = $stmt_produtos_atuais->get_result();
$produtos_selecionados = [];
while ($row = $res_atuais->fetch_assoc()) {
    $produtos_selecionados[$row['id_produto']] = [
        'quantidade' => $row['quantidade'],
        'observacao' => $row['observacao']
    ];
}

$res_todos = $con->query("SELECT p.id, p.nomeProduto, p.preco, p.quantidade_em_estoque, c.nome as nome_categoria FROM produtos p LEFT JOIN categoria c ON p.categoria_id = c.ID_CategoriaProd ORDER BY p.nomeProduto ASC");
$produtos_disponiveis = [];
while($row = $res_todos->fetch_assoc()) { $produtos_disponiveis[] = $row; }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Editar Mesa <?php echo $id_mesa; ?> - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        input[type=number] { -moz-appearance: textfield; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'mesas'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full">
            <header class="flex items-center justify-between mb-8">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                        <span>Mesas</span>
                        <span class="material-icons text-xs">chevron_right</span>
                        <span class="text-blue-600 font-medium">Editar Pedido</span>
                    </div>
                    <h1 class="text-3xl font-bold text-slate-900">
                        Alterar Comanda
                        <span class="ml-2 bg-slate-900 text-white text-xl font-bold px-4 py-1 rounded-lg align-middle">Mesa <?php echo $id_mesa; ?></span>
                    </h1>
                </div>
                <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Voltar
                </a>
            </header>

            <form id="editarForm" action="editar_mesa.php?id=<?php echo $id_mesa; ?>" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="bg-slate-900 p-5 text-white">
                            <h2 class="font-bold flex items-center gap-2">
                                <span class="material-icons text-blue-400">info</span>
                                Identificação
                            </h2>
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Responsável (Garçom)</label>
                                <input type="text" name="garcom" value="<?php echo htmlspecialchars($garcom_atual); ?>" required 
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                            </div>
                            <div>
                                <label class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome do Cliente</label>
                                <input type="text" name="cliente" value="<?php echo htmlspecialchars($cliente_atual); ?>"
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 px-6 rounded-2xl shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all active:scale-[0.98]">
                        <span class="material-icons">save</span>
                        Salvar Alterações
                    </button>
                </div>

                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                            <h2 class="text-lg font-bold text-slate-800 italic">Itens da Comanda</h2>
                            <span class="text-[10px] font-black bg-blue-100 text-blue-700 px-2 py-1 rounded-full uppercase tracking-tighter">Estoque recalculado</span>
                        </div>
                        
                        <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto custom-scrollbar">
                            <?php foreach ($produtos_disponiveis as $produto): 
                                $dados_item = $produtos_selecionados[$produto['id']] ?? ['quantidade' => 0, 'observacao' => ''];
                                $qtd = $dados_item['quantidade'];
                                $obs = $dados_item['observacao'];
                            ?>
                                <div class="product-row p-5 transition-colors <?php echo $qtd > 0 ? 'bg-blue-50/20' : ''; ?>" data-stock="<?php echo $produto['quantidade_em_estoque'] + $qtd; ?>">
                                    <div class="flex justify-between items-center">
                                        <div class="flex items-center gap-4">
                                            <div class="h-12 w-12 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400">
                                                <span class="material-icons"><?php echo ($produto['nome_categoria'] == 'Bebidas') ? 'local_bar' : 'restaurant'; ?></span>
                                            </div>
                                            <div>
                                                <h3 class="font-bold text-slate-900"><?php echo htmlspecialchars($produto['nomeProduto']); ?></h3>
                                                <p class="text-blue-600 font-bold">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-3 bg-slate-100 p-1.5 rounded-xl border border-slate-200">
                                            <button type="button" class="quantity-change w-10 h-10 rounded-lg hover:bg-white text-slate-600 flex items-center justify-center transition active:scale-90" data-action="decrement">
                                                <span class="material-icons">remove</span>
                                            </button>
                                            <input type="number" name="produtos[<?php echo $produto['id']; ?>]" value="<?php echo $qtd; ?>" min="0" readonly 
                                                class="quantity-input w-12 text-center font-bold text-slate-900 bg-transparent border-none focus:ring-0">
                                            <button type="button" class="quantity-change w-10 h-10 rounded-lg bg-blue-600 text-white shadow-md flex items-center justify-center transition active:scale-90" data-action="increment">
                                                <span class="material-icons">add</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div class="observation-wrapper mt-4 <?php echo $qtd > 0 ? '' : 'hidden'; ?>">
                                        <div class="relative">
                                            <span class="absolute left-3 top-2.5 material-icons text-slate-400 text-sm">edit_note</span>
                                            <input type="text" name="observacoes[<?php echo $produto['id']; ?>]" value="<?php echo htmlspecialchars($obs); ?>"
                                                placeholder="Notas para a cozinha..." 
                                                class="w-full text-sm pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script>
        const Toast = Swal.mixin({ toast: true, position: 'top-end', showConfirmButton: false, timer: 2000 });

        document.querySelectorAll('.quantity-change').forEach(button => {
            button.addEventListener('click', () => {
                const action = button.dataset.action;
                const row = button.closest('.product-row');
                const stockLimit = parseInt(row.dataset.stock);
                const input = row.querySelector('.quantity-input');
                let val = parseInt(input.value, 10);

                if (action === 'increment') {
                    if (val < stockLimit) val++;
                    else Toast.fire({ icon: 'error', title: 'Estoque insuficiente!' });
                } else if (action === 'decrement' && val > 0) {
                    val--;
                }
                
                input.value = val;

                const obs = row.querySelector('.observation-wrapper');
                if (val > 0) {
                    obs.classList.remove('hidden');
                    row.classList.add('bg-blue-50/20');
                } else {
                    obs.classList.add('hidden');
                    row.classList.remove('bg-blue-50/20');
                }
            });
        });

        document.getElementById('editarForm').addEventListener('submit', function(e) {
            const inputs = document.querySelectorAll('.quantity-input');
            let hasItem = false;
            inputs.forEach(i => { if(parseInt(i.value) > 0) hasItem = true; });

            if(!hasItem) {
                e.preventDefault();
                Swal.fire({ icon: 'warning', title: 'Comanda Vazia', text: 'Selecione pelo menos um item.', confirmButtonColor: '#2563eb' });
            }
        });
    </script>
</body>
</html>