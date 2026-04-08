<?php
require_once "../config/db.php";
require_once "check_login.php";

$updateFile = __DIR__ . '/../config/update.json';
$tag = '';
$body = '';
$message = '';

function findFilesByExtensionUsingIterator($path, $extension) { 
    $files = []; 
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path)); 
    foreach ($iterator as $file) { 
        if ($file->isFile() && strtolower(pathinfo($file, PATHINFO_EXTENSION)) === strtolower($extension)) { 
            $files[] = $file->getPathname(); 
        } 
    } 
    return $files; 
} 

$apkFiles=findFilesByExtensionUsingIterator('../app/','apk');

$jsonFilePath = '../config/app_configpub.php';
if ($jsonFilePath && is_readable($jsonFilePath)) {
$jsonContents = file_get_contents($jsonFilePath);
$jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
$configData = json_decode($jsonContents, true);
}

if (!empty($apkFiles)) {
	$tag = $configData['version'];
}else{
    $tag = "";
}

// 如果文件存在，读取已有内容
if (is_file($updateFile)) {
    $json = file_get_contents($updateFile);
    $data = json_decode($json, true);
    if (is_array($data)) {
        $tag = $tag ?? '';
        $body = $data['body'] ?? '';
    }
}

// 自动获取当前请求的协议
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' || isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on' ? 'https' : 'http';
// 获取当前域名
$domain = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    
// 处理提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['stop_push'])) {
        // 处理停止推送请求
        if (file_exists($updateFile)) {
            if (unlink($updateFile)) {
                $message = "✅ 已停止推送更新！";
                $tag = '';
                $body = '';
            } else {
                $message = "❌ 无法删除 update.json 文件，请检查权限。";
            }
        } else {
            $message = "❌ update.json 文件不存在，无需停止推送。";
        }
    } else {
        // 处理正常推送请求
        $tag = trim($_POST['tag'] ?? '');
        $body = trim($_POST['body'] ?? '');

        if ($tag === '' || $body === '') {
            $message = "版本号和更新说明不能为空。";
        } else {
            $newData = [
                'tag_name' => "V".$tag,
                'assets' => [
                    [
                        'browser_download_url' => $protocol ."://" . $domain ."/app/mytv.apk"
                    ]
                ],
                'body' => $body
            ];

            if (file_put_contents($updateFile, json_encode($newData, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES ))) {
                $message = "✅ 推送成功！";
            } else {
                $message = "❌ 无法写入 update.json 文件，请检查权限。";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>生成更新 JSON</title>
    <style>
        label {
            display: block;
            margin: 15px 0 5px;
        }

        input[type="text"], textarea {
            width: 100%;

        }

        textarea {
            height: 150px;
        }

        button.stop {
            background: #d9534f;
            margin-left: 10px;
        }

        .message {
            margin: 20px 0;
            font-weight: bold;
            color: #d9534f;
        }

        .message.success {
            color: green;
        }

        .button-group {
            display: flex;
        }
    </style>
</head>
<body>
<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
    <h2>推送更新</h2>
    <br>
    
    <?php if (isset($message) && $message): ?>
        <!-- 弹出提示信息 -->
         <div class="alert alert-<?= strpos($message, '成功') !== false || strpos($message, '停止') !== false ? 'success' : '' ?>  alert-dismissible fade show" role="alert">
            <strong>操作: </strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="tag">版本号（<? if($tag==""){echo '未发现APP安装包, 请先 <a href="makeapp.php">生成APK</a>.';}else{echo 'APP版本：' . $tag;} ?>）：</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="text" name="tag" id="tag" value="<? if($tag==""){echo "";}else{echo $tag;} ?>" required placeholder="例如：1.0.0.00">
        </div>

        <div class="form-group">
            <label for="body">更新说明：</label>
        </div>
        <div class="form-group">
            <textarea class="form-control" name="body" id="body" required placeholder="1. 新增功能；2. 修复 bug；3. 优化性能；..." ><?= htmlspecialchars($body) ?></textarea>
        </div>
        <div class="button-group">
            <button class="btn btn-primary" type="submit">推送</button>
            <button class="btn stop" type="submit" name="stop_push" class="stop">停止推送</button>
        </div>
    </form>
</div>
</body>
</html>