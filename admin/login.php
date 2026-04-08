<?php
define('LOGIN_LOG', __DIR__ . '/../logs/login.log');
// 写日志函数
function logMessage($msg) {
    $timestamp = date('[Y-m-d H:i:s]');
    file_put_contents(LOGIN_LOG, $timestamp . ' ' . $msg . PHP_EOL, FILE_APPEND);
}

$jsonFilePath = '../config/app_configpub.php';
if ($jsonFilePath && is_readable($jsonFilePath)) {
$jsonContents = file_get_contents($jsonFilePath);
$jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
$configData = json_decode($jsonContents, true);
}

$session_name = $configData['refresh_token'];

session_name($session_name);
session_start();
require_once "../config/db.php";

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $db = DB::getInstance()->getPdo();
    $stmt = $db->prepare("SELECT * FROM admin_user WHERE username = :u");
    $stmt->execute([':u' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        $secretKey = 'laok';
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_user'] = $username;
        setcookie(
            'admin_auth',
            md5($secretKey . $username),
            [
                'expires' => time() + 7200,
                'path' => '/'
            ]
        );
        logMessage("用户登录成功: " . $username . " IP: " . $_SERVER['REMOTE_ADDR']);
        header("Location: index.php");
        exit;
    } else {
        $error = '用户名或密码错误';
        logMessage("用户登录失败: " . $username . " IP: " . $_SERVER['REMOTE_ADDR']);
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet" href="../admin/css/bootstrap.min.css">
    <?php include "../admin/header.php"; ?>
    <title>登录后台</title>
    <style>
        body {
            background-color: #f8f9fa;
            height: 100vh;
            display: flex;
            align-items: center;
        }
        
        .login-container {
            background: white;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
            max-width: 900px;
            width: 100%;
            margin: 0 auto;
        }
        
        .login-left {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            color: white;
            padding: 40px 30px;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            text-align: center;
            border-radius: 1rem;
        }
        
        .login-icon {
            font-size: 5rem;
            margin-bottom: 20px;
            color: rgba(255, 255, 255, 0.9);
        }
        
        .login-left h2 {
            font-weight: 600;
            margin-bottom: 15px;
        }
        
        .login-left p {
            opacity: 0.9;
            font-size: 1.1rem;
        }
        
        .login-right {
            padding: 40px 30px;
        }
        
        .form-control {
            height: 50px;
            border-radius: 5px;
            padding: 10px 15px;
            font-size: 1rem;
        }
        
        .form-control:focus {
            border-color: #4361ee;
            box-shadow: 0 0 0 0.2rem rgba(67, 97, 238, 0.25);
        }
        
        .btn-login {
            background: linear-gradient(135deg, #4361ee 0%, #3a0ca3 100%);
            border: none;
            color: white;
            padding: 12px;
            font-size: 1.1rem;
            font-weight: 500;
            border-radius: 5px;
            transition: all 0.3s;
            width: 100%;
        }
        
        .btn-login:hover {
            background: linear-gradient(135deg, #3a56e4 0%, #2f0a8c 100%);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(67, 97, 238, 0.3);
        }
        
        .error-message {
            background-color: #ffebee;
            color: #c62828;
            padding: 12px 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            border-left: 4px solid #c62828;
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%);
            z-index: 1050;
            min-width: 300px;
            text-align: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            animation: slideIn 0.3s ease-out, fadeOut 0.5s ease-in 2.7s forwards;
        }
        
        @keyframes slideIn {
            from { top: -100px; opacity: 0; }
            to { top: 20px; opacity: 1; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; }
            to { opacity: 0; visibility: hidden; }
        }
        
        .input-group-prepend .input-group-text {
            height: 50px;
            border-top-right-radius: 0;
            border-bottom-right-radius: 0;
            border-right: none;
        }
        
        .input-group > .form-control {
            border-top-left-radius: 0;
            border-bottom-left-radius: 0;
        }
        
        .password-container {
            position: relative;
            display: flex;
            align-items: center;
        }
        
        .password-toggle {
            position: absolute;
            right: 15px;
            cursor: pointer;
            color: #6c757d;
            z-index: 10;
        }
        
        @media (max-width: 768px) {
            .login-left {
                padding: 30px 30px;
            }
            
            .login-right {
                padding: 30px 20px;
            }
            
            .login-icon {
                font-size: 4rem;
            }
            
            .error-message {
                min-width: 90%;
                top: 10px;
            }
        }
        
        @media (max-width: 576px) {
            body {
                padding: 15px;
            }
            
            .login-container {
                border-radius: 8px;
            }
            
            .login-icon {
                font-size: 3.5rem;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="login-container">
        <div class="row no-gutters p-4">
            <!-- 左侧图标区域 -->
            <div class="col-md-5 d-none d-md-flex login-left">
                <div>
                    <div class="login-icon">
                        <i class="fas fa-lock"></i>
                    </div>
                    <h2>管理员登录</h2>
                    <p>安全访问后台管理系统</p>
                </div>
            </div>
            
            <!-- 右侧登录表单 -->
            <div class="col-md-7 login-right">
                <div class="d-md-none text-center mb-4">
                    <div class="login-icon">
                        <i class="fas fa-lock text-primary"></i>
                    </div>
                    <h2 class="mb-3">管理员登录</h2>
                </div>
                
                <?php if ($error): ?>
                    <div class="error-message" id="errorMessage">
                        <i class="fas fa-exclamation-circle mr-2"></i><?= $error ?>
                    </div>
                <?php endif; ?>
                
                <form role="form" method="post">
                    <div class="form-group">
                        <label for="username" class="font-weight-bold">用户名</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0">
                                    <i class="fas fa-user text-primary"></i>
                                </span>
                            </div>
                            <input type="text" class="form-control border-left-0" id="username" name="username" placeholder="请输入用户名" required autofocus>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="password" class="font-weight-bold">密码</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text bg-white border-right-0">
                                    <i class="fas fa-key text-primary"></i>
                                </span>
                            </div>
                            <input type="password" class="form-control border-left-0" id="password" name="password" placeholder="请输入密码" required>
                        
                        </div>
                    </div>
                    
                    <div class="form-group mt-4">
                        <button type="submit" class="btn btn-login">
                            <i class="fas fa-sign-in-alt mr-2"> </i> 登录系统
                        </button>
                    </div>
                    
                    <!-- <div class="text-center mt-4">
                        <a href="#" class="text-secondary"><i class="fas fa-question-circle mr-1"></i>忘记密码?</a>
                    </div> -->
                </form>
            </div>
        </div>
    </div>
</div>

<script src="../admin/js/jquery-3.7.1.js"></script>
<script>


    $(document).ready(function() {
        
        // 错误消息3秒后消失
        <?php if ($error): ?>
            setTimeout(function() {
                $('#errorMessage').fadeOut(500, function() {
                    $(this).remove();
                });
            }, 3000);
        <?php endif; ?>

        
        // 表单提交时的简单验证
        $('form').submit(function() {
            const username = $('#username').val().trim();
            const password = $('#password').val();
            
            if (!username) {
                alert('请输入用户名');
                return false;
            }
            
            if (!password) {
                alert('请输入密码');
                return false;
            }
            
            return true;
        });
    });
</script>
</body>
</html>