<?php
require_once "Bd.php";
$db_connection_error = $con->connect_error;
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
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
            border: 1px solid rgba(255, 255, 255, 0.1);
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
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-6 py-12">
    
    <div class="w-full max-w-lg animate-in fade-in zoom-in duration-500">
        
        <div class="text-center mb-8">
            <img src="imagens/logo-pro-order.png" alt="Pro Order" class="w-24 mx-auto mb-4 rounded-2xl shadow-2xl border border-white/10">
            <h1 class="text-3xl font-black text-white tracking-tighter uppercase">Pro Order</h1>
            <p class="text-blue-400 text-[11px] font-bold uppercase tracking-[0.3em] mt-2">Criação de Conta Corporativa</p>
        </div>

        <div class="glass-card rounded-[2.5rem] p-10 shadow-2xl">
            <form id="formCadastro" action="CriaLogin.php" method="post" class="space-y-6">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">person</span>
                        <input type="text" id="Login" name="Login" placeholder="Usuário" required autofocus 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium">
                    </div>

                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">alternate_email</span>
                        <input type="email" id="email" name="email" placeholder="E-mail" required 
                            class="w-full pl-12 pr-4 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium">
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">lock</span>
                        <input type="password" id="Senha" name="Senha" placeholder="Senha (mín. 8)" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium">
                        <span id="toggleSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white transition-colors">visibility_off</span>
                    </div>

                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-slate-500 group-focus-within:text-blue-500 transition-colors">verified_user</span>
                        <input type="password" id="ConfirmaSenha" name="ConfirmaSenha" placeholder="Confirmar" required 
                            class="w-full pl-12 pr-12 py-4 bg-slate-800/40 border border-slate-700 rounded-2xl text-white outline-none transition-all font-medium">
                        <span id="toggleConfirmaSenha" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white transition-colors">visibility_off</span>
                    </div>
                </div>

                <div class="flex bg-slate-800/60 p-1.5 rounded-2xl border border-slate-700">
                    <label class="flex-1 flex items-center justify-center gap-2 py-3 rounded-xl cursor-pointer transition-all has-[:checked]:bg-blue-600 has-[:checked]:text-white text-slate-400 font-bold text-[11px] uppercase tracking-widest">
                        <input class="hidden" type="radio" name="cargo" id="cargoFuncionario" value="funcionario" checked>
                        <span>Sou Funcionário</span>
                    </label>
                    <label class="flex-1 flex items-center justify-center gap-2 py-3 rounded-xl cursor-pointer transition-all has-[:checked]:bg-blue-600 has-[:checked]:text-white text-slate-400 font-bold text-[11px] uppercase tracking-widest">
                        <input class="hidden" type="radio" name="cargo" id="cargoGerente" value="gerente">
                        <span>Sou Gerente</span>
                    </label>
                </div>
                
                <div id="campoCodigoFuncionario" class="campo-codigo visible">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-blue-500">vpn_key</span>
                        <input type="text" id="tokenFuncionario" name="token_funcionario" placeholder="Código de Registro Gerado pelo Gerente" 
                            class="w-full pl-12 pr-4 py-4 bg-blue-500/10 border border-blue-500/30 rounded-2xl text-blue-100 placeholder-blue-300/50 outline-none transition-all font-bold">
                    </div>
                </div>

                <div id="campoCodigoGerente" class="campo-codigo">
                    <div class="relative group">
                        <span class="material-icons absolute left-4 top-1/2 -translate-y-1/2 text-amber-500">admin_panel_settings</span>
                        <input type="password" id="codigoGerente" name="codigo_gerente" placeholder="Código Mestre de Gerente" 
                            class="w-full pl-12 pr-12 py-4 bg-amber-500/10 border border-amber-500/30 rounded-2xl text-amber-100 placeholder-amber-300/50 outline-none transition-all font-bold">
                        <span id="toggleCodigoGerente" class="material-icons absolute right-4 top-1/2 -translate-y-1/2 cursor-pointer text-slate-500 hover:text-white">visibility_off</span>
                    </div>
                </div>

                <button type="submit" name="submit" 
                    class="w-full py-4 rounded-2xl bg-blue-600 hover:bg-blue-500 text-white font-black text-sm uppercase tracking-widest shadow-xl shadow-blue-900/30 active:scale-[0.98] transition-all flex items-center justify-center gap-2">
                    <span class="material-icons text-sm">person_add</span> Finalizar Cadastro
                </button>

                <div class="text-center pt-4">
                    <a href="login.php" class="text-slate-400 hover:text-white text-xs font-bold uppercase tracking-widest transition-colors inline-flex items-center gap-2">
                        <span class="material-icons text-sm">arrow_back</span>
                        Já possuo acesso ao Pro Order
                    </a>
                </div>

            </form>
        </div>
    </div>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function setupPasswordToggle(inputId, toggleId) {
                const input = document.getElementById(inputId);
                const btn = document.getElementById(toggleId);
                if (input && btn) {
                    btn.addEventListener('click', () => {
                        const isPwd = input.type === 'password';
                        input.type = isPwd ? 'text' : 'password';
                        btn.textContent = isPwd ? 'visibility' : 'visibility_off';
                        btn.classList.toggle('text-blue-500', isPwd);
                    });
                }
            }

            setupPasswordToggle('Senha', 'toggleSenha');
            setupPasswordToggle('ConfirmaSenha', 'toggleConfirmaSenha');
            setupPasswordToggle('codigoGerente', 'toggleCodigoGerente');

            // Lógica de Troca de Cargo
            document.querySelectorAll('input[name="cargo"]').forEach((radio) => {
                radio.addEventListener('change', function() {
                    const cFunc = document.getElementById('campoCodigoFuncionario');
                    const iFunc = document.getElementById('tokenFuncionario');
                    const cGer = document.getElementById('campoCodigoGerente');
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

            // Validação
            document.getElementById('formCadastro').addEventListener('submit', function(e) {
                const s1 = document.getElementById('Senha').value;
                const s2 = document.getElementById('ConfirmaSenha').value;
                if (s1.length < 8) {
                    e.preventDefault();
                    Swal.fire({ icon: 'error', title: 'Segurança', text: 'A senha deve conter no mínimo 8 caracteres.', confirmButtonColor: '#2563eb' });
                } else if (s1 !== s2) {
                    e.preventDefault();
                    Swal.fire({ icon: 'error', title: 'Erro', text: 'As senhas não coincidem.', confirmButtonColor: '#2563eb' });
                }
            });
        });
    </script>
    
    <?php
    if (isset($_GET['erro'])) {
        $erros = [
            'campos_vazios' => 'Preencha todos os campos obrigatórios.',
            'email_invalido' => 'E-mail em formato inválido.',
            'senha_curta' => 'Senha muito curta (mínimo 8 caracteres).',
            'senhas_nao_coincidem' => 'As senhas digitadas são diferentes.',
            'codigo_invalido' => 'Código mestre de gerente incorreto.',
            'token_invalido' => 'Código de funcionário expirado ou inválido.',
            'usuario_existente' => 'Usuário ou E-mail já cadastrado.'
        ];
        $msg = $erros[$_GET['erro']] ?? 'Erro interno no processamento.';
        echo "<script>Swal.fire({ icon: 'error', title: 'Erro no Cadastro', text: '{$msg}', confirmButtonColor: '#2563eb' });</script>";
    }
    ?>
</body>
</html>