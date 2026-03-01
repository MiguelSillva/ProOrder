<?php
require_once 'Bd.php';

$token = $_GET['token'] ?? '';
$mensagem = '';
$tipo_mensagem = '';
$token_valido = false;

if (empty($token)) {
    $mensagem = "Token de segurança não fornecido.";
    $tipo_mensagem = 'erro';
} else {
    $stmt = $con->prepare("SELECT user_id, expires_at FROM recovery_tokens WHERE token = ?");
    $stmt->bind_param("s", $token);
    $stmt->execute();
    $resultado = $stmt->get_result();
    
    if ($token_data = $resultado->fetch_assoc()) {
        if (strtotime($token_data['expires_at']) > time()) {
            $token_valido = true;
            $user_id = $token_data['user_id'];
        } else {
            $mensagem = "Este link de recuperação expirou. Por favor, solicite um novo.";
            $tipo_mensagem = 'erro';
        }
    } else {
        $mensagem = "Token de recuperação inválido ou já utilizado.";
        $tipo_mensagem = 'erro';
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $token_valido) {
    $nova_senha = $_POST['senha'];
    $confirma_senha = $_POST['confirma_senha'];

    if (strlen($nova_senha) < 8) {
        $mensagem = "A nova senha deve ter no mínimo 8 caracteres.";
        $tipo_mensagem = 'erro';
    } elseif ($nova_senha !== $confirma_senha) {
        $mensagem = "As senhas digitadas não coincidem.";
        $tipo_mensagem = 'erro';
    } else {
        $senha_hash = password_hash($nova_senha, PASSWORD_DEFAULT);
        $stmt_update = $con->prepare("UPDATE usuarios SET senha = ? WHERE id = ?");
        $stmt_update->bind_param("si", $senha_hash, $user_id);
        
        if ($stmt_update->execute()) {
            $stmt_delete = $con->prepare("DELETE FROM recovery_tokens WHERE token = ?");
            $stmt_delete->bind_param("s", $token);
            $stmt_delete->execute();

            $mensagem = 'Senha redefinida com sucesso! Você já pode acessar sua conta.';
            $tipo_mensagem = 'sucesso';
            $token_valido = false; 
        } else {
            $mensagem = "Erro interno ao atualizar senha. Tente novamente.";
            $tipo_mensagem = 'erro';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Redefinir Senha - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            background-attachment: fixed;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.03);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        input:focus {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.4);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">

    <div class="w-full max-w-md animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-10">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-20 mx-auto mb-4 rounded-2xl shadow-2xl border border-white/10">
            <h1 class="text-2xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[10px] font-bold uppercase tracking-[0.3em] mt-1">Segurança de Acesso</p>
        </div>

        <div class="glass-card rounded-[2.5rem] p-10 shadow-2xl">
            <h2 class="text-xl font-bold text-white mb-6 text-center">Criar Nova Senha</h2>

            <?php if ($mensagem && $tipo_mensagem === 'sucesso'): ?>
                <div class="mb-8 p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-center">
                    <div class="flex flex-col items-center gap-2">
                        <span class="material-icons text-3xl">check_circle</span>
                        <p class="text-sm font-medium leading-relaxed"><?= $mensagem; ?></p>
                        <a href="login.php" class="mt-4 inline-block bg-emerald-500 text-white font-black text-xs uppercase tracking-widest px-8 py-3 rounded-xl shadow-lg shadow-emerald-900/20 hover:bg-emerald-400 transition-all active:scale-95">Realizar Login</a>
                    </div>
                </div>
            <?php elseif ($mensagem && $tipo_mensagem === 'erro'): ?>
                <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-400 flex items-center gap-3">
                    <span class="material-icons">error_outline</span> 
                    <span class="text-xs font-bold uppercase tracking-wide"><?= htmlspecialchars($mensagem); ?></span>
                </div>
            <?php endif; ?>

            <?php if ($token_valido): ?>
            <form method="post" class="space-y-6">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2 ml-1">Nova Senha</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock</span>
                        <input type="password" id="senha" name="senha" placeholder="Mínimo 8 caracteres" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium">
                        <span id="toggleSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white">visibility_off</span>
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2 ml-1">Confirmação</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock_person</span>
                        <input type="password" id="confirma_senha" name="confirma_senha" placeholder="Repita a nova senha" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium">
                        <span id="toggleConfirmaSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white">visibility_off</span>
                    </div>
                </div>

                <button type="submit" class="w-full py-4 mt-2 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-900/30 active:scale-95 transition-all flex items-center justify-center gap-2">
                    <span class="material-icons">save</span> 
                    Atualizar Credenciais
                </button>
            </form>
            <?php endif; ?>

            <?php if (!$token_valido && $tipo_mensagem === 'erro'): ?>
                <div class="text-center mt-6">
                    <a href="forgot_password.php" class="text-blue-400 hover:text-blue-300 text-xs font-bold uppercase tracking-widest transition-colors inline-flex items-center gap-2">
                        <span class="material-icons text-sm">refresh</span>
                        Solicitar novo link
                    </a>
                </div>
            <?php endif; ?>
        </div>
        
        <p class="text-center text-slate-600 text-[10px] font-bold uppercase tracking-[0.4em] mt-10">
            &copy; <?php echo date('Y'); ?> PRO ORDER PLATFORM
        </p>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function setupPasswordToggle(inputId, toggleId) {
                const input = document.getElementById(inputId);
                const toggle = document.getElementById(toggleId);
                if (input && toggle) {
                    toggle.addEventListener('click', function () {
                        const isPwd = input.type === 'password';
                        input.type = isPwd ? 'text' : 'password';
                        toggle.textContent = isPwd ? 'visibility' : 'visibility_off';
                        toggle.classList.toggle('text-blue-500', isPwd);
                    });
                }
            }
            setupPasswordToggle('senha', 'toggleSenha');
            setupPasswordToggle('confirma_senha', 'toggleConfirmaSenha');
        });
    </script>
</body>
</html>