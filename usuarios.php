<?php
require_once 'auth.php';
exigirAdmin();
require 'conexao.php';

$mensagem = '';
$tipoAlerta = 'sucesso';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? '';

    // --- CRIAR USUÁRIO DIRETAMENTE PELO ADMIN ---
    if ($acao === 'criar') {
        $nome      = trim($_POST['nome'] ?? '');
        $login     = strtolower(trim($_POST['login'] ?? ''));
        $senha     = $_POST['senha'] ?? '';
        $permissao = ($_POST['permissao'] === 'ADMIN') ? 'ADMIN' : 'VIEW';

        if ($nome !== '' && $login !== '' && strlen($senha) >= 6) {
            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE login = :login");
            $stmtCheck->execute([':login' => $login]);

            if ($stmtCheck->fetch()) {
                header("Location: usuarios.php?msg=login_existe");
                exit;
            }

            $stmt = $pdo->prepare("
                INSERT INTO usuarios (nome, login, senha, permissao, ativo)
                VALUES (:nome, :login, :senha, :permissao, TRUE)
            ");
            $stmt->execute([
                ':nome'      => $nome,
                ':login'     => $login,
                ':senha'     => password_hash($senha, PASSWORD_DEFAULT),
                ':permissao' => $permissao
            ]);
            header("Location: usuarios.php?msg=criado");
            exit;
        }
    }

    // --- ATIVAR / DESATIVAR (APROVAR) ---
    if ($acao === 'toggle_ativo') {
        $id = (int)$_POST['id'];
        if ($id !== (int)$_SESSION['usuario_id']) {
            $pdo->prepare("UPDATE usuarios SET ativo = NOT ativo WHERE id = :id")
                ->execute([':id' => $id]);
            header("Location: usuarios.php?msg=atualizado");
            exit;
        }
    }

    // --- ALTERAR PERMISSÃO (ADMIN / VIEW) ---
    if ($acao === 'alterar_permissao') {
        $id = (int)$_POST['id'];
        $novaPerm = ($_POST['permissao'] === 'ADMIN') ? 'ADMIN' : 'VIEW';
        if ($id !== (int)$_SESSION['usuario_id']) {
            $pdo->prepare("UPDATE usuarios SET permissao = :p WHERE id = :id")
                ->execute([':p' => $novaPerm, ':id' => $id]);
            header("Location: usuarios.php?msg=atualizado");
            exit;
        }
    }

    // --- REDEFINIR SENHA ---
    if ($acao === 'reset_senha') {
        $id = (int)$_POST['id'];
        $novaSenha = $_POST['nova_senha'] ?? '';
        if ($id > 0 && strlen($novaSenha) >= 6) {
            $pdo->prepare("UPDATE usuarios SET senha = :s WHERE id = :id")
                ->execute([':s' => password_hash($novaSenha, PASSWORD_DEFAULT), ':id' => $id]);
            header("Location: usuarios.php?msg=senha_ok");
            exit;
        }
    }

    // --- EXCLUIR USUÁRIO ---
    if ($acao === 'excluir') {
        $id = (int)$_POST['id'];
        if ($id !== (int)$_SESSION['usuario_id']) {
            $pdo->prepare("DELETE FROM usuarios WHERE id = :id")
                ->execute([':id' => $id]);
            header("Location: usuarios.php?msg=excluido");
            exit;
        }
    }
}

