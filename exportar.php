<?php
require 'conexao.php';

$filename = 'relatorio_ocorrencias_' . date('Y-m-d_H-i') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');

// Adiciona BOM UTF-8 para o Excel reconhecer acentos corretamente
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Cabeçalho das colunas
fputcsv($output, [
    'ID',
    'STATUS RELATÓRIOS',
    'DATA',
    'INCIDENTE',
    'TICKET',
    'EVENTO',
    'ENDEREÇO',
    'FALHA',
    'TÉCNICOS (ATUANDO)',
    'RENDIÇÃO',
    'CONCLUÍDO',
    'RESPONSÁVEL RELATÓRIO',
    'ÁREA',
    'CIDADE'
], ';');

// Consulta todos os dados ordenados do mais recente para o mais antigo
$stmt = $pdo->query("
    SELECT
        id, status_relatorios, TO_CHAR(data, 'DD/MM/YYYY HH24:MI') AS data_formatada,
        incidente, ticket, evento, endereco, falha, tecnicos, rendicao,
        concluido, responsavel_relatorio, area, cidade
    FROM ocorrencias
    ORDER BY data DESC
");

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($output, $row, ';');
}

fclose($output);
exit;