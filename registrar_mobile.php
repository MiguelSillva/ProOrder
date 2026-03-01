<?php
require_once "Bd.php";
$db_connection_error = $con->connect_error;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Novo Registro - Pro Order</title>
    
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
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .campo-codigo {
            overflow: hidden;
            max-height: 0;
            opacity: 0;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }
        .campo-codigo.visible {
            max-height: 120px; 
            opacity: 1;
            margin-top: 1.5rem !important; 
        }
        input:focus {
            box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.4);
        }
        input::placeholder { color: #64748b; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-6 py-12">
    
    <div class="w-full max-w-sm animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-8">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-20 mx-auto mb-4 rounded-2xl shadow-2xl border border-white/10">
            <h1 class="text-2xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[10px] font-bold uppercase tracking-[0.3em] mt-1">Novo Registro de Acesso</p>
        </div>

        <div class="glass-card rounded-[2.5rem] p-8 shadow-2xl">
            <form id="formCadastro" action="criaLogin_mobile.php" method="post" class="space-y-5">
                
                <div>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">person</span>
                        <input type="text" id="Login" name="Login" placeholder="Usuário para login" required autofocus 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium text-sm">
                    </div>
                </div>

                <div>
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">alternate_email</span>
                        <input type="email" id="email" name="email" placeholder="E-mail corporativo" required 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium text-sm">
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock</span>
                        <input type="password" id="Senha" name="Senha" placeholder="Crie uma senha (mín. 8)" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium text-sm">
                        <span id="toggleSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white transition-colors">visibility_off</span>
                    </div>

                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">verified_user</span>
                        <input type="password" id="ConfirmaSenha" name="ConfirmaSenha" placeholder="Confirme sua senha" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium text-sm">
                    </div>
                </div>

                <div class="flex bg-slate-800/60 p-1.5 rounded-2xl border border-slate-700">
                    <label class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl cursor-pointer transition-all has-[:checked]:bg-blue-600 has-[:checked]:text-white text-slate-400 font-bold text-[10px] uppercase tracking-widest">
                        <input class="hidden" type="radio" name="cargo" id="cargoFuncionario" value="funcionario" checked>
                        <span>Funcionário</span>
                    </label>
                    <label class="flex-1 flex items-center justify-center gap-2 py-2.5 rounded-xl cursor-pointer transition-all has-[:checked]:bg-blue-600 has-[:checked]:text-white text-slate-400 font-bold text-[10px] uppercase tracking-widest">
                        <input class="hidden" type="radio" name="cargo" id="cargoGerente" value="gerente">
                        <span>Gerente</span>
                    </label>
                </div>
                
                <div id="campoCodigoFuncionario" class="campo-codigo visible">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-blue-500">vpn_key</span>
                        <input type="text" id="tokenFuncionario" name="token_funcionario" placeholder="Código de Registro Gerado" 
                            class="w-full pl-12 pr-4 py-4 bg-blue-500/10 border border-blue-500/30 rounded-2xl text-blue-100 placeholder-blue-300/50 outline-none transition-all font-bold text-sm">
                    </div>
                </div>

                <div id="campoCodigoGerente" class="campo-codigo">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-amber-500">admin_panel_settings</span>
                        <input type="password" id="codigoGerente" name="codigo_gerente" placeholder="Código Mestre de Gerente" 
                            class="w-full pl-12 pr-12 py-4 bg-amber-500/10 border border-amber-500/30 rounded-2xl text-amber-100 placeholder-amber-300/50 outline-none transition-all font-bold text-sm">
                    </div>
                </div>

                <button type="submit" name="submit" 
                    class="w-full py-4 mt-4 rounded-2xl bg-blue-600 hover:bg-blue-700 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-900/30 active:scale-95 transition-all flex items-center justify-center gap-2">
                    <span class="material-icons text-sm">person_add</span> 
                    Criar Minha Conta
                </button>

                <div class="pt-6 text-center border-t border-white/5">
                    <a href="login_mobile.php" class="text-slate-400 hover:text-white text-xs font-bold uppercase tracking-widest transition-colors inline-flex items-center gap-2">
                        <span class="material-icons text-sm">arrow_back</span>
                        Já tenho acesso
                    </a>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Toggle de visibilidade da senha
            const pwd = document.getElementById('Senha');
            const conf = document.getElementById('ConfirmaSenha');
            const toggle = document.getElementById('toggleSenha');

            toggle.addEventListener('click', () => {
                const type = pwd.type === 'password' ? 'text' : 'password';
                pwd.type = type;
                conf.type = type;
                toggle.textContent = type === 'password' ? 'visibility_off' : 'visibility';
                toggle.classList.toggle('text-blue-500');
            });

            // Validação básica de formulário
            document.getElementById('formCadastro').addEventListener('submit', function(e) {
                const s1 = pwd.value;
                const s2 = conf.value;

                if (s1.length < 8) {
                    e.preventDefault();
                    Swal.fire({ icon: 'error', title: 'Segurança', text: 'A senha deve conter no mínimo 8 caracteres.', confirmButtonColor: '#2563eb' });
                    return;
                }
                if (s1 !== s2) {
                    e.preventDefault();
                    Swal.fire({ icon: 'error', title: 'Divergência', text: 'As senhas digitadas não coincidem.', confirmButtonColor: '#2563eb' });
                }
            });

            // Lógica de exibição de campos de cargo
            document.querySelectorAll('input[name="cargo"]').forEach((radio) => {
                radio.addEventListener('change', function() {
                    const cFunc = document.getElementById('campoCodigoFuncionario');
                    const cGer = document.getElementById('campoCodigoGerente');
                    const iFunc = document.getElementById('tokenFuncionario');
                    const iGer = document.getElementById('codigoGerente');

                    if (this.value === 'gerente') {
                        cFunc.classList.remove('visible');
                        iFunc.required = false;
                        cGer.classList.add('visible');
                        iGer.required = true;
                    } else { 
                        cFunc.classList.add('visible');
                        iFunc.required = true;
                        cGer.classList.remove('visible');
                        iGer.required = false;
                    }
                });
            });
        });
    </script>
    
    <?php
        if (isset($_GET['erro'])) {
            $erros = [
                'campos_vazios' => 'Preencha todos os campos obrigatórios.',
                'email_invalido' => 'Formato de e-mail inválido.',
                'senha_curta' => 'A senha deve ter pelo menos 8 caracteres.',
                'senhas_nao_conferem' => 'As senhas não coincidem.',
                'codigo_invalido' => 'Código de gerente inválido.',
                'token_invalido' => 'Código de funcionário inválido ou já utilizado.',
                'usuario_existente' => 'Usuário ou e-mail já cadastrado.'
            ];
            $msg = $erros[$_GET['erro']] ?? 'Erro ao processar cadastro.';
            echo "<script>Swal.fire({ icon: 'error', title: 'Falha no Cadastro', text: '{$msg}', confirmButtonColor: '#2563eb' });</script>";
        }
    ?>
</body>
</html>