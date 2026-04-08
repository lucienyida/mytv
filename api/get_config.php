<?php
require_once "../config/db.php";
require_once "../config/crypto.php";

header("Content-Type: application/json; charset=utf-8");

$data = null;

// 优先使用 POST 的 JSON 数据
$jsonData = file_get_contents('php://input');
if (!empty($jsonData)) {
    $data = json_decode($jsonData, true);
}

// 如果 POST JSON 无效，尝试用 GET 参数
if (!is_array($data)) {
    $data = $_GET;
}

if (!isset($data['app']) || $data['app'] !== 'mytv') {
    http_response_code(400);
    echo json_encode(["error" => "缺少或无效的 app 参数"]);
    exit;
}

$androidId = trim($data['androidIdStr'] ?? '');
if (!$androidId) {
    http_response_code(400);
    echo json_encode(["error" => "缺少必要的参数"]);
    exit;
}

// 获取客户端 IP
function getClientIP() {
    foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $key) {
        if (!empty($_SERVER[$key])) {
            $ip = $_SERVER[$key];
            if ($key === 'HTTP_X_FORWARDED_FOR') {
                $ip = explode(',', $ip)[0];
            }
            return trim($ip);
        }
    }
    return '0.0.0.0';
}

$ip = getClientIP();
$now = date('Y-m-d H:i:s');
$today = date('Y-m-d');
$db = DB::getInstance()->getPdo();

// 查找 pending 值为 1 的模板，**提前查一次，后续都用这份**
$templateStmt = $db->prepare("SELECT id FROM auth_templates WHERE pending = 1 LIMIT 1");
$templateStmt->execute();
$pendingTemplate = $templateStmt->fetch();
$pendingTemplateId = $pendingTemplate ? $pendingTemplate['id'] : 1; // 找不到默认1

// 开始事务
$db->beginTransaction();

// 初始化变量
$userStatus = null;
$isNewUser = false;
$forcePending = false; // 标志量：是否强制用pendingTemplate

try {
    // 查找用户
    $stmt = $db->prepare("SELECT * FROM iptv_users WHERE android_id = ?");
    $stmt->execute([$androidId]);
    $user = $stmt->fetch();
    
    // $isNewUser = false;
    // $forcePending = false; // 标志量：是否强制用pendingTemplate

    if (!$user) {
        // 新用户，强制用pendingTemplate
        $userStatus = 'pending';
        $db->prepare("INSERT INTO iptv_users (android_id, status, template_id, login_ip, login_at) VALUES (?, 'pending', ?, ?, ?)")
           ->execute([$androidId, $pendingTemplateId, $ip, $now]);
        $isNewUser = true;
        $forcePending = true;
    } else {
        // if ($user['status'] === 'block') {
        if ($user['status'] === 'block' ||  $user['status'] === 'pending') {
            // **block用户强制用pendingTemplate**
            $forcePending = true;
            // 你可选择把block用户的template_id更新为pendingTemplate
            $db->prepare("UPDATE iptv_users SET template_id = ? WHERE android_id = ?")
               ->execute([$pendingTemplateId, $androidId]);
        } else {
            // 普通用户，使用原有template_id
            $db->prepare("UPDATE iptv_users SET login_ip = ?, login_at = ? WHERE android_id = ?")
               ->execute([$ip, $now, $androidId]);
        }
    }

    // 记录详细日志到log表
    $db->prepare("INSERT INTO log (android_id, ip, request_time, template_id, is_new_user) VALUES (?, ?, ?, ?, ?)")
       ->execute([
           $androidId,
           $ip,
           $now,
           $forcePending ? $pendingTemplateId : ($user['template_id'] ?? $pendingTemplateId),
           $isNewUser ? 1 : 0
       ]);

    // 更新或创建每日统计记录到sublog表
    $stmt = $db->prepare("SELECT * FROM sublog WHERE log_date = ?");
    $stmt->execute([$today]);
    $dailyLog = $stmt->fetch();

    if ($dailyLog) {
        // 检查这个android_id今天是否已经记录过
        $stmt = $db->prepare("SELECT COUNT(*) FROM log WHERE android_id = ? AND DATE(request_time) = ?");
        $stmt->execute([$androidId, $today]);
        $alreadyCounted = $stmt->fetchColumn() > 1;
        
        $db->prepare("UPDATE sublog SET 
                      request_count = request_count + 1,
                      user_count = user_count + ? 
                      WHERE log_date = ?")
           ->execute([$alreadyCounted ? 0 : 1, $today]);
    } else {
        $db->prepare("INSERT INTO sublog (log_date, request_count, user_count) VALUES (?, 1, 1)")
           ->execute([$today]);
    }

    $db->commit();
} catch (Exception $e) {
    $db->rollBack();
    // 即使日志记录失败也不影响主流程
}

// 选定最终templateId，**新用户或block用户都用pendingTemplateId**
$templateId = $forcePending ? $pendingTemplateId : ($user['template_id'] ?? $pendingTemplateId);

$stmt = $db->prepare("SELECT * FROM auth_templates WHERE id = ?");
$stmt->execute([$templateId]);
$template = $stmt->fetch();

if (!$template) {
    echo json_encode(["error" => "模板未设置"]);
    exit;
}

// 获取源名列表和默认源名
$names = json_decode($template['source_names'], true) ?: [];
$defaultName = $template['source_default'];

// 只返回 name 和 url 的源条目
function buildSimpleSource($name, $db) {
    $entry = [
    "name" => $name, 
    "url" => null
    ];

    $stmt = $db->prepare("SELECT * FROM iptv_sources WHERE name = ?");
    $stmt->execute([$name]);
    $row = $stmt->fetch();

    $http = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' || isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on' ? 'https' : 'http';
    $domain = explode("/api/",$http.'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'])[0];
    
    if ($row) {
        if (!empty($row['ua'])) {
            $entry['httpUserAgent'] = $row['ua'];
        }
        
        if ($row['type'] == 1) {
            $entry['url'] = $domain . "/subs/" . urlencode($row['name']) . "[密].txt";
        } elseif($row['type'] == 2){
            $entry['url'] = $domain . "/subs/" . urlencode($row['name']) . ".txt";
        } elseif ($row['type'] == 3){
            $entry['url'] = $row['url'];
        } else {
            $filesDir = realpath(__DIR__ . '/../files');
            if ($filesDir) {
                $matches = glob($filesDir . '/' . $name . '.*');
                if ($matches && count($matches) > 0) {
                    $filename = basename($matches[0]);
                    $entry['url'] = $domain . "/files/" . urlencode($filename);
                }
            }
        } 
    } else {
        $subPath = realpath(__DIR__ . "/../subs/{$name}.txt");
        $filesDir = realpath(__DIR__ . '/../files');
        if ($subPath && file_exists($subPath)) {
            $entry['url'] =  $domain . "/subs/" . urlencode($name);
        } elseif ($filesDir) {
            $matches = glob($filesDir . '/' . $name . '.*');
            if ($matches && count($matches) > 0) {
                $filename = basename($matches[0]);
                $entry['url'] =  $domain . "/files/" . urlencode($filename);
            }
        }
    }

    return $entry;
}

