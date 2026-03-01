<?php
session_start();
$Logado = $_SESSION['Nome'];
include 'Bd.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) { header('Location: garcom_mesas.php?erro=mesainvalida'); exit(); }
$id_mesa = (int)$_GET['id'];

// Lógica de salvamento mantida integralmente
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $garcom = $_POST['garcom'];
    $cliente = $_POST['cliente'];
    $produtos_selecionados = $_POST['produtos'] ?? [];
    $observacoes = $_POST['observacoes'] ?? []; 
    
    $con->begin_transaction();
    try {
        $sql_update_mesa = "UPDATE mesa SET garcom_mesa = ?, nome_cliente = ?, status_mesa = 0 WHERE id_mesa = ?";
        $stmt_mesa = $con->prepare($sql_update_mesa);
        $stmt_mesa->bind_param("ssi", $garcom, $cliente, $id_mesa);
        $stmt_mesa->execute();
        
        $stmt_estoque = $con->prepare("UPDATE produtos SET quantidade_em_estoque = quantidade_em_estoque - ? WHERE id = ?");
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
        header('Location: garcom_mesas.php?atendimento=sucesso');
        exit();
    } catch (Exception $e) {
        $con->rollback();
        header('Location: atender_mesa_mobile.php?id=' . $id_mesa . '&erro=salvar');
        exit();
    }
}

$sql_produtos = "
    SELECT p.id, p.nomeProduto, p.preco, p.quantidade_em_estoque, c.nome as nome_categoria
    FROM produtos p
    LEFT JOIN categoria c ON p.categoria_id = c.ID_CategoriaProd
    WHERE p.quantidade_em_estoque > 0 
    ORDER BY p.nomeProduto ASC
