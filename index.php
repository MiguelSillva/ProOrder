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

    $filtro = $_GET['filtro'] ?? 'todas';
    $pagina_atual_num = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
    if ($pagina_atual_num < 1) { $pagina_atual_num = 1; }

    $whereClause = "";
    if ($filtro === 'atendidas') {
        $whereClause = " WHERE status_mesa = 0";
    } elseif ($filtro === 'livres') {
        $whereClause = " WHERE status_mesa = 1";
    }

    $sql_total_mesas = "SELECT COUNT(*) FROM mesa" . $whereClause;
    $resultado_total_mesas = $con->query($sql_total_mesas);
    $total_mesas = $resultado_total_mesas->fetch_row()[0];

    $limite_por_pagina = 10;
    $total_paginas = ceil($total_mesas / $limite_por_pagina);
    if ($total_paginas > 0 && $pagina_atual_num > $total_paginas) { $pagina_atual_num = $total_paginas; }
    $offset = ($pagina_atual_num - 1) * $limite_por_pagina;

    $total_de_pedidos = $con->query("SELECT COUNT(*) as total FROM vendas")->fetch_assoc()['total'] ?? 0;
    $pedidos_atendidos_agora = $con->query("SELECT COUNT(*) as total FROM mesa WHERE status_mesa = 0")->fetch_assoc()['total'] ?? 0;
    $faturamento_dia = $con->query("SELECT SUM(valor) as total FROM vendas WHERE DATE(data) = CURDATE()")->fetch_assoc()['total'] ?? 0;