// 构建 IPTV 源列表
$iptvSourceList = [];
$iptvSourceCurrent = null;

foreach ($names as $name) {
    $entry = buildSimpleSource($name, $db);
    $iptvSourceList[] = $entry;
    if ($name === $defaultName) {
        $iptvSourceCurrent = $entry;
    }
}
if (!$iptvSourceCurrent && count($iptvSourceList) > 0) {
    $iptvSourceCurrent = $iptvSourceList[0]; // 默认使用第一个源作为当前源
}

// 从 app_setting 表获取 epg/logo/ua 配置
$appSettings = $db->query("SELECT epg, local_epg, logo, local_logo, local_logo_urls, ua FROM app_setting LIMIT 1")->fetch();

//从配置文件获取密钥
$SoftwareData = '../config/app_configpub.php';
$content = file_get_contents($SoftwareData);
$jsonStart = strpos($content, '{');
$jsonData = substr($content, $jsonStart);
$SoftwareData = json_decode($jsonData, true) ?? []; // 解析失败时返回空数组
$aeskey = $SoftwareData['aeskey'] ?? '';

$configs = [
    //设置缓存时间0
    "iptvSourceCacheTime" => 0,
    "remoteEncryptKey" => $aeskey,
    "iptvSourceCurrent" => $iptvSourceCurrent,
    "iptvSourceList" => [ "value" => $iptvSourceList ]
];


// 只有当用户为未授权pending或拉黑block时才推送iptvSourceCurrent
if ($userStatus === 'pending' || $userStatus === 'block') {
    $configs["iptvSourceCurrent"] = $iptvSourceCurrent;
}

// 判断是否选择缓存logo，拼接对应的logo地址。
if ($appSettings['local_logo'] == 1) { // 如果使用本地
    if (!empty($appSettings['local_logo_urls'])) { // 有记录
        $http = (
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ||
            (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on')
        ) ? 'https' : 'http';

        $domain = explode("/api/", $http . '://' . $_SERVER['HTTP_HOST'] . $_SERVER['REQUEST_URI'])[0];
        $configs["iptvChannelLogoProvider"] = $domain . '/api/get_logo.php?name={name|uppercase}';
    }
} else { // 使用在线
    if (!empty($appSettings['logo'])) { // 有记录
        $configs["iptvChannelLogoProvider"] = $appSettings['logo'];
    }
}


// 判断是否选择缓存EPG，拼接对应的epg地址。
define('LOGO_LOG', __DIR__ . '/../logs/epg_fetch.log');
// 写日志函数
function logMessage($msg) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents(LOGO_LOG, $timestamp . ' ' . $msg . PHP_EOL, FILE_APPEND);
}

