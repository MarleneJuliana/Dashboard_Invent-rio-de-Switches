<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require __DIR__ . '/../db.php';

try {
    $total = (int)$pdo->query("SELECT COUNT(*) FROM table_inv_switches")->fetchColumn();
    $top = $pdo->query("SELECT MARCA, COUNT(*) AS qtd FROM table_inv_switches WHERE MARCA IS NOT NULL AND MARCA != '' GROUP BY MARCA ORDER BY qtd DESC LIMIT 1")->fetch();
    $firstLast = $pdo->query("SELECT MIN(DATA) AS primeiro, MAX(DATA) AS ultimo FROM table_inv_switches")->fetch();

    echo json_encode([
        'total' => $total,
        'top_marca' => $top ? $top['MARCA'] : null,
        'first' => $firstLast ? $firstLast['primeiro'] : null,
        'last' => $firstLast ? $firstLast['ultimo'] : null
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao buscar KPIs']);
}
?>
