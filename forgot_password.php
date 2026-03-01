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
                    $mensagem = "Aguarde " . $tempo_restante . "s para uma nova solicitação.";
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
                    $mensagem = "Link de recuperação enviado com sucesso!";
                    $tipo_mensagem = 'sucesso';
                } else {
                    $mensagem = "Erro ao enviar e-mail. Tente novamente.";
                    $tipo_mensagem = 'erro';
                }
            } else {
                $mensagem = "Erro ao gerar token. Tente novamente.";
                $tipo_mensagem = 'erro';
            }
        } else {
            $mensagem = "E-mail não cadastrado no sistema.";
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Recuperar Acesso - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { 
            font-family: 'Inter', sans-serif; 
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            background-attachment: fixed;
        }
        .glass-card {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        input:focus {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.3);
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4">

    <div class="w-full max-w-md glass-card rounded-3xl p-8 shadow-2xl animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-8">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-20 mx-auto mb-4 rounded-2xl shadow-lg border border-white/10">
            <h1 class="text-2xl font-black text-white tracking-tight uppercase">Pro Order</h1>
            <p class="text-slate-400 text-sm mt-2">Recuperação de Acesso</p>
        </div>
        
        <h2 class="text-lg font-bold text-white mb-2">Esqueceu sua senha?</h2>
        <p class="text-slate-400 text-sm mb-8 leading-relaxed">Não se preocupe. Digite seu e-mail abaixo e enviaremos um link seguro para você criar uma nova senha.</p>
        
        <?php if ($mensagem): ?>
            <div class="mb-6 p-4 rounded-2xl flex items-center gap-3 animate-in slide-in-from-top-2 duration-300 <?php echo $tipo_mensagem === 'sucesso' ? 'bg-emerald-500/10 border border-emerald-500/20 text-emerald-400' : 'bg-red-500/10 border border-red-500/20 text-red-400'; ?>">
                <span class="material-icons text-xl"><?php echo $tipo_mensagem === 'sucesso' ? 'check_circle' : 'error_outline'; ?></span>
                <span class="text-sm font-medium"><?= htmlspecialchars($mensagem); ?></span>
            </div>
        <?php endif; ?>

        <form id="formRecuperacao" method="post" class="space-y-6">
            <div>
                <label for="email" class="block text-xs font-bold text-slate-500 uppercase tracking-widest mb-2 ml-1">E-mail</label>
                <div class="relative group">
                    <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">email</span>
                    <input type="email" name="email" id="email" placeholder="Insira seu e-mail aqui." required 
                        class="w-full pl-12 pr-4 py-4 bg-slate-800/50 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800 outline-none transition-all font-medium">
                </div>
            </div>
            
            <button type="submit" id="submitBtn" 
                class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-lg flex items-center justify-center gap-2 shadow-xl shadow-blue-900/20 transition-all active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed">
                <span class="material-icons">send</span>
                Enviar Instruções
            </button>

            <div id="timer-container" class="text-center text-[11px] text-slate-500 font-bold uppercase tracking-widest h-4"></div>

            <div class="pt-4 text-center border-t border-slate-700/50">
                <a href="login.php" class="inline-flex items-center gap-2 text-slate-400 hover:text-white text-sm font-semibold transition-colors">
                    <span class="material-icons text-sm">arrow_back</span>
                    Voltar para o Login
                </a>
            </div>
        </form>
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
                    localStorage.removeItem('cooldown_timestamp');
                } else {
                    timerContainer.textContent = `Aguarde ${segundosRestantes} segundos`;
                    segundosRestantes--;
                }
            }, 1000);
        }

        window.addEventListener('load', () => {
            const cooldownTimestamp = localStorage.getItem('cooldown_timestamp');
            if (cooldownTimestamp) {
                const tempoPassado = (Date.now() - cooldownTimestamp) / 1000;
                const segundosRestantes = Math.ceil(cooldownSegundos - tempoPassado);
                if (segundosRestantes > 0) iniciarTemporizador(segundosRestantes);
                else localStorage.removeItem('cooldown_timestamp');
            }
        });

        form.addEventListener('submit', (event) => {
            const emailInput = document.getElementById('email');
            if (emailInput.checkValidity()) {
                if (submitBtn.disabled) {
                    event.preventDefault();
                    return;
                }
                localStorage.setItem('cooldown_timestamp', Date.now());
                iniciarTemporizador(cooldownSegundos);
            }
        });
    </script>
</body>
</html>