if (!empty($appSettings['epg'])) {
        if (!empty($appSettings['local_epg']) && $appSettings['local_epg'] == 0) {
            $configs["epgSourceCurrent"] = [
                "name" => "默认节目单",
                "url" => $appSettings['epg']
            ];
        } else {
            $http = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' || isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on' ? 'https' : 'http';
            $domain = explode("/api/",$http.'://'.$_SERVER['HTTP_HOST'].$_SERVER['REQUEST_URI'])[0];
            
            if (!is_dir("../epg")) {
                mkdir("../epg", 0755, true);
            }

            $epg_file = "../epg/epg.xml.gz";
            $epg_url = filter_var($appSettings['epg'], FILTER_VALIDATE_URL);  // 验证URL有效性

            if ($epg_url) {
                try {
                    // // 检查文件是否存在以及最后修改时间
                    // $shouldDownload = true;
                    // logMessage("今日未更新EPG，开始从远程尝试下载。");
                    // if (file_exists($epg_file)) {
                    //     $lastModified = filemtime($epg_file);
                    //     $todayStart = strtotime('today midnight');
                        
                    //     // 如果文件今天已经修改过，则不需要重新下载
                    //     if ($lastModified >= $todayStart) {
                    //         $shouldDownload = false;
                    //         logMessage("今日已更新EPG，无需下载。");
                    //     }
                    // }
                    // 检查文件是否存在以及是否在当前4小时区间内已更新
                    $shouldDownload = true;
                    logMessage("当前4小时区间未更新EPG，开始从远程尝试下载。");

                    if (file_exists($epg_file)) {
                        $lastModified = filemtime($epg_file); // 获取文件最后修改时间戳
                        $currentHour = (int) date('H');
                        $intervalIndex = floor($currentHour / 4); // 0-5的区间编号
                        $intervalStart = $intervalIndex * 4; // 区间起始小时
                        $intervalEnd = $intervalStart + 4;    // 区间结束小时
                        
                        // 构建当前区间的起始时间戳
                        $intervalStartTime = strtotime("today +{$intervalStart} hours");
                        $intervalEndTime = strtotime("today +{$intervalEnd} hours");
                        
                        // 如果文件在当前区间内已经修改过，则不需要重新下载
                        if ($lastModified >= $intervalStartTime && $lastModified < $intervalEndTime) {
                            $shouldDownload = false;
                            logMessage("当前{$intervalStart}:00-{$intervalEnd}:00区间已更新EPG，无需下载。");
                        }
                    } 
                    
                    if ($shouldDownload) {
                        $context = stream_context_create([
                            'http' => [
                                'timeout' => 10, // 10秒超时
                                'header' => "User-Agent: MyTV-EPG-Downloader/1.0\r\nReferer: $domain\r\n"
                            ]
                        ]);
                        
                        $epg_content = file_get_contents($epg_url, false, $context);
                        logMessage("下载地址：$epg_url");
                        if ($epg_content !== false && file_put_contents($epg_file, $epg_content) !== false) {
                            // 更新文件修改时间为当前时间
                            touch($epg_file);
                            logMessage("下载成功。");
                            $configs["epgSourceCurrent"] = [
                                "name" => "默认节目单",
                                "url" => $domain . "/epg/epg.xml.gz"
                            ];
                        } else {
                            error_log("EPG下载或保存失败");
                            logMessage("下载失败，使用已缓存EPG文件。");
                            // 如果下载失败但文件已存在，仍然使用现有文件
                            if (file_exists($epg_file)) {
                                $configs["epgSourceCurrent"] = [
                                    "name" => "默认节目单",
                                    "url" => $domain . "/epg/epg.xml.gz"
                                ];
                            }
                        }
                    } else {
                        // 使用现有的EPG文件
                        $configs["epgSourceCurrent"] = [
                            "name" => "默认节目单",
                            "url" =>  $domain . "/epg/epg.xml.gz"
                        ];
                    }
                } catch (Exception $e) {
                    error_log("EPG处理错误: " . $e->getMessage());
                    // 出错时尝试使用现有文件
                    if (file_exists($epg_file)) {
                        $configs["epgSourceCurrent"] = [
                            "name" => "默认节目单",
                            "url" => $domain . "/epg/epg.xml.gz"
                        ];
                    }
                }
            }
    }
}
if (!empty($appSettings['ua'])) {
    $configs["videoPlayerUserAgent"] = $appSettings['ua'];
}

$output = [
    "version" => $template['name'],
    "syncAt" => round(microtime(true) * 1000),
    "syncFrom" => "mytvAdmin",
    "description" => null,
    "configs" => $configs
];
$json_key= md5($androidId);
$jsonOut=json_encode($output, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
$result=encryptContent($jsonOut,$json_key);
echo $result;
// 调试
// http://192.168.1.66:25729/api/get_config.php?app=mytv&androidIdStr=13151354154132135
// echo $jsonOut;
logMessage("调试输出：\n".$jsonOut." \n加密后输出：\n".$result);