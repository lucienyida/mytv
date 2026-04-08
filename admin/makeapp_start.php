<?php
if (!file_exists('../appCreation/makeapp.sh') || !is_executable('../appCreation/makeapp.sh')) {
    http_response_code(500);
    echo "makeapp.sh 不存在或不可执行";
    exit;
}

$appUrl = $_GET['appUrl'] ?? '';
$version = $_GET['version'] ?? '';
$templateapk = $_GET['templateapk'] ?? ''; // 新增参数
$generateUpdateJson = $_GET['generateUpdateJson'] ?? '';

if (!$appUrl || !$version || !$templateapk) {
    http_response_code(400);
    echo "缺少必要参数";
    exit;
}

// 创建标记文件
touch('../appCreation/making');

$scriptPath = realpath('../appCreation/makeapp.sh');
$appUrlEscaped = escapeshellarg($appUrl);
$versionEscaped = escapeshellarg($version);
$templateapkEscaped = escapeshellarg($templateapk); // 新增参数
$generateUpdateJsonEscaped = escapeshellarg($generateUpdateJson);

// 后台执行，不阻塞PHP，日志写入日志文件
$logFilePath = __DIR__ . "/../logs/app_{$version}.log";
$cmd = "nohup $scriptPath $appUrlEscaped $versionEscaped $templateapkEscaped $generateUpdateJsonEscaped> " . escapeshellarg($logFilePath) . " 2>&1 &";
exec($cmd);

echo "启动成功";