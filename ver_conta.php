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

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: index.php?erro=mesainvalida');
    exit();
}
$id_mesa = (int)$_GET['id'];

// --- VALIDAÇÃO DE SEGURANÇA ---
$stmt_mesa = $con->prepare("SELECT garcom_mesa, nome_cliente FROM mesa WHERE id_mesa = ? AND status_mesa = 0");
$stmt_mesa->bind_param("i", $id_mesa);
$stmt_mesa->execute();
$mesa = $stmt_mesa->get_result()->fetch_assoc();
$stmt_mesa->close();

if (!$mesa) {
    header('Location: index.php?erro=mesa_nao_atendida');
    exit();
}

// Busca produtos do pedido
$stmt_produtos = $con->prepare("
    SELECT p.nomeProduto, pp.quantidade, p.preco
    FROM pedido_produtos pp
    JOIN produtos p ON pp.id_produto = p.id
    WHERE pp.id_mesa = ?
");
$stmt_produtos->bind_param("i", $id_mesa);
$stmt_produtos->execute();
$produtos_pedido = $stmt_produtos->get_result();
$valor_total = 0;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Fechar Conta - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'mesas'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="flex items-center justify-between mb-10">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                        <span>Mesas</span>
                        <span class="material-icons text-xs">chevron_right</span>
                        <span class="text-blue-600 font-medium">Fechamento de Conta</span>
                    </div>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight">
                        Resumo da Mesa 
                        <span class="text-blue-600">#<?php echo $id_mesa; ?></span>
                    </h1>
                </div>
                <a href="index.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Voltar ao Mapa
                </a>
            </header>
            
            <div class="max-w-3xl mx-auto">
                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
                    
                    <div class="grid grid-cols-2 bg-slate-900 text-white p-8">
                        <div>
                            <p class="text-[10px] font-black text-blue-400 uppercase tracking-widest mb-1">Atendimento por</p>
                            <p class="text-lg font-bold"><?php echo htmlspecialchars($mesa['garcom_mesa']); ?></p>
                        </div>
                        <div class="text-right">
                            <p class="text-[10px] font-black text-blue-400 uppercase tracking-widest mb-1">Identificação Cliente</p>
                            <p class="text-lg font-bold"><?php echo htmlspecialchars($mesa['nome_cliente'] ?? 'Não informado'); ?></p>
                        </div>
                    </div>

                    <div class="p-8">
                        <h2 class="text-xs font-black text-slate-400 uppercase tracking-[0.2em] mb-6">Detalhamento do Consumo</h2>
                        
                        <div class="divide-y divide-slate-100 mb-8 max-h-[400px] overflow-y-auto custom-scrollbar pr-2">
                            <?php if ($produtos_pedido->num_rows > 0): ?>
                                <?php while($produto = $produtos_pedido->fetch_assoc()): ?>
                                    <?php 
                                        $subtotal = $produto['quantity'] * $produto['preco']; 
                                        $valor_total += $subtotal; 
                                    ?>
                                    <div class="flex justify-between items-center py-4 group">
                                        <div class="flex items-center gap-4">
                                            <div class="h-10 w-10 bg-slate-50 rounded-xl flex items-center justify-center text-slate-400 group-hover:bg-blue-50 group-hover:text-blue-600 transition-colors">
                                                <span class="material-icons text-sm">restaurant</span>
                                            </div>
                                            <div>
                                                <span class="font-bold text-slate-900 block"><?php echo $produto['quantity']; ?>x <?php echo htmlspecialchars($produto['nomeProduto']); ?></span>
                                                <span class="text-[10px] font-bold text-slate-400 uppercase">Unitário: R$ <?php echo number_format($produto['preco'], 2, ',', '.'); ?></span>
                                            </div>
                                        </div>
                                        <span class="font-black text-slate-900">R$ <?php echo number_format($subtotal, 2, ',', '.'); ?></span>
                                    </div>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <div class="py-10 text-center">
                                    <span class="material-icons text-slate-200 text-5xl">shopping_basket</span>
                                    <p class="text-slate-400 mt-2 italic">Nenhum item lançado nesta mesa.</p>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="bg-slate-50 rounded-3xl p-8 border border-slate-100">
                            <div class="flex justify-between items-center mb-8">
                                <div>
                                    <p class="text-[10px] font-black text-slate-400 uppercase tracking-[0.2em]">Total a Receber</p>
                                    <p class="text-4xl font-black text-slate-900 tracking-tighter">R$ <?php echo number_format($valor_total, 2, ',', '.'); ?></p>
                                </div>
                                <div class="h-14 w-14 bg-emerald-100 text-emerald-600 rounded-2xl flex items-center justify-center">
                                    <span class="material-icons text-3xl">point_of_sale</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-2 gap-4">
                                <a href="index.php" class="w-full flex justify-center items-center py-4 rounded-2xl font-bold text-slate-500 bg-white border border-slate-200 hover:bg-slate-100 transition-all active:scale-95 uppercase text-xs tracking-widest">
                                    Manter Aberta
                                </a>
                                <a href="finalizar_mesa.php?id=<?php echo $id_mesa; ?>&return_url=index.php" id="btnConfirmarFinalizar" 
                                   class="w-full flex justify-center items-center gap-2 py-4 rounded-2xl font-black text-white bg-blue-600 hover:bg-blue-700 shadow-xl shadow-blue-100 transition-all active:scale-95 uppercase text-xs tracking-widest">
                                    <span class="material-icons text-sm">check_circle</span>
                                    Finalizar e Receber
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const btnConfirmar = document.getElementById('btnConfirmarFinalizar');
            if(btnConfirmar) {
                btnConfirmar.addEventListener('click', function(event) {
                    event.preventDefault();
                    const url = this.href;
                    Swal.fire({
                        title: 'Confirmar Pagamento?',
                        text: 'A mesa será liberada e a venda registrada no relatório financeiro.',
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonColor: '#2563eb',
                        cancelButtonColor: '#94a3b8',
                        confirmButtonText: 'Sim, Finalizar',
                        cancelButtonText: 'Revisar Itens',
                        reverseButtons: true,
                        customClass: {
                            popup: 'rounded-[2rem]',
                            confirmButton: 'rounded-xl px-8 py-3 font-bold',
                            cancelButton: 'rounded-xl px-8 py-3 font-bold'
                        }
                    }).then((result) => {
                        if (result.isConfirmed) {
                            window.location.href = url;
                        }
                    });
                });
            }
        });
    </script>
</body>
</html>