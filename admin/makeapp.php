<?php
ini_set('output_buffering', 'off');
ini_set('zlib.output_compression', 'off');

require_once "../config/db.php";
require_once "check_login.php";
require_once "../config/crypto.php";

$db = DB::getInstance()->getPdo();

// 获取最新APK版本号
function getLatestApkVersion() {
    $apkFiles = glob('../appCreation/*.apk');
    $appversion = '1.0.0.00';
    if (!empty($apkFiles)) {
        $apkFile = reset($apkFiles);
        if (preg_match('/(\d+\.\d+\.\d+\.\d+)/', $apkFile, $matches)) {
            $appversion = $matches[1];
        }
    }
    return $appversion;
}

// 获取模板
function getTemplates() {
    $templateDir = '../appCreation/';
    $templateFiles = glob($templateDir . '*.apk');
    $templates = [];
    foreach ($templateFiles as $file) {
        $templateName = basename($file); // 去掉文件扩展名
        $templates[] = $templateName;
    }
    return $templates;
}
$templateFiles = getTemplates();


function validateInput($input, $type) {
    switch ($type) {
        case 'domain':
            return preg_match('/^([a-z0-9]+(-[a-z0-9]+)*\.)+[a-z]{2,}$/i', $input) ? $input : false;
        case 'port':
            $port = filter_var($input, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 65535]]);
            return $port !== false ? $port : false;
        case 'version':
            return preg_match('/^\d+\.\d+\.\d+\.\d+$/', $input) ? $input : false;
        default:
            return htmlspecialchars($input, ENT_QUOTES, 'UTF-8');
    }
}

// 配置文件路径
$jsonFilePath = '../config/app_configpub.php';

// 确保配置文件存在并包含必要字段
if (!file_exists($jsonFilePath)) {
    $protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' || isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https' || isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on' ? 'https' : 'http';
    $domain = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
    $port = $_SERVER['SERVER_PORT'] ?? ($isHttps ? 443 : 80);
    
    $defaultConfig = [
        "protocol" => $protocol,
        "domain" => $domain,
        "port" => (string)$port,
        "version" => getLatestApkVersion(),
        "generateUpdateJson" => false,
        // 以下字段由系统安装时生成，这里只是占位
        "aeskey" => "",
        "refresh_token" => "",
        "old_aeskey" => ""
    ];
    
    file_put_contents($jsonFilePath, "<?php exit; ?>\n" . json_encode($defaultConfig, JSON_PRETTY_PRINT));
}

// 处理POST请求 - 保存APP配置
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header("Content-Type: application/json");

    try {
        $postData = file_get_contents('php://input');
        $data = json_decode($postData, true);
        if (json_last_error() !== JSON_ERROR_NONE) throw new Exception("无效的JSON数据");

        // 读取现有配置（保留原有密钥等敏感信息）
        $config = json_decode(preg_replace('/^<\?php.*?\?>\n?/', '', file_get_contents($jsonFilePath)), true);
        
        // 只更新APP相关配置
        $config['protocol'] = in_array($data['protocol'] ?? '', ['http', 'https']) ? $data['protocol'] : 'http';
        $config['domain'] = $data['domain'] ?? '127.0.0.1';
        $config['port'] = validateInput($data['port'] ?? '', 'port') ?: ($config['protocol'] === 'https' ? 443 : 80);
        $config['version'] = validateInput($data['version'] ?? '', 'version') ?: getLatestApkVersion();
        $config['generateUpdateJson'] = !empty($data['generateUpdateJson']);

        // 保存配置
        if (!file_put_contents($jsonFilePath, "<?php exit; ?>\n" . json_encode($config, JSON_PRETTY_PRINT))) {
            throw new Exception("保存配置失败");
        }

        echo json_encode(['status' => 'success']);
    } catch (Exception $e) {
        http_response_code(400);
        echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
    }
    exit;
}

// 检查打包状态
if (isset($_GET['status'])) {
    header("Content-Type: application/json");
    echo json_encode(['status' => file_exists('../appCreation/making') ? 'making' : 'idle']);
    exit;
}