$usuarios = $pdo->query("
    SELECT id, nome, login, permissao, ativo, criado_em
    FROM usuarios
    ORDER BY ativo ASC, id ASC
")->fetchAll();

$mapaMsg = [
    'criado'       => ['Usuario criado e ativado com sucesso!', 'sucesso'],
    'atualizado'   => ['Usuario atualizado com sucesso!', 'sucesso'],
    'senha_ok'     => ['Senha redefinida com sucesso!', 'sucesso'],
    'excluido'     => ['Usuario excluido com sucesso!', 'sucesso'],
    'login_existe' => ['Erro: este login ja esta cadastrado.', 'erro']
];
if (isset($_GET['msg']) && isset($mapaMsg[$_GET['msg']])) {
    [$mensagem, $tipoAlerta] = $mapaMsg[$_GET['msg']];
}

function e($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Administrar Usuários — METRO_LESTE</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f3f4f6; margin: 0; padding: 20px; color: #1f2937; }
        .top-bar { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 10px; margin-bottom: 20px; }
        .top-actions { display: flex; gap: 8px; flex-wrap: wrap; }
        .btn { padding: 8px 14px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-size: 13px; font-weight: bold; color: #fff; }
        .btn-blue { background: #2563eb; }
        .btn-gray { background: #6b7280; }
        .btn-green { background: #16a34a; }
        .btn-amber { background: #d97706; }
        .btn-red { background: #dc2626; }
        .btn-sm { padding: 5px 10px; font-size: 12px; }
        .card { background: #fff; padding: 20px; border-radius: 10px; box-shadow: 0 2px 6px rgba(0,0,0,0.08); margin-bottom: 20px; }
        .form-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 12px; align-items: end; }
        .form-group { display: flex; flex-direction: column; }
        label { font-size: 13px; font-weight: bold; margin-bottom: 5px; color: #374151; }
        input, select { padding: 8px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
        .alert { padding: 12px; border-radius: 6px; margin-bottom: 18px; }
        .alert-sucesso { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .alert-erro { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .table-wrap { overflow-x: auto; }
        table { width: 100%; border-collapse: collapse; font-size: 13px; }
        th, td { padding: 10px; border-bottom: 1px solid #e5e7eb; text-align: left; white-space: nowrap; }
        th { background: #f9fafb; color: #374151; }
        .badge { padding: 3px 8px; border-radius: 4px; font-size: 11px; font-weight: bold; }
        .badge-admin { background: #dbeafe; color: #1e40af; }
        .badge-view { background: #f3f4f6; color: #374151; }
        .badge-ativo { background: #dcfce7; color: #166534; }
        .badge-pendente { background: #fef3c7; color: #92400e; }
        .inline-form { display: inline-flex; gap: 4px; align-items: center; }
    </style>
</head>
<body>

    <div class="top-bar">
        <h1>Administrar Usuários</h1>
        <div class="top-actions">
            <a href="index.php" class="btn btn-gray">Voltar ao Dashboard</a>
            <a href="ocorrencias.php" class="btn btn-blue">Ocorrências</a>
            <a href="logout.php" class="btn btn-red">Sair</a>
        </div>
    </div>

    <?php if ($mensagem): ?>
        <div class="alert alert-<?= $tipoAlerta ?>"><?= e($mensagem) ?></div>
    <?php endif; ?>

    <!-- CRIAR NOVO USUÁRIO -->
    <div class="card">
        <h2 style="margin-top:0; font-size:17px;">Novo Usuário (Ativo Imediatamente)</h2>
        <form method="POST" action="usuarios.php" class="form-grid">
            <input type="hidden" name="acao" value="criar">
            <div class="form-group">
                <label>Nome</label>
                <input type="text" name="nome" required>
            </div>
            <div class="form-group">
                <label>Login</label>
                <input type="text" name="login" required>
            </div>
            <div class="form-group">
                <label>Senha (mín. 6)</label>
                <input type="password" name="senha" minlength="6" required>
            </div>
            <div class="form-group">
                <label>Permissão</label>
                <select name="permissao">
                    <option value="VIEW">VIEW (Somente Leitura)</option>
                    <option value="ADMIN">ADMIN (Total)</option>
                </select>
            </div>
            <div class="form-group">
                <button type="submit" class="btn btn-green" style="height:36px;">+ Criar Usuário</button>
            </div>
        </form>
    </div>

    <!-- LISTA DE USUÁRIOS -->
    <div class="card">
        <h2 style="margin-top:0; font-size:17px;">Usuários Cadastrados (<?= count($usuarios) ?>)</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Nome</th>
                        <th>Login</th>
                        <th>Status</th>
                        <th>Permissão</th>
                        <th>Criado em</th>
                        <th>Ações</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($usuarios as $u): ?>
                        <?php $ehProprio = ((int)$u['id'] === (int)$_SESSION['usuario_id']); ?>
                        <tr>
                            <td><?= (int)$u['id'] ?></td>
                            <td><?= e($u['nome']) ?></td>
                            <td><strong><?= e($u['login']) ?></strong></td>
                            <td>
                                <?php if ($u['ativo']): ?>
                                    <span class="badge badge-ativo">ATIVO</span>
                                <?php else: ?>
                                    <span class="badge badge-pendente">PENDENTE / INATIVO</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $u['permissao'] === 'ADMIN' ? 'badge-admin' : 'badge-view' ?>">
                                    <?= e($u['permissao']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($u['criado_em'])) ?></td>
                            <td>
                                <?php if ($ehProprio): ?>
                                    <span style="color:#6b7280; font-size:12px;">(Sua conta atual)</span>
                                <?php else: ?>
                                    <!-- Aprovar / Desativar -->
                                    <form method="POST" action="usuarios.php" class="inline-form">
                                        <input type="hidden" name="acao" value="toggle_ativo">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-sm <?= $u['ativo'] ? 'btn-amber' : 'btn-green' ?>">
                                            <?= $u['ativo'] ? 'Desativar' : 'Aprovar / Ativar' ?>
                                        </button>
                                    </form>

                                    <!-- Alternar ADMIN / VIEW -->
                                    <form method="POST" action="usuarios.php" class="inline-form">
                                        <input type="hidden" name="acao" value="alterar_permissao">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="permissao" value="<?= $u['permissao'] === 'ADMIN' ? 'VIEW' : 'ADMIN' ?>">
                                        <button type="submit" class="btn btn-sm btn-blue">
                                            Tornar <?= $u['permissao'] === 'ADMIN' ? 'VIEW' : 'ADMIN' ?>
                                        </button>
                                    </form>

                                    <!-- Redefinir Senha -->
                                    <form method="POST" action="usuarios.php" class="inline-form" onsubmit="return preencherNovaSenha(this);">
                                        <input type="hidden" name="acao" value="reset_senha">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <input type="hidden" name="nova_senha" value="">
                                        <button type="submit" class="btn btn-sm btn-gray">Senha</button>
                                    </form>

                                    <!-- Excluir -->
                                    <form method="POST" action="usuarios.php" class="inline-form" onsubmit="return confirm('Excluir o usuário <?= e($u['login']) ?>?');">
                                        <input type="hidden" name="acao" value="excluir">
                                        <input type="hidden" name="id" value="<?= (int)$u['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-red">Excluir</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        function preencherNovaSenha(form) {
            const nova = prompt('Digite a nova senha (mínimo 6 caracteres):');
            if (!nova || nova.length < 6) {
                alert('A senha precisa ter pelo menos 6 caracteres.');
                return false;
            }
            form.querySelector('input[name="nova_senha"]').value = nova;
            return true;
        }
    </script>

</body>
</html>