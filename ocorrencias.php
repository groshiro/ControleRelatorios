<?php
require_once 'auth.php';
require 'conexao.php';
require 'listas.php';

$mensagem = '';
$tipoAlerta = 'sucesso';

// --- EXCLUIR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'excluir') {
    $idExcluir = (int)$_POST['id'];
    $stmt = $pdo->prepare("DELETE FROM ocorrencias WHERE id = :id");
    $stmt->execute([':id' => $idExcluir]);
    header("Location: ocorrencias.php?msg=excluido");
    exit;
}

// --- RENDIÇÃO (TROCA DE TURNO) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'render') {
    $idRender = (int)$_POST['id'];
    $novoTecnico = trim($_POST['novo_tecnico']);
    $obsRendicao = trim($_POST['obs_rendicao'] ?? '');

    if ($idRender > 0 && $novoTecnico !== '') {
        $stmt = $pdo->prepare("SELECT tecnicos, rendicao, concluido FROM ocorrencias WHERE id = :id");
        $stmt->execute([':id' => $idRender]);
        $atual = $stmt->fetch();

        if ($atual && $atual['concluido'] === 'NÃO') {
            $agora = date('d/m H:i');
            $registroTroca = "$agora: {$atual['tecnicos']} -> $novoTecnico";
            if ($obsRendicao !== '') {
                $registroTroca .= " ($obsRendicao)";
            }

            $historicoRendicao = !empty($atual['rendicao'])
                ? $atual['rendicao'] . " | " . $registroTroca
                : $registroTroca;

            $stmtUp = $pdo->prepare("
                UPDATE ocorrencias
                SET tecnicos = :novo_tecnico,
                    rendicao = :rendicao
                WHERE id = :id
            ");
            $stmtUp->execute([
                ':novo_tecnico' => $novoTecnico,
                ':rendicao'     => $historicoRendicao,
                ':id'           => $idRender
            ]);

            header("Location: ocorrencias.php?msg=rendido");
            exit;
        }
    }
}

// --- CADASTRAR OU EDITAR ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'salvar') {
    $id = !empty($_POST['id']) ? (int)$_POST['id'] : null;
    $dataFormatada = str_replace('T', ' ', $_POST['data']) . ':00';

    $ticket = $_POST['ticket'];
    $incidente = strtoupper(trim($_POST['incidente']));

    $padroes = [
        'OUTAGE' => '/^INM0000\d{7}$/',
        'RAL'    => '/^RAL-\d{6}\/\d{4}$/',
        'REC'    => '/^REC-\d{6}\/\d{4}$/'
    ];

    if (!isset($padroes[$ticket]) || !preg_match($padroes[$ticket], $incidente)) {
        header("Location: ocorrencias.php?msg=formato_invalido");
        exit;
    }

    $dados = [
        ':status_relatorios'     => mb_strtoupper(trim($_POST['status_relatorios']), 'UTF-8'),
        ':data'                  => $dataFormatada,
        ':incidente'             => $incidente,
        ':ticket'                => $ticket,
        ':evento'                => trim($_POST['evento']),
        ':endereco'              => trim($_POST['endereco']),
        ':ponto_teste'           => trim($_POST['ponto_teste'] ?? ''),
        ':observacoes'           => trim($_POST['observacoes'] ?? ''),
        ':falha'                 => $_POST['falha'],
        ':tecnicos'              => trim($_POST['tecnicos']),
        ':rendicao'              => trim($_POST['rendicao']),
        ':concluido'             => mb_strtoupper(trim($_POST['concluido']), 'UTF-8'),
        ':responsavel_relatorio' => trim($_POST['responsavel_relatorio']),
        ':area'                  => $_POST['area'],
        ':cidade'                => $_POST['cidade']
    ];

    if ($id) {
        $sql = "UPDATE ocorrencias SET
                    status_relatorios = :status_relatorios,
                    data = :data,
                    incidente = :incidente,
                    ticket = :ticket,
                    evento = :evento,
                    endereco = :endereco,
                    ponto_teste = :ponto_teste,
                    observacoes = :observacoes,
                    falha = :falha,
                    tecnicos = :tecnicos,
                    rendicao = :rendicao,
                    concluido = :concluido,
                    responsavel_relatorio = :responsavel_relatorio,
                    area = :area,
                    cidade = :cidade
                WHERE id = :id";
        $dados[':id'] = $id;
        $pdo->prepare($sql)->execute($dados);
        header("Location: ocorrencias.php?msg=atualizado");
        exit;
    } else {
        $sql = "INSERT INTO ocorrencias (
                    status_relatorios, data, incidente, ticket, evento, endereco,
                    ponto_teste, observacoes, falha, tecnicos, rendicao, concluido,
                    responsavel_relatorio, area, cidade
                ) VALUES (
                    :status_relatorios, :data, :incidente, :ticket, :evento, :endereco,
                    :ponto_teste, :observacoes, :falha, :tecnicos, :rendicao, :concluido,
                    :responsavel_relatorio, :area, :cidade
                )";
        $pdo->prepare($sql)->execute($dados);
        header("Location: ocorrencias.php?msg=criado");
        exit;
    }
}