// 获取日志内容
if (isset($_GET['getlog'])) {
    header("Content-Type: application/json");
    $version = $_GET['version'] ?? '';
    $logFile = "../logs/app_{$version}.log";
    
    echo json_encode([
        'content' => file_exists($logFile) ? file_get_contents($logFile) : '',
        'exists' => file_exists($logFile)
    ]);
    exit;
}

// 加载当前配置用于前端显示
$currentConfig = json_decode(preg_replace('/^<\?php.*?\?>\n?/', '', file_get_contents($jsonFilePath)), true);
?>

<!DOCTYPE html>
<html lang="zh">
<head>
<meta charset="UTF-8">
<?php include "header.php"; ?>
<title>APP生成设置</title>
<style>
    .buttons {display: flex;justify-content: space-between;}
    .button {font-size:16px; width: 100%;padding: 10px;background-color: #33cabb;color: white;border: none;border-radius: 4px;cursor: pointer;}
    .buttona {text-align: center; margin-left: 10px; width: 100%;padding: 10px;background-color: #33cabb;color: white;border: none;border-radius: 4px;cursor: pointer; text-decoration: none;}
    .button:hover {background-color: #3ce2d2;}
    .error {color: red;margin-top: 5px;}
    textarea {
        width: 100%;
        border: 0;
        height: 320px;
        color: darkblue;
    }
    .version{   
        display: flex;
    }
    
    .modal-loading-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0, 0, 0, 0.5);
        z-index: 9998;
    }
    .modal-loading {
        color: #33cabb;
        position: fixed;
        top: 50%;
        left: 50%;
        transform: translate(-50%, -50%);
        z-index: 9999;
        padding: 20px;
        border-radius: 5px;
        text-align: center;
    }
    .loading-icon {
        content: "";
        display: inline-block;
        width: 20px;
        height: 20px;
        border: 2px solid #33cabb;
        border-top-color: transparent;
        border-radius: 50%;
        animation: spin 1s linear infinite;
    }
    @keyframes spin {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    .disable-link {
        pointer-events: none;
        cursor: default;
        background-color: gray;
    }
    .button.loading {
        background-color: #ccc;
        cursor: not-allowed;
    }
    .button.loading::after {
        content: '';
        display: inline-block;
        width: 16px;
        height: 16px;
        border: 3px dotted #fff;
        margin-left: 8px;
        vertical-align: middle;
        border-top-color: transparent;
        border-radius: 50%;
        animation: loading 1s linear infinite;
    }
    @keyframes loading {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    textarea.log {
        background-color: black; 
        color: #33ff33; 
        height: 320px; 
        overflow-y: auto; 
        padding: 15px;
        width: 100%;
        border: 0;
    }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <h2>创建APK</h2>
    <br>
    <div id="app">
	<div class='main'>
        <form @submit.prevent="onSubmit">
            <div class="form-group">
                <label class="form-label">选择协议：</label>
                <select class="form-control" v-model="form.protocol" @change="adjustPort">
                    <option value="http">HTTP</option>
                    <option value="https">HTTPS</option>
                </select>
            </div>

            <div class="form-group">
                <label class="form-label">域名/IP：</label>
                <input class="form-control" type="text" v-model="form.domain" required>
            </div>

            <div class="form-group">
                <label class="form-label">端口：</label>
                <input class="form-control" type="number" v-model="form.port" min="1" max="65535" required>
            </div>

            <div class="form-group">
                <label class="form-label">APP版本号：</label>
                <input class="form-control" type="text" v-model="form.version" pattern="\d+\.\d+\.\d+\.\d+" required>
            </div>
            <div class="form-group">
                <label class="form-label">选择客户端模板：</label>
                <select class="form-control" v-model="form.templateapk">
                    <?php
                    foreach ($templateFiles as $file) {
                        echo "<option value='{$file}'>{$file}</option>";
                    }

                    ?>
                </select>
                </div>

            <label class="form-group">
                <input type="checkbox" v-model="form.generateUpdateJson"> 打包完成后立即推送更新
            </label>

            <button class="button" type="submit" :disabled="isLoading" :class="{ loading: isLoading }">
                {{ isLoading ? '正在打包中...' : '生成APP' }}
            </button>
        </form>

        <p>打包日志：</p>
        <textarea class="log" readonly v-model="logs"></textarea>
        <p>!生成过程请勿刷新或关闭此页面</p>
		</div>
    </div>
</div>

<script src="./js/vue@2.js"></script>
<script src="./js/axios.min.js"></script>
<script>
new Vue({
    el: '#app',
    data: {
        form: <?php echo json_encode([
            'protocol' => $currentConfig['protocol'] ?? 'http',
            'domain' => $currentConfig['domain'] ?? '127.0.0.1',
            'port' => $currentConfig['port'] ?? '80',
            'version' => $currentConfig['version'] ?? '1.0.0.00',
            'templateapk' => $templateFiles[0] ?? '', // 默认模板为第一个模板文件空，需要在前端选择模板文件后填充此值
            'generateUpdateJson' => $currentConfig['generateUpdateJson'] ?? false
        ], JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_HEX_AMP); ?>,
        isLoading: false,
        logs: '',
        logInterval: null,
        statusInterval: null
    },
    methods: {
        adjustPort() {
            if (this.form.protocol === 'https' && this.form.port === '80') {
                this.form.port = '443';
            } else if (this.form.protocol === 'http' && this.form.port === '443') {
                this.form.port = '80';
            }
        },
        onSubmit() {
            this.isLoading = true;
            this.logs = '开始生成应用...\n';
            
            // 1. 先保存配置
            axios.post(location.pathname, this.form)
                .then(response => {
                    if (response.data.status === 'success') {
                        // 2. 启动打包进程
                        this.startBuildProcess();
                    } else {
                        throw new Error(response.data.message || '保存配置失败');
                    }
                })
                .catch(error => {
                    this.logs += '错误: ' + error.message + '\n';
                    this.isLoading = false;
                });
        },
        startBuildProcess() {
            const params = new URLSearchParams();
            params.append('appUrl', this.getFullUrl());
            params.append('version', this.form.version);
            params.append('templateapk', this.form.templateapk);
            params.append('generateUpdateJson', this.form.generateUpdateJson);
            
			 
            axios.get('makeapp_start.php', { params })
                .then(response => {
                    if (response.data === '启动成功') {
                        this.logs += '打包进程已启动，正在获取日志...\n';
                        this.startMonitoring();
                    } else {
                        throw new Error(response.data || '启动打包失败');
                    }
                })
                .catch(error => {
                    this.logs += '启动失败: ' + error.message + '\n';
                    this.isLoading = false;
                });
        },
        getFullUrl() {
            return (this.form.port === '80' || this.form.port === '443') 
                ? `${this.form.protocol}://${this.form.domain}`
                : `${this.form.protocol}://${this.form.domain}:${this.form.port}`;
        },
        startMonitoring() {
            // 清除旧定时器
            if (this.logInterval) clearInterval(this.logInterval);
            if (this.statusInterval) clearInterval(this.statusInterval);
            
            // 日志轮询
            this.logInterval = setInterval(() => {
                axios.get(`?getlog=1&version=${encodeURIComponent(this.form.version)}`)
                    .then(response => {
                        if (response.data.exists && response.data.content) {
                            this.logs = response.data.content;
                            this.$nextTick(() => {
                                const ta = this.$el.querySelector('textarea');
                                ta.scrollTop = ta.scrollHeight;
                            });
                        }
                    });
            }, 2000);
            
            // 状态轮询
            this.statusInterval = setInterval(() => {
                axios.get('?status=1')
                    .then(response => {
                        if (response.data.status === 'idle' && this.isLoading) {
                            this.logs += '\n打包已完成！10秒后刷新页面...\n';
                            this.isLoading = false;
                            clearInterval(this.logInterval);
                            clearInterval(this.statusInterval);
                            setTimeout(() => location.reload(), 10000);
                        }
                    });
            }, 2000);
        }
    },
    beforeDestroy() {
        if (this.logInterval) clearInterval(this.logInterval);
        if (this.statusInterval) clearInterval(this.statusInterval);
    }
});
</script>
</body>
</html>