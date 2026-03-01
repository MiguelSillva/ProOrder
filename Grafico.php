<?php
session_start();
date_default_timezone_set('America/Sao_Paulo');
include 'Bd.php'; 

// Proteção de Acesso (Apenas Gerente)
if (!isset($_SESSION['cargo']) || strtolower($_SESSION['cargo']) !== 'gerente') {
    echo '
    <!DOCTYPE html>
    <html lang="pt-br">
    <head>
        <meta charset="utf-8"/>
        <meta content="width=device-width, initial-scale=1" name="viewport"/>
        <title>Acesso Restrito</title>
        <script src="https://cdn.tailwindcss.com"></script>
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;600;700&display=swap" rel="stylesheet"/>
    </head>
    <body class="bg-slate-900 flex items-center justify-center h-screen p-6">
        <div class="text-center bg-white p-12 rounded-3xl shadow-2xl max-w-md w-full"> 
            <div class="h-20 w-20 bg-red-100 text-red-600 rounded-full flex items-center justify-center mx-auto mb-6">
                <span class="material-icons" style="font-size: 48px;">lock</span>
            </div>
            <h1 class="text-3xl font-black text-slate-900 uppercase tracking-tighter">Acesso Restrito</h1> 
            <p class="text-slate-500 mt-4 font-medium">Esta área é exclusiva para a gerência do Pro Order.</p> 
            <a href="index.php" class="mt-8 inline-block bg-slate-900 hover:bg-black text-white font-bold px-10 py-3 rounded-xl transition-all active:scale-95"> Voltar ao Início </a>
        </div>
    </body>
    </html>';
    exit(); 
}

$Logado = $_SESSION['Nome'];

// --- CONSULTAS DE DADOS (Lógica original preservada) ---

