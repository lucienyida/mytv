<?php
$jsonFilePath = '../config/app_configpub.php';
if ($jsonFilePath && is_readable($jsonFilePath)) {
$jsonContents = file_get_contents($jsonFilePath);
$jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
$configData = json_decode($jsonContents, true);
}

$session_name = $configData['refresh_token'];

session_name($session_name);
session_start();

// 清除所有会话变量
$_SESSION = array();

// 删除会话 Cookie
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// 销毁会话
session_destroy();

// 清除自定义认证 Cookie (确保路径与设置时一致)
setcookie('admin_auth', '', [
    'expires' => time() - 3600,
    'path' => '/admin',
    'httponly' => true,
    // 'secure' => true, // 如果生产环境使用HTTPS则取消注释
    'samesite' => 'Strict'
]);

// 重定向到登录页面
header("Location: ../admin/login.php");
exit;
?>