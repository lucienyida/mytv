<?php

// === 获取刷新令牌 ===
function get_refresh_token() {
  $jsonFilePath = __DIR__ . '/config/app_configpub.php';
  $jsonContents = file_get_contents($jsonFilePath);
  if ($jsonFilePath && is_readable($jsonFilePath)) {
    $jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
    $configData = json_decode($jsonContents, true);
  }
    return $configData['refresh_token'] ?? '';
}
// === 重置逻辑入口 ===
// init.php?del=1&refresh_token=deb44211dfb5921e5ea0bedbff848afa
if (isset($_GET['del']) && isset($_GET['refresh_token']) && $_GET['del'] == 1) {

  if (get_refresh_token() !== $_GET['refresh_token']) {
        
        echo "<h3 style='color:red;'>⚠️ 刷新令牌不匹配，无法确认重置。</h3>";
        exit;
  }

    // admin/check_login.php
    // require_once __DIR__ . '/admin/check_login.php';
    $configFile = __DIR__ . '/config/config.php';
    // 第一步：确认页面
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        if (!file_exists($configFile)) {
            echo "<h3 style='color:red;'>⚠️ 未找到配置文件，无法确认数据库名称。</h3>";
            exit;
        }

        $config = include $configFile;
        $dbname = htmlspecialchars($config['dbname'] ?? '');
        echo <<<HTML
            <!DOCTYPE html>
            <html lang="zh-CN">
            <head><meta charset="UTF-8">
                <link rel="stylesheet" href="../admin/css/bootstrap.min.css">
                <title>确认重置</title>
                <style>
                    .form-group{
                        margin: 15px;
                    }
                    </style>
            </head>
            
            <body style="font-family:sans-serif;padding:30px;">
                <h2 style="color:red;">⚠️ 即将删除数据库及所有数据！如误入此处请立即返回！</h2>
                <hr>
                <p style="color:red;">数据库名称：<strong>$dbname</strong></p>
                <p style="color:red;">该操作将清空目录 <code>app/</code>、<code>files/</code>、<code>subs/</code>、<code>epg/</code>、<code>logo/</code>、<code>logs/</code> 并删除数据库及配置文件。</p>
                <form method="post" style="border: 1px solid gray; background: blanchedalmond;">
                    <div class="form-group">
                        <label class="label" for="dbpass">请输入数据库密码以确认删除：</label>
                    </div>
                    <div class="form-group">
                        <input class="form-control" placeholder="数据库密码" id="dbpass" type="password" name="dbpass" required style="width:300px;padding:5px;">
                    </div>
                    <div class="form-group">
                        <button class="btn" type="submit" style="padding:10px 20px;color:white;background-color:red;border:none;">确认删除</button>
                    </div>
                </form>
            </body>
            </html>
            HTML;
        exit;
    }

    // 第二步：执行删除操作
    $dbpassInput = $_POST['dbpass'] ?? '';
    $config = include $configFile;
    $dbHost = $config['host'] ?? 'localhost';
    $dbName = $config['dbname'] ?? '';
    $dbUser = $config['user'] ?? 'root';
    $dbCharset = $config['charset'] ?? 'utf8mb4';

    try {
        $dsn = "mysql:host=$dbHost;charset=$dbCharset";
        $pdo = new PDO($dsn, $dbUser, $dbpassInput, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]);
        $pdo->exec("DROP DATABASE IF EXISTS `$dbName`;");

       // 递归删除目录函数
		function removeDir($dir) {
			if (!is_dir($dir)) return;
			
			$files = array_diff(scandir($dir), ['.', '..']);
			foreach ($files as $file) {
				$path = "$dir/$file";
				is_dir($path) ? removeDir($path) : unlink($path);
			}
			rmdir($dir);
		}

		// 删除目录和文件
		array_map('removeDir', [
			__DIR__ . '/app',
			__DIR__ . '/subs',
			__DIR__ . '/epg',
			__DIR__ . '/logo',
			__DIR__ . '/logs'
		]);

		// 删除单个文件
		array_map('unlink', [
			__DIR__ . '/config/config.php',
			__DIR__ . '/config/install.lock',
			__DIR__ . '/config/key.php',
			__DIR__ . '/config/update.json',
			__DIR__ . '/config/app_configpub.php'
		]);

		foreach(scandir('files/') as $file){
			if($file!='.'&&$file!='..'&&is_file('files/'.$file)&&stripos($file,'Demo')===false){
				unlink('files/'.$file);
			}
		}
		
		// 初始默认订阅源
		$filePath = 'files/demo_auth_template.m3u';
		if (file_exists($filePath)) {
			$content = file_get_contents($filePath);
			
			// 使用更准确的正则表达式匹配URL
			$newContent = preg_replace_callback(
				'/https?:\/\/[^\/\s]+(\/[^\s]*)?/',
				function($matches) {
					// 保留原始URL的路径部分
					$path = '';
					if (strpos($matches[0], '/', 8) !== false) { // 8是 "https://" 的长度
						$path = substr($matches[0], strpos($matches[0], '/', 8));
					}
					
					// 构建新的固定URL
					return 'https://MyTVAdmin' . $path;
				},
				$content
			);
			
			file_put_contents($filePath, $newContent);
		}

        // 重定向回 agreement.php
        header('Location: agreement.php');
        exit;
    } catch (Exception $e) {
        echo "<h3 style='color:red;'>❌ 删除失败：" . htmlspecialchars($e->getMessage()) . "</h3>";
        exit;
    }
}

