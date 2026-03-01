<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];
$usuario_id = (int) $_SESSION['id'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?erro=mesainvalida');
    exit();
}
$id_mesa = (int)$_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $garcom = $_POST['garcom'];
    $cliente = $_POST['cliente'];
    $produtos_selecionados = $_POST['produtos'] ?? [];
    $observacoes = $_POST['observacoes'] ?? []; // Captura as observações

    $con->begin_transaction();
    try {
        $sql_update_mesa = "UPDATE mesa SET garcom_mesa = ?, nome_cliente = ?, status_mesa = 0 WHERE id_mesa = ?";
        $stmt_mesa = $con->prepare($sql_update_mesa);
        $stmt_mesa->bind_param("ssi", $garcom, $cliente, $id_mesa);
        $stmt_mesa->execute();
        
        $stmt_estoque = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque - ? WHERE id = ?");
        // Adicionado a coluna observacao no INSERT (certifique-se que ela existe na sua tabela pedido_produtos)
        $stmt_pedido_item = $con->prepare("INSERT INTO pedido_produtos (id_mesa, id_produto, quantidade, observacao) VALUES (?, ?, ?, ?)");

        foreach ($produtos_selecionados as $produto_id => $quantidade) {
            $qtd = (int)$quantidade;
            if ($qtd > 0) {
                $obs = $observacoes[$produto_id] ?? ''; 
                $stmt_pedido_item->bind_param("iiis", $id_mesa, $produto_id, $qtd, $obs);
                $stmt_pedido_item->execute();
                
                $stmt_estoque->bind_param("ii", $qtd, $produto_id);
                $stmt_estoque->execute();
            }
        }
        $con->commit();
        header('Location: index.php?atendimento=sucesso');
        exit();
    } catch (Exception $e) {
        $con->rollback();
        header('Location: atender_mesa.php?id=' . $id_mesa . '&erro=salvar');
        exit();
    }
}

// SQL atualizado para trazer categoria (útil para ícones)
$sql_produtos = "
    SELECT p.id, p.nomeProduto, p.preco, p.quantidade_em_estoque, c.nome as nome_categoria 
    FROM produtos p 
    LEFT JOIN categoria c ON p.categoria_id = c.ID_CategoriaProd 
    WHERE p.quantidade_em_estoque > 0 
    ORDER BY p.nomeProduto ASC";
