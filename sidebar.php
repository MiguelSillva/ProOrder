<?php
// Função de ativação mantida
function verificarAtivo($pagina, $id_link) {
    return ($pagina == $id_link) ? 'bg-blue-600 text-white' : 'text-gray-400 hover:bg-slate-800 hover:text-white';
}
?>

<aside class="sidebar-main flex flex-col bg-[#0f172a] w-72 fixed top-0 left-0 h-screen z-40 border-r border-slate-800 shadow-xl">
    
    <div class="p-6 pb-4">
        <div class="flex items-center gap-3 px-2">
            <img alt="Pro Order" height="40" src="imagens/logo-pro-order.png" width="40" class="rounded-lg shadow-lg border border-slate-700" />
            <div>
                <h1 class="font-bold text-xl text-white leading-none">Pro Order</h1>
                <span class="text-blue-400 text-xs font-medium uppercase tracking-wider">Management</span>
            </div>
        </div>
    </div>

    <nav class="flex-1 overflow-y-auto px-6 py-4 space-y-2 custom-scrollbar">
        <a href="Grafico.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'dashboard'); ?>">
            <span class="material-icons text-[22px]">dashboard</span>
            <span class="font-medium">Dashboard</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <a href="relatorio_vendas.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'vendas'); ?>">
            <span class="material-icons text-[22px]">monetization_on</span>
            <span class="font-medium flex-1">Vendas</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <a href="Estoque.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'estoque'); ?>">
            <span class="material-icons text-[22px]">inventory_2</span>
            <span class="font-medium">Estoque</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <a href="index.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'mesas'); ?>">
            <span class="material-icons text-[22px]">table_restaurant</span>
            <span class="font-medium">Mesas</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <a href="caixa.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'caixa'); ?>">
            <span class="material-icons text-[22px]">point_of_sale</span>
            <span class="font-medium">Frente de Caixa</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <a href="cozinha.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'cozinha'); ?>">
            <span class="material-icons text-[22px]">soup_kitchen</span>
            <span class="font-medium">Cozinha</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>

        <div class="my-4 border-t border-slate-800"></div>

        <a href="configuracao_geral.php" class="flex items-center gap-3 px-4 py-3 rounded-xl transition-all duration-200 <?php echo verificarAtivo($pagina_atual, 'config'); ?>">
            <span class="material-icons text-[22px]">settings</span>
            <span class="font-medium">Configurações</span>
            <span class="material-icons ml-auto text-sm opacity-50">chevron_right</span>
        </a>
    </nav>

    <div class="p-6 border-t border-slate-800 bg-[#0f172a]">
        <div class="flex items-center gap-3 mb-4 px-2">
            <div class="h-10 w-10 rounded-full bg-slate-800 flex items-center justify-center border border-slate-700">
                <span class="material-icons text-blue-400">person</span>
            </div>
            <div class="flex-1 overflow-hidden">
                <p class='font-bold text-white text-sm truncate m-0'><?php echo htmlspecialchars($Logado); ?></p>
                <p class="text-gray-500 text-xs m-0"><?php echo ucfirst(htmlspecialchars($_SESSION['cargo'] ?? 'Usuário')); ?></p>
            </div>
        </div>
        <a href='logout.php' class="flex items-center justify-center gap-2 w-full py-2.5 rounded-xl bg-slate-800 hover:bg-red-900/40 text-gray-300 hover:text-white font-semibold transition-all duration-200 border border-slate-700">
            <span class="material-icons text-sm">logout</span> 
            <span>Sair</span>
        </a>
    </div>
</aside>

<style>
.custom-scrollbar::-webkit-scrollbar {
    width: 4px;
}
.custom-scrollbar::-webkit-scrollbar-track {
    background: transparent;
}
.custom-scrollbar::-webkit-scrollbar-thumb {
    background: #1e293b;
    border-radius: 10px;
}
.custom-scrollbar::-webkit-scrollbar-thumb:hover {
    background: #334155;
}
</style>