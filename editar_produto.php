<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php';

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}
$Logado = $_SESSION['Nome'];

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: Estoque.php?edicao=erro_id');
    exit();
}
$produto_id = (int)$_GET['id'];

// Lógica de atualização
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nomeProduto'];
    $quantidade = (int)$_POST['quantidade'];
    $preco = (float)$_POST['preco'];
    $categoria_id = (int)$_POST['categoria_id'];

    $sql_update = "UPDATE produtos SET nomeProduto = ?, quantidade_em_estoque = ?, preco = ?, categoria_id = ? WHERE id = ?";
    $stmt_update = $con->prepare($sql_update);
    $stmt_update->bind_param("sidii", $nome, $quantidade, $preco, $categoria_id, $produto_id);

    if ($stmt_update->execute()) {
        header('Location: Estoque.php?edicao=sucesso');
    } else {
        header('Location: Estoque.php?edicao=erro');
    }
    exit();
}

// Busca dados atuais do produto
$sql_produto = "SELECT nomeProduto, quantidade_em_estoque, preco, categoria_id FROM produtos WHERE id = ?";
$stmt_produto = $con->prepare($sql_produto);
$stmt_produto->bind_param("i", $produto_id);
$stmt_produto->execute();
$result_produto = $stmt_produto->get_result();
$produto = $result_produto->fetch_assoc();

if (!$produto) {
    header('Location: Estoque.php?edicao=notfound');
    exit();
}

$sql_categorias = "SELECT ID_CategoriaProd, nome FROM categoria ORDER BY nome ASC";
$result_categorias = $con->query($sql_categorias);
?>
<!DOCTYPE html>
<html lang="pt-br">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Editar Produto - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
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
                        <span class="text-blue-600 font-medium">Editar Item</span>
                    </div>
                    <h1 class="text-3xl font-bold text-slate-900">Editar Cadastro</h1>
                    <p class="text-slate-500">Atualize as informações do item selecionado no inventário.</p>
                </div>
                <a href="Estoque.php" class="flex items-center gap-2 px-4 py-2 rounded-xl text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 hover:text-slate-900 font-semibold transition shadow-sm">
                    <span class="material-icons">arrow_back</span>
                    Cancelar e Voltar
                </a>
            </header>

            <div class="max-w-2xl mx-auto">
                <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="bg-slate-900 p-6 text-white">
                        <div class="flex items-center gap-4">
                            <div class="h-12 w-12 bg-blue-600 rounded-xl flex items-center justify-center">
                                <span class="material-icons text-white">edit</span>
                            </div>
                            <div>
                                <h2 class="text-lg font-bold truncate"><?php echo htmlspecialchars($produto['nomeProduto']); ?></h2>
                                <p class="text-slate-400 text-xs uppercase tracking-widest font-semibold">ID do Produto: #<?php echo $produto_id; ?></p>
                            </div>
                        </div>
                    </div>

                    <form action="editar_produto.php?id=<?php echo $produto_id; ?>" method="POST" class="p-8 space-y-6">
                        <div>
                            <label for="nomeProduto" class="block text-sm font-bold text-slate-700 mb-2">Nome do Produto / Prato</label>
                            <input type="text" name="nomeProduto" id="nomeProduto" value="<?php echo htmlspecialchars($produto['nomeProduto']); ?>" required 
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 transition">
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <label for="quantidade" class="block text-sm font-bold text-slate-700 mb-2">Quantidade em Estoque</label>
                                <input type="number" name="quantidade" id="quantidade" value="<?php echo htmlspecialchars($produto['quantidade_em_estoque']); ?>" required 
                                    class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 transition text-slate-900 font-semibold">
                            </div>
                            <div>
                                <label for="preco" class="block text-sm font-bold text-slate-700 mb-2">Preço Unitário</label>
                                <div class="relative">
                                    <span class="absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 font-medium">R$</span>
                                    <input type="number" step="0.01" name="preco" id="preco" value="<?php echo htmlspecialchars($produto['preco']); ?>" required 
                                        class="w-full pl-12 pr-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 transition text-blue-600 font-bold">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="categoria_id" class="block text-sm font-bold text-slate-700 mb-2">Categoria</label>
                            <select name="categoria_id" id="categoria_id" required 
                                class="w-full px-4 py-3 rounded-xl border border-slate-200 bg-slate-50/50 transition cursor-pointer">
                                <option value="">Selecione uma categoria...</option>
                                <?php
                                while ($categoria = $result_categorias->fetch_assoc()) {
                                    $selected = ($categoria['ID_CategoriaProd'] == $produto['categoria_id']) ? 'selected' : '';
                                    echo "<option value='" . $categoria['ID_CategoriaProd'] . "' " . $selected . ">" . htmlspecialchars($categoria['nome']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>

                        <div class="pt-6 border-t border-slate-100">
                            <button type="submit" class="w-full flex justify-center items-center gap-3 bg-blue-600 text-white font-bold py-4 px-6 rounded-xl shadow-lg shadow-blue-100 hover:bg-blue-700 transition-all active:scale-[0.98]">
                                <span class="material-icons">save</span>
                                Salvar Alterações
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>
    </div>
</body>

</html>