// 可选递归删除目录函数
function rrmdir($dir) {
    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item == '.' || $item == '..') continue;
        $path = "$dir/$item";
        is_dir($path) ? rrmdir($path) : @unlink($path);
    }
    @rmdir($dir);
}

// 检查系统安装环境是否满足要求
function check_install () { 
  // 检查PHP版本
  if (version_compare(PHP_VERSION, '7.3.0', '<')) {
      die('您的PHP版本过低，请升级到PHP7.3.0或更高版本。');
  }
  // 检查MySQL版本，大于等于5.5.0
  if (!extension_loaded('mysqli')) {
    die('您的PHP环境缺少mysqli扩展，请安装mysqli扩展。');
  }

  // 检查系统是否支持bash
  if (!function_exists('shell_exec')) {
      die('您的PHP环境不支持shell_exec函数，请检查您的PHP配置。');
  }

  // 检查标准 /bin/sh 是否存在（所有Unix-like系统必备）
//   if (!is_executable('/bin/sh')) {
//       die('系统缺少标准Shell解释器(/bin/sh)，无法运行.sh脚本');
//   }

  
}
check_install(); // 检查安装环境是否满足要求

function checkFileRW($filePath){
		echo "<span>";
		echo "安装文件夹: $filePath <span class='".(is_readable($filePath) ? 'success' : 'error') . "'>" .(is_readable($filePath) ? '' : '不'). "可读✔</span>";
		echo "  <span class='".(is_writable($filePath) ? 'success' : 'error') . "'>" .(is_writable($filePath) ? '' : '不'). "可写✔</span>";
		echo "</span><br>";
	}
	
$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' || isset($_SERVER['HTTP_FRONT_END_HTTPS']) &$_SERVER['HTTP_FRONT_END_HTTPS'] === 'on' ? 'https' : 'http';
$domain = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$full_domain = $protocol . '://' . $domain . $path;

// 1. 检查是否存在安装锁文件
$installLockFile = __DIR__ . '/config/install.lock'; // 安装锁文件路径
if (file_exists($installLockFile)) {
    // 已初始化，跳转到主页
    header('Location: index.php');
    exit;
}

$configPath = __DIR__ . '/config/db.php'; // 配置文件路径

// 2. 如果已经初始化（已存在配置文件），也可以直接跳转
if (file_exists($configPath)) {
    // 可选：检测配置文件内容是否有效，也可以跳过
    // 这里暂时不做检测，直接跳转
    // header('Location: index.php');
    // exit;
}

