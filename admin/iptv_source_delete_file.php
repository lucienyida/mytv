<?php
require_once "../config/db.php";
require_once "../admin/check_login.php";

if (empty($_GET['name'])) {
    header("Location: ../admin/iptv_source_list.php?msg=参数错误：缺少文件名");
    exit;
}

$type = 4; // 模板类型，此处固定为4（本地上传文件源）

$name = basename($_GET['name']); // 避免路径穿透
$filesDir = realpath(__DIR__ . '/../files');
if (!$filesDir) {
    header("Location: ../admin/iptv_source_list.php?msg=files目录不存在");
    exit;
}

// 匹配 files 目录中所有同名文件（不管后缀）
$pattern = $filesDir . '/' . $name . '.*';
$files = glob($pattern);

if (!$files) {
    header("Location: ../admin/iptv_source_list.php?msg=没有找到匹配的文件");
    exit;
}

// 尝试删除文件
$allDeleted = true;
foreach ($files as $filePath) {
    if (!unlink($filePath)) {
        $allDeleted = false;
    }
}

// 同步更新 auth_templates 表，删除包含该名称的模板项
try {
    $db = DB::getInstance()->getPdo();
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
    // 删除源记录，条件name和type
    $stmtDel = $db->prepare("DELETE FROM iptv_sources WHERE name = ? AND type = ?");
    $stmtDel->execute([$name, $type]);
} catch (Exception $e) {
    header("Location: ../admin/iptv_source_list.php?msg=删除失败：" . $e->getMessage());
    // exit("模板更新失败：" . $e->getMessage());
    exit;
}

if ($allDeleted) {
    header("Location: ../admin/iptv_source_list.php?msg=删除成功");
    exit;
} else {
    header("Location: ../admin/iptv_source_list.php?msg=删除部分文件失败");
    exit;
}
