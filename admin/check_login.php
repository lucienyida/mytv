<?php
$jsonFilePath = '../config/app_configpub.php';
$jsonContents = file_get_contents($jsonFilePath);
if ($jsonFilePath && is_readable($jsonFilePath)) {
$jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
$configData = json_decode($jsonContents, true);
}

$session_name = $configData['refresh_token'];

session_name($session_name);
session_start();
// if (!isset($_SESSION['admin_logged_in'])) {
//     header("Location: ../admin/login.php");
//     exit;
// }

// 强制使用安全 Cookie（HTTPS 环境下启用）
// ini_set('session.cookie_secure', '1');
// ini_set('session.cookie_httponly', '1');

// 1. SESSION 验证 (基础验证)
if (empty($_SESSION['admin_logged_in']) || empty($_SESSION['admin_user'])) {
    header("Location: ../admin/login.php");
    exit;
}

$username = $_SESSION['admin_user'];
$secretKey = 'laok'; // 改为更复杂的密钥

// 2. COOKIE 验证 (二次验证)
$cookieName = 'admin_auth';
$expectedCookieValue = md5($secretKey . $username);

if (empty($_COOKIE[$cookieName]) || $_COOKIE[$cookieName] !== $expectedCookieValue) {
    // 验证失败：清除所有凭证
    session_unset();
    session_destroy();
    setcookie($cookieName, '', time() - 3600, "/");
    header("Location: ../admin/login.php");
    exit;
}

// 3. 验证通过后刷新凭证
// 刷新 SESSION 有效期 (默认30分钟)
$_SESSION['admin_logged_in'] = true;

// 刷新 COOKIE 有效期 (2小时)
$cookieExpire = time() + 7200; // 2小时后过期

setcookie(
    $cookieName,
    $expectedCookieValue,
    [
        'expires' => $cookieExpire,
        'path' => '/admin',
        // 'httponly' => true,
        // 'secure' => true, // HTTPS 环境下启用
        'samesite' => 'Strict'
    ]
);

// 4. 安全增强：定期更新会话ID
if (mt_rand(1, 10) === 1) { // 10% 概率刷新
    session_regenerate_id(true);
}

?>