// 3. 处理表单提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $host = $_POST['host'] ?? '';
    $dbname = $_POST['dbname'] ?? '';
    $user = $_POST['user'] ?? '';
    $pass = $_POST['pass'] ?? '';
    $adminUser = $_POST['admin_user'] ?? 'admin';
    $adminPassPlain = $_POST['admin_pass'] ?? 'admin123';
    $adminPass = password_hash($adminPassPlain, PASSWORD_BCRYPT);
    $charset = 'utf8mb4';

    // 构造PDO连接字符串（不指定数据库，先连接服务器）
    $dsn = "mysql:host=$host;charset=$charset";
    
    try {
        
        // 连接数据库服务器
        $pdo = new PDO($dsn, $user, $pass, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        // 开始事务
        $pdo->beginTransaction();

        // 2. 创建数据库
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
        // 使用新建的数据库
        $pdo->exec("USE `$dbname`;");

        // 3. 创建表
        $sqls = [
            // admin_user 表
            "CREATE TABLE IF NOT EXISTS admin_user (
                id INT AUTO_INCREMENT PRIMARY KEY,
                username VARCHAR(64) NOT NULL UNIQUE,
                password VARCHAR(255) NOT NULL,
                is_default TINYINT DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
			
			// app_setting 表
            "CREATE TABLE IF NOT EXISTS app_setting (
                id INT AUTO_INCREMENT PRIMARY KEY,
                epg VARCHAR(256) DEFAULT NULL,
				local_epg TINYINT(1) NOT NULL DEFAULT 0,
				logo VARCHAR(256) DEFAULT NULL,
				local_logo TINYINT(1) NOT NULL DEFAULT 0,
				local_logo_urls VARCHAR(256) DEFAULT NULL,
				ua VARCHAR(999) DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
			
            // iptv_sources 表
            "CREATE TABLE IF NOT EXISTS iptv_sources (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL UNIQUE COMMENT '订阅名称',
                type TINYINT NOT NULL COMMENT '1=加密编辑型, 2=非加密编辑型, 3=远程地址, 4=本地文件',
                url TEXT COMMENT '远程地址或本地文件路径',
				ua VARCHAR(128) DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

            // auth_templates 表
            "CREATE TABLE IF NOT EXISTS auth_templates (
                id INT AUTO_INCREMENT PRIMARY KEY,
                name VARCHAR(100) NOT NULL,
                source_names TEXT NOT NULL COMMENT 'JSON数组格式：[\"电影频道\",\"直播频道\"]',
				pending ENUM('1', '0') DEFAULT '0'
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

            // iptv_users 表
            "CREATE TABLE IF NOT EXISTS iptv_users (
                id INT AUTO_INCREMENT PRIMARY KEY,
                android_id VARCHAR(255) NOT NULL UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                login_at DATETIME DEFAULT NULL,
                login_ip VARCHAR(45) DEFAULT NULL,
                remark VARCHAR(150) DEFAULT NULL,
                status ENUM('pending', 'authorized', 'block') DEFAULT 'pending',
                template_id INT DEFAULT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",
			
			// log 表
            "CREATE TABLE IF NOT EXISTS log (
				id INT AUTO_INCREMENT PRIMARY KEY,
				android_id VARCHAR(255) NOT NULL,
				ip VARCHAR(45) NOT NULL,
				request_time DATETIME NOT NULL,
				template_id INT NOT NULL,
				is_new_user TINYINT(1) NOT NULL
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;",

            // sublog  表
            "CREATE TABLE IF NOT EXISTS sublog (
				id INT AUTO_INCREMENT PRIMARY KEY,
				log_date DATE NOT NULL UNIQUE,
				request_count INT NOT NULL DEFAULT 0,
				user_count INT NOT NULL DEFAULT 0
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;"
        ];
		
        // 4. 执行所有SQL语句
        foreach ($sqls as $sql) {
            $pdo->exec($sql);
        }
		
		$logo_url = 'https://gitee.com/mytv-android/myTVlogo/raw/main/img/{name|uppercase}.png';
		$epg_url = 'https://gitee.com/mytv-android/myepg/raw/master/output/epg.gz';
		$local_logo_urls = 'https://gitee.com/mytv-android/myTVlogo/raw/main/img/';

		// 初始默认订阅源
		$filePath = 'files/demo_auth_template.m3u';
		if (file_exists($filePath)) {
			$content = file_get_contents($filePath);
			
			// 使用更准确的正则表达式匹配URL
			$newContent = preg_replace_callback(
				'/https?:\/\/[^\/\s]+(\/[^\s]*)?/',
				function($matches) use ($full_domain) {
					// 保留原始URL的路径部分
					$path = '';
					if (strpos($matches[0], '/', 8) !== false) { // 8是 "https://" 的长度
						$path = substr($matches[0], strpos($matches[0], '/', 8));
					}
					
					// 构建新的完整URL
					return $full_domain . $path;
				},
				$content
			);
			
			file_put_contents($filePath, $newContent);
		}

        // 5.  插入初始值
		$stmt = $pdo->prepare("INSERT INTO app_setting (id, epg, logo, local_logo_urls, ua) 
							  VALUES (1, ?, ?, ?, 'okhttp') 
							  ON DUPLICATE KEY UPDATE epg = VALUES(epg)");
		$stmt->execute([$epg_url, $logo_url, $local_logo_urls]);

		$stmt = $pdo->prepare("INSERT INTO admin_user (username, password, is_default) 
							  VALUES (?, ?, 1)
							  ON DUPLICATE KEY UPDATE username = VALUES(username)");
		$stmt->execute([$adminUser, $adminPass]);
		
		$stmt = $pdo->prepare("INSERT INTO iptv_sources VALUES (NULL,'试用源',3,?,NULL)");
		$stmt->execute([$full_domain.'/'.$filePath]);
		
		$stmt = $pdo->prepare("INSERT INTO auth_templates VALUES (1,'试用模板','[\"试用源\"]',1)");
		$stmt->execute();

        // 6. 提交事务
        if ($pdo->inTransaction()) {
            $pdo->commit();
        }

        // 7. 生成数据库配置文件
        $configDir = __DIR__ . '/config';
        if (!is_dir($configDir)) {
            if (!mkdir($configDir, 0755, true)) {
                throw new Exception("无法创建配置目录");
            }
        }

        $configFile = $configDir . '/config.php';
        $configArray = [
            'db_type' => $db_type, // 数据库类型
            'host' => $host,
            'dbname' => $dbname,
            'user' => $user,
            'pass' => $pass,
            'charset' => $charset,
        ];
        $configContent = "<?php\nreturn " . var_export($configArray, true) . ";\n";

        if (file_put_contents($configFile, $configContent) === false) {
            throw new Exception("配置文件写入失败");
        }
		
		// 生成系统基本参数
		$app_configFile = $configDir . '/app_configpub.php';
		
		function getLatestApkVersion() {
			$apkFiles = glob('appCreation/*.apk');
			$appversion = '1.0.0.00';
			if (!empty($apkFiles)) {
				$apkFile = reset($apkFiles);
				if (preg_match('/(\d+\.\d+\.\d+\.\d+)/', $apkFile, $matches)) {
					$appversion = $matches[1];
				}
			}
			return $appversion;
		}

		$hostParts = explode(':', $domain);
		$domain = $hostParts[0];
		$port = isset($hostParts[1]) ? $hostParts[1] : ($_SERVER['SERVER_PORT'] ?? ($isHttps ? 443 : 80));
		$aeskey = bin2hex(random_bytes(16));
		$refresh_token = bin2hex(random_bytes(16));
		$version = getLatestApkVersion();

		$defaultConfig = [
			"protocol" => $protocol,
			"domain" => $domain,
			"port" => (string)$port,
			"aeskey" => $aeskey,
			"refresh_token" => $refresh_token,
			"version" => $version
		];

		file_put_contents($app_configFile, "<?php exit; ?>\n" . json_encode($defaultConfig, JSON_PRETTY_PRINT));

        // 8. 设置权限（可选）
        @chmod($configFile, 0600);
		
		if (!is_dir("epg")) {mkdir("epg", 0755, true);}
		if (!is_dir("subs")) {mkdir("subs", 0755, true);}
		if (!is_dir("app")) {mkdir("app", 0755, true);}
		if (!is_dir("logo")) {mkdir("logo", 0755, true);}
		if (!is_dir("logs")) {mkdir("logs", 0755, true);}
		
        // 9. 创建安装锁文件，表示已初始化
        file_put_contents($installLockFile, 'installed');

        // 10. 跳转到主页
        header('Location: index.php');
        exit;

    } catch (Exception $e) {
        // 事务回滚
        if ($pdo && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        // 显示错误信息
        echo "<h3 style='color:red;'>❌ 初始化失败：" . htmlspecialchars($e->getMessage()) . "</h3>";
        // 你也可以选择将错误信息记录到日志
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>初始化 IPTV 系统</title>
<style>
:root {
  --primary: #3498db;
  --primary-dark: #2980b9;
  --secondary: #2c3e50;
  --success: #2ecc71;
  --danger: #e74c3c;
  --light: #ecf0f1;
  --gray: #bdc3c7;
  --text: #34495e;
}
 
* {
  box-sizing: border-box;
}
 
body {
  font-family: 'Segoe UI', Roboto, 'Helvetica Neue', sans-serif;
  background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
  min-height: 100vh;
  padding: 20px;
  display: flex;
  justify-content: center;
  align-items: center;
  color: var(--text);
}
span{
	color: green;
}
.container {
  width: 100%;
  max-width: 550px;
  background: white;
  border-radius: 12px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
  overflow: hidden;
}
 
.header {
  background: var(--secondary);
  color: white;
  padding: 25px 30px;
  text-align: center;
  position: relative;
}
 
.header::after {
  content: "";
  position: absolute;
  bottom: 0;
  left: 0;
  width: 100%;
  height: 4px;
  background: linear-gradient(90deg, var(--primary), var(--success));
}
 
h2 {
  margin: 0;
  font-weight: 600;
  font-size: 1.8rem;
}
 
.subtitle {
  opacity: 0.8;
  font-size: 0.95rem;
  margin-top: 8px;
}
 
.form-container {
  padding: 0 30px;
  margin-top: 10px;
}
 
.form-group {
  margin-bottom: 10px;
  position: relative;
}
 
label {
  display: block;
  margin-bottom: 8px;
  font-weight: 500;
  color: var(--secondary);
  font-size: 0.95rem;
}
 
.input-icon {
  position: absolute;
  left: 12px;
  top: 38px;
  color: var(--gray);
}
 
input {
  width: 100%;
  padding: 14px 14px 14px 38px;
  border: 1px solid #ddd;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.3s ease;
  background-color: #fafafa;
}
 
input:focus {
  outline: none;
  border-color: var(--primary);
  box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
  background-color: white;
}
 
input:hover {
  border-color: var(--primary);
}
 
.divider {
  text-align: center;
  margin: 28px 0;
  position: relative;
}
 
.divider::before {
  content: "";
  position: absolute;
  top: 50%;
  left: 0;
  right: 0;
  height: 1px;
  background: linear-gradient(90deg, transparent, var(--gray), transparent);
  z-index: 1;
}
 
.divider span {
  background: white;
  position: relative;
  z-index: 2;
  padding: 0 15px;
  color: var(--secondary);
  font-weight: 500;
  font-size: 0.9rem;
}
 
button {
  width: 100%;
  padding: 14px;
  background: linear-gradient(135deg, var(--primary), var(--primary-dark));
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 1.1rem;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.3s ease;
  box-shadow: 0 4px 12px rgba(52, 152, 219, 0.3);
  letter-spacing: 0.5px;
}
 
button:hover {
  transform: translateY(-2px);
  box-shadow: 0 6px 15px rgba(52, 152, 219, 0.4);
}
 
button:active {
  transform: translateY(0);
}
 
.footer-note {
  text-align: center;
  margin-top: 20px;
  padding-top: 10px;
  border-top: 1px solid #eee;
  color: #7f8c8d;
  font-size: 0.85rem;
}
 
/* 响应式设计 */
@media (max-width: 600px) {
  .container {
    margin: 10px;
    box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
  }
  
  .form-container {
    padding: 20px;
  }
  
  input {
    padding: 12px 12px 12px 36px;
  }
}
</style>
</head>
<body>
<div class="container">
  <div class="header">
    <h2>初始化 IPTV 系统</h2>
  </div>
  <div class="form-container">
  <?php 
  $currentFolder = getcwd(); // 获取当前工作目录
    if (is_dir($currentFolder)) {
       $permissions = fileperms($currentFolder);
       $octalPermissions = decoct($permissions & 0777);
	   checkFileRW($currentFolder);
	   echo "<span>域名：$full_domain</span><br>";
       echo "<span>安装环境检测完成，可进行安装。</span><br>";
    } else {
       echo "<span>无法获取当前文件夹的权限，可能是路径错误。</span><br>";
    }
  ?>
  </div>
  <form method="post" class="form-container">
  <div class="divider">
      <span>数据库信息</span>
    </div>
    <!-- 数据库配置 -->
    <div class="form-group">
      <label for="host">数据库主机</label>
      <div class="input-icon">📍</div>
      <input type="text" id="host" name="host" value="localhost" placeholder="例如: localhost 或 IP 地址" required>
    </div>
    
    <div class="form-group">
      <label for="dbname">数据库名称</label>
      <div class="input-icon">🗃️</div>
      <input type="text" id="dbname" name="dbname" value="mytv_iptv" required>
    </div>
    
    <div class="form-group">
      <label for="user">数据库用户名</label>
      <div class="input-icon">👤</div>
      <input type="text" id="user" name="user" value="root" required>
    </div>
    
    <div class="form-group">
      <label for="pass">数据库密码</label>
      <div class="input-icon">🔒</div>
      <input type="password" id="pass" name="pass" placeholder="输入数据库密码" required>
    </div>
    
    <div class="divider">
      <span>管理员设置</span>
    </div>
    
    <!-- 管理员配置 -->
    <div class="form-group">
      <label for="admin_user">默认管理员账号</label>
      <div class="input-icon">👑</div>
      <input type="text" id="admin_user" name="admin_user" value="admin" required>
    </div>
    
    <div class="form-group">
      <label for="admin_pass">默认管理员密码</label>
      <div class="input-icon">🔑</div>
      <input type="text" id="admin_pass" name="admin_pass" value="admin123" required>
    </div>
    
    <button type="submit">开始安装</button>
    
    <div class="footer-note">
      提示：安装完成后请立即修改默认管理员密码
    </div>
  </form>
</div>
</body>
</html>