// --- CARREGAR REGISTRO PARA EDIÇÃO ---
$registroEdicao = null;
if (isset($_GET['editar'])) {
    $stmt = $pdo->prepare("SELECT * FROM ocorrencias WHERE id = :id");
    $stmt->execute([':id' => (int)$_GET['editar']]);
    $registroEdicao = $stmt->fetch();
}

// --- LISTAR TODOS OS REGISTROS ---
$ocorrencias = $pdo->query("SELECT * FROM ocorrencias ORDER BY data DESC")->fetchAll();

$mensagensMapa = [
    'criado'           => 'Ocorrência cadastrada com sucesso!',
    'atualizado'       => 'Ocorrência atualizada com sucesso!',
    'excluido'         => 'Ocorrência excluída com sucesso!',
    'rendido'          => 'Rendição registrada e técnico atuando atualizado com sucesso!',
    'formato_invalido' => 'Formato de incidente inválido! Use INM0000XXXXXXX (OUTAGE), RAL-XXXXXX/AAAA (RAL) ou REC-XXXXXX/AAAA (REC).'
];
if (isset($_GET['msg']) && isset($mensagensMapa[$_GET['msg']])) {
    $mensagem = $mensagensMapa[$_GET['msg']];
    if ($_GET['msg'] === 'formato_invalido') {
        $tipoAlerta = 'erro';
    }
}

function e($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}

