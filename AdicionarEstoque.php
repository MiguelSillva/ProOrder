<?php
session_start();
$Logado = $_SESSION['Nome']; 
include 'Bd.php';

// Busca categorias para o select
$sql_categorias = "SELECT ID_CategoriaProd, nome FROM categoria ORDER BY nome ASC";
$result_categorias = $con->query($sql_categorias);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Adicionar Produto - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.2.1/flowbite.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/flowbite/2.2.1/flowbite.min.js"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&amp;display=swap" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style>
        body { font-family: 'Inter', sans-serif; }
        input:focus, select:focus { outline: none !important; border-color: #2563eb !important; ring: 4px; --tw-ring-color: #dbeafe !important; }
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
                        <span class="text-blue-600 font-medium">Novo Produto</span>
                    </div>
                    <h1 class="text-3xl font-bold text-slate-900">Cadastrar Produto</h1>
                    <p class="text-slate-500">Adicione itens físicos (bebidas, insumos, etc.) ao seu controle de estoque.</p>
                </div>
                <a href="Estoque.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-slate-900 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Voltar para o Estoque
                </a>
            </header>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="bg-slate-900 p-6 text-white">
                        <div class="flex items-center gap-3">
                            <div class="h-10 w-10 bg-blue-600 rounded-lg flex items-center justify-center">
                                <span class="material-icons text-white">inventory</span>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold">Informações do Item</h2>
                                <p class="text-slate-400 text-xs uppercase tracking-wider">Controle de entrada</p>
                            </div>
                        </div>
                    </div>

                    <form action="AdicaoProduto.php" id="formulario" method="post" class="p-8 space-y-6">
                        <div>
                            <label for="nomeProduto" class="block text-sm font-bold text-slate-700 mb-2">Nome do Produto</label>
                            <input type="text" name="nomeProduto" id="nomeProduto" placeholder="Ex: Coca-Cola Lata 350ml" required 
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 transition bg-slate-50/50">
                        </div>

                        <div>
                            <label for="categoria" class="block text-sm font-bold text-slate-700 mb-2">Categoria</label>
                            <select name="categoria" id="categoria" required 
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 transition bg-slate-50/50">
                                <option value="">Selecione uma categoria...</option>
                                <?php
                                if ($result_categorias->num_rows > 0) {
                                    while ($categoria = $result_categorias->fetch_assoc()) {
                                        echo "<option value='" . $categoria['ID_CategoriaProd'] . "'>" . htmlspecialchars($categoria['nome']) . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="quantidade" class="block text-sm font-bold text-slate-700 mb-2">Quantidade Inicial</label>
                                <div class="relative">
                                    <input type="number" name="quantidade" id="quantidade" min="0" placeholder="0" required 
                                        class="w-full px-4 py-3 rounded-xl border border-slate-200 transition bg-slate-50/50">
                                </div>
                            </div>
                            <div>
                                <label for="preco" class="block text-sm font-bold text-slate-700 mb-2">Preço Unitário</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-medium">R$</span>
                                    <input type="number" step="0.01" name="preco" id="preco" placeholder="0,00" required 
                                        class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-200 transition bg-slate-50/50">
                                </div>
                            </div>
                        </div>

                        <div class="pt-6 border-t border-slate-100">
                            <button type="submit" id="btnSalvar" class="w-full flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all active:scale-[0.98]">
                                <span class="material-icons">check_circle</span>
                                Confirmar Cadastro
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>

    <script>
    document.getElementById('btnSalvar').addEventListener('click', function(event) {
        event.preventDefault(); 
        const form = document.getElementById('formulario');

        if (!form.checkValidity()) {
            form.reportValidity(); 
            return;
        }

        Swal.fire({
            title: 'Confirmar Cadastro?',
            text: 'Este produto será adicionado ao inventário do Pro Order.',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Sim, cadastrar',
            cancelButtonText: 'Revisar',
            reverseButtons: true,
            customClass: {
                confirmButton: 'bg-blue-600 text-white font-bold py-3 px-8 rounded-xl hover:bg-blue-700 ml-3 transition',
                cancelButton: 'bg-slate-200 text-slate-600 font-bold py-3 px-8 rounded-xl hover:bg-slate-300 transition'
            },
            buttonsStyling: false 
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit(); 
            }
        });
    });
    </script>
</body>

</html>