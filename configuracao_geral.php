<?php
session_start();
include 'Bd.php'; 

if (!isset($_SESSION['Nome']) || !isset($_SESSION['Senha'])) {
    header('Location: login.php');
    exit();
}

$Logado = $_SESSION['Nome'];
$usuario_id = (int) $_SESSION['id'];
$cargo_usuario = strtolower($_SESSION['cargo']);

// Lógica de processamento (Mantida original)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    if (isset($_POST['mudar_nome']) && !empty($_POST['novo_nome'])) {
        $novo_nome = $_POST['novo_nome'];
        $stmt = $con->prepare("UPDATE usuarios SET nome = ? WHERE id = ?");
        $stmt->bind_param("si", $novo_nome, $usuario_id);
        if ($stmt->execute()) {
            $_SESSION['Nome'] = $novo_nome;
            header('Location: configuracao_geral.php?status=nome_sucesso');
        } else {
            header('Location: configuracao_geral.php?status=erro_geral');
        }
        $stmt->close();
        exit();
    }
    
    if (isset($_POST['mudar_email']) && !empty($_POST['novo_email'])) {
        $novo_email = $_POST['novo_email'];
        $stmt = $con->prepare("UPDATE usuarios SET email = ? WHERE id = ?");
        $stmt->bind_param("si", $novo_email, $usuario_id);
        $stmt->execute() ? header('Location: configuracao_geral.php?status=email_sucesso') : header('Location: configuracao_geral.php?status=erro_geral');
        $stmt->close();
        exit();
    }

    if (isset($_POST['mudar_senha'])) {
        $senha_atual = $_POST['senha_atual'];
        $nova_senha = $_POST['nova_senha'];
        $confirmar_senha = $_POST['confirmar_senha'];

        if ($nova_senha !== $confirmar_senha) {
            header('Location: configuracao_geral.php?status=senhas_nao_conferem');
            exit();
        }

        $stmt = $con->prepare("SELECT senha FROM usuarios WHERE id = ?");
        $stmt->bind_param("i", $usuario_id);
        $stmt->execute();
        $usuario = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($usuario && password_verify($senha_atual, $usuario['senha'])) {
            $nova_senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
            $stmt_update = $con->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
            $stmt_update->bind_param("si", $nova_senha_hash, $usuario_id);
            $stmt_update->execute() ? header('Location: configuracao_geral.php?status=senha_sucesso') : header('Location: configuracao_geral.php?status=erro_geral');
            $stmt_update->close();
        } else {
            header('Location: configuracao_geral.php?status=senha_invalida');
        }
        exit();
    }

    if (isset($_POST['gerar_token']) && $cargo_usuario === 'gerente') {
        $token = bin2hex(random_bytes(16));
        $data_expiracao = date('Y-m-d H:i:s', strtotime('+1 day'));

        $stmt = $con->prepare("INSERT INTO tokens_de_registro (token, data_expiracao) VALUES (?, ?)");
        $stmt->bind_param("ss", $token, $data_expiracao);
        
        if ($stmt->execute()) {
            $_SESSION['novo_token'] = $token;
        } else {
            $_SESSION['erro_token'] = "Não foi possível gerar o token.";
        }
        $stmt->close();
        header('Location: configuracao_geral.php');
        exit();
    }
}

$novo_token_gerado = $_SESSION['novo_token'] ?? null;
unset($_SESSION['novo_token']);

