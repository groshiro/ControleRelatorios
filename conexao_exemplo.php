<?php
$host = 'localhost';
$port = '5432';$dbname = 'gestao_rede_metro_leste';
$user = 'postgres';$password = 'SUA_SENHA_AQUI';

try {
    $pdo = new PDO(
        "pgsql:host=$host;port=$port;dbname=$dbname",
        $user,$password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
} catch (PDOException $e) {
    die("Erro ao conectar ao PostgreSQL: " . $e->getMessage());
}