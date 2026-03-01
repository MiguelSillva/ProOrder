<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Mesas - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; -webkit-tap-highlight-color: transparent; }
        .filter-btn.active { background-color: #2563eb; color: white; box-shadow: 0 4px 6px -1px rgba(37, 99, 235, 0.2); }
        .card-mesa { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50 pb-24">

    <header class="bg-[#0f172a] text-white p-6 sticky top-0 z-50 shadow-xl">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img alt="Pro Order" height="38" src="imagens/logo-pro-order.png" width="38" class="rounded-lg shadow-lg border border-slate-700"/>
                <div>
                    <h1 class="font-black text-lg leading-none uppercase tracking-tighter">Mesas</h1>
                    <span id="datetime-indicator" class="text-blue-400 text-[10px] font-bold uppercase tracking-widest">Sincronizando...</span>
                </div>
            </div>
            <div class="flex items-center gap-4">
                <div class="text-right border-r border-slate-700 pr-4 hidden xs:block">
                    <p class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Garçom</p>
                    <p class="text-sm font-bold"><?php echo htmlspecialchars($Logado); ?></p>
                </div>
                <a href="logout_mobile.php" class="text-red-400 hover:text-red-300">
                    <span class="material-icons">logout</span>
                </a>
            </div>
        </div>
    </header>

    <div class="p-4 sticky top-[84px] z-40 bg-slate-50/90 backdrop-blur-md space-y-3">
        <div class="relative">
            <span class="absolute left-4 top-1/2 -translate-y-1/2 material-icons text-slate-400 text-sm">search</span>
            <input type="search" id="searchInput" placeholder="Nº da Mesa..." 
                class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-2xl text-sm focus:ring-4 focus:ring-blue-50 focus:border-blue-500 outline-none transition-all shadow-sm">
        </div>
        
        <div class="flex bg-slate-200/50 p-1 rounded-2xl border border-slate-200/60">
            <button data-filter="all" class="filter-btn active flex-1 text-[10px] font-black uppercase tracking-widest py-2.5 rounded-xl transition-all">Todas</button>
            <button data-filter="free" class="filter-btn flex-1 text-[10px] font-black uppercase tracking-widest py-2.5 rounded-xl transition-all">Livres</button>
            <button data-filter="busy" class="filter-btn flex-1 text-[10px] font-black uppercase tracking-widest py-2.5 rounded-xl transition-all">Ocupadas</button>
        </div>
    </div>

    <main class="p-4 max-w-7xl mx-auto">
        <div id="grid-mesas" class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-4">
            <div class="col-span-full py-20 text-center text-slate-300 animate-pulse">
                <span class="material-icons text-5xl">sync</span>
                <p class="text-xs font-bold uppercase tracking-widest mt-2">Carregando Mesas...</p>
            </div>
        </div>
        <div id="empty-state" class="hidden py-20 text-center">
            <div class="bg-slate-100 h-20 w-20 rounded-full flex items-center justify-center mx-auto mb-4">
                <span class="material-icons text-slate-300 text-4xl">search_off</span>
            </div>
            <h3 class="font-bold text-slate-800">Nenhuma mesa encontrada</h3>
            <p class="text-xs text-slate-500 mt-1">Tente mudar o filtro ou busca.</p>
        </div>
    </main>

    <button id="btnAddMesa" title="Nova Mesa" class="fixed bottom-6 right-6 bg-blue-600 text-white w-16 h-16 rounded-2xl shadow-2xl shadow-blue-300 flex items-center justify-center active:scale-90 transition-all z-50">
        <span class="material-icons text-3xl">add</span>
    </button>

    <div id="resumoModal" class="hidden fixed inset-0 bg-[#0f172a]/95 backdrop-blur-md flex items-end sm:items-center justify-center p-0 sm:p-4 z-[100]">
        <div id="modal-panel" class="bg-white rounded-t-[40px] sm:rounded-3xl shadow-2xl w-full max-w-lg max-h-[92vh] flex flex-col transform transition-all duration-300 translate-y-full">
            <header class="p-8 pb-4">
                <div class="flex justify-between items-start">
                    <div>
                        <span class="text-[10px] font-black text-blue-600 uppercase tracking-[0.2em] mb-1 block">Fechamento</span>
                        <h2 class="text-2xl font-black text-slate-900 leading-none">Resumo Mesa <span id="modalMesaId" class="text-blue-600"></span></h2>
                    </div>
                    <button onclick="fecharModalResumo()" class="bg-slate-100 p-2 rounded-full text-slate-400">
                        <span class="material-icons">close</span>
                    </button>
                </div>
            </header>
            
            <div id="modalContent" class="px-8 pb-8 overflow-y-auto custom-scrollbar flex-grow">
                </div>
        </div>
    </div>

    <script>
    let allMesas = [];
    let currentFilter = 'all';
    let currentSearch = '';
    const grid = document.getElementById('grid-mesas');
    const emptyState = document.getElementById('empty-state');
    const resumoModal = document.getElementById('resumoModal');
    const modalPanel = document.getElementById('modal-panel');
    const modalContent = document.getElementById('modalContent');
    const modalMesaId = document.getElementById('modalMesaId');

    async function abrirModalResumo(mesaId) {
        modalMesaId.textContent = mesaId;
        resumoModal.classList.remove('hidden');
        setTimeout(() => modalPanel.classList.remove('translate-y-full'), 10);
        
        modalContent.innerHTML = `
            <div class="flex flex-col items-center justify-center py-20 text-slate-300">
                <div class="w-10 h-10 border-4 border-blue-600 border-t-transparent rounded-full animate-spin"></div>
                <p class="text-[10px] font-bold uppercase tracking-widest mt-4">Calculando Totais...</p>
            </div>`;

        try {
            const response = await fetch(`api_resumo_mesa.php?id=${mesaId}`);
            const data = await response.json();
            if (data.erro) throw new Error(data.erro);

            let produtosHTML = data.produtos.map(p => `
                <div class="flex justify-between items-center py-4 border-b border-slate-50 last:border-0">
                    <div>
                        <span class="font-bold text-slate-900 block">${p.quantidade}x ${p.nome}</span>
                        <span class="text-[10px] font-bold text-slate-400 uppercase">R$ ${p.preco_unitario} un.</span>
                    </div>
                    <span class="font-black text-slate-900 text-sm">R$ ${p.subtotal}</span>
                </div>`).join('') || '<p class="text-center py-10 text-slate-400 italic">Nenhum item consumido.</p>';

            modalContent.innerHTML = `
                <div class="space-y-6">
                    <div class="grid grid-cols-2 gap-4 bg-slate-50 p-4 rounded-2xl border border-slate-100">
                        <div>
                            <span class="text-[9px] font-black text-slate-400 uppercase block mb-1">Atendimento</span>
                            <p class="text-xs font-bold text-slate-800">${data.mesa_info.garcom_mesa}</p>
                        </div>
                        <div class="text-right">
                            <span class="text-[9px] font-black text-slate-400 uppercase block mb-1">Identificação</span>
                            <p class="text-xs font-bold text-slate-800">${data.mesa_info.nome_cliente || 'Sem Nome'}</p>
                        </div>
                    </div>
                    
                    <div class="space-y-1">${produtosHTML}</div>

                    <div class="bg-[#0f172a] p-6 rounded-3xl text-white shadow-xl shadow-blue-900/20">
                        <div class="flex justify-between items-center mb-6">
                            <span class="text-xs font-bold text-blue-400 uppercase tracking-widest">Total da Conta</span>
                            <span class="text-3xl font-black">R$ ${data.valor_total}</span>
                        </div>
                        <div class="grid grid-cols-1 gap-3">
                            <a href="finalizar_mesa.php?id=${mesaId}&return_url=garcom_mesas.php" id="btnConfirmarFinalizar" 
                                class="w-full bg-blue-600 hover:bg-blue-500 py-4 rounded-2xl text-center font-black text-sm uppercase tracking-widest shadow-lg shadow-blue-600/20 transition-all active:scale-95 flex items-center justify-center gap-2">
                                <span class="material-icons text-sm">payments</span> RECEBER E LIBERAR
                            </a>
                        </div>
                    </div>
                </div>`;

            document.getElementById('btnConfirmarFinalizar').addEventListener('click', (e) => {
                e.preventDefault();
                const url = e.currentTarget.href;
                Swal.fire({
                    title: 'Finalizar Mesa?', text: 'Isso registrará o faturamento e liberará a mesa para novos clientes.', icon: 'question',
                    showCancelButton: true, confirmButtonColor: '#2563eb', confirmButtonText: 'Sim, Finalizar', cancelButtonText: 'Revisar',
                    customClass: { popup: 'rounded-3xl' }
                }).then((r) => { if(r.isConfirmed) window.location.href = url; });
            });

        } catch (e) {
            modalContent.innerHTML = `<div class="text-center py-20 text-red-400"><span class="material-icons text-4xl block mb-2">error</span><p class="text-xs font-bold">Falha ao obter dados.</p></div>`;
        }
    }

    function fecharModalResumo() {
        modalPanel.classList.add('translate-y-full');
        setTimeout(() => resumoModal.classList.add('hidden'), 300);
    }
    
    function renderMesas(mesasToRender) {
        grid.innerHTML = '';
        if (mesasToRender.length === 0) {
            grid.classList.add('hidden');
            emptyState.classList.remove('hidden');
            return;
        }
        grid.classList.remove('hidden');
        emptyState.classList.add('hidden');

        mesasToRender.forEach((mesa) => {
            const isLivre = mesa.status_mesa == 1;
            const card = document.createElement('div');
            card.className = `card-mesa bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden flex flex-col active:scale-95 transition-all`;
            
            card.innerHTML = `
                <div class="p-5 flex-grow flex flex-col items-center justify-center relative">
                    <div class="absolute top-3 left-3 flex items-center gap-1">
                        <div class="w-2 h-2 rounded-full ${isLivre ? 'bg-emerald-500' : 'bg-blue-600 animate-pulse'}"></div>
                        <span class="text-[8px] font-black uppercase tracking-tighter ${isLivre ? 'text-emerald-600' : 'text-blue-600'}">${isLivre ? 'Livre' : 'Ocupada'}</span>
                    </div>
                    <span class="text-[10px] font-black text-slate-300 uppercase tracking-[0.2em] mb-1">Mesa</span>
                    <h2 class="text-5xl font-black text-[#0f172a]">${mesa.id_mesa}</h2>
                    <div class="mt-4 w-full h-8 flex flex-col items-center justify-center overflow-hidden">
                        ${!isLivre ? `<p class="text-[9px] font-bold text-slate-400 truncate w-full text-center"><span class="text-blue-600">●</span> ${mesa.garcom_mesa || 'Atendente'}</p>` : ''}
                    </div>
                </div>
                <div class="p-3 bg-slate-50/80 border-t border-slate-100">
                    ${isLivre ? 
                        `<a href="atender_mesa_mobile.php?id=${mesa.id_mesa}" class="block w-full py-3 bg-emerald-500 text-white rounded-2xl text-center text-[10px] font-black uppercase tracking-widest shadow-lg shadow-emerald-500/20">Abrir Mesa</a>` :
                        `<div class="flex gap-2">
                            <a href="editar_mesa_mobile.php?id=${mesa.id_mesa}" class="flex-1 py-3 bg-white border border-slate-200 rounded-2xl text-center text-slate-600 transition hover:bg-slate-100"><span class="material-icons text-base">edit</span></a>
                            <button onclick="abrirModalResumo(${mesa.id_mesa})" class="flex-[2] py-3 bg-blue-600 text-white rounded-2xl text-[10px] font-black uppercase tracking-widest shadow-lg shadow-blue-600/20">Pagar</button>
                        </div>`}
                </div>`;
            grid.appendChild(card);
        });
    }

    function applyFiltersAndSearch() {
        let filtered = allMesas;
        if (currentFilter === 'free') filtered = filtered.filter(m => m.status_mesa == 1);
        else if (currentFilter === 'busy') filtered = filtered.filter(m => m.status_mesa != 1);
        if (currentSearch) filtered = filtered.filter(m => m.id_mesa.toString().includes(currentSearch));
        renderMesas(filtered);
    }

    async function carregarMesas() {
        try {
            const r = await fetch('api_mesas.php');
            allMesas = await r.json();
            applyFiltersAndSearch();
        } catch (e) { console.error(e); }
    }

    function atualizarDataHora() {
        const agora = new Date();
        document.getElementById('datetime-indicator').textContent = agora.toLocaleDateString('pt-BR', { weekday: 'short', hour: '2-digit', minute: '2-digit' });
    }

    document.addEventListener('DOMContentLoaded', () => {
        carregarMesas();
        atualizarDataHora();
        setInterval(carregarMesas, 10000);
        setInterval(atualizarDataHora, 60000);

        document.querySelectorAll('.filter-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                document.querySelector('.filter-btn.active').classList.remove('active');
                btn.classList.add('active');
                currentFilter = btn.dataset.filter;
                applyFiltersAndSearch();
            });
        });

        document.getElementById('searchInput').addEventListener('input', (e) => {
            currentSearch = e.target.value.trim();
            applyFiltersAndSearch();
        });
        
        document.getElementById('btnAddMesa').addEventListener('click', async () => {
            const { value: n } = await Swal.fire({
                title: 'Nova Mesa', input: 'number', inputLabel: 'Número da mesa',
                showCancelButton: true, confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-3xl', input: 'rounded-xl' }
            });
            if (n) window.location.href = `adicionar_mesa_mobile.php?numero=${n}`; 
        });
    });
    </script>
</body>
</html>