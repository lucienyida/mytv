<?php
// 本地文件上传订阅源，保存到 files 目录

require_once "../admin/check_login.php";
require_once "../config/db.php";

// 设置上传目录（相对路径）
$uploadDir = realpath(__DIR__ . '/../files');
if (!$uploadDir) {
    exit('上传目录不存在');
}

// 允许上传的文件后缀
$allowedExt = ['txt', 'm3u', 'm3u8'];

$error = '';
$success = '';
$ua = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
	$ua = isset($_POST['ua']) ? trim($_POST['ua']) : '';
    if (!isset($_FILES['upload_file']) || $_FILES['upload_file']['error'] !== UPLOAD_ERR_OK) {
        $error = '请选择有效的文件上传';
    } else {
        $file = $_FILES['upload_file'];

        // 验证后缀
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExt)) {
            $error = '只允许上传 txt, m3u, m3u8 格式的文件';
        } else {
            // 取文件名（不带后缀）作为订阅名称
            $baseName = pathinfo($file['name'], PATHINFO_FILENAME);

            // 目标文件路径（防止覆盖，可以加时间戳或随机数）
            $targetFile = $uploadDir . '/' . $baseName . '.' . $ext;

            // 防止文件名重复，简单做法：如果文件存在加时间戳后缀
            // if (file_exists($targetFile)) {
            //     $targetFile = $uploadDir . '/' . $baseName . '_' . time() . '.' . $ext;
            // }

            if (move_uploaded_file($file['tmp_name'], $targetFile)) {
                $success = "文件上传成功，保存为：" . basename($targetFile);

                // 同步到数据库（如果需要）
                $db = DB::getInstance()->getPdo();

                // 检查是否已存在同名订阅（去掉后缀）
                $stmt = $db->prepare("SELECT id FROM iptv_sources WHERE name = :name");
                $stmt->execute([':name' => $baseName]);
                $exists = $stmt->fetch();

                if ($exists) {
                    // 更新订阅源，type=4 表示本地文件，url 存路径相对 files 目录
                    $db->prepare("UPDATE iptv_sources SET type = 4, ua = :ua, url = :url WHERE id = :id")
                       ->execute([':ua' => $ua, ':url' => basename($targetFile), ':id' => $exists['id']]);
					   header("Location: ../admin/iptv_source_list.php");
                } else {
                    // 插入新订阅源
                    $db->prepare("INSERT INTO iptv_sources (name, type, ua, url) VALUES (:name, 4, :ua, :url)")
                       ->execute([':name' => $baseName, ':ua' => $ua, ':url' => basename($targetFile)]);
					   header("Location: ../admin/iptv_source_list.php");
                }
            } else {
                $error = '移动上传文件失败';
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
    <title>上传订阅文件</title>
</head>
<body>
<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
<h2>上传本地订阅文件</h2>
<br>
<?php if ($error): ?>
    <p style="color:red"><?= htmlspecialchars($error) ?></p>
<?php endif; ?>
<?php if ($success): ?>
    <p style="color:green"><?= htmlspecialchars($success) ?></p>
<?php endif; ?>

<form method="post" enctype="multipart/form-data">

    <div class="form-group">
        <label for="name">选择文件（txt, m3u, m3u8）：</label>
    </div>
     <div class="form-group">
        <input class="form-control" accept=".txt,.m3u,.m3u8" type="file" name="upload_file" required>
    </div>
	    <div class="form-group">
            <label for="name">订阅专属UA：</label>
        </div>
		<div class="form-group">
            <input class="form-control" type="text" name="ua" value="<?= htmlspecialchars($ua) ?>" placeholder="默认">
        </div>
    <div class="form-group">
        <label for="name">提示：存储在files目录。</label>
    </div>
    <button class="btn btn-primary" type="submit">保存</button> | <a class="btn btn-secondary" href="../admin/iptv_source_list.php">返回</a>
</form>
</div>
</body>
</html>
