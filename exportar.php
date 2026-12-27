<?php
require_once 'auth.php';
require 'conexao.php';

$filename = 'relatorio_ocorrencias_' . date('Y-m-d_H-i') . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$output = fopen('php://output', 'w');
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

fputcsv($output, [
    'ID',
    'STATUS RELATÓRIOS',
    'DATA',
    'NUMERO TICKET',
    'TIPO TICKET',
    'EVENTO',
    'ENDEREÇO',
    'PONTO DE TESTE',
    'FALHA',
    'TÉCNICOS (ATUANDO)',
    'RENDIÇÃO',
    'OBSERVAÇÕES',
    'CONCLUÍDO',
    'RESPONSÁVEL RELATÓRIO',
    'ÁREA',
    'CIDADE'
], ';');

$stmt = $pdo->query("
    SELECT
        id, status_relatorios, TO_CHAR(data, 'DD/MM/YYYY HH24:MI') AS data_formatada,
        incidente, ticket, evento, endereco, ponto_teste, falha, tecnicos, rendicao,
        observacoes, concluido, responsavel_relatorio, area, cidade
    FROM ocorrencias
    ORDER BY data DESC
");

while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
    fputcsv($output, $row, ';');
}

fclose($output);
exit;