$lista_funcionarios = [];
if ($cargo_usuario === 'gerente') {
    $result_funcionarios = $con->query("SELECT id, nome, email FROM usuarios WHERE cargo = 'funcionario' ORDER BY nome ASC");
    if ($result_funcionarios) {
        while ($func = $result_funcionarios->fetch_assoc()) {
            $lista_funcionarios[] = $func;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1" name="viewport" />
    <title>Configurações - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet" />
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        input:focus { outline: none !important; border-color: #2563eb !important; ring: 4px; --tw-ring-color: #dbeafe !important; }
        .custom-scrollbar::-webkit-scrollbar { width: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #e2e8f0; border-radius: 10px; }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'config'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="mb-10">
                <h2 class='text-3xl font-bold text-slate-900'>Configurações do Sistema</h2>
                <p class="text-slate-500">Gerencie seu perfil, segurança e controle de acessos da equipe.</p>
            </header>
            
            <div class="grid grid-cols-1 xl:grid-cols-2 gap-8">
                
                <div class="space-y-8">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="bg-slate-50 p-4 border-b border-slate-200">
                            <h3 class="font-bold text-slate-800 flex items-center gap-2">
                                <span class="material-icons text-blue-600">person_outline</span>
                                Informações Pessoais
                            </h3>
                        </div>
                        <div class="p-6">
                            <form method="POST" class="space-y-4">
                                <div>
                                    <label for="novo_nome" class="block text-xs font-bold text-slate-500 uppercase mb-2">Nome de Exibição</label>
                                    <input type="text" name="novo_nome" id="novo_nome" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl transition" placeholder="<?php echo htmlspecialchars($Logado); ?>" required>
                                </div>
                                <button type="submit" name="mudar_nome" class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3 rounded-xl transition shadow-lg shadow-blue-100 active:scale-95">Atualizar Nome</button>
                            </form>
                        </div>
                    </div>

                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="p-6">
                            <form method="POST" class="space-y-4">
                                <div>
                                    <label for="novo_email" class="block text-xs font-bold text-slate-500 uppercase mb-2">Endereço de E-mail</label>
                                    <input type="email" name="novo_email" id="novo_email" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl transition" placeholder="novo-email@empresa.com" required>
                                </div>
                                <button type="submit" name="mudar_email" class="w-full bg-slate-900 hover:bg-black text-white font-bold py-3 rounded-xl transition shadow-lg active:scale-95">Atualizar E-mail</button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="space-y-8">
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="bg-slate-50 p-4 border-b border-slate-200">
                            <h3 class="font-bold text-slate-800 flex items-center gap-2">
                                <span class="material-icons text-blue-600">lock_open</span>
                                Segurança da Conta
                            </h3>
                        </div>
                        <div class="p-6">
                            <form method="POST" class="space-y-4">
                                <div>
                                    <label for="senha_atual" class="block text-xs font-bold text-slate-500 uppercase mb-1">Senha Atual</label>
                                    <input type="password" name="senha_atual" id="senha_atual" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl transition" required>
                                </div>
                                <div class="grid grid-cols-2 gap-4">
                                    <div>
                                        <label for="nova_senha" class="block text-xs font-bold text-slate-500 uppercase mb-1">Nova Senha</label>
                                        <input type="password" name="nova_senha" id="nova_senha" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl transition" required>
                                    </div>
                                    <div>
                                        <label for="confirmar_senha" class="block text-xs font-bold text-slate-500 uppercase mb-1">Confirmar</label>
                                        <input type="password" name="confirmar_senha" id="confirmar_senha" class="w-full px-4 py-3 bg-slate-50 border border-slate-200 rounded-xl transition" required>
                                    </div>
                                </div>
                                <button type="submit" name="mudar_senha" class="w-full bg-slate-900 hover:bg-black text-white font-bold py-3 rounded-xl transition shadow-lg active:scale-95">Trocar Senha</button>
                            </form>
                        </div>
                    </div>
                    
                    <?php if ($cargo_usuario === 'gerente'): ?>
                    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
                        <div class="bg-slate-900 p-6 text-white flex justify-between items-center">
                            <div>
                                <h3 class="font-bold">Controle de Equipe</h3>
                                <p class="text-xs text-slate-400">Gerenciar funcionários e acessos</p>
                            </div>
                            <form method="POST">
                                <button type="submit" name="gerar_token" class="bg-blue-600 hover:bg-blue-700 p-2 rounded-lg transition" title="Gerar Token de Registro">
                                    <span class="material-icons">add_moderator</span>
                                </button>
                            </form>
                        </div>

                        <div class="p-6">
                            <?php if ($novo_token_gerado): ?>
                            <div class="mb-6 p-4 bg-blue-50 border border-blue-100 rounded-2xl flex items-center justify-between">
                                <div class="truncate mr-4">
                                    <p class="text-[10px] font-black text-blue-600 uppercase mb-1">Novo Token de Registro:</p>
                                    <code id="tokenGerado" class="text-sm font-mono font-bold text-blue-900"><?php echo htmlspecialchars($novo_token_gerado); ?></code>
                                </div>
                                <button onclick="copiarToken()" class="h-10 w-10 flex items-center justify-center bg-white border border-blue-200 text-blue-600 rounded-xl hover:bg-blue-600 hover:text-white transition">
                                    <span class="material-icons text-sm">content_copy</span>
                                </button>
                            </div>
                            <?php endif; ?>

                            <div class="space-y-3 max-h-64 overflow-y-auto custom-scrollbar pr-2">
                                <?php if (empty($lista_funcionarios)): ?>
                                    <p class="text-center text-slate-400 text-sm py-4 italic">Nenhum funcionário ativo.</p>
                                <?php else: ?>
                                    <?php foreach ($lista_funcionarios as $funcionario): ?>
                                    <div class="flex items-center justify-between p-4 bg-slate-50 rounded-2xl border border-slate-100 group">
                                        <div class="flex items-center gap-3 truncate">
                                            <div class="h-8 w-8 bg-slate-200 rounded-full flex items-center justify-center text-slate-500">
                                                <span class="material-icons text-sm">person</span>
                                            </div>
                                            <div class="truncate">
                                                <p class="font-bold text-sm text-slate-800 truncate"><?php echo htmlspecialchars($funcionario['nome']); ?></p>
                                                <p class="text-[10px] text-slate-400 truncate"><?php echo htmlspecialchars($funcionario['email']); ?></p>
                                            </div>
                                        </div>
                                        <a href="excluir_funcionario.php?id=<?php echo $funcionario['id']; ?>" class="btn-excluir-funcionario text-slate-300 hover:text-red-600 transition">
                                            <span class="material-icons">remove_circle</span>
                                        </a>
                                    </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </main>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        const Toast = Swal.mixin({
            toast: true, position: 'top-end', showConfirmButton: false, timer: 2500, timerProgressBar: true,
        });

        function copiarToken() { 
            const tokenText = document.getElementById('tokenGerado').innerText;
            navigator.clipboard.writeText(tokenText);
            Toast.fire({ icon: 'success', title: 'Token copiado!' });
        }

        document.addEventListener('DOMContentLoaded', function() { 
            const urlParams = new URLSearchParams(window.location.search);
            const status = urlParams.get('status');
            const msgs = {
                'nome_sucesso': 'Nome atualizado!',
                'email_sucesso': 'E-mail atualizado!',
                'senha_sucesso': 'Senha alterada!',
                'senhas_nao_conferem': 'As senhas não conferem!',
                'senha_invalida': 'Senha atual incorreta!',
                'exclusao_sucesso': 'Equipe atualizada!'
            };
            
            if (status && msgs[status]) {
                Toast.fire({ 
                    icon: status.includes('sucesso') ? 'success' : 'error', 
                    title: msgs[status] 
                });
            }

            document.querySelectorAll('.btn-excluir-funcionario').forEach(button => {
                button.addEventListener('click', function (e) {
                    e.preventDefault();
                    const url = this.href;
                    Swal.fire({
                        title: 'Remover Funcionário?', text: 'Ele perderá acesso imediato ao Pro Order.', icon: 'warning',
                        showCancelButton: true, confirmButtonColor: '#ef4444', confirmButtonText: 'Sim, remover',
                        cancelButtonText: 'Manter'
                    }).then((result) => { if (result.isConfirmed) window.location.href = url; });
                });
            });
        });
    </script>
</body>
</html>