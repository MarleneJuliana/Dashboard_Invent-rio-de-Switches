<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

require __DIR__ . '/../db.php';

try {
    $totalGeral = (int)$pdo->query("SELECT COUNT(*) FROM table_inv_switches")->fetchColumn();
    
    $stmt = $pdo->query("SELECT COALESCE(NULLIF(TRIM(MARCA),''), '(vazio)') AS MARCA, COUNT(*) AS qtd
                         FROM table_inv_switches
                         GROUP BY MARCA
                         ORDER BY qtd DESC
                         LIMIT 50");
    $data = $stmt->fetchAll();
    
    foreach ($data as &$item) {
        $percentual = $totalGeral > 0 ? round(($item['qtd'] / $totalGeral) * 100, 1) : 0;
        $item['percentual'] = $percentual;
    }
    
    echo json_encode($data);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro ao buscar dados das marcas']);
}
?>
