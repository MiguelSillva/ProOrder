<?php
require_once 'vendor/autoload.php';
require_once 'config_email.php';
require_once 'Bd.php';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $mensagem = "Formato de e-mail inválido.";
        $tipo_mensagem = 'erro';
    } else {
        $stmt = $con->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $resultado = $stmt->get_result();

        if ($usuario = $resultado->fetch_assoc()) {
            $user_id = $usuario['id'];
            $cooldown_segundos = 30;

            $stmt_last_token = $con->prepare("SELECT created_at FROM recovery_tokens WHERE user_id = ? ORDER BY created_at DESC LIMIT 1");
            $stmt_last_token->bind_param("i", $user_id);
            $stmt_last_token->execute();
            $resultado_last_token = $stmt_last_token->get_result();

            if ($last_token = $resultado_last_token->fetch_assoc()) {
                $ultimo_pedido = strtotime($last_token['created_at']);
                $tempo_passado = time() - $ultimo_pedido;

                if ($tempo_passado < $cooldown_segundos) {
                    $tempo_restante = $cooldown_segundos - $tempo_passado;
                    $mensagem = "Aguarde " . $tempo_restante . "s para nova tentativa.";
                    $tipo_mensagem = 'erro';
                    goto exibir_pagina;
                }
            }

            $token = bin2hex(random_bytes(32));
            $expires = date('Y-m-d H:i:s', strtotime('+5 minutes'));

            $stmt_token = $con->prepare("INSERT INTO recovery_tokens (user_id, token, expires_at) VALUES (?, ?, ?)");
            $stmt_token->bind_param("iss", $user_id, $token, $expires);

            if ($stmt_token->execute()) {
                if (sendRecoveryEmail($email, $token)) {
                    $mensagem = "Link enviado com sucesso!";
                    $tipo_mensagem = 'sucesso';
                } else {
                    $mensagem = "Erro ao enviar. Tente novamente.";
                    $tipo_mensagem = 'erro';
                }
            } else {
                $mensagem = "Erro interno. Tente mais tarde.";
                $tipo_mensagem = 'erro';
            }
        } else {
            $mensagem = "E-mail não cadastrado.";
            $tipo_mensagem = 'erro';
        }
    }
}

exibir_pagina:
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Recuperar Senha - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            background-attachment: fixed;
        }
        .glass-container {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6">

    <div class="w-full max-w-sm animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-8">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-24 mx-auto mb-4 rounded-2xl shadow-2xl border border-white/10">
            <h1 class="text-2xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[10px] font-bold uppercase tracking-[0.3em]">Mobile Access</p>
        </div>

        <div class="glass-container rounded-3xl p-6 sm:p-8 shadow-2xl">
            <h2 class="text-xl font-bold text-white mb-2 text-center">Recuperar Senha</h2>
            <p class="text-slate-400 text-xs text-center mb-6 leading-relaxed">Enviaremos um link de redefinição para o seu e-mail cadastrado.</p>
            
            <?php if ($mensagem): ?>
                <div class="mb-6 p-4 rounded-2xl flex items-center gap-3 animate-bounce <?php echo $tipo_mensagem === 'sucesso' ? 'bg-emerald-500/20 border border-emerald-500/30 text-emerald-400' : 'bg-red-500/20 border border-red-500/30 text-red-400'; ?>">
                    <span class="material-icons text-lg"><?php echo $tipo_mensagem === 'sucesso' ? 'check_circle' : 'error_outline'; ?></span>
                    <span class="text-xs font-bold"><?= htmlspecialchars($mensagem); ?></span>
                </div>
            <?php endif; ?>

            <form id="formRecuperacao" method="post" class="space-y-5">
                <div>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-400 transition-colors">email</span>
                        <input type="email" name="email" id="email" placeholder="Seu e-mail" required 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 outline-none transition-all font-medium text-sm">
                    </div>
                </div>
                
                <button type="submit" id="submitBtn" 
                    class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-base flex items-center justify-center gap-2 shadow-xl shadow-blue-900/30 active:scale-95 transition-all disabled:opacity-40">
                    <span class="material-icons text-sm">send</span> 
                    ENVIAR LINK
                </button>

                <div id="timer-container" class="text-center text-[10px] text-slate-500 font-black uppercase tracking-widest h-4"></div>

                <div class="pt-4 text-center border-t border-slate-700/50">
                    <a href="login_mobile.php" class="inline-flex items-center gap-2 text-slate-400 hover:text-white text-xs font-bold uppercase tracking-widest transition-colors">
                        <span class="material-icons text-sm">arrow_back</span>
                        Voltar para o Login
                    </a>
                </div>
            </form>
        </div>
    </div>

    <script>
        const form = document.getElementById('formRecuperacao');
        const submitBtn = document.getElementById('submitBtn');
        const timerContainer = document.getElementById('timer-container');
        const cooldownSegundos = 30;
        let timerInterval;

        function iniciarTemporizador(segundosRestantes) {
            submitBtn.disabled = true;
            timerInterval = setInterval(() => {
                if (segundosRestantes <= 0) {
                    clearInterval(timerInterval);
                    timerContainer.textContent = '';
                    submitBtn.disabled = false;
                    localStorage.removeItem('cooldown_timestamp_mobile');
                } else {
                    timerContainer.textContent = `Aguarde ${segundosRestantes}s`;
                    segundosRestantes--;
                }
            }, 1000);
        }

        window.addEventListener('load', () => {
            const cooldownTimestamp = localStorage.getItem('cooldown_timestamp_mobile');
            if (cooldownTimestamp) {
                const tempoPassado = (Date.now() - cooldownTimestamp) / 1000;
                const segundosRestantes = Math.ceil(cooldownSegundos - tempoPassado);
                if (segundosRestantes > 0) iniciarTemporizador(segundosRestantes);
                else localStorage.removeItem('cooldown_timestamp_mobile');
            }
        });

        form.addEventListener('submit', (event) => {
            const emailInput = document.getElementById('email');
            if (emailInput.checkValidity()) {
                if (submitBtn.disabled) {
                    event.preventDefault();
                    return;
                }
                localStorage.setItem('cooldown_timestamp_mobile', Date.now());
                iniciarTemporizador(cooldownSegundos);
            }
        });
    </script>
</body>
</html>