<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php';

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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Monitor da Cozinha - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
        .timer-warning { color: #ef4444; animation: pulse 2s infinite; }
        @keyframes pulse { 0%, 100% { opacity: 1; } 50% { opacity: 0.5; } }
    </style>
</head>
<body class="bg-slate-900 flex flex-col h-screen overflow-hidden">

    <header class="bg-[#0f172a] border-b border-slate-800 p-4 flex justify-between items-center z-10 shadow-2xl">
        <div class="flex items-center gap-6">
            <a href="index.php" class="flex items-center gap-2 px-3 py-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition font-bold text-sm uppercase tracking-wider">
                <span class="material-icons text-sm">arrow_back</span>
                Sair do Monitor
            </a>
            <div class="h-6 w-[2px] bg-slate-800"></div>
            <div class="flex items-center gap-3">
                <img alt="ProOrder" height="32" src="imagens/logo-pro-order.png" width="32" class="rounded-lg"/>
                <h1 class="font-black text-xl text-white tracking-tight uppercase">Monitor de Produção</h1>
            </div>
        </div>
        
        <div class="flex items-center gap-6">
            <div class="flex flex-col items-end">
                <div class="flex items-center gap-2">
                    <div class="w-2 h-2 bg-green-500 rounded-full animate-ping"></div>
                    <span class="font-black text-[10px] text-green-500 uppercase tracking-[0.2em]">Sistema Ativo</span>
                </div>
                <p class="text-slate-500 text-[10px] font-bold"><?php echo date('d/m/Y H:i'); ?></p>
            </div>
        </div>
    </header>

    <main class="flex-grow p-6 overflow-x-auto custom-scrollbar">
        <div id="pedidos-container" class="flex gap-6 h-full items-start">
            <div class="m-auto text-center text-slate-700">
                <span class="material-icons text-8xl">soup_kitchen</span>
                <p class="mt-4 font-black text-2xl uppercase tracking-tighter">Sincronizando com a frente...</p>
            </div>
        </div>
    </main>

<script>
    async function atualizarStatus(itemId, novoStatus) {
        try {
            const response = await fetch('atualizar_status_item.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ item_id: itemId, novo_status: novoStatus })
            });
            const result = await response.json();
            if (result.status === 'success') {
                carregarPedidos(); 
            } else {
                Swal.fire({ icon: 'error', title: 'Erro!', text: result.message, confirmButtonColor: '#2563eb' });
            }
        } catch (error) {
            console.error(error);
        }
    }

    function formatarTimer(dataPedido) {
        const agora = new Date();
        const inicio = new Date(dataPedido.replace(" ", "T")); 
        if (isNaN(inicio)) return '00:00';
        
        const diffSegundos = Math.floor((agora - inicio) / 1000);
        if (diffSegundos < 0) return '00:00';

        const minutos = Math.floor(diffSegundos / 60);
        const segundos = diffSegundos % 60;

        return `${String(minutos).padStart(2, '0')}:${String(segundos).padStart(2, '0')}`;
    }

    async function carregarPedidos() {
        try {
            const response = await fetch('api_pedidos_cozinha.php');
            const pedidos = await response.json();
            const container = document.getElementById('pedidos-container');
            
            if (pedidos.length === 0 || pedidos.erro) {
                container.innerHTML = `
                    <div class="m-auto text-center text-slate-700">
                        <span class="material-icons text-8xl mb-4">check_circle</span>
                        <p class="font-black text-3xl uppercase tracking-tighter">Cozinha em dia!</p>
                        <p class="text-slate-500 font-medium">Aguardando novos lançamentos.</p>
                    </div>`;
                return;
            }

            // Mapeia os IDs atuais para não dar "flash" na tela se nada mudou (opcional)
            let htmlFinal = '';

            pedidos.forEach(pedido => {
                let itensHTML = '';
                pedido.itens.forEach(item => {
                    const isPronto = item.status === 'Pronto';
                    const itemClass = isPronto ? 'opacity-40 grayscale bg-slate-50' : 'bg-white';
                    
                    const botaoAcao = isPronto 
                        ? `<button onclick="atualizarStatus(${item.item_id}, 'Entregue')" class="bg-green-600 hover:bg-green-700 text-white p-2 rounded-lg transition-all shadow-lg active:scale-90"><span class="material-icons text-sm">done_all</span></button>`
                        : `<button onclick="atualizarStatus(${item.item_id}, 'Pronto')" class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded-lg transition-all shadow-lg active:scale-90"><span class="material-icons text-sm">restaurant</span></button>`;

                    let obsHTML = item.observacao 
                        ? `<div class="mt-2 p-2 bg-amber-50 border-l-4 border-amber-400 rounded text-[11px] font-bold text-amber-800 uppercase flex items-center gap-1">
                             <span class="material-icons text-xs">priority_high</span> ${item.observacao}
                           </div>` 
                        : '';

                    itensHTML += `
                        <div class="p-4 border-b border-slate-100 last:border-0 ${itemClass} transition-all">
                            <div class="flex justify-between items-start">
                                <div class="flex-1">
                                    <span class="text-xs font-black text-slate-400 uppercase tracking-widest block mb-1">Item</span>
                                    <p class="text-slate-900 font-bold leading-tight">
                                        <span class="bg-slate-900 text-white px-2 py-0.5 rounded text-base mr-1">${item.quantidade}x</span> 
                                        ${item.nome}
                                    </p>
                                </div>
                                ${botaoAcao}
                            </div>
                            ${obsHTML}
                        </div>
                    `;
                });

                htmlFinal += `
                    <div class="bg-white rounded-2xl shadow-2xl w-80 flex-shrink-0 flex flex-col border border-slate-200 overflow-hidden animate-in fade-in zoom-in duration-300">
                        <header class="p-4 bg-slate-900 text-white flex justify-between items-center">
                            <div>
                                <h2 class="font-black text-xl leading-none">MESA ${pedido.id_mesa}</h2>
                                <span class="text-[10px] text-slate-400 font-bold uppercase tracking-widest">Atendente: ${pedido.garcom || 'N/A'}</span>
                            </div>
                            <div class="bg-blue-600/20 text-blue-400 px-3 py-1 rounded-full text-xs font-black">
                                #${pedido.id_mesa}
                            </div>
                        </header>

                        <div class="flex-grow overflow-y-auto custom-scrollbar bg-white">
                            ${itensHTML}
                        </div>

                        <footer class="p-4 bg-slate-50 border-t border-slate-100 flex justify-between items-center">
                            <div class="flex items-center gap-2">
                                <span class="material-icons text-slate-400 text-sm">schedule</span>
                                <span class="font-black text-slate-900 text-lg timer" data-datapedido="${pedido.data_pedido_inicial}">
                                    ${formatarTimer(pedido.data_pedido_inicial)}
                                </span>
                            </div>
                            <span class="text-[9px] font-black bg-slate-200 text-slate-600 px-2 py-1 rounded uppercase">Em Produção</span>
                        </footer>
                    </div>
                `;
            });
            container.innerHTML = htmlFinal;

        } catch (error) {
            console.error(error);
        }
    }
    
    function atualizarTimers() {
        document.querySelectorAll('.timer').forEach(timerEl => {
            const dataPedido = timerEl.dataset.datapedido;
            if (dataPedido) {
                const tempo = formatarTimer(dataPedido);
                timerEl.textContent = tempo;
                
                // Alerta visual se o pedido passar de 15 minutos
                const minutos = parseInt(tempo.split(':')[0]);
                if (minutos >= 15) {
                    timerEl.classList.add('timer-warning');
                }
            }
        });
    }

    document.addEventListener('DOMContentLoaded', () => {
        carregarPedidos();
        setInterval(carregarPedidos, 5000); // Mais rápido (5s) para cozinha
        setInterval(atualizarTimers, 1000); 
    });
</script>

</body>
</html>