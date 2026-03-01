<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];

// Queries de resumo
$query_total_itens = "SELECT SUM(quantidade_em_estoque) as total FROM produtos WHERE categoria_id != 5";
$result_total_itens = $con->query($query_total_itens);
$total_itens_estoque = $result_total_itens->fetch_assoc()['total'] ?? 0;

$query_baixo_estoque = "SELECT COUNT(id) as total FROM produtos WHERE quantidade_em_estoque <= 10 AND categoria_id != 5";
$result_baixo_estoque = $con->query($query_baixo_estoque);
$total_estoque_baixo = $result_baixo_estoque->fetch_assoc()['total'] ?? 0;
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Estoque - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.2.1/flowbite.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>

<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'estoque'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="mb-10">
                <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                    <span>Dashboard</span>
                    <span class="material-icons text-xs">chevron_right</span>
                    <span class="text-blue-600 font-medium">Gestão de Estoque</span>
                </div>
                <h1 class="text-3xl font-black text-slate-900 tracking-tight">Inventário & Cardápio</h1>
                <p class="text-slate-500">Controle de insumos, bebidas e pratos prontos em tempo real.</p>
            </header>

            <section class="grid grid-cols-1 md:grid-cols-2 gap-6 mb-10">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 flex items-center gap-5">
                    <div class="h-14 w-14 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center">
                        <span class="material-icons text-3xl">inventory_2</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Unidades em Estoque</p>
                        <p class="text-3xl font-black text-slate-900"><?php echo number_format($total_itens_estoque, 0, '', '.'); ?></p>
                    </div>
                </div>
                
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-6 flex items-center gap-5">
                    <div class="h-14 w-14 <?php echo $total_estoque_baixo > 0 ? 'bg-red-50 text-red-600' : 'bg-green-50 text-green-600'; ?> rounded-2xl flex items-center justify-center transition-colors">
                        <span class="material-icons text-3xl">warning_amber</span>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Alertas de Reposição</p>
                        <p class="text-3xl font-black text-slate-900"><?php echo $total_estoque_baixo; ?></p>
                    </div>
                </div>
            </section>

            <section class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                <header class="p-6 border-b border-slate-100 flex flex-wrap justify-between items-center gap-4 bg-slate-50/50">
                    <div>
                        <h3 class="text-lg font-bold text-slate-800">Catálogo de Itens</h3>
                        <p class="text-xs text-slate-500 font-medium">Lista completa de produtos e pratos cadastrados</p>
                    </div>
                    <div class="flex gap-3">
                        <a href="adicionar_prato.php" class="flex items-center gap-2 bg-slate-900 hover:bg-black text-white text-sm font-bold px-5 py-2.5 rounded-xl transition shadow-md active:scale-95">
                            <span class="material-icons text-sm">restaurant_menu</span>
                            Novo Prato
                        </a>
                        <a href="AdicionarEstoque.php" class="flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white text-sm font-bold px-5 py-2.5 rounded-xl transition shadow-md shadow-blue-100 active:scale-95">
                            <span class="material-icons text-sm">add</span>
                            Novo Produto
                        </a>
                    </div>
                </header>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm text-left text-slate-500">
                        <thead class="text-[10px] text-slate-400 uppercase bg-white border-b border-slate-100">
                            <tr>
                                <th scope="col" class="px-6 py-4 font-black">Item</th>
                                <th scope="col" class="px-6 py-4 font-black">Categoria</th>
                                <th scope="col" class="px-6 py-4 font-black text-center">Saldo</th>
                                <th scope="col" class="px-6 py-4 font-black">Venda (R$)</th>
                                <th scope="col" class="px-6 py-4 font-black">Status</th>
                                <th scope="col" class="px-6 py-4 font-black text-right">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php
                            $sql_lista = "
                                SELECT p.id, p.nomeProduto, c.nome as categoria_nome, p.quantidade_em_estoque, p.preco 
                                FROM produtos p
                                LEFT JOIN categoria c ON p.categoria_id = c.ID_CategoriaProd
                                ORDER BY c.nome, p.nomeProduto ASC
                            ";
                            $resultado_lista = $con->query($sql_lista);

                            if ($resultado_lista->num_rows > 0) {
                                while ($produto = $resultado_lista->fetch_assoc()) {
                                    $is_prato = ($produto['categoria_nome'] === 'Pratos');
                                    $quantidade = $produto['quantidade_em_estoque'];
                                    
                                    // Lógica de Status
                                    $status_texto = 'Disponível';
                                    $status_dot = 'bg-green-500';
                                    $status_bg = 'bg-green-50 text-green-700';

                                    if (!$is_prato) {
                                        if ($quantidade == 0) {
                                            $status_texto = 'Esgotado';
                                            $status_dot = 'bg-red-500';
                                            $status_bg = 'bg-red-50 text-red-700';
                                        } elseif ($quantidade <= 10) {
                                            $status_texto = 'Crítico';
                                            $status_dot = 'bg-amber-500';
                                            $status_bg = 'bg-amber-50 text-amber-700';
                                        }
                                    }
                                    ?>
                                    <tr class="bg-white hover:bg-slate-50 transition-colors group">
                                        <td class="px-6 py-4">
                                            <div class="flex items-center gap-3">
                                                <div class="h-9 w-9 rounded-lg bg-slate-100 flex items-center justify-center text-slate-400 group-hover:bg-blue-100 group-hover:text-blue-600 transition-colors">
                                                    <span class="material-icons text-xl"><?php echo $is_prato ? 'restaurant' : 'shopping_basket'; ?></span>
                                                </div>
                                                <span class="font-bold text-slate-800"><?php echo htmlspecialchars($produto['nomeProduto']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="px-2 py-1 bg-slate-100 text-slate-600 rounded text-[10px] font-bold uppercase"><?php echo htmlspecialchars($produto['categoria_nome'] ?? 'Geral'); ?></span>
                                        </td>
                                        <td class="px-6 py-4 text-center">
                                            <?php if($is_prato): ?>
                                                <span class="text-slate-300 material-icons" title="Pratos dependem de ingredientes">♾️</span>
                                            <?php else: ?>
                                                <span class="font-black text-slate-700"><?php echo $quantidade; ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="px-6 py-4 font-bold text-slate-900">
                                            R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?>
                                        </td>
                                        <td class="px-6 py-4">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[10px] font-black uppercase <?php echo $status_bg; ?>">
                                                <span class="w-1.5 h-1.5 rounded-full <?php echo $status_dot; ?>"></span>
                                                <?php echo $status_texto; ?>
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <div class="flex justify-end gap-1">
                                                <a href="editar_produto.php?id=<?php echo $produto['id']; ?>" class="p-2 text-slate-400 hover:text-blue-600 hover:bg-blue-50 rounded-lg transition" title="Editar">
                                                    <span class="material-icons text-lg">edit</span>
                                                </a>
                                                <button onclick="confirmDelete(<?php echo $produto['id']; ?>)" class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition" title="Excluir">
                                                    <span class="material-icons text-lg">delete_outline</span>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="6" class="px-6 py-12 text-center">
                                        <div class="flex flex-col items-center">
                                            <span class="material-icons text-5xl text-slate-200 mb-2">inventory</span>
                                            <p class="text-slate-400 font-medium">Nenhum item encontrado no inventário.</p>
                                        </div>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <script>
        function confirmDelete(id) {
            Swal.fire({
                title: 'Remover Item?',
                text: "Esta ação excluirá o produto permanentemente do Pro Order.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Sim, excluir',
                cancelButtonText: 'Cancelar',
                reverseButtons: true,
                customClass: {
                    confirmButton: 'bg-red-600 text-white font-bold py-2 px-6 rounded-xl hover:bg-red-700 ml-3',
                    cancelButton: 'bg-slate-200 text-slate-600 font-bold py-2 px-6 rounded-xl hover:bg-slate-300'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) { window.location.href = 'ExcluirProduto.php?id=' + id; }
            });
        }

        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('edicao') === 'sucesso') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Registro atualizado!', showConfirmButton: false, timer: 3000 });
        } else if (urlParams.get('prato_adicionado') === 'sucesso') {
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Novo prato no cardápio!', showConfirmButton: false, timer: 3000 });
        }
    </script>
</body>
</html>