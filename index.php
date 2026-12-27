<?php
require_once 'auth.php';
require 'conexao.php';

// --- CARDS DE RESUMO (KPIs) ---
$sqlResumo = "
    SELECT
        COUNT(*) AS total,
        COUNT(*) FILTER (WHERE status_relatorios = 'PENDENTE') AS pendentes,
        COUNT(*) FILTER (WHERE concluido = 'SIM') AS concluidos,
        COUNT(*) FILTER (WHERE concluido = 'NÃO') AS em_aberto
    FROM ocorrencias
";
$resumo = $pdo->query($sqlResumo)->fetch();

// --- 1. GRÁFICO: Status 'PENDENTE' x Técnicos ---
$sqlPendentes = "
    SELECT tecnicos, COUNT(*) AS total
    FROM ocorrencias
    WHERE status_relatorios = 'PENDENTE'
    GROUP BY tecnicos
    ORDER BY total DESC
";
$pendentesData = $pdo->query($sqlPendentes)->fetchAll();

// --- 2. GRÁFICO: Falhas totais por tipo de falha ---
$sqlTotalFalhas = "
    SELECT falha, COUNT(*) AS total
    FROM ocorrencias
    GROUP BY falha
    ORDER BY total DESC
";
$totalFalhasData = $pdo->query($sqlTotalFalhas)->fetchAll();

// --- 3. GRÁFICO INTERATIVO: Total por Cidade + Detalhe por Tipo de Falha ---
$sqlPorCidade = "
    SELECT cidade, COUNT(*) AS total
    FROM ocorrencias
    GROUP BY cidade
    ORDER BY total DESC
";
$totalPorCidade = $pdo->query($sqlPorCidade)->fetchAll();

$sqlCidadeFalha = "
    SELECT cidade, falha, COUNT(*) AS total
    FROM ocorrencias
    GROUP BY cidade, falha
    ORDER BY total DESC
";
$cidadeFalhaRows = $pdo->query($sqlCidadeFalha)->fetchAll();

