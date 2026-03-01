<?php
require_once "Bd.php";
$db_connection_error = $con->connect_error;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Login - Pro Order</title>
    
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
            backdrop-filter: blur(15px);
            -webkit-backdrop-filter: blur(15px);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        input:focus {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.4);
        }
        /* Remove o fundo amarelo do preenchimento automático do Chrome */
        input:-webkit-autofill,
        input:-webkit-autofill:hover, 
        input:-webkit-autofill:focus {
            -webkit-text-fill-color: white;
            -webkit-box-shadow: 0 0 0px 1000px #1e293b inset;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6">
    
    <div class="w-full max-w-sm animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-10">
            <div class="inline-block p-4 bg-white/5 rounded-3xl mb-4 border border-white/10 shadow-2xl">
                <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-20 h-20 rounded-2xl">
            </div>
            <h1 class="text-3xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[10px] font-bold uppercase tracking-[0.3em] mt-1">Management System</p>
        </div>

        <div class="glass-card rounded-[2.5rem] p-8 shadow-2xl">
            
            <?php if (isset($_GET['erro'])): ?>
                <div class="mb-6 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-400 flex items-center gap-3 animate-bounce">
                    <span class="material-icons text-xl">error_outline</span>
                    <span class="text-xs font-bold uppercase">Credenciais Inválidas</span>
                </div>
            <?php endif; ?>

            <form action="ConfirmaLogin_mobile.php" method="post" class="space-y-5">
                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2 ml-1">Acesso</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">person</span>
                        <input type="text" name="Login" placeholder="Seu usuário" required autofocus 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-[10px] font-black text-slate-500 uppercase tracking-widest mb-2 ml-1">Segurança</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock</span>
                        <input type="password" id="Senha" name="Senha" placeholder="Sua senha" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium text-sm">
                        <span id="toggleSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white transition-colors">visibility_off</span>
                    </div>
                </div>

                <button type="submit" name="submit" 
                    class="w-full py-4 mt-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-900/30 active:scale-95 transition-all flex items-center justify-center gap-2">
                    Acessar Sistema
                    <span class="material-icons text-sm">arrow_forward</span>
                </button>

                <div class="grid grid-cols-1 gap-4 pt-6 text-center border-t border-white/5">
                    <a href="forgot_password_mobile.php" class="text-blue-400 hover:text-blue-300 text-[11px] font-bold uppercase tracking-wider transition-colors">Esqueci minha senha</a>
                    <a href="registrar_mobile.php" class="text-slate-400 hover:text-white text-[11px] font-bold uppercase tracking-wider transition-colors">Criar nova conta corporativa</a>
                </div>
            </form>
        </div>

        <p class="text-center text-slate-600 text-[10px] font-bold uppercase tracking-widest mt-10">
            &copy; <?php echo date('Y'); ?> Pro Order • v.01
        </p>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const passwordInput = document.getElementById('Senha');
            const togglePassword = document.getElementById('toggleSenha');

            togglePassword.addEventListener('click', function () {
                const isPassword = passwordInput.getAttribute('type') === 'password';
                passwordInput.setAttribute('type', isPassword ? 'text' : 'password');
                this.textContent = isPassword ? 'visibility' : 'visibility_off';
                this.classList.toggle('text-blue-500', isPassword);
            });
        });
    </script>
</body>
</html>