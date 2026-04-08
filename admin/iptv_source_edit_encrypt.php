<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once "../admin/check_login.php";
require_once "../config/db.php";
require_once "../config/crypto.php";
$jsonFilePath = '../config/app_configpub.php';
$apkFilePath = '../app/mytv.apk';
if (!file_exists($jsonFilePath) || !is_readable($jsonFilePath) || !is_readable($apkFilePath)) {  // 检查文件是否存在且可读

    echo '<script>
        alert("缺少APP信息，请生成客户端apk，再继续创建加密源。");
        window.location.href = "../admin/makeapp.php";
    </script>';
    exit(); // 退出脚本执行，防止后续代码继续运行
}

$db = DB::getInstance()->getPdo();
// 检查 根目录subs 目录是否存在，不存在则创建
$subsDir = __DIR__ . '/../subs';
if (!is_dir($subsDir)) {
    mkdir($subsDir, 0755, true);
}

$id = intval($_GET['id'] ?? 0);
$editing = $id > 0;
$name = '';
$ua = '';
$content = '';
$message = '';

// 编辑模式下加载原内容
if ($editing) {
    $stmt = $db->prepare("SELECT * FROM iptv_sources WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row || $row['type'] != 1) exit("记录不存在或不是在线编辑类型");

    $name = $row['name'];
	$ua = $row['ua'];
    $filePath = $subsDir . '/' . $name . '[密].txt';

    $enc = @file_get_contents($filePath);
    if ($enc === false) {
        $content = '';
    } else {
        $content = aes_decrypt($enc);
    }
}

// 处理保存
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
	$ua = trim($_POST['ua'] ?? '');
    $content = $_POST['content'] ?? '';

    if ($name === '' || $content === '') {
        $message = "名称和内容不能为空";
    } else {
		// 检查内容是否包含#genre#
        if (strpos($content, '#genre#') === false && strpos($content, '#EXTM3U') === false) {
            $content = $name . ",#genre#\n" . $content;
        }
        $enc = aes_encrypt($content);
        $filePath = $subsDir . '/' . $name . '[密].txt';

        if (file_put_contents($filePath, $enc) === false) {
            $message = "保存文件失败，请检查 subs 目录权限";
        } else {
            if ($editing) {
                $stmt = $db->prepare("UPDATE iptv_sources SET name = ?, type = 1, ua = ?, url = NULL WHERE id = ?");
                $stmt->execute([$name, $ua, $id]);
                header("Location: ../admin/iptv_source_list.php?msg=编辑成功");
                exit;
            } else {
                $stmt = $db->prepare("SELECT id FROM iptv_sources WHERE name = ?");
                $stmt->execute([$name]);
                if ($stmt->fetch()) {
                    $message = "该订阅名称已存在";
                } else {
                    $stmt = $db->prepare("INSERT INTO iptv_sources (name, type, ua, url) VALUES (?, 1, ?, NULL)");
                    $stmt->execute([$name, $ua]);
                    header("Location: ../admin/iptv_source_list.php?msg=新增成功");
                    exit;
                }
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
    <title><?= $editing ? '编辑' : '新增' ?>订阅源</title>
</head>
<body>
<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
<h2><?= $editing ? '编辑' : '新增' ?>加密订阅源</h2>
<br>
<?php if (isset($message) && $message): ?>
    <p style="color:<?= strpos($message, '成功') !== false ? 'green' : 'red' ?>">
        <?= htmlspecialchars($message) ?>
    </p>
<?php endif; ?>

<form method="post">
    <div class="form-group">
        <label for="name">订阅名称：</label>
    </div>
    <div class="form-group">
        <input class="form-control" type="text" name="name" value="<?= htmlspecialchars($name) ?>" <?= $editing ? 'readonly' : '' ?> required placeholder="请输入订阅名称">
    </div>
	<div class="form-group">
        <label for="ua">订阅专属UA：</label>
    </div>
    <div class="form-group">
        <input class="form-control" type="text" name="ua" value="<?= htmlspecialchars($ua) ?>" placeholder="默认">
    </div>
    <div class="form-group">
        订阅内容：
    </div>
    <div class="form-group">
        <textarea class="form-control" style="width: 100%; height: 400px" placeholder="请输入订阅内容" name="content" rows="20" cols="80" required><?= htmlspecialchars($content) ?></textarea>
    </div>
    <div class="form-group">
        <h6 style="color: red;font-size: 12px">注意：请确保内容中包含'#genre#'，否则将自动添加。</h6>
    </div>
    <button class="btn btn-primary" type="submit">保存</button> | <a class="btn btn-secondary" href="../admin/iptv_source_list.php">返回</a>
</form>
</div>
</body>
</html>
