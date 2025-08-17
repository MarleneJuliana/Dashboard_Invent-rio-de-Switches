<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type");

require __DIR__ . "/../db.php";

try {
    
    $totalGeral = (int)$pdo->query("SELECT COUNT(*) FROM table_inv_switches")->fetchColumn();
        error_log("Total geral: $totalGeral");
        
    
    $stmt = $pdo->query("SELECT COALESCE(NULLIF(TRIM(MODELO), ''), '(vazio)') AS MODELO, COUNT(*) AS qtd
                             FROM table_inv_switches
                             GROUP BY MODELO
                             ORDER BY qtd DESC
                             LIMIT 10");
        $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    
    foreach ($data as &$item) {
            $percentual = $totalGeral > 0 ? round(($item['qtd'] / $totalGeral) * 100, 1) : 0;
            $item['percentual'] = $percentual;
    }
    
echo json_encode($data);
    } catch (Exception $e) {
        error_log("Erro em models.php: " . $e->getMessage());
        http_response_code(500);
        echo json_encode([]); 
    }
?>
