<?php
require_once "Bd.php";
$db_connection_error = $con->connect_error;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Pro Order</title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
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
        /* Ajuste para preenchimento automático do navegador */
        input:-webkit-autofill {
            -webkit-text-fill-color: white !important;
            -webkit-box-shadow: 0 0 0px 1000px #1e293b inset !important;
            transition: background-color 5000s ease-in-out 0s;
        }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6">
    
    <div class="w-full max-w-md animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-10">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-24 mx-auto mb-4 rounded-2xl shadow-2xl border border-white/10">
            <h1 class="text-3xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[11px] font-bold uppercase tracking-[0.3em] mt-2">Enterprise Management</p>
        </div>

        <div class="glass-card rounded-[2.5rem] p-10 shadow-2xl">
            
            <?php if (isset($_GET['erro'])): ?>
                <div class="mb-8 p-4 rounded-2xl bg-red-500/10 border border-red-500/20 text-red-400 flex items-center gap-3">
                    <span class="material-icons text-xl">error_outline</span>
                    <span class="text-sm font-semibold uppercase tracking-wide">Acesso negado. Verifique os dados.</span>
                </div>
            <?php endif; ?>

            <form action="ConfirmaLogin.php" method="post" class="space-y-6">
                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-3 ml-1">Credencial de Acesso</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">person</span>
                        <input type="text" id="Login" name="Login" placeholder="Usuário" required autofocus 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium">
                    </div>
                </div>

                <div>
                    <label class="block text-[11px] font-black text-slate-500 uppercase tracking-widest mb-3 ml-1">Chave de Segurança</label>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock</span>
                        <input type="password" id="Senha" name="Senha" placeholder="Senha" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white placeholder-slate-500 focus:border-blue-500 focus:bg-slate-800/60 outline-none transition-all font-medium">
                        <span id="toggleSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white transition-colors">visibility_off</span>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" name="submit" 
                        class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-900/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                        Autenticar
                        <span class="material-icons text-sm">shield</span>
                    </button>
                </div>

                <div class="flex justify-between items-center pt-8 text-xs border-t border-white/5">
                    <a href="Registrar.php" class="text-slate-400 hover:text-white font-bold uppercase tracking-widest transition-colors">Novo Registro</a>
                    <a href="forgot_password.php" class="text-blue-400 hover:text-blue-300 font-bold uppercase tracking-widest transition-colors">Recuperar Senha</a>
                </div>
            </form>
        </div>

        <div class="mt-12 text-center">
            <p class="text-slate-500 text-[10px] font-black uppercase tracking-[0.4em]">
                &copy; <?php echo date('Y'); ?> PRO ORDER PLATFORM
            </p>
        </div>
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

    <?php
    // Mantendo seus alertas originais com as cores do Pro Order
    if (isset($_GET['sucesso']) && $_GET['sucesso'] === 'cadastro_ok') {
        echo "<script>
            Swal.fire({
                icon: 'success',
                title: 'Acesso Liberado!',
                text: 'Sua conta foi criada. Autentique-se para começar.',
                confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-3xl' }
            });
        </script>";
    }

    if (isset($_GET['logout']) && $_GET['logout'] === 'sucesso') {
        echo "<script>
            Swal.fire({
                icon: 'info',
                title: 'Sessão Encerrada',
                text: 'Você saiu do Pro Order com segurança.',
                confirmButtonColor: '#2563eb',
                customClass: { popup: 'rounded-3xl' }
            });
        </script>";
    }
    ?>
</body>
</html>