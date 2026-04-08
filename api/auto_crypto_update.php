<?php
// ../api/auto_crypto_update.php
// require_once "../admin/check_login.php";

$jsonFilePath = __DIR__ . '/../config/app_configpub.php';

// 定义安全写入函数
function safeFilePutContents($path, $content) {
    return file_put_contents($path, $content);
}

// 检查refresh_token是否设置，并不为空
if (isset($_GET['refresh_token']) && !empty($_GET['refresh_token']) && $_GET['autokey'] == 1) {
    // 获取refresh_token
    $refresh_token = $_GET['refresh_token'];

    try {
        header('Content-Type: application/json; charset=utf-8');

        if (!file_exists($jsonFilePath)) {
            throw new Exception("配置文件不存在，请先设置配置文件", 404);
        }

        $fileContent = file_get_contents($jsonFilePath);
        if ($fileContent === false) {
            throw new Exception("无法读取配置文件", 500);
        }

        // 去除PHP标签部分，解析JSON
        $jsonString = preg_replace('/^<\?php exit; \?>\s*/', '', $fileContent, 1);
        $appConfig = json_decode($jsonString, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("配置文件解析失败: " . json_last_error_msg(), 500);
        }
        // 处理POST请求，更新配置
        if ($refresh_token === $appConfig['refresh_token']) { // 校验refresh_token
            
        

            $oldAesKey = $appConfig['aeskey'] ?? ''; // 获取旧密钥
            // 随机生成32位的新密钥
            $newAesKey = bin2hex(random_bytes(16));

            // 校验参数是否存在
            if ($oldAesKey && $newAesKey && isset($appConfig['aeskey']) && $oldAesKey === $appConfig['aeskey']) {
                // 校验新密钥格式
                if (!preg_match('/^[a-fA-F0-9]{32}$/', $newAesKey)) {
                    throw new Exception("无效的AES密钥格式", 400);
                }
                // 更新配置数组
                $oldAesKeyVal = $appConfig['aeskey'] ?? '';
                $appConfig['aeskey'] = $newAesKey;
                $appConfig['old_aeskey'] = $oldAesKeyVal;

                // 重新编码保存
                $jsonStr = json_encode($appConfig, JSON_PRETTY_PRINT);
                $jsonHeader = "<?php exit; ?>\n";

                // 写入文件
                if (!safeFilePutContents($jsonFilePath, $jsonHeader . $jsonStr)) {
                    throw new Exception("保存配置失败", 500);
                }

                // 调用加密处理（假设decrypt_encrypt_File存在）
                require_once "../config/crypto.php";
                decrypt_encrypt_File($oldAesKeyVal, $newAesKey);

                // 返回成功信息
                echo json_encode([
                    'code' => 200,
                    'msg' => '更新成功',
                ]);
                exit;
            }
                
            // 如果条件不满足（比如密钥不匹配或参数缺失）
            throw new Exception("密钥验证失败或参数缺失", 400);
            
        }
    } 
    catch (Exception $e) {
        http_response_code($e->getCode() ?: 500);
        echo json_encode([
            'code' => $e->getCode() ?: 500,
            'msg' => $e->getMessage()
        ]);
    }
    
    
}else{

    // ../api/auto_crypto_update.php
    require_once "../admin/check_login.php";

    // 读取配置文件内容
    try {
        header('Content-Type: application/json; charset=utf-8');

        if (!file_exists($jsonFilePath)) {
            throw new Exception("配置文件不存在，请先设置配置文件", 404);
        }

        $fileContent = file_get_contents($jsonFilePath);
        if ($fileContent === false) {
            throw new Exception("无法读取配置文件", 500);
        }

        // 去除PHP标签部分，解析JSON
        $jsonString = preg_replace('/^<\?php exit; \?>\s*/', '', $fileContent, 1);
        $appConfig = json_decode($jsonString, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new Exception("配置文件解析失败: " . json_last_error_msg(), 500);
        }

        // 判断是否为POST请求且包含参数
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $oldAesKey = $_POST['oldaeskey'] ?? '';
            $newAesKey = $_POST['aeskey'] ?? '';

            // 校验参数是否存在
            if ($oldAesKey && $newAesKey && isset($appConfig['aeskey']) && $oldAesKey === $appConfig['aeskey']) {
                // 校验新密钥格式
                if (!preg_match('/^[a-fA-F0-9]{32}$/', $newAesKey)) {
                    throw new Exception("无效的AES密钥格式", 400);
                }
                // 更新配置数组
                $oldAesKeyVal = $appConfig['aeskey'] ?? '';
                $appConfig['aeskey'] = $newAesKey;
                $appConfig['old_aeskey'] = $oldAesKeyVal;

                // 重新编码保存
                $jsonStr = json_encode($appConfig, JSON_PRETTY_PRINT);
                $jsonHeader = "<?php exit; ?>\n";

                // 写入文件
                if (!safeFilePutContents($jsonFilePath, $jsonHeader . $jsonStr)) {
                    throw new Exception("保存配置失败", 500);
                }

                // 调用加密处理（假设decrypt_encrypt_File存在）
                require_once "../config/crypto.php";
                decrypt_encrypt_File($oldAesKeyVal, $newAesKey);

                // 返回成功信息
                echo json_encode([
                    'code' => 200,
                    'msg' => '更新成功',
                ]);
                exit;
            }
            // 如果条件不满足（比如密钥不匹配或参数缺失）
            throw new Exception("密钥验证失败或参数缺失", 400);
        }

        // 非POST请求，返回配置数据
        echo json_encode([
            'code' => 200,
            'data' => $appConfig
        ]);
    } 
    catch (Exception $e) {
        http_response_code($e->getCode() ?: 500);
        echo json_encode([
            'code' => $e->getCode() ?: 500,
            'msg' => $e->getMessage()
        ]);
    }

}


?>