<?php
require_once "../admin/check_login.php";
require_once "../config/db.php";


$id = intval($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: ../admin/iptv_source_list.php?msg=参数错误：缺少有效ID!");
    exit;
}

$db = DB::getInstance()->getPdo();

// 查记录
$stmt = $db->prepare("SELECT * FROM iptv_sources WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch();

if (!$row) {
    header("Location: ../admin/iptv_source_list.php?msg=参数错误：无效ID!");
    exit;
}

$type = intval($row['type']);
$name = $row['name'];

// 删除文件：在线编辑 => subs，文件 => files
if ($type === 1) {
    $subsDir = realpath(__DIR__ . '/../subs');
    $filePath = $subsDir . '/' . $name . '[密].txt';
    if (is_file($filePath)) {
        @unlink($filePath);
    }
} elseif ($type === 2) {
    $subsDir = realpath(__DIR__ . '/../subs');
    $filePath = $subsDir . '/' . $name . '.txt';
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}elseif ($type === 4) {
    $filesDir = realpath(__DIR__ . '/../files');
    $filePath = $filesDir . '/' . $row['url'];
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

try {
    // 更新模板表：删除引用该源的模板项
    $templates = $db->query("SELECT id, source_names FROM auth_templates")->fetchAll();
    foreach ($templates as $tpl) {
        $list = json_decode($tpl['source_names'], true);
        if (!is_array($list)) continue;

        $newList = array_values(array_filter($list, function($n) use ($name) {
			return $n !== $name;
		}));
        if (count($newList) !== count($list)) {
            $stmtUpd = $db->prepare("UPDATE auth_templates SET source_names = ? WHERE id = ?");
            $stmtUpd->execute([json_encode($newList, JSON_UNESCAPED_UNICODE), $tpl['id']]);
        }
    }

    // 删除源记录
    $stmtDel = $db->prepare("DELETE FROM iptv_sources WHERE id = ?");
    $stmtDel->execute([$id]);
    
} catch (Exception $e) {
    header("Location: ../admin/iptv_source_list.php?msg=删除失败：" . $e->getMessage());
    // exit("模板更新失败：" . $e->getMessage());
    exit;
}

header("Location: ../admin/iptv_source_list.php?msg=删除成功！");
exit;
