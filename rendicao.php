<?php
require_once 'auth.php';
require 'conexao.php';

$mensagem = '';

// --- REGISTRAR RENDIÇÃO ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id'], $_POST['novo_tecnico'])) {
    $id = (int)$_POST['id'];
    $novoTecnico = trim($_POST['novo_tecnico']);

    if ($id > 0 && $novoTecnico !== '') {
        $stmt = $pdo->prepare("SELECT tecnicos, rendicao, concluido FROM ocorrencias WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $atual = $stmt->fetch();

        if ($atual && $atual['concluido'] === 'NÃO') {
            $agora = date('d/m H:i');
            $troca = "$agora: {$atual['tecnicos']} -> $novoTecnico";
            $historico = !empty($atual['rendicao'])
                ? $atual['rendicao'] . " | " . $troca
                : $troca;

            $stmtUp = $pdo->prepare("
                UPDATE ocorrencias
                SET tecnicos = :novo_tecnico,
                    rendicao = :rendicao
                WHERE id = :id
            ");
            $stmtUp->execute([
                ':novo_tecnico' => $novoTecnico,
                ':rendicao'     => $historico,
                ':id'           => $id
            ]);

            header("Location: rendicao.php?msg=ok");
            exit;
        }
    }
}

if (isset($_GET['msg']) && $_GET['msg'] === 'ok') {
    $mensagem = 'Rendição registrada com sucesso!';
}

// --- BUSCAR APENAS TICKETS EM ABERTO (NÃO CONCLUÍDOS) ---
$ticketsAbertos = $pdo->query("
    SELECT id, data, ticket, incidente, evento, cidade, tecnicos, rendicao
    FROM ocorrencias
    WHERE concluido = 'NÃO'
    ORDER BY data DESC
")->fetchAll();

function e($valor) {
    return htmlspecialchars($valor ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Passagem de Turno / Rendição — METRO_LESTE</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; color: #1f2937; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .btn { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; color: #fff; }
        .btn-purple { background: #7c3aed; }
        .btn-gray { background: #6b7280; }
        .alert { background: #dcfce7; color: #166534; padding: 12px; border-radius: 6px; margin-bottom: 20px; border: 1px solid #86efac; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 12px 10px; border-bottom: 1px solid #e5e7eb; text-align: left; vertical-align: middle; }
        th { background: #f9fafb; color: #374151; white-space: nowrap; }
        .badge { display: inline-block; padding: 3px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; background: #dbeafe; color: #1e40af; }
        .render-form { display: flex; gap: 8px; align-items: center; }
        .render-form input { padding: 7px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 13px; min-width: 210px; }
        .historico { font-size: 12px; color: #6b7280; max-width: 260px; }
    </style>
</head>
<body>

    <div class="top-bar">
        <h1>Passagem de Turno / Rendição (<?= count($ticketsAbertos) ?> em aberto)</h1>
        <button onclick="window.close()" class="btn btn-gray">Fechar Aba</button>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert"><?= e($mensagem) ?></div>
    <?php endif; ?>

    <div class="card">
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Tipo Ticket</th>
                        <th>Numero Ticket</th>
                        <th>Evento</th>
                        <th>Cidade</th>
                        <th>Técnico(s) Atuando</th>
                        <th>Quem irá efetuar a rendição</th>
                        <th>Histórico de Rendição</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ticketsAbertos as $row): ?>
                        <tr>
                            <td><span class="badge"><?= e($row['ticket']) ?></span></td>
                            <td><strong><?= e($row['incidente']) ?></strong></td>
                            <td><?= e($row['evento']) ?></td>
                            <td><?= e($row['cidade']) ?></td>
                            <td><strong><?= e($row['tecnicos']) ?></strong></td>
                            <td>
                                <form method="POST" action="rendicao.php" class="render-form">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <input type="text" name="novo_tecnico" placeholder="Nome do(s) técnico(s)..." required>
                                    <button type="submit" class="btn btn-purple">Confirmar</button>
                                </form>
                            </td>
                            <td class="historico"><?= e($row['rendicao'] ?: '—') ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (empty($ticketsAbertos)): ?>
                        <tr><td colspan="7">Nenhum ticket pendente de rendição no momento.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</body>
</html>