?> 
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Gestão de Mesas - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.2.1/flowbite.min.css" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .custom-scrollbar::-webkit-scrollbar { width: 6px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        /* Garantia de alinhamento do botão */
        #btnMesa { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'mesas'; 
            include 'sidebar.php'; 
        ?>

    <main class="ml-72 p-8 w-full min-h-screen">
        <header class="mb-10">
            <h1 class="text-3xl font-black text-slate-900 tracking-tight">Controle de Mesas</h1>
            <p class="text-slate-500 font-medium">Olá, <span class="text-blue-600 font-bold"><?php echo htmlspecialchars($Logado); ?></span>. Gerencie o fluxo do seu salão em tempo real.</p>
        </header>
        
        <section class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex items-center gap-5">
                <div class="h-14 w-14 bg-slate-100 text-slate-600 rounded-2xl flex items-center justify-center">
                    <span class="material-icons text-3xl">history</span>
                </div>
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Total Histórico</p>
                    <p class="text-2xl font-black text-slate-900"><?php echo htmlspecialchars($total_de_pedidos); ?></p>
                </div>
            </div>

            <div class="bg-[#0f172a] rounded-3xl shadow-xl p-6 flex items-center gap-5 text-white">
                <div class="h-14 w-14 bg-blue-600 text-white rounded-2xl flex items-center justify-center shadow-lg shadow-blue-900/40">
                    <span class="material-icons text-3xl">payments</span>
                </div>
                <div>
                    <p class="text-[10px] font-black text-blue-400 uppercase tracking-widest">Faturamento Hoje</p>
                    <p class="text-2xl font-black">R$ <?php echo number_format($faturamento_dia, 2, ',', '.'); ?></p>
                </div>
            </div>

            <div class="bg-white rounded-3xl shadow-sm border border-slate-200 p-6 flex items-center gap-5">
                <div class="h-14 w-14 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center">
                    <span class="material-icons text-3xl">grid_view</span>
                </div>
                <div>
                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-widest">Ocupação Atual</p>
                    <p class="text-2xl font-black text-slate-900"><?php echo htmlspecialchars($pedidos_atendidos_agora); ?></p>
                </div>
            </div>
        </section>

        <section class="bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
            <header class="p-8 border-b border-slate-100 flex flex-wrap justify-between items-center gap-6 bg-slate-50/50">
                <div class="flex-1 min-w-[200px]">
                    <h3 class="text-xl font-extrabold text-slate-800 tracking-tight">Mapa do Salão</h3>
                    <p class="text-xs text-slate-500 font-bold uppercase tracking-widest mt-1">Status e Comandas</p>
                </div>
                
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex bg-slate-200/60 p-1 rounded-xl border border-slate-200">
                        <button onclick="mudarFiltro('todas')" class="px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all <?php echo ($filtro === 'todas') ? 'bg-white shadow-sm text-blue-600' : 'text-slate-500 hover:text-slate-800'; ?>">Todas</button>
                        <button onclick="mudarFiltro('livres')" class="px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all <?php echo ($filtro === 'livres') ? 'bg-white shadow-sm text-blue-600' : 'text-slate-500 hover:text-slate-800'; ?>">Livres</button>
                        <button onclick="mudarFiltro('atendidas')" class="px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all <?php echo ($filtro === 'atendidas') ? 'bg-white shadow-sm text-blue-600' : 'text-slate-500 hover:text-slate-800'; ?>">Atendidas</button>
                    </div>
                    
                    <button id="btnMesa" type="button" class="bg-blue-600 hover:bg-blue-700 text-white font-black text-[10px] uppercase tracking-widest px-6 py-3 rounded-xl shadow-lg shadow-blue-100 transition-all active:scale-95 flex items-center gap-2">
                        <span class="material-icons text-sm">add</span> 
                        <span>Adicionar Mesa</span>
                    </button>
                </div>
            </header>
            
            <div class="relative overflow-x-auto">
                <table class="w-full text-sm text-left">
                    <thead class="text-[10px] text-slate-400 uppercase bg-white border-b border-slate-100">
                        <tr>
                            <th scope="col" class="px-8 py-5 font-black">Nº Mesa</th>
                            <th scope="col" class="px-8 py-5 font-black">Atendente</th>
                            <th scope="col" class="px-8 py-5 font-black">Cliente / Identificação</th>
                            <th scope="col" class="px-8 py-5 font-black">Status</th>
                            <th scope="col" class="px-8 py-5 font-black text-center">Gestão</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                    <?php
                        $sql = "SELECT id_mesa, garcom_mesa, n_pedido, nome_cliente, status_mesa FROM mesa" . $whereClause . " ORDER BY id_mesa ASC LIMIT ? OFFSET ?";
                        $stmt = $con->prepare($sql);
                        $stmt->bind_param("ii", $limite_por_pagina, $offset);
                        $stmt->execute();
                        $resultado = $stmt->get_result();

                        if ($resultado->num_rows > 0) {
                            while ($mesa = $resultado->fetch_assoc()) {
                                $isLivre = ($mesa['status_mesa'] == 1);
                                $status_texto = $isLivre ? 'Livre' : 'Atendida';
                                $status_bg = $isLivre ? 'bg-emerald-50 text-emerald-700' : 'bg-blue-50 text-blue-700';
                                $status_dot = $isLivre ? 'bg-emerald-500' : 'bg-blue-500 animate-pulse';
                                ?>
                                <tr class="bg-white hover:bg-slate-50/80 transition-colors group">
                                    <td class="px-8 py-4 font-black text-xl text-slate-900"><?php echo str_pad($mesa['id_mesa'], 2, '0', STR_PAD_LEFT); ?></td>
                                    <td class="px-8 py-4 font-bold text-slate-700"><?php echo htmlspecialchars($mesa['garcom_mesa'] ?? '—'); ?></td>
                                    <td class="px-8 py-4 font-medium text-slate-500 italic"><?php echo htmlspecialchars($mesa['nome_cliente'] ?? '—'); ?></td>
                                    <td class="px-8 py-4">
                                        <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-[10px] font-black uppercase <?php echo $status_bg; ?>">
                                            <span class="w-1.5 h-1.5 rounded-full <?php echo $status_dot; ?>"></span>
                                            <?php echo $status_texto; ?>
                                        </span>
                                    </td>
                                    <td class="px-8 py-4">
                                        <div class="flex justify-center items-center gap-2">
                                            <?php if (!$isLivre): ?> 
                                                <a href="ver_conta.php?id=<?php echo $mesa['id_mesa']; ?>" class="p-2 text-blue-600 hover:bg-blue-50 rounded-xl" title="Fechar Conta"><span class="material-symbols-outlined">payments</span></a>
                                                <a href="editar_mesa.php?id=<?php echo $mesa['id_mesa']; ?>" class="p-2 text-slate-400 hover:text-slate-900 hover:bg-slate-100 rounded-xl" title="Editar"><span class="material-symbols-outlined">edit_note</span></a>
                                            <?php else: ?>
                                                <a href="atender_mesa.php?id=<?php echo $mesa['id_mesa']; ?>" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-xl" title="Abrir Mesa"><span class="material-symbols-outlined">add_shopping_cart</span></a>
                                            <?php endif; ?>
                                            <a href="excluir_mesa.php?id=<?php echo $mesa['id_mesa']; ?>" class="btn-excluir p-2 text-slate-300 hover:text-red-600 hover:bg-red-50 rounded-xl" title="Excluir"><span class="material-symbols-outlined">delete_sweep</span></a>
                                        </div>
                                    </td>
                                </tr>
                            <?php }
                        } else { ?>
                            <tr><td colspan="5" class="px-8 py-20 text-center text-slate-400">Nenhuma mesa encontrada.</td></tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>

            <?php if ($total_paginas > 1): ?>
            <nav class="p-6 bg-slate-50/50 border-t border-slate-100 flex justify-center gap-1">
                <?php for ($i = 1; $i <= $total_paginas; $i++): ?>
                    <a href="index.php?filtro=<?php echo $filtro; ?>&pagina=<?php echo $i; ?>" 
                       class="w-10 h-10 flex items-center justify-center rounded-xl font-bold text-xs <?php echo ($i == $pagina_atual_num) ? 'bg-blue-600 text-white' : 'bg-white border text-slate-500 hover:bg-slate-100'; ?>">
                        <?php echo $i; ?>
                    </a>
                <?php endfor; ?>
            </nav>
            <?php endif; ?>
        </section>
    </main>

    <script>
        function mudarFiltro(tipo) { window.location.href = `index.php?filtro=${tipo}`; }

        document.addEventListener('DOMContentLoaded', function () {
            // Lógica do botão Adicionar Mesa Corrigida
            const btnMesa = document.getElementById('btnMesa');
            btnMesa.addEventListener('click', async () => {
                const { value: num } = await Swal.fire({
                    title: 'Adicionar Nova Mesa',
                    input: 'number',
                    inputLabel: 'Qual o número da mesa?',
                    inputPlaceholder: 'Ex: 10',
                    confirmButtonText: 'Cadastrar',
                    confirmButtonColor: '#2563eb',
                    showCancelButton: true,
                    cancelButtonText: 'Cancelar',
                    inputValidator: (v) => { if(!v || v <= 0) return 'Digite um número válido!'; }
                });
                if(num) window.location.href = `adicionar_mesa.php?numero=${num}`;
            });

            // Confirmação de exclusão
            document.querySelectorAll('.btn-excluir').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    const url = this.href;
                    Swal.fire({
                        title: 'Excluir Mesa?',
                        text: 'Esta ação não poderá ser desfeita.',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Excluir',
                        confirmButtonColor: '#ef4444'
                    }).then((r) => { if(r.isConfirmed) window.location.href = url; });
                });
            });

            // Toast de sucesso
            const urlParams = new URLSearchParams(window.location.search);
            if(urlParams.get('adicao') === 'sucesso') {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Mesa cadastrada!', showConfirmButton: false, timer: 3000 });
            }
            if(window.history.replaceState) window.history.replaceState(null, null, window.location.pathname);
        });
    </script>
</body>
</html>