$dataInput = $registroEdicao
    ? date('Y-m-d\TH:i', strtotime($registroEdicao['data']))
    : date('Y-m-d\TH:i');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Gerenciar Ocorrências — METRO_LESTE</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 20px; }
        .top-actions { display: flex; flex-wrap: wrap; gap: 8px; }
        .btn { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 14px; font-weight: bold; }
        .btn-primary { background: #2563eb; color: #fff; }
        .btn-purple { background: #7c3aed; color: #fff; }
        .btn-secondary { background: #6b7280; color: #fff; }
        .btn-edit { background: #d97706; color: #fff; padding: 5px 10px; font-size: 12px; }
        .btn-render { background: #7c3aed; color: #fff; padding: 5px 10px; font-size: 12px; }
        .btn-delete { background: #dc2626; color: #fff; padding: 5px 10px; font-size: 12px; }
        .alert { padding: 12px; border-radius: 6px; margin-bottom: 20px; }
        .alert-sucesso { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-erro { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); margin-bottom: 25px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 15px; }
        .form-group { display: flex; flex-direction: column; }
        .form-group.full { grid-column: 1 / -1; }
        label { font-size: 13px; font-weight: bold; margin-bottom: 5px; color: #374151; }
        input, select, textarea { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; font-family: Arial, sans-serif; }
        textarea { resize: vertical; min-height: 60px; }
        .actions { margin-top: 18px; display: flex; gap: 10px; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: left; white-space: nowrap; }
        th { background: #f9fafb; color: #374151; }
        .upper { text-transform: uppercase; }
        .inline-form { display: inline; }

        /* Modal de Rendição */
        .modal-overlay {
            display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.5);
            justify-content: center; align-items: center; z-index: 1000;
        }
        .modal-box {
            background: #fff; padding: 24px; border-radius: 10px; width: 100%; max-width: 440px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
        }
        .modal-box h3 { margin-top: 0; color: #111827; }
        .modal-info { background: #f3f4f6; padding: 10px; border-radius: 6px; font-size: 13px; margin-bottom: 15px; }
        .modal-box .form-group { margin-bottom: 14px; }
        .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 16px; }
    </style>
</head>
<body>

    <div class="top-bar">
        <h1>Gerenciar Ocorrências — METRO_LESTE</h1>
        <div class="top-actions">
            <a href="index.php" class="btn btn-secondary">Ver Dashboard</a>
            <a href="rendicao.php" target="_blank" class="btn btn-purple">Passagem de Turno / Rendição</a>
            <a href="exportar.php" class="btn btn-primary">Exportar CSV</a>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipoAlerta ?>"><?= e($mensagem) ?></div>
    <?php endif; ?>

    <!-- FORMULÁRIO DE CADASTRO / EDIÇÃO -->
    <div class="card">
        <h2><?= $registroEdicao ? 'Editar Ocorrência #' . e($registroEdicao['id']) : 'Nova Ocorrência' ?></h2>
        <form method="POST" action="ocorrencias.php">
            <input type="hidden" name="acao" value="salvar">
            <input type="hidden" name="id" value="<?= e($registroEdicao['id'] ?? '') ?>">

            <div class="form-grid">
                <div class="form-group">
                    <label>Status Relatório</label>
                    <select name="status_relatorios" required>
                        <?php foreach ($LISTA_STATUS as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['status_relatorios'] ?? 'PENDENTE') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Data e Hora</label>
                    <input type="datetime-local" name="data" value="<?= e($dataInput) ?>" required>
                </div>

                <div class="form-group">
                    <label>Tipo Ticket (RAL, REC, OUTAGE)</label>
                    <select name="ticket" id="campoTicket" required>
                        <?php foreach ($LISTA_TICKET as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['ticket'] ?? '') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Numero Ticket</label>
                    <input type="text" name="incidente" id="campoIncidente" value="<?= e($registroEdicao['incidente'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Evento</label>
                    <input type="text" name="evento" value="<?= e($registroEdicao['evento'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Falha</label>
                    <select name="falha" required>
                        <?php foreach ($LISTA_FALHA as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['falha'] ?? '') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Técnicos (Atuando)</label>
                    <input type="text" name="tecnicos" value="<?= e($registroEdicao['tecnicos'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Rendição (Histórico)</label>
                    <input type="text" name="rendicao" value="<?= e($registroEdicao['rendicao'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Concluído</label>
                    <select name="concluido" required>
                        <?php foreach ($LISTA_CONCLUIDO as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['concluido'] ?? 'NÃO') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Responsável Relatório</label>
                    <input type="text" name="responsavel_relatorio" value="<?= e($registroEdicao['responsavel_relatorio'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label>Área</label>
                    <select name="area" required>
                        <?php foreach ($LISTA_AREA as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['area'] ?? 'METRO_LESTE') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Cidade</label>
                    <select name="cidade" required>
                        <?php foreach ($LISTA_CIDADE as $op): ?>
                            <option value="<?= e($op) ?>" <?= ($registroEdicao['cidade'] ?? '') === $op ? 'selected' : '' ?>>
                                <?= e($op) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Ponto de Teste</label>
                    <input type="text" name="ponto_teste" value="<?= e($registroEdicao['ponto_teste'] ?? '') ?>" placeholder="Ex.: CEO-04 / DIO Hub GRU">
                </div>

                <div class="form-group full">
                    <label>Observações</label>
                    <textarea name="observacoes" placeholder="Detalhes adicionais da ocorrência..."><?= e($registroEdicao['observacoes'] ?? '') ?></textarea>
                </div>

                <div class="form-group full">
                    <label>Endereço</label>
                    <input type="text" name="endereco" value="<?= e($registroEdicao['endereco'] ?? '') ?>">
                </div>
            </div>

            <div class="actions">
                <button type="submit" class="btn btn-primary">
                    <?= $registroEdicao ? 'Salvar Alterações' : 'Cadastrar Ocorrência' ?>
                </button>
                <?php if ($registroEdicao): ?>
                    <a href="ocorrencias.php" class="btn btn-secondary">Cancelar Edição</a>
                <?php endif; ?>
            </div>
        </form>
    </div>

    <!-- TABELA DE REGISTROS -->
    <div class="card">
        <h2>Ocorrências Registradas (<?= count($ocorrencias) ?>)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Status</th>
                        <th>Data</th>
                        <th>Numero Ticket</th>
                        <th>Tipo Ticket</th>
                        <th>Cidade</th>
                        <th>Endereço</th>
                        <th>Ponto de Teste</th>
                        <th>Observações</th>
                        <th>Falha</th>
                        <th>Técnicos (Atuando)</th>
                        <th>Rendição</th>
                        <th>Concluído</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ocorrencias as $row): ?>
                        <tr>
                            <td><?= e($row['id']) ?></td>
                            <td class="upper"><?= e($row['status_relatorios']) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($row['data'])) ?></td>
                            <td><?= e($row['incidente']) ?></td>
                            <td><?= e($row['ticket']) ?></td>
                            <td><?= e($row['cidade']) ?></td>
                            <td><?= e($row['endereco']) ?></td>
                            <td><?= e($row['ponto_teste'] ?? '') ?></td>
                            <td><?= e($row['observacoes'] ?? '') ?></td>
                            <td><?= e($row['falha']) ?></td>
                            <td><?= e($row['tecnicos']) ?></td>
                            <td><?= e($row['rendicao']) ?></td>
                            <td class="upper"><?= e($row['concluido']) ?></td>
                            <td>
                                <?php if ($row['concluido'] === 'NÃO'): ?>
                                    <button type="button" class="btn btn-render"
                                        onclick="abrirModalRendicao(
                                            <?= (int)$row['id'] ?>,
                                            '<?= e($row['incidente']) ?>',
                                            '<?= e($row['tecnicos']) ?>'
                                        )">
                                        Render
                                    </button>
                                <?php endif; ?>
                                <a href="ocorrencias.php?editar=<?= e($row['id']) ?>" class="btn btn-edit">Editar</a>
                                <form method="POST" action="ocorrencias.php" class="inline-form" onsubmit="return confirm('Tem certeza que deseja excluir o registro #<?= e($row['id']) ?>?');">
                                    <input type="hidden" name="acao" value="excluir">
                                    <input type="hidden" name="id" value="<?= e($row['id']) ?>">
                                    <button type="submit" class="btn btn-delete">Excluir</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($ocorrencias)): ?>
                        <tr><td colspan="14">Nenhuma ocorrência cadastrada.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL DE RENDIÇÃO (TROCA DE TURNO) -->
    <div id="modalRendicao" class="modal-overlay">
        <div class="modal-box">
            <h3>Rendição — Troca de Turno</h3>
            <div class="modal-info">
                <strong>Numero Ticket:</strong> <span id="modalIncidente"></span><br>
                <strong>Técnico(s) Saindo:</strong> <span id="modalTecnicoAtual"></span>
            </div>
            <form method="POST" action="ocorrencias.php">
                <input type="hidden" name="acao" value="render">
                <input type="hidden" name="id" id="modalId">

                <div class="form-group">
                    <label>Técnico(s) que irá(ão) render *</label>
                    <input type="text" name="novo_tecnico" id="modalNovoTecnico" placeholder="Ex.: João Souza / Pedro Alves" required>
                </div>

                <div class="form-group">
                    <label>Observação da passagem de turno (opcional)</label>
                    <input type="text" name="obs_rendicao" placeholder="Ex.: Aguardando liberação da concessionária">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="fecharModalRendicao()">Cancelar</button>
                    <button type="submit" class="btn btn-render" style="padding: 8px 14px; font-size: 14px;">Confirmar Rendição</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const regrasIncidente = {
            'OUTAGE': {
                pattern: '^INM0000[0-9]{7}$',
                placeholder: 'Ex.: INM00001234567',
                title: 'Formato OUTAGE: INM0000 seguido de 7 números (ex.: INM00001234567)'
            },
            'RAL': {
                pattern: '^RAL-[0-9]{6}/[0-9]{4}$',
                placeholder: 'Ex.: RAL-807381/2026',
                title: 'Formato RAL: RAL-XXXXXX/AAAA (ex.: RAL-807381/2026)'
            },
            'REC': {
                pattern: '^REC-[0-9]{6}/[0-9]{4}$',
                placeholder: 'Ex.: REC-813993/2026',
                title: 'Formato REC: REC-XXXXXX/AAAA (ex.: REC-813993/2026)'
            }
        };

        function atualizarRegraIncidente() {
            const ticket = document.getElementById('campoTicket').value;
            const input = document.getElementById('campoIncidente');
            const regra = regrasIncidente[ticket];

            if (regra) {
                input.pattern = regra.pattern;
                input.placeholder = regra.placeholder;
                input.title = regra.title;
            }
        }

        document.getElementById('campoTicket').addEventListener('change', atualizarRegraIncidente);
        document.getElementById('campoIncidente').addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
        atualizarRegraIncidente();

        function abrirModalRendicao(id, incidente, tecnicoAtual) {
            document.getElementById('modalId').value = id;
            document.getElementById('modalIncidente').textContent = incidente;
            document.getElementById('modalTecnicoAtual').textContent = tecnicoAtual;
            document.getElementById('modalNovoTecnico').value = '';
            document.getElementById('modalRendicao').style.display = 'flex';
            document.getElementById('modalNovoTecnico').focus();
        }

        function fecharModalRendicao() {
            document.getElementById('modalRendicao').style.display = 'none';
        }
    </script>

</body>
</html>