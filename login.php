<?php
session_start();
require 'conexao.php';

if (!empty($_SESSION['usuario_id'])) {
    header('Location: index.php');
    exit;
}

$erro = '';
$sucesso = '';
$abaAtiva = 'login';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $acao = $_POST['acao'] ?? 'login';

    // --- LOGIN ---
    if ($acao === 'login') {
        $abaAtiva = 'login';
        $login = trim($_POST['login'] ?? '');
        $senha = $_POST['senha'] ?? '';

        if ($login === '' || $senha === '') {
            $erro = 'Preencha usuário e senha.';
        } else {
            $stmt = $pdo->prepare("
                SELECT id, nome, login, senha, permissao, ativo
                FROM usuarios
                WHERE login = :login
                LIMIT 1
            ");
            $stmt->execute([':login' => $login]);
            $usuario = $stmt->fetch();

            if ($usuario && password_verify($senha, $usuario['senha'])) {
                if (!$usuario['ativo']) {
                    $erro = 'Sua conta ainda está aguardando aprovação de um administrador.';
                } else {
                    session_regenerate_id(true);
                    $_SESSION['usuario_id']        = $usuario['id'];
                    $_SESSION['usuario_nome']      = $usuario['nome'];
                    $_SESSION['usuario_login']     = $usuario['login'];
                    $_SESSION['usuario_permissao'] = $usuario['permissao'];

                    header('Location: index.php');
                    exit;
                }
            } else {
                $erro = 'Usuário ou senha inválidos.';
            }
        }
    }

    // --- CRIAR USUÁRIO ---
    if ($acao === 'cadastrar') {
        $abaAtiva = 'cadastro';
        $nome          = trim($_POST['nome'] ?? '');
        $login         = strtolower(trim($_POST['login'] ?? ''));
        $senha         = $_POST['senha'] ?? '';
        $confirmaSenha = $_POST['confirma_senha'] ?? '';

        if ($nome === '' || $login === '' || $senha === '') {
            $erro = 'Preencha todos os campos obrigatórios.';
        } elseif (strlen($senha) < 6) {
            $erro = 'A senha deve ter pelo menos 6 caracteres.';
        } elseif ($senha !== $confirmaSenha) {
            $erro = 'As senhas não conferem.';
        } else {
            $stmtCheck = $pdo->prepare("SELECT id FROM usuarios WHERE login = :login LIMIT 1");
            $stmtCheck->execute([':login' => $login]);

            if ($stmtCheck->fetch()) {
                $erro = 'Este login já está em uso. Escolha outro.';
            } else {
                $hash = password_hash($senha, PASSWORD_DEFAULT);
                $stmtIns = $pdo->prepare("
                    INSERT INTO usuarios (nome, login, senha, permissao, ativo)
                    VALUES (:nome, :login, :senha, 'VIEW', FALSE)
                ");
                $stmtIns->execute([
                    ':nome'  => $nome,
                    ':login' => $login,
                    ':senha' => $hash
                ]);

                $sucesso = 'Cadastro realizado! Aguarde um administrador aprovar sua conta.';
                $abaAtiva = 'login';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — Gestão de Rede METRO_LESTE</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f3f4f6;
            margin: 0;
            min-height: 100vh;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            color: #1f2937;
        }
        .login-card {
            background: #fff;
            padding: 28px;
            border-radius: 12px;
            box-shadow: 0 4px 16px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 400px;
        }
        .login-card h1 {
            margin: 0 0 6px;
            font-size: 22px;
            color: #111827;
            text-align: center;
        }
        .subtitle {
            text-align: center;
            font-size: 13px;
            color: #6b7280;
            margin-bottom: 20px;
        }
        .tabs {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
            margin-bottom: 20px;
            background: #f3f4f6;
            padding: 4px;
            border-radius: 8px;
        }
        .tab-btn {
            padding: 9px;
            border: none;
            border-radius: 6px;
            background: transparent;
            font-weight: bold;
            font-size: 14px;
            color: #4b5563;
            cursor: pointer;
        }
        .tab-btn.active {
            background: #2563eb;
            color: #fff;
        }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        .form-group {
            display: flex;
            flex-direction: column;
            margin-bottom: 14px;
        }
        label {
            font-size: 13px;
            font-weight: bold;
            margin-bottom: 5px;
            color: #374151;
        }
        input {
            padding: 10px;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            font-size: 14px;
        }
        input:focus {
            outline: none;
            border-color: #2563eb;
        }
        .btn-submit {
            width: 100%;
            padding: 11px;
            background: #2563eb;
            color: #fff;
            border: none;
            border-radius: 6px;
            font-size: 15px;
            font-weight: bold;
            cursor: pointer;
            margin-top: 6px;
        }
        .btn-submit:hover { background: #1d4ed8; }
        .btn-green { background: #16a34a; }
        .btn-green:hover { background: #15803d; }
        .alert {
            padding: 10px 12px;
            border-radius: 6px;
            font-size: 13px;
            margin-bottom: 16px;
            text-align: center;
        }
        .alert-erro { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        .alert-sucesso { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
    </style>
</head>
<body>

    <div class="login-card">
        <h1>Controle de Relatórios</h1>
        <div class="subtitle">Gestão de Rede — METRO_LESTE</div>

        <div class="tabs">
            <button type="button" class="tab-btn <?= $abaAtiva === 'login' ? 'active' : '' ?>" onclick="trocarAba('login', this)">
                Entrar
            </button>
            <button type="button" class="tab-btn <?= $abaAtiva === 'cadastro' ? 'active' : '' ?>" onclick="trocarAba('cadastro', this)">
                Criar Usuário
            </button>
        </div>

        <?php if ($erro): ?>
            <div class="alert alert-erro"><?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <?php if ($sucesso): ?>
            <div class="alert alert-sucesso"><?= htmlspecialchars($sucesso, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <!-- ABA: ENTRAR -->
        <div id="aba-login" class="tab-content <?= $abaAtiva === 'login' ? 'active' : '' ?>">
            <form method="POST" action="login.php">
                <input type="hidden" name="acao" value="login">
                <div class="form-group">
                    <label for="login">Usuário</label>
                    <input type="text" id="login" name="login" required>
                </div>
                <div class="form-group">
                    <label for="senha">Senha</label>
                    <input type="password" id="senha" name="senha" required>
                </div>
                <button type="submit" class="btn-submit">Entrar</button>
            </form>
        </div>

        <!-- ABA: CRIAR USUÁRIO -->
        <div id="aba-cadastro" class="tab-content <?= $abaAtiva === 'cadastro' ? 'active' : '' ?>">
            <form method="POST" action="login.php">
                <input type="hidden" name="acao" value="cadastrar">
                <div class="form-group">
                    <label for="cad_nome">Nome Completo</label>
                    <input type="text" id="cad_nome" name="nome" placeholder="Ex.: Carlos Silva" required>
                </div>
                <div class="form-group">
                    <label for="cad_login">Login (Usuário)</label>
                    <input type="text" id="cad_login" name="login" placeholder="Ex.: carlos.silva" required>
                </div>
                <div class="form-group">
                    <label for="cad_senha">Senha (mín. 6 caracteres)</label>
                    <input type="password" id="cad_senha" name="senha" minlength="6" required>
                </div>
                <div class="form-group">
                    <label for="cad_confirma">Confirmar Senha</label>
                    <input type="password" id="cad_confirma" name="confirma_senha" minlength="6" required>
                </div>
                <button type="submit" class="btn-submit btn-green">Solicitar Cadastro</button>
            </form>
        </div>
    </div>

    <script>
        function trocarAba(aba, btn) {
            document.querySelectorAll('.tab-content').forEach(el => el.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(el => el.classList.remove('active'));
            document.getElementById('aba-' + aba).classList.add('active');
            btn.classList.add('active');
        }
    </script>

</body>
</html>