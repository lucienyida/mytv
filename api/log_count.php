<?php
require_once "../admin/check_login.php";
require_once "../config/db.php";

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *'); // 允许跨域

// 获取最近7天日期
$dates = [];
for ($i = 6; $i >= 0; $i--) {
    $dates[] = date('Y-m-d', strtotime("-$i days"));
}

try {
    $db = DB::getInstance()->getPdo();
    
    // 查询最近7天数据
    $stmt = $db->prepare("SELECT 
            log_date,
            SUM(user_count) as user_count,
            SUM(request_count) as request_count 
        FROM sublog 
        WHERE log_date BETWEEN :start_date AND :end_date
        GROUP BY log_date
        ORDER BY log_date");
    
    $stmt->execute([
        ':start_date' => $dates[0],
        ':end_date' => end($dates)
    ]);
    
    $dbData = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 初始化数据
    $result = [
        'labels' => [],
        'datasets' => [
            'user' => array_fill(0, 7, 0),
            'request' => array_fill(0, 7, 0)
        ]
    ];
    
    // 填充数据
    foreach ($dbData as $row) {
        $index = array_search($row['log_date'], $dates);
        if ($index !== false) {
            $result['datasets']['user'][$index] = (int)$row['user_count'];
            $result['datasets']['request'][$index] = (int)$row['request_count'];
        }
    }
    
    // 格式化日期标签 (MM/DD)
    $result['labels'] = array_map(function($date) {
        return date('m/d', strtotime($date));
    }, $dates);
    
    echo json_encode([
        'success' => true,
        'data' => $result
    ]);
    
} catch (PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => '数据库错误',
        'error' => $e->getMessage()
    ]);
}
?>