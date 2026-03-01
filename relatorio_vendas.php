<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];
$usuario_id = (int) $_SESSION['id'];

// --- CONSULTAS PARA O RELATÓRIO DO DIA ---
$faturamento_dia = $con->query("SELECT SUM(valor) as total FROM vendas WHERE DATE(data) = CURDATE()")->fetch_assoc()['total'] ?? 0;

$sql_vendas_dia = "
        SELECT v.id, v.data, v.valor, u.nome as nome_usuario 
        FROM vendas v
        JOIN usuarios u ON v.usuario_id = u.id
        WHERE DATE(v.data) = CURDATE()
        ORDER BY v.data DESC
    ";
$resultado_vendas = $con->query($sql_vendas_dia);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Relatório de Vendas - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .linha-clicavel { transition: all 0.2s; }
        .linha-clicavel:hover { background-color: #f1f5f9 !important; transform: scale(1.002); }
    </style>
</head>

<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'vendas'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="mb-10 flex justify-between items-end">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                        <span>Gestão Financeira</span>
                        <span class="material-icons text-xs">chevron_right</span>
                        <span class="text-blue-600 font-medium">Relatório Diário</span>
                    </div>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight">Fechamento de Caixa</h1>
                    <p class="text-slate-500">Listagem detalhada de todas as operações realizadas em <?php echo date('d/m/Y'); ?>.</p>
                </div>
                <div class="bg-blue-600 text-white px-6 py-3 rounded-2xl shadow-lg shadow-blue-900/20 flex flex-col items-end">
                    <span class="text-[10px] font-black uppercase tracking-widest opacity-80">Total Acumulado</span>
                    <span class="text-2xl font-black">R$ <?php echo number_format($faturamento_dia, 2, ',', '.'); ?></span>
                </div>
            </header>

            <section class="bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
                <header class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                    <div class="flex items-center gap-3">
                        <div class="h-10 w-10 bg-slate-900 rounded-xl flex items-center justify-center text-white">
                            <span class="material-icons">receipt_long</span>
                        </div>
                        <h3 class="font-bold text-slate-800 uppercase tracking-wider text-sm">Registros de Venda</h3>
                    </div>
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-widest italic">Clique em uma linha para ver os itens</span>
                </header>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm text-left">
                        <thead class="text-[10px] text-slate-400 uppercase bg-white border-b border-slate-100">
                            <tr>
                                <th scope="col" class="px-8 py-5 font-black">Identificador</th>
                                <th scope="col" class="px-8 py-5 font-black text-center">Horário</th>
                                <th scope="col" class="px-8 py-5 font-black">Operador</th>
                                <th scope="col" class="px-8 py-5 font-black text-right">Valor Final</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php
                            if ($resultado_vendas && $resultado_vendas->num_rows > 0) {
                                while ($venda = $resultado_vendas->fetch_assoc()) {
                                    $horario = date('H:i', strtotime($venda['data']));
                                    ?>
                                    <tr class="bg-white linha-clicavel cursor-pointer" onclick="mostrarItens(<?php echo $venda['id']; ?>)">
                                        <td class="px-8 py-5">
                                            <span class="font-black text-slate-900">#<?php echo str_pad($venda['id'], 5, '0', STR_PAD_LEFT); ?></span>
                                        </td>
                                        <td class="px-8 py-5 text-center">
                                            <span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg font-bold text-xs">
                                                <?php echo $horario; ?>
                                            </span>
                                        </td>
                                        <td class="px-8 py-5">
                                            <div class="flex items-center gap-2">
                                                <div class="w-6 h-6 rounded-full bg-blue-50 flex items-center justify-center text-blue-600">
                                                    <span class="material-icons text-xs">person</span>
                                                </div>
                                                <span class="font-bold text-slate-700"><?php echo htmlspecialchars($venda['nome_usuario']); ?></span>
                                            </div>
                                        </td>
                                        <td class="px-8 py-5 text-right">
                                            <span class="font-black text-slate-900 text-base">R$ <?php echo number_format($venda['valor'], 2, ',', '.'); ?></span>
                                        </td>
                                    </tr>
                                <?php }
                            } else { ?>
                                <tr>
                                    <td colspan="4" class="px-8 py-20 text-center text-slate-400 font-medium italic">
                                        Nenhuma venda processada nesta data.
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-8 bg-[#0f172a] text-white flex justify-between items-center border-t border-slate-800">
                    <div class="flex items-center gap-3">
                        <span class="material-icons text-blue-400">payments</span>
                        <span class="font-black text-sm uppercase tracking-[0.3em]">Resumo de Caixa</span>
                    </div>
                    <div class="text-right">
                        <p class="text-[10px] font-bold text-blue-400 uppercase mb-1">Faturamento Bruto</p>
                        <p class="text-3xl font-black tracking-tighter">R$ <?php echo number_format($faturamento_dia, 2, ',', '.'); ?></p>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        async function mostrarItens(vendaId) {
            Swal.fire({
                title: 'Processando...',
                didOpen: () => { Swal.showLoading() },
                allowOutsideClick: false,
                customClass: { popup: 'rounded-3xl' }
            });

            try {
                const response = await fetch(`api_get_itens_venda.php?venda_id=${vendaId}`);
                const data = await response.json();
                if (data.erro) throw new Error(data.erro);

                let htmlItens = '<div class="divide-y divide-slate-100 text-left max-h-60 overflow-y-auto custom-scrollbar pr-2">';
                data.itens.forEach(item => {
                    htmlItens += `
                        <div class="py-3 flex justify-between items-center">
                            <div>
                                <span class="font-bold text-slate-900 block">${item.quantidade}x ${item.nome}</span>
                                <span class="text-[10px] font-bold text-slate-400 uppercase">Unitário: R$ ${item.subtotal / item.quantidade}</span>
                            </div>
                            <span class="font-black text-slate-800">R$ ${item.subtotal}</span>
                        </div>`;
                });
                htmlItens += '</div>';

                Swal.fire({
                    title: `Venda #${vendaId.toString().padStart(5, '0')}`,
                    html: `
                        <div class="mt-4">
                            ${htmlItens}
                            <div class="mt-6 p-4 bg-slate-900 rounded-2xl flex justify-between items-center">
                                <span class="text-[10px] font-black text-blue-400 uppercase tracking-widest">Total Líquido</span>
                                <span class="text-xl font-black text-white">R$ ${data.total}</span>
                            </div>
                        </div>`,
                    showConfirmButton: true,
                    confirmButtonText: 'Fechar',
                    confirmButtonColor: '#2563eb',
                    customClass: { popup: 'rounded-[2rem]', confirmButton: 'rounded-xl px-10 font-bold uppercase text-xs tracking-widest' }
                });

            } catch (error) {
                Swal.fire({ icon: 'error', title: 'Erro!', text: 'Não foi possível carregar os itens.', confirmButtonColor: '#2563eb' });
            }
        }
    </script>
</body>
</html>