// HOJE
$faturamento_dia = $con->query("SELECT SUM(valor) as total FROM vendas WHERE DATE(data) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$vendas_dia = $con->query("SELECT COUNT(id) as total FROM vendas WHERE DATE(data) = CURDATE()")->fetch_assoc()['total'] ?? 0;
$ticket_medio_dia = ($vendas_dia > 0) ? $faturamento_dia / $vendas_dia : 0;

// SEMANA
$faturamento_semana = $con->query("SELECT SUM(valor) as total FROM vendas WHERE data >= CURDATE() - INTERVAL 6 DAY")->fetch_assoc()['total'] ?? 0;
$vendas_semana = $con->query("SELECT COUNT(id) as total FROM vendas WHERE data >= CURDATE() - INTERVAL 6 DAY")->fetch_assoc()['total'] ?? 0;
$ticket_medio_semana = ($vendas_semana > 0) ? $faturamento_semana / $vendas_semana : 0;

// MÊS
$faturamento_mes = $con->query("SELECT SUM(valor) as total FROM vendas WHERE data >= CURDATE() - INTERVAL 29 DAY")->fetch_assoc()['total'] ?? 0;
$vendas_mes = $con->query("SELECT COUNT(id) as total FROM vendas WHERE data >= CURDATE() - INTERVAL 29 DAY")->fetch_assoc()['total'] ?? 0;
$ticket_medio_mes = ($vendas_mes > 0) ? $faturamento_mes / $vendas_mes : 0;

// ANO
$faturamento_ano = $con->query("SELECT SUM(valor) as total FROM vendas WHERE data >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)")->fetch_assoc()['total'] ?? 0;
$vendas_ano = $con->query("SELECT COUNT(id) as total FROM vendas WHERE data >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)")->fetch_assoc()['total'] ?? 0;
$ticket_medio_ano = ($vendas_ano > 0) ? $faturamento_ano / $vendas_ano : 0;

$mesas_ativas = $con->query("SELECT COUNT(id_mesa) as total FROM mesa WHERE status_mesa = 0")->fetch_assoc()['total'] ?? 0;

$kpiData = [
    'today' => ['faturamento' => $faturamento_dia, 'vendas' => $vendas_dia, 'ticket' => $ticket_medio_dia],
    'week'  => ['faturamento' => $faturamento_semana, 'vendas' => $vendas_semana, 'ticket' => $ticket_medio_semana],
    'month' => ['faturamento' => $faturamento_mes, 'vendas' => $vendas_mes, 'ticket' => $ticket_medio_mes],
    'year'  => ['faturamento' => $faturamento_ano, 'vendas' => $vendas_ano, 'ticket' => $ticket_medio_ano]
];
$kpiData_json = json_encode($kpiData);

// Dados do Gráfico de Hoje (Horas)
$labels_hoje = []; for ($h = 0; $h < 24; $h++) { $labels_hoje[] = str_pad($h, 2, '0', STR_PAD_LEFT) . 'h'; }
$data_hoje = array_fill(0, 24, 0);
$result_hoje = $con->query("SELECT HOUR(data) as hora, SUM(valor) as total FROM vendas WHERE DATE(data) = CURDATE() GROUP BY hora");
if ($result_hoje) { while($row = $result_hoje->fetch_assoc()) { $data_hoje[$row['hora']] = $row['total']; } }
$labels_hoje_json = json_encode($labels_hoje); $data_hoje_json = json_encode($data_hoje);

// Dados do Gráfico Semanal
$labels_semana = []; $data_semana = [];
for ($i = 6; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    $labels_semana[] = date('d/m', strtotime($data));
    $result_semana = $con->query("SELECT SUM(valor) as total FROM vendas WHERE DATE(data) = '$data'");
    $data_semana[] = $result_semana->fetch_assoc()['total'] ?? 0;
}
$labels_semana_json = json_encode($labels_semana); $data_semana_json = json_encode($data_semana);

// Dados do Gráfico Mensal
$labels_mes = []; $data_mes = [];
for ($i = 29; $i >= 0; $i--) {
    $data = date('Y-m-d', strtotime("-$i days"));
    $labels_mes[] = date('d/m', strtotime($data));
    $result_mes = $con->query("SELECT SUM(valor) as total FROM vendas WHERE DATE(data) = '$data'");
    $data_mes[] = $result_mes->fetch_assoc()['total'] ?? 0;
}
$labels_mes_json = json_encode($labels_mes); $data_mes_json = json_encode($data_mes);

// Dados do Gráfico Anual
$labels_ano = [];
$meses_pt = ['Jan', 'Fev', 'Mar', 'Abr', 'Mai', 'Jun', 'Jul', 'Ago', 'Set', 'Out', 'Nov', 'Dez'];
for ($i = 11; $i >= 0; $i--) {
    $timestamp = strtotime("-$i month");
    $mes_numero = (int)date('n', $timestamp) - 1;
    $ano_curto = date('y', $timestamp);
    $labels_ano[] = $meses_pt[$mes_numero] . '/' . $ano_curto;
}
$vendas_por_mes_ano = [];
$result_ano = $con->query("SELECT DATE_FORMAT(data, '%Y-%m') as mes_ano, SUM(valor) as total FROM vendas WHERE data >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH) GROUP BY mes_ano ORDER BY mes_ano ASC");
if($result_ano){ while($row = $result_ano->fetch_assoc()){ $vendas_por_mes_ano[$row['mes_ano']] = $row['total']; } }
$data_ano = [];
for ($i = 11; $i >= 0; $i--) {
    $mes_chave = date('Y-m', strtotime("-$i month"));
    $data_ano[] = $vendas_por_mes_ano[$mes_chave] ?? 0;
}
$data_ano_json = json_encode($data_ano); $labels_ano_json = json_encode($labels_ano);

// TOP 5 PRODUTOS
$result_top_produtos = $con->query("SELECT p.nomeProduto, SUM(pp.quantidade) as total_vendido FROM pedido_produtos pp JOIN produtos p ON pp.id_produto = p.id GROUP BY p.nomeProduto ORDER BY total_vendido DESC LIMIT 5");
$labels_produtos = []; $data_produtos = [];
if($result_top_produtos){ while ($row = $result_top_produtos->fetch_assoc()) { $labels_produtos[] = $row['nomeProduto']; $data_produtos[] = $row['total_vendido']; } }
$labels_produtos_json = json_encode($labels_produtos); $data_produtos_json = json_encode($data_produtos);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1" name="viewport"/>
    <title>Analytics - Pro Order</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"/>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <style> 
        body { font-family: 'Inter', sans-serif; } 
        .filter-btn-active { background-color: #2563eb; color: white; box-shadow: 0 4px 12px rgba(37, 99, 235, 0.2); }
        .card-stats { transition: transform 0.2s ease; }
        .card-stats:hover { transform: translateY(-4px); }
    </style>
</head>
<body class="bg-slate-50">
    <div class="flex">
        <?php 
            $pagina_atual = 'dashboard'; 
            include 'sidebar.php'; 
        ?>

        <main class="ml-72 p-8 w-full min-h-screen">
            <header class="flex justify-between items-start mb-10">
                <div>
                    <h1 class="text-3xl font-black text-slate-900 tracking-tight">Painel Analítico</h1>
                    <p class="text-slate-500 font-medium">Gestão de desempenho e faturamento Pro Order.</p>
                </div>
                <div class="flex items-center gap-3 bg-white p-2 rounded-2xl border border-slate-200 shadow-sm">
                    <span class="material-icons text-blue-600">event</span>
                    <input type="date" id="date-picker" class="border-none focus:ring-0 text-sm font-bold text-slate-700 cursor-pointer">
                </div>
            </header>

            <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-10">
                <div class="card-stats bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="h-12 w-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center">
                            <span class="material-icons">payments</span>
                        </div>
                        <span class="text-[10px] font-black text-emerald-500 bg-emerald-50 px-2 py-1 rounded-lg">Faturamento</span>
                    </div>
                    <p id="faturamento-card-titulo" class="text-xs font-bold text-slate-400 uppercase tracking-widest">Carregando...</p>
                    <p id="faturamento-card-valor" class="text-2xl font-black text-slate-900 mt-1">R$ 0,00</p>
                </div>

                <div class="card-stats bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="h-12 w-12 bg-indigo-50 text-indigo-600 rounded-2xl flex items-center justify-center">
                            <span class="material-icons">receipt_long</span>
                        </div>
                        <span class="text-[10px] font-black text-indigo-500 bg-indigo-50 px-2 py-1 rounded-lg">Volume</span>
                    </div>
                    <p id="vendas-card-titulo" class="text-xs font-bold text-slate-400 uppercase tracking-widest">Carregando...</p>
                    <p id="vendas-card-valor" class="text-2xl font-black text-slate-900 mt-1">0</p>
                </div>

                <div class="card-stats bg-white rounded-3xl shadow-sm border border-slate-200 p-6">
                    <div class="flex items-center justify-between mb-4">
                        <div class="h-12 w-12 bg-violet-50 text-violet-600 rounded-2xl flex items-center justify-center">
                            <span class="material-icons">analytics</span>
                        </div>
                        <span class="text-[10px] font-black text-violet-500 bg-violet-50 px-2 py-1 rounded-lg">Média</span>
                    </div>
                    <p id="ticket-card-titulo" class="text-xs font-bold text-slate-400 uppercase tracking-widest">Carregando...</p>
                    <p id="ticket-card-valor" class="text-2xl font-black text-slate-900 mt-1">R$ 0,00</p>
                </div>

                <div class="card-stats bg-[#0f172a] rounded-3xl shadow-xl p-6 text-white">
                    <div class="flex items-center justify-between mb-4">
                        <div class="h-12 w-12 bg-blue-600 text-white rounded-2xl flex items-center justify-center shadow-lg shadow-blue-900/50">
                            <span class="material-icons">table_restaurant</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <div class="w-1.5 h-1.5 bg-blue-400 rounded-full animate-pulse"></div>
                            <span class="text-[10px] font-black text-blue-400 uppercase tracking-widest">Live</span>
                        </div>
                    </div>
                    <p class="text-xs font-bold text-slate-400 uppercase tracking-widest">Mesas Ativas</p>
                    <p class="text-3xl font-black text-white mt-1"><?php echo $mesas_ativas; ?></p>
                </div>
            </section>
            
            <section class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <div class="lg:col-span-2 bg-white rounded-[2rem] shadow-sm border border-slate-200 overflow-hidden">
                    <div class="p-8 pb-0 flex flex-wrap justify-between items-center gap-4">
                        <div>
                            <h3 id="chartTitle" class="text-xl font-extrabold text-slate-900 tracking-tight">Desempenho de Vendas</h3>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-1">Fluxo de Caixa por período</p>
                        </div>
                        <div class="flex bg-slate-100 p-1 rounded-xl border border-slate-200">
                            <button data-period="today" class="filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all">Hoje</button>
                            <button data-period="week" class="filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all">Semana</button>
                            <button data-period="month" class="filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all">Mês</button>
                            <button data-period="year" class="filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all">Ano</button>
                        </div>
                    </div>
                    <div class="p-8 h-[400px]">
                        <canvas id="vendasChart"></canvas>
                    </div>
                </div>

                <div class="bg-white rounded-[2rem] shadow-sm border border-slate-200 p-8 flex flex-col">
                    <div class="mb-8">
                        <h3 class="text-xl font-extrabold text-slate-900 tracking-tight">Ranking de Itens</h3>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-widest mt-1">Os 5 mais pedidos</p>
                    </div>
                    <div class="flex-grow">
                         <canvas id="topProdutosChart"></canvas>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const kpiData = <?php echo $kpiData_json; ?>;
        const formatCurrency = (v) => (parseFloat(v) || 0).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });

        const salesData = {
            today: { labels: <?php echo $labels_hoje_json; ?>, data: <?php echo $data_hoje_json; ?>, title: 'Vendas nas últimas 24h' },
            week: { labels: <?php echo $labels_semana_json; ?>, data: <?php echo $data_semana_json; ?>, title: 'Desempenho Semanal' },
            month: { labels: <?php echo $labels_mes_json; ?>, data: <?php echo $data_mes_json; ?>, title: 'Performance Mensal' },
            year: { labels: <?php echo $labels_ano_json; ?>, data: <?php echo $data_ano_json; ?>, title: 'Consolidado Anual' }
        };

        // --- Gráfico de Linha (Vendas) ---
        const ctxVendas = document.getElementById('vendasChart').getContext('2d');
        const gradient = ctxVendas.createLinearGradient(0, 0, 0, 400);
        gradient.addColorStop(0, 'rgba(37, 99, 235, 0.2)');
        gradient.addColorStop(1, 'rgba(37, 99, 235, 0)');

        const vendasChart = new Chart(ctxVendas, {
            type: 'line',
            data: {
                labels: [],
                datasets: [{
                    label: 'Faturamento', data: [],
                    backgroundColor: gradient, borderColor: '#2563eb',
                    borderWidth: 4, pointBackgroundColor: '#fff', pointBorderColor: '#2563eb',
                    pointBorderWidth: 3, pointRadius: 5, pointHoverRadius: 8,
                    fill: true, tension: 0.4
                }]
            },
            options: {
                responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false }, tooltip: { padding: 12, borderRadius: 12 } },
                scales: {
                    y: { grid: { borderDash: [5, 5], color: '#e2e8f0' }, ticks: { font: { weight: 'bold' }, callback: v => formatCurrency(v) } },
                    x: { grid: { display: false }, ticks: { font: { weight: 'bold' } } }
                }
            }
        });

        // --- Atualização de Dados ---
        const filterButtons = document.querySelectorAll('.filter-btn');
        function updateDashboard(period) {
            const { labels, data, title } = salesData[period];
            vendasChart.data.labels = labels;
            vendasChart.data.datasets[0].data = data;
            vendasChart.update();
            document.getElementById('chartTitle').innerText = title;

            const newKpi = kpiData[period];
            document.getElementById('faturamento-card-valor').textContent = formatCurrency(newKpi.faturamento);
            document.getElementById('vendas-card-valor').textContent = newKpi.vendas;
            document.getElementById('ticket-card-valor').textContent = formatCurrency(newKpi.ticket);

            const suffixes = { today: 'de Hoje', week: 'da Semana', month: 'do Mês', year: 'do Ano' };
            document.getElementById('faturamento-card-titulo').textContent = 'Faturamento ' + suffixes[period];
            document.getElementById('vendas-card-titulo').textContent = 'Pedidos ' + suffixes[period];
            document.getElementById('ticket-card-titulo').textContent = 'Ticket Médio ' + suffixes[period];

            filterButtons.forEach(btn => {
                const active = btn.dataset.period === period;
                btn.className = active ? 'filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all filter-btn-active' : 'filter-btn px-4 py-2 text-[10px] font-black uppercase tracking-tighter rounded-lg transition-all text-slate-500 hover:text-slate-900';
            });
        }

        filterButtons.forEach(btn => btn.addEventListener('click', () => updateDashboard(btn.dataset.period)));

        // --- Consulta por Data ---
        document.getElementById('date-picker').addEventListener('change', async function() {
            if (!this.value) return;
            Swal.fire({ title: 'Analisando...', didOpen: () => Swal.showLoading() });
            try {
                const r = await fetch(`api_vendas_por_dia.php?date=${this.value}`);
                const d = await r.json();
                Swal.fire({
                    title: `Relatório de ${this.value.split('-').reverse().join('/')}`,
                    html: `<div class="p-4 bg-slate-50 rounded-2xl"><p class="text-xl">Vendas: <b>${d.total_vendas}</b></p><p class="text-xl text-blue-600">Total: <b>${formatCurrency(d.faturamento)}</b></p></div>`,
                    icon: 'info', confirmButtonColor: '#2563eb'
                });
            } catch (e) { Swal.fire('Erro', 'Falha ao buscar dados', 'error'); }
        });

        // --- Gráfico Top Produtos ---
        const ctxProd = document.getElementById('topProdutosChart').getContext('2d');
        new Chart(ctxProd, {
            type: 'bar',
            data: {
                labels: <?php echo $labels_produtos_json; ?>,
                datasets: [{
                    data: <?php echo $data_produtos_json; ?>,
                    backgroundColor: ['#0f172a', '#1e293b', '#334155', '#475569', '#64748b'],
                    borderRadius: 12, borderSkipped: false, barThickness: 20
                }]
            },
            options: {
                indexAxis: 'y', responsive: true, maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { 
                    x: { grid: { display: false }, ticks: { display: false } },
                    y: { grid: { display: false }, ticks: { font: { weight: 'bold', size: 11 } } }
                }
            }
        });

        updateDashboard('week'); // Inicializa na semana
    });
    </script>
</body>
</html>