<?php
require_once "../config/db.php";
$db = DB::getInstance()->getPdo();

header("Content-Type: application/json; charset=utf-8");

// 设置路径常量
define('IMG_DIR', __DIR__ . '/../logo/');
define('DEFAULT_IMAGE_BASE64', 'iVBORw0KGgoAAAANSUhEUgAAASwAAAC0CAYAAAAuPxHvAAAAGXRFWHRTb2Z0d2FyZQBBZG9iZSBJbWFnZVJlYWR5ccllPAAAAyNpVFh0WE1MOmNvbS5hZG9iZS54bXAAAAAAADw/eHBhY2tldCBiZWdpbj0i77u/IiBpZD0iVzVNME1wQ2VoaUh6cmVTek5UY3prYzlkIj8+IDx4OnhtcG1ldGEgeG1sbnM6eD0iYWRvYmU6bnM6bWV0YS8iIHg6eG1wdGs9IkFkb2JlIFhNUCBDb3JlIDYuMC1jMDAyIDc5LjE2NDQ4OCwgMjAyMC8wNy8xMC0yMjowNjo1MyAgICAgICAgIj4gPHJkZjpSREYgeG1sbnM6cmRmPSJodHRwOi8vd3d3LnczLm9yZy8xOTk5LzAyLzIyLXJkZi1zeW50YXgtbnMjIj4gPHJkZjpEZXNjcmlwdGlvbiByZGY6YWJvdXQ9IiIgeG1sbnM6eG1wPSJodHRwOi8vbnMuYWRvYmUuY29tL3hhcC8xLjAvIiB4bWxuczp4bXBNTT0iaHR0cDovL25zLmFkb2JlLmNvbS94YXAvMS4wL21tLyIgeG1sbnM6c3RSZWY9Imh0dHA6Ly9ucy5hZG9iZS5jb20veGFwLzEuMC9zVHlwZS9SZXNvdXJjZVJlZiMiIHhtcDpDcmVhdG9yVG9vbD0iQWRvYmUgUGhvdG9zaG9wIDIyLjAgKFdpbmRvd3MpIiB4bXBNTTpJbnN0YW5jZUlEPSJ4bXAuaWlkOjM5MEM5RUU2NjcwMjExRjA4RjY3OTczNEQ5NzQ4N0JGIiB4bXBNTTpEb2N1bWVudElEPSJ4bXAuZGlkOjM5MEM5RUU3NjcwMjExRjA4RjY3OTczNEQ5NzQ4N0JGIj4gPHhtcE1NOkRlcml2ZWRGcm9tIHN0UmVmOmluc3RhbmNlSUQ9InhtcC5paWQ6MzkwQzlFRTQ2NzAyMTFGMDhGNjc5NzM0RDk3NDg3QkYiIHN0UmVmOmRvY3VtZW50SUQ9InhtcC5kaWQ6MzkwQzlFRTU2NzAyMTFGMDhGNjc5NzM0RDk3NDg3QkYiLz4gPC9yZGY6RGVzY3JpcHRpb24+IDwvcmRmOlJERj4gPC94OnhtcG1ldGE+IDw/eHBhY2tldCBlbmQ9InIiPz6FHSBQAAAR+ElEQVR42uydB7Qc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');

define('IMG_DIR', __DIR__ . '/../logo/');
define('LOGO_LOG', __DIR__ . '/../logs/logo_fetch.log');

// 获取并过滤文件名
$name = $_GET['name'] ?? 'default';
$name = trim($name);

// 写日志函数
function logMessage($msg) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents(LOGO_LOG, $timestamp . ' ' . $msg . PHP_EOL, FILE_APPEND);
}

if (empty($name)) {
    logMessage("请求缺少 name 参数");
    http_response_code(400);
    exit("Missing 'name' parameter");
}

// 从 app_setting 表获取 epg/logo/ua 配置
try {
    $db = DB::getInstance()->getPdo();
    $appSettings = $db->query("SELECT epg, local_epg, logo, local_logo, local_logo_urls, ua FROM app_setting LIMIT 1")->fetch();
} catch (Exception $e) {
    logMessage("数据库查询失败: " . $e->getMessage());
    http_response_code(500);
    exit("Database error");
}

// 将 local_logo_urls 字符串转换为数组，并去除空白与重复
$remoteBases = array_values(array_filter(array_map(function($url) {
    return rtrim(trim($url), '/') . '/';
}, explode(',', $appSettings['local_logo_urls'] ?? ''))));

$processedName = strtoupper($name);
$processedName_ext = $processedName . ".png";

// 确保目录存在
if (!is_dir(IMG_DIR)) {
    mkdir(IMG_DIR, 0755, true);
}

$localFile = IMG_DIR . $processedName_ext;

// 尝试下载图片
if (!file_exists($localFile)) {
    $success = false;
    $context = stream_context_create(['http' => ['timeout' => 2]]);
    logMessage("本地未找到 $processedName_ext，开始从远程尝试下载");

    foreach ($remoteBases as $base) {
		// 判断 $base 是否为以 .png 或 .jpg 结尾的 URL
		if (preg_match('/\.(png|jpg)$/i', $base)) {
			// 去掉文件名，只保留路径部分
			$baseUrl = rtrim(dirname($base), '/') . '/';
		} else {
			// 保持原样
			$baseUrl = rtrim($base, '/') . '/';
		}
        $remoteUrl = $baseUrl . $processedName_ext;
        logMessage("尝试远程地址: $remoteUrl");

        $headers = @get_headers($remoteUrl, 1, $context);
        if ($headers && strpos($headers[0], '200') !== false) {
            $imageData = @file_get_contents($remoteUrl, false, $context);
            if ($imageData) {
                file_put_contents($localFile, $imageData);
                logMessage("下载成功: $remoteUrl");
                $success = true;
                break;
            } else {
                logMessage("文件内容获取失败: $remoteUrl");
            }
        } else {
            logMessage("远程地址不可用: $remoteUrl");
        }
    }

    if (!$success) {
        logMessage("所有远程地址尝试失败，使用默认图标");
        $localFile = null;
    }
} else {
    logMessage("本地已存在图标文件: $localFile");
}

// 输出图片
header('Content-Type: image/png');

if ($localFile && file_exists($localFile)) {
    readfile($localFile);
    logMessage("成功输出本地图标: $processedName_ext");
} else {
    echo base64_decode(DEFAULT_IMAGE_BASE64);
    logMessage("输出默认 base64 图标: $processedName_ext");
}

exit;