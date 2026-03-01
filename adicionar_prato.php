<?php
session_start();
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome_prato = $_POST['nome_prato'];
    $preco_venda = (float)$_POST['preco_venda'];
    $id_categoria_prato = 5; 
    $estoque_inicial = 999; 

    $stmt = $con->prepare("INSERT INTO produtos (nomeProduto, preco, quantidade_em_estoque, categoria_id) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("sdii", $nome_prato, $preco_venda, $estoque_inicial, $id_categoria_prato);

    if ($stmt->execute()) {
        header("Location: Estoque.php?adicao_prato=sucesso");
        exit();
    } else {
        header("Location: adicionar_prato.php?status=erro");
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Adicionar Novo Prato - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        .form-input:focus { border-color: #2563eb; ring: 2px; ring-color: #dbeafe; }
    </style>
</head>

<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'estoque'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="flex items-center justify-between mb-10">
                <div>
                    <div class="flex items-center gap-2 text-sm text-slate-500 mb-1">
                        <span>Estoque</span>
                        <span class="material-icons text-xs">chevron_right</span>
                        <span class="text-blue-600 font-medium">Novo Prato</span>
                    </div>
                    <h1 class="text-3xl font-bold text-slate-900">Adicionar Novo Prato</h1>
                    <p class="text-slate-500">Cadastre um novo item que será produzido pela cozinha.</p>
                </div>
                
                <a href="Estoque.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-slate-900 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Voltar
                </a>
            </header>

            <div class="max-w-xl mx-auto">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="bg-slate-900 p-6 text-white">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 bg-blue-600 rounded-lg flex items-center justify-center">
                                <span class="material-icons text-white">restaurant_menu</span>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold">Detalhes do Cardápio</h2>
                                <p class="text-slate-400 text-xs uppercase tracking-wider">Informações obrigatórias</p>
                            </div>
                        </div>
                    </div>

                    <form action="adicionar_prato.php" method="POST" class="p-8 space-y-6">
                        <div>
                            <label for="nome_prato" class="block text-sm font-bold text-slate-700 mb-2">Nome do Prato</label>
                            <input type="text" name="nome_prato" id="nome_prato" required 
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-50/50 outline-none transition placeholder:text-slate-400" 
                                placeholder="Ex: Filé à Parmegiana Gourmet">
                        </div>

                        <div>
                            <label for="preco_venda" class="block text-sm font-bold text-slate-700 mb-2">Preço de Venda (R$)</label>
                            <div class="relative">
                                <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-medium">R$</span>
                                <input type="number" step="0.01" name="preco_venda" id="preco_venda" required 
                                    class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-200 focus:border-blue-500 focus:ring-4 focus:ring-blue-50/50 outline-none transition placeholder:text-slate-400" 
                                    placeholder="0,00">
                            </div>
                            <p class="mt-2 text-xs text-slate-400 italic">Este é o valor que aparecerá para o cliente no sistema.</p>
                        </div>

                        <div class="pt-4">
                            <button type="submit" class="w-full flex justify-center items-center gap-2 bg-blue-600 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-blue-200 hover:bg-blue-700 transition-all active:scale-[0.98]">
                                <span class="material-icons">save</span>
                                Finalizar e Adicionar
                            </button>
                            <p class="text-center mt-4 text-xs text-slate-400">
                                Ao salvar, o prato ficará disponível imediatamente para pedidos.
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
        // Alerta de erro caso o PHP redirecione com erro
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('status') === 'erro') {
            Swal.fire({
                icon: 'error',
                title: 'Erro ao cadastrar',
                text: 'Não foi possível salvar o novo prato. Verifique os dados e tente novamente.',
                confirmButtonColor: '#2563eb'
            });
        }
    </script>
</body>

</html>