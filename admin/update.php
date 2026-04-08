<?php
/*  
    检查更新
*/
require_once "../config/db.php";
require_once "../admin/check_login.php";
$db = DB::getInstance()->getPdo();

define('UPDATE_LOG', __DIR__ . '/../logs/update.log');
// 写日志函数
function logMessage($msg) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents(UPDATE_LOG, $timestamp . ' ' . $msg . PHP_EOL, FILE_APPEND);
}


# 更新版本1.0-0114
# 判断数据库表iptv_sources中字段"ua"是否存在，不存在则添加
if (!$db->query("SHOW COLUMNS FROM `iptv_sources` LIKE 'ua'")->fetch()) {
    # 增加UA字段
    try {
        $sql = "ALTER TABLE `iptv_sources` ADD `ua` VARCHAR(255) NOT NULL DEFAULT ''";
        $db->exec($sql);
        logMessage("添加iptv_sources表ua字段成功");
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("添加iptv_sources表ua字段失败: " . $e->getMessage());
    }
    # 修改iptv_users表中status字段为枚举类型
    try {
        $sql = "ALTER TABLE `iptv_users` CHANGE `status` `status` ENUM('pending','authorized','block') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NULL DEFAULT 'pending';";
        $db->exec($sql);
        logMessage("修改iptv_users表status字段为枚举类型成功");
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("修改iptv_users表status字段为枚举类型失败: " . $e->getMessage());
    }
}

# 更新版本1.0-0115
# 判断数据库表iptv_sources的group_name字段如果存在，则删除字段
if ($db->query("SHOW COLUMNS FROM `iptv_sources` LIKE 'group_name'")->fetch()) {
    try {
        $sql = "ALTER TABLE `iptv_sources` DROP COLUMN `group_name`;";
        $db->exec($sql);
        logMessage("删除iptv_sources表group_name字段成功");
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("删除iptv_sources表group_name字段失败: " . $e->getMessage());
    }
}
# 判断数据库表auth_templates中字段"pending"是否存在，不存在则添加
if (!$db->query("SHOW COLUMNS FROM `auth_templates` LIKE 'pending'")->fetch()) {
    try {
        $sql = "ALTER TABLE `auth_templates` ADD `pending` TINYINT(1) NOT NULL DEFAULT '0';";
        $db->exec($sql);
        logMessage("添加auth_templates表pending字段成功");
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("添加auth_templates表pending字段失败: " . $e->getMessage());
    }

    # 修改iptv_sources的type字段注释
    try {
        $sql = $db->query("SHOW FULL COLUMNS FROM `iptv_sources` WHERE Field='type'");
        $row = $sql->fetch(PDO::FETCH_ASSOC);
        if ($row){
            $sql = "ALTER TABLE `iptv_sources` MODIFY COLUMN `type` TINYINT NOT NULL COMMENT '1=加密编辑型, 2=非加密编辑型, 3=远程地址, 4=本地文件'";
            $db->exec($sql);
            logMessage("修改iptv_sources表type字段注释成功");
        }
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("修改iptv_sources表type字段注释失败: " . $e->getMessage());
    }
}

# 更新版本1.0-0117
# 判断数据库表auth_templates的source_default字段如果存在，则删除字段
if ($db->query("SHOW COLUMNS FROM `auth_templates` LIKE 'source_default'")->fetch()) {
    try {
        $sql = "ALTER TABLE `auth_templates` DROP COLUMN `source_default`;";
        $db->exec($sql);
        logMessage("删除auth_templates表source_default字段成功");
    } catch (PDOException $e) {
        $db->rollBack();
        logMessage("删除auth_templates表source_default字段失败: " . $e->getMessage());
    }
}




?>

