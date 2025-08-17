<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

// Verifica se o arquivo db.php existe
$db_file = __DIR__ . '/../db.php';
if (!file_exists($db_file)) {
    http_response_code(500);
    echo json_encode([
        'draw' => 0,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Arquivo de configuração do banco não encontrado'
    ]);
    exit;
}

require $db_file;

if (!isset($pdo)) {
    http_response_code(500);
    echo json_encode([
        'draw' => 0,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Conexão com banco de dados não estabelecida'
    ]);
    exit;
}

try {
    $draw = isset($_GET['draw']) ? intval($_GET['draw']) : 0;
    $start = isset($_GET['start']) ? max(0, intval($_GET['start'])) : 0;
    $length = isset($_GET['length']) ? max(1, min(1000, intval($_GET['length']))) : 25;

    $searchValue = '';
    if (isset($_GET['search']) && is_array($_GET['search']) && isset($_GET['search']['value'])) {
        $searchValue = trim($_GET['search']['value']);
    }    $extraSearch = isset($_GET["extra_search"]) ? trim($_GET["extra_search"]) : "";
    $marcaFilter = isset($_GET["marca_filter"]) ? trim($_GET["marca_filter"]) : "";
    $modelFilter = isset($_GET["model_filter"]) ? trim($_GET["model_filter"]) : "";

    $where = [];
    $params = [];


    if ($marcaFilter !== "") {
        if ($marcaFilter === "(vazio)") {
            $where[] = "(MARCA IS NULL OR MARCA = \'\')";
        } else {
            $where[] = "MARCA = :marca";
            $params[":marca"] = $marcaFilter;
        }
    }
    if ($modelFilter !== "") {
        if ($modelFilter === "(vazio)") {
            $where[] = "(MODELO IS NULL OR MODELO = \'\')";
        } else {
            $where[] = "MODELO = :model";
            $params[":model"] = $modelFilter;
        }
    }

    $whereSql = '';
    if (count($where)) {
        $whereSql = 'WHERE ' . implode(' AND ', $where);
    }

    $total = (int) $pdo->query("SELECT COUNT(*) FROM table_inv_switches")->fetchColumn();

    // Registros filtrados
    if ($whereSql) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM table_inv_switches $whereSql");
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v, PDO::PARAM_STR);
        }
        $stmt->execute();
        $recordsFiltered = (int) $stmt->fetchColumn();
    } else {
        $recordsFiltered = $total;
    }


    $columns = ['REGISTRO', 'DATA', 'HORA', 'HOSTNAME', 'IP_ADDRESS', 'MAC_ADDRESS', 'MARCA', 'MODELO', 'NUM_SERIE', 'VERSAO', 'IMOBILIZADO'];
    $orderSql = 'ORDER BY REGISTRO DESC';

    if (isset($_GET['order']) && is_array($_GET['order']) && isset($_GET['order'][0])) {
        $orderData = $_GET['order'][0];
    if (isset($orderData['column']) && isset($orderData['dir'])) {
        $colIndex = intval($orderData['column']);
        $dir = strtoupper(trim($orderData['dir'])) === 'ASC' ? 'ASC' : 'DESC';
     if ($colIndex >= 0 && $colIndex < count($columns)) {
         $orderSql = 'ORDER BY ' . $columns[$colIndex] . ' ' . $dir;
         }
     }
    }

    
    $sql = "SELECT REGISTRO, DATA, HORA, HOSTNAME, IP_ADDRESS, MAC_ADDRESS, MARCA, MODELO, NUM_SERIE, VERSAO, IMOBILIZADO
            FROM table_inv_switches
            $whereSql
            $orderSql
            LIMIT :start, :length";

    $stmt = $pdo->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, PDO::PARAM_STR);
    }
    $stmt->bindValue(':start', $start, PDO::PARAM_INT);
    $stmt->bindValue(':length', $length, PDO::PARAM_INT);
    $stmt->execute();
    $data = $stmt->fetchAll();

    echo json_encode([
        'draw' => $draw,
        'recordsTotal' => $total,
        'recordsFiltered' => $recordsFiltered,
        'data' => $data
    ]);

} catch (PDOException $e) {
    error_log("Erro PDO em list.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'draw' => $draw ?? 0,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Erro na consulta ao banco de dados'
    ]);
} catch (Exception $e) {
    error_log("Erro geral em list.php: " . $e->getMessage());
    http_response_code(500);
    echo json_encode([
        'draw' => $draw ?? 0,
        'recordsTotal' => 0,
        'recordsFiltered' => 0,
        'data' => [],
        'error' => 'Erro interno do servidor'
    ]);
}
?>