$resultado_produtos = $con->query($sql_produtos);
$produtos_disponiveis = [];
if ($resultado_produtos->num_rows > 0) {
    while ($row = $resultado_produtos->fetch_assoc()) {
        $produtos_disponiveis[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Atender Mesa <?php echo $id_mesa; ?> - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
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
                        <span class="text-blue-600 font-medium">Atendimento</span>
                    </div>
                    <h1 class="text-3xl font-bold text-slate-900">
                        Atender Mesa
                        <span class="ml-2 bg-blue-600 text-white text-xl font-bold px-4 py-1 rounded-lg align-middle"><?php echo $id_mesa; ?></span>
                    </h1>
                </div>
                <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-slate-900 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Voltar
                </a>
            </header>

            <form id="atenderForm" action="atender_mesa.php?id=<?php echo $id_mesa; ?>" method="POST" class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                
                <div class="lg:col-span-1 space-y-6">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="bg-slate-900 p-5 text-white">
                            <h2 class="font-bold flex items-center gap-2">
                                <span class="material-icons text-blue-400">person</span>
                                Responsável
                            </h2>
                        </div>
                        <div class="p-6 space-y-4">
                            <div>
                                <label for="garcom" class="block text-xs font-bold text-slate-500 uppercase mb-2">Garçom</label>
                                <input type="text" id="garcom" name="garcom" value="<?php echo htmlspecialchars($Logado); ?>" required 
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                            </div>
                            <div>
                                <label for="cliente" class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome do Cliente</label>
                                <input type="text" id="cliente" name="cliente" placeholder="Identificação da mesa..." 
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                            </div>
                        </div>
                    </div>

                    <button type="submit" class="w-full flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 px-6 rounded-2xl shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all active:scale-[0.98]">
                        <span class="material-icons">check_circle</span>
                        Confirmar Pedido
                    </button>
                </div>

                <div class="lg:col-span-2">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-5 border-b border-slate-100 flex justify-between items-center">
                            <h2 class="text-lg font-bold text-slate-800">Cardápio Disponível</h2>
                            <span class="text-xs font-bold text-slate-400 uppercase tracking-widest">Estoque em Tempo Real</span>
                        </div>
                        
                        <div class="divide-y divide-slate-100 max-h-[600px] overflow-y-auto custom-scrollbar">
                            <?php if (!empty($produtos_disponiveis)): ?>
                                <?php foreach ($produtos_disponiveis as $produto): ?>
                                    <div class="product-row p-5 transition-colors hover:bg-slate-50/50" data-stock="<?php echo $produto['quantidade_em_estoque']; ?>">
                                        <div class="flex justify-between items-center">
                                            <div class="flex items-center gap-4">
                                                <div class="h-12 w-12 bg-slate-100 rounded-xl flex items-center justify-center text-slate-400">
                                                    <span class="material-icons">
                                                        <?php echo ($produto['nome_categoria'] == 'Bebidas') ? 'local_bar' : 'restaurant'; ?>
                                                    </span>
                                                </div>
                                                <div>
                                                    <h3 class="font-bold text-slate-900"><?php echo htmlspecialchars($produto['nomeProduto']); ?></h3>
                                                    <p class="text-blue-600 font-bold">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                                                </div>
                                            </div>

                                            <div class="flex items-center gap-3 bg-slate-100 p-1.5 rounded-xl border border-slate-200">
                                                <button type="button" class="quantity-change w-10 h-10 rounded-lg hover:bg-white hover:shadow-sm text-slate-600 flex items-center justify-center transition active:scale-90" data-action="decrement">
                                                    <span class="material-icons">remove</span>
                                                </button>
                                                <input type="number" name="produtos[<?php echo $produto['id']; ?>]" value="0" min="0" readonly 
                                                    class="quantity-input w-12 text-center font-bold text-slate-900 bg-transparent border-none focus:ring-0">
                                                <button type="button" class="quantity-change w-10 h-10 rounded-lg bg-blue-600 text-white shadow-md shadow-blue-100 flex items-center justify-center transition active:scale-90" data-action="increment">
                                                    <span class="material-icons">add</span>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="observation-wrapper mt-4 hidden animate-in slide-in-from-top-2">
                                            <div class="relative">
                                                <span class="absolute left-3 top-2.5 material-icons text-slate-400 text-sm">edit_note</span>
                                                <input type="text" name="observacoes[<?php echo $produto['id']; ?>]" placeholder="Observações para este item..." 
                                                    class="w-full text-sm pl-9 pr-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <div class="p-20 text-center">
                                    <span class="material-icons text-slate-300 text-6xl mb-4">inventory_2</span>
                                    <p class="text-slate-500 font-medium">Nenhum produto disponível no estoque.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </form>
        </main>
    </div>

    <script>
        const Toast = Swal.mixin({
            toast: true, position: 'top-end', showConfirmButton: false, timer: 2000,
        });

        // Lógica de Quantidade e Observações
        document.querySelectorAll('.quantity-change').forEach(button => {
            button.addEventListener('click', () => {
                const action = button.dataset.action;
                const row = button.closest('.product-row');
                const stockLimit = parseInt(row.dataset.stock);
                const input = row.querySelector('.quantity-input');
                let val = parseInt(input.value, 10);

                if (action === 'increment') {
                    if (val < stockLimit) val++;
                    else Toast.fire({ icon: 'error', title: 'Limite de estoque atingido!' });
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
                    obs.querySelector('input').value = ''; // Limpa a nota se a qtd for 0
                }
            });
        });

        // Validação de envio
        document.getElementById('atenderForm').addEventListener('submit', function(e) {
            const inputs = document.querySelectorAll('.quantity-input');
            let hasItem = false;
            inputs.forEach(i => { if(parseInt(i.value) > 0) hasItem = true; });

            if(!hasItem) {
                e.preventDefault();
                Swal.fire({
                    icon: 'warning',
                    title: 'Pedido Vazio',
                    text: 'Selecione ao menos um produto antes de confirmar.',
                    confirmButtonColor: '#2563eb'
                });
            }
        });
    </script>
</body>
</html>