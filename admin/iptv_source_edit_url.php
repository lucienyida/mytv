<?php

require_once "../admin/check_login.php";
require_once "../config/db.php";
$db = DB::getInstance()->getPdo();

$message = '';
$name = '';
$url = '';
$ua = '';
$isEdit = false;

// 判断是否是编辑模式
$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($id > 0) {
    // 编辑模式
    $stmt = $db->prepare("SELECT * FROM iptv_sources WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        die("订阅源不存在");
    }
    $isEdit = true;
    $name = $row['name'];
    $url = $row['url'];
	$ua = $row['ua'];
}

// 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $url = trim($_POST['url'] ?? '');
	$ua = trim($_POST['ua'] ?? '');

    if ($name === '' || $url === '') {
        $message = "名称和地址不能为空";
    } else {
        if ($isEdit) {
            // 编辑时检查是否有同名（排除自己）
            $stmt = $db->prepare("SELECT id FROM iptv_sources WHERE name = ? AND id != ?");
            $stmt->execute([$name, $id]);
            if ($stmt->fetch()) {
                $message = "该订阅名称已存在";
            } else {
                $stmt = $db->prepare("UPDATE iptv_sources SET name = ?, url = ?,ua = ? WHERE id = ?");
                $stmt->execute([$name, $url, $ua, $id]);
                header("Location: ../admin/iptv_source_list.php");
                exit;
            }
        } else {
            // 新增时检查重名
            $stmt = $db->prepare("SELECT id FROM iptv_sources WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetch()) {
                $message = "该订阅名称已存在";
            } else {
                $stmt = $db->prepare("INSERT INTO iptv_sources (name, type, url,ua) VALUES (?, 3, ?,?)");
                $stmt->execute([$name, $url, $ua]);
                header("Location: ../admin/iptv_source_list.php");
                exit;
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
    <title><?= $isEdit ? '编辑订阅地址' : '新增订阅地址' ?></title>
</head>
<body>
<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
    <h2><?= $isEdit ? '编辑订阅地址' : '新增订阅地址' ?></h2>
    <br>
    <?php if ($message): ?>
        <p style="color:red"><?= htmlspecialchars($message) ?></p>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label for="name">订阅名称：</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="text" name="name" value="<?= htmlspecialchars($name) ?>" required placeholder="请输入订阅名称">
        </div>
		<div class="form-group">
            <label for="name">订阅专属UA：</label>
        </div>
		<div class="form-group">
            <input class="form-control" type="text" name="ua" value="<?= htmlspecialchars($ua) ?>" placeholder="默认">
        </div>
        <div class="form-group">
            订阅地址（txt、m3u格式）:
        </div>
        <div class="form-group">
            <input class="form-control" type="url" name="url" value="<?= htmlspecialchars($url) ?>" required placeholder="请输入订阅地址 如：http(s)://example.com/playlist.m3u8">
        </div>
        <button class="btn btn-primary" type="submit"><?= $isEdit ? '保存修改' : '保存' ?></button> |
        <a class="btn btn-secondary" href="../admin/iptv_source_list.php">返回</a>
    </form>
</div>
</body>
</html>
