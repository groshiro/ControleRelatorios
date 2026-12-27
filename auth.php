<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (empty($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

function isAdmin(): bool {
    return ($_SESSION['usuario_permissao'] ?? '') === 'ADMIN';
}

function exigirAdmin(): void {
    if (!isAdmin()) {
        http_response_code(403);
        die('Acesso negado: sua conta possui apenas permissão de visualização (VIEW).');
    }
}