";
$resultado_produtos = $con->query($sql_produtos);
$produtos = [];
if ($resultado_produtos->num_rows > 0) {
    while($row = $resultado_produtos->fetch_assoc()) {
        $produtos[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no">
    <title>Atender Mesa <?php echo $id_mesa; ?> - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; -webkit-tap-highlight-color: transparent; } 
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        .product-card.active { border-color: #2563eb; background-color: #eff6ff; }
    </style>
</head>
<body class="bg-slate-50 pb-24"> <main class="max-w-xl mx-auto min-h-screen">
        
        <header class="bg-[#0f172a] text-white p-6 sticky top-0 z-50 shadow-lg">
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <a href="garcom_mesas.php" class="p-2 hover:bg-slate-800 rounded-full transition">
                        <span class="material-icons">arrow_back</span>
                    </a>
                    <div>
                        <h1 class="text-xl font-bold flex items-center gap-2">
                            Mesa <span class="bg-blue-600 px-3 py-0.5 rounded-lg"><?php echo $id_mesa; ?></span>
                        </h1>
                        <p class="text-slate-400 text-xs uppercase tracking-widest font-semibold">Novo Atendimento</p>
                    </div>
                </div>
                <div class="h-10 w-10 bg-slate-800 rounded-full flex items-center justify-center border border-slate-700">
                    <span class="material-icons text-blue-400">person</span>
                </div>
            </div>
        </header>

        <form id="atenderForm" action="atender_mesa_mobile.php?id=<?php echo $id_mesa; ?>" method="POST" class="p-4 space-y-4">
            
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 space-y-4">
                <div class="flex items-center gap-2 mb-2">
                    <span class="material-icons text-blue-600 text-sm">badge</span>
                    <h2 class="text-xs font-bold text-slate-500 uppercase">Informações</h2>
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Garçom Responsável</label>
                    <input type="text" name="garcom" value="<?php echo htmlspecialchars($Logado); ?>" required 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-4 focus:ring-blue-50 outline-none transition">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-2">Nome do Cliente <span class="text-slate-400 font-normal">(Opcional)</span></label>
                    <input type="text" name="cliente" placeholder="Para facilitar a entrega" 
                        class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:ring-4 focus:ring-blue-50 outline-none transition">
                </div>
            </div>

            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                    <h2 class="font-bold text-slate-800 flex items-center gap-2">
                        <span class="material-icons text-blue-600">restaurant_menu</span>
                        Cardápio Disponível
                    </h2>
                    <span class="text-[10px] bg-slate-100 text-slate-500 px-2 py-1 rounded font-bold uppercase">Estoque Ativo</span>
                </div>

                <div class="divide-y divide-slate-100">
                    <?php if (!empty($produtos)): ?>
                        <?php foreach ($produtos as $produto): ?>
                        <div class="product-row p-5 transition-colors" data-stock="<?php echo $produto['quantidade_em_estoque']; ?>">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <div class="flex items-center gap-2 mb-1">
                                        <h3 class="font-bold text-slate-900"><?php echo htmlspecialchars($produto['nomeProduto']); ?></h3>
                                        <?php if (isset($produto['nome_categoria']) && $produto['nome_categoria'] === 'Pratos'): ?>
                                            <span class="text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-bold">COZINHA</span>
                                        <?php endif; ?>
                                    </div>
                                    <p class="text-blue-600 font-bold text-sm">R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></p>
                                </div>
                                
                                <div class="flex items-center bg-slate-100 rounded-xl p-1 border border-slate-200">
                                    <button type="button" class="quantity-change w-10 h-10 rounded-lg hover:bg-white hover:shadow-sm text-slate-600 flex items-center justify-center transition active:scale-90" data-action="decrement">
                                        <span class="material-icons">remove</span>
                                    </button>
                                    <input type="number" name="produtos[<?php echo $produto['id']; ?>]" value="0" min="0" readonly 
                                        class="quantity-input w-10 text-center font-bold text-slate-900 bg-transparent border-none focus:ring-0">
                                    <button type="button" class="quantity-change w-10 h-10 rounded-lg bg-blue-600 text-white shadow-md shadow-blue-100 flex items-center justify-center transition active:scale-90" data-action="increment">
                                        <span class="material-icons">add</span>
                                    </button>
                                </div>
                            </div>
                            
                            <div class="observation-wrapper mt-4 hidden animate-in slide-in-from-top-2 duration-200">
                                <div class="relative">
                                    <span class="absolute left-3 top-2.5 material-icons text-slate-400 text-sm">edit_note</span>
                                    <input type="text" name="observacoes[<?php echo $produto['id']; ?>]" placeholder="Observações (ex: mal passado, sem gelo...)" 
                                        class="w-full text-xs pl-9 pr-3 py-2.5 rounded-lg border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition">
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="p-10 text-center">
                            <span class="material-icons text-slate-300 text-5xl mb-2">inventory_2</span>
                            <p class="text-slate-500 text-sm">Nenhum produto em estoque.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="fixed bottom-0 left-0 right-0 p-4 bg-white/80 backdrop-blur-md border-t border-slate-200 z-50">
                <button type="submit" class="w-full max-w-xl mx-auto flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 rounded-2xl shadow-xl shadow-blue-200 active:scale-[0.98] transition-all">
                    <span class="material-icons">check_circle</span>
                    LANÇAR PEDIDO NA MESA
                </button>
            </div>
        </form>
    </main>

    <script>
    const Toast = Swal.mixin({
        toast: true, position: 'top-end', showConfirmButton: false, timer: 2000,
    });

    // Validação antes de enviar
    document.getElementById('atenderForm').addEventListener('submit', function(event) {
        const produtos = document.querySelectorAll('.quantity-input');
        let algumSelecionado = false;
        produtos.forEach(p => { if (parseInt(p.value) > 0) algumSelecionado = true; });
        
        if (!algumSelecionado) {
            event.preventDefault();
            Swal.fire({
                icon: 'warning', 
                title: 'Pedido Vazio',
                text: 'Selecione ao menos um item para a mesa.',
                confirmButtonColor: '#2563eb'
            });
        }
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
                else Toast.fire({ icon: 'error', title: 'Limite de estoque!' });
            } else if (action === 'decrement' && val > 0) {
                val--;
            }
            
            input.value = val;

            // Mostrar/Ocultar observação e trocar estilo da linha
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