$falhasPorCidade = [];
foreach ($cidadeFalhaRows as $row) {
    $falhasPorCidade[$row['cidade']][] = [
        'falha' => $row['falha'],
        'total' => (int)$row['total']
    ];
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Dashboard — Gestão de Rede METRO_LESTE</title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; color: #1f2937; }
        .header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; }
        .user-info { font-size: 13px; color: #4b5563; margin-top: 4px; }
        .header-actions { display: flex; flex-wrap: wrap; gap: 10px; align-items: center; }
        .btn { padding: 10px 16px; text-decoration: none; border-radius: 6px; font-weight: bold; font-size: 14px; color: #fff; }
        .btn-blue { background: #2563eb; }
        .btn-purple { background: #7c3aed; }
        .btn-green { background: #16a34a; }
        .btn-teal { background: #0f766e; }
        .btn-red { background: #dc2626; }

        .kpi-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; margin-bottom: 20px; }
        .kpi-card { background: #fff; padding: 18px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); border-left: 5px solid #2563eb; }
        .kpi-card.red { border-left-color: #ef4444; }
        .kpi-card.green { border-left-color: #16a34a; }
        .kpi-card.amber { border-left-color: #d97706; }
        .kpi-label { font-size: 13px; color: #6b7280; margin-bottom: 6px; }
        .kpi-value { font-size: 28px; font-weight: bold; }

        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(460px, 1fr)); gap: 20px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        .full-width { grid-column: 1 / -1; }
        .card h2 { margin-top: 0; font-size: 17px; color: #111827; margin-bottom: 12px; }
        .subtitulo { font-size: 13px; color: #6b7280; margin-top: -8px; margin-bottom: 14px; }
        .empty { color: #6b7280; font-size: 14px; text-align: center; padding: 30px 0; }

        .split-panel { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; align-items: start; }
        .panel-header { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; }
        .panel-header h3 { margin: 0; font-size: 15px; color: #374151; }
        .filtro-select { padding: 6px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; background: #fff; }
        @media (max-width: 900px) { .split-panel { grid-template-columns: 1fr; } }
    </style>
</head>
<body>

    <div class="header">
        <div>
            <h1>Dashboard de Ocorrências — METRO_LESTE</h1>
            <div class="user-info">
                Logado como: <strong><?= htmlspecialchars($_SESSION['usuario_nome'] ?? '') ?></strong>
                (<?= htmlspecialchars($_SESSION['usuario_permissao'] ?? '') ?>)
            </div>
        </div>
        <div class="header-actions">
            <a href="ocorrencias.php" class="btn btn-blue">Gerenciar Ocorrências</a>
            <a href="rendicao.php" target="_blank" class="btn btn-purple">Passagem de Turno / Rendição</a>
            <a href="exportar.php" class="btn btn-green">Extrair Todos os Dados (CSV)</a>
            <?php if (isAdmin()): ?>
                <a href="usuarios.php" class="btn btn-teal">Administrar Usuários</a>
            <?php endif; ?>
            <a href="logout.php" class="btn btn-red">Sair</a>
        </div>
    </div>

    <div class="kpi-grid">
        <div class="kpi-card">
            <div class="kpi-label">Total de Ocorrências</div>
            <div class="kpi-value"><?= (int)$resumo['total'] ?></div>
        </div>
        <div class="kpi-card red">
            <div class="kpi-label">Relatórios Pendentes</div>
            <div class="kpi-value"><?= (int)$resumo['pendentes'] ?></div>
        </div>
        <div class="kpi-card green">
            <div class="kpi-label">Concluídos</div>
            <div class="kpi-value"><?= (int)$resumo['concluidos'] ?></div>
        </div>
        <div class="kpi-card amber">
            <div class="kpi-label">Não Concluídos</div>
            <div class="kpi-value"><?= (int)$resumo['em_aberto'] ?></div>
        </div>
    </div>

    <div class="grid">
        <div class="card">
            <h2>Relatórios Pendentes x Técnicos</h2>
            <?php if (empty($pendentesData)): ?>
                <p class="empty">Nenhum relatório pendente no momento.</p>
            <?php else: ?>
                <canvas id="chartPendentes"></canvas>
            <?php endif; ?>
        </div>

        <div class="card">
            <h2>Falhas Totais por Tipo de Falha</h2>
            <?php if (empty($totalFalhasData)): ?>
                <p class="empty">Nenhuma falha registrada.</p>
            <?php else: ?>
                <canvas id="chartTotalFalhas"></canvas>
            <?php endif; ?>
        </div>

        <!-- PAINEL INTERATIVO: CIDADE x TIPO DE FALHA -->
        <div class="card full-width">
            <h2>Falhas por Cidade e Tipo de Falha</h2>
            <p class="subtitulo">Clique na barra de uma cidade ou use o seletor para ver os tipos de falha daquela região.</p>

            <?php if (empty($totalPorCidade)): ?>
                <p class="empty">Nenhuma falha registrada por cidade.</p>
            <?php else: ?>
                <div class="split-panel">
                    <div>
                        <div class="panel-header">
                            <h3>Total de Falhas por Cidade</h3>
                        </div>
                        <canvas id="chartCidades"></canvas>
                    </div>

                    <div>
                        <div class="panel-header">
                            <h3 id="tituloDetalhe">Tipos de Falha — <?= htmlspecialchars($totalPorCidade[0]['cidade']) ?></h3>
                            <select id="selectCidade" class="filtro-select">
                                <?php foreach ($totalPorCidade as $c): ?>
                                    <option value="<?= htmlspecialchars($c['cidade']) ?>">
                                        <?= htmlspecialchars($c['cidade']) ?> (<?= (int)$c['total'] ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <canvas id="chartDetalheCidade"></canvas>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script>
        const pendentes = <?= json_encode($pendentesData) ?>;
        if (pendentes.length > 0) {
            new Chart(document.getElementById('chartPendentes'), {
                type: 'bar',
                data: {
                    labels: pendentes.map(item => item.tecnicos),
                    datasets: [{
                        label: 'Relatórios Pendentes',
                        data: pendentes.map(item => Number(item.total)),
                        backgroundColor: '#ef4444'
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }

        const totalFalhas = <?= json_encode($totalFalhasData) ?>;
        if (totalFalhas.length > 0) {
            new Chart(document.getElementById('chartTotalFalhas'), {
                type: 'bar',
                data: {
                    labels: totalFalhas.map(item => item.falha),
                    datasets: [{
                        label: 'Total de Ocorrências',
                        data: totalFalhas.map(item => Number(item.total)),
                        backgroundColor: '#2563eb'
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
                }
            });
        }

        const totalPorCidade = <?= json_encode($totalPorCidade) ?>;
        const falhasPorCidade = <?= json_encode($falhasPorCidade) ?>;

        if (totalPorCidade.length > 0) {
            let cidadeAtiva = totalPorCidade[0].cidade;
            let chartDetalhe = null;

            const coresBarra = () => totalPorCidade.map(item =>
                item.cidade === cidadeAtiva ? '#2563eb' : '#93c5fd'
            );

            const chartCidades = new Chart(document.getElementById('chartCidades'), {
                type: 'bar',
                data: {
                    labels: totalPorCidade.map(item => item.cidade),
                    datasets: [{
                        label: 'Total de Falhas',
                        data: totalPorCidade.map(item => Number(item.total)),
                        backgroundColor: coresBarra()
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } },
                    onClick: (event, elements) => {
                        if (elements.length > 0) {
                            const idx = elements[0].index;
                            selecionarCidade(totalPorCidade[idx].cidade);
                        }
                    }
                }
            });

            function selecionarCidade(cidade) {
                cidadeAtiva = cidade;
                document.getElementById('selectCidade').value = cidade;
                document.getElementById('tituloDetalhe').textContent = 'Tipos de Falha — ' + cidade;

                chartCidades.data.datasets[0].backgroundColor = coresBarra();
                chartCidades.update();

                const dados = falhasPorCidade[cidade] || [];

                if (chartDetalhe) {
                    chartDetalhe.destroy();
                }

                chartDetalhe = new Chart(document.getElementById('chartDetalheCidade'), {
                    type: 'bar',
                    data: {
                        labels: dados.map(d => d.falha),
                        datasets: [{
                            label: 'Ocorrências em ' + cidade,
                            data: dados.map(d => d.total),
                            backgroundColor: '#0d9488'
                        }]
                    },
                    options: {
                        indexAxis: 'y',
                        responsive: true,
                        plugins: { legend: { display: false } },
                        scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
                    }
                });
            }

            document.getElementById('selectCidade').addEventListener('change', function() {
                selecionarCidade(this.value);
            });

            selecionarCidade(cidadeAtiva);
        }
    </script>

</body>
</html>