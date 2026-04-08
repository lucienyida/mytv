<?php

require_once "../config/db.php";
require_once "../admin/check_login.php";

$db = DB::getInstance()->getPdo();

$message = '';
$epg = '';
$logo = '';
$ua = '';
$local_logo = 0;

// 提交表单处理
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $epg = trim($_POST['epg'] ?? '');
    $logo = trim($_POST['logo'] ?? '');
    $ua = trim($_POST['ua'] ?? '');
    $local_epg = isset($_POST['local_epg']) ? 1 : 0;
    $local_logo = isset($_POST['local_logo']) ? 1 : 0;
    $local_logo_urls = isset($_POST['local_logo_urls']) ? $_POST['local_logo_urls'] : '';
    $local_logo_urls = implode(',', array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $local_logo_urls))));

    // 检查是否存在 id = 1 的记录
    $stmt = $db->prepare("SELECT COUNT(*) FROM app_setting WHERE id = 1");
    $stmt->execute();
    $exists = $stmt->fetchColumn();

    if ($exists) {
        $stmt = $db->prepare("UPDATE app_setting SET epg = ?, logo = ?, ua = ?, local_epg = ?, local_logo = ?, local_logo_urls = ? WHERE id = 1");
        $stmt->execute([$epg, $logo, $ua, $local_epg, $local_logo, $local_logo_urls]);
        $message = '设置已更新';
    } else {
        $stmt = $db->prepare("INSERT INTO app_setting (id, epg, logo, ua, local_epg, local_logo, local_logo_urls) VALUES (1, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$epg, $logo, $ua, $local_epg, $local_logo, $local_logo_urls]);
        $message = '设置已保存';
    }
}

// 读取设置
$stmt = $db->prepare("SELECT * FROM app_setting WHERE id = 1");
$stmt->execute();
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if ($row) {
    $epg = $row['epg'] ?? '';
    $logo = $row['logo'] ?? '';
    $ua = $row['ua'] ?? '';
    $local_epg = $row['local_epg'] ?? 0;
    $local_logo = $row['local_logo'] ?? 0;
    $local_logo_urls = str_replace(',', "\n", $row['local_logo_urls'] ?? '');
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>APP设置</title>
    <style>
        .main-content {
            margin-left: 240px;
            padding: 20px;
        }
        input {
            margin-bottom: 10px;
        }
    </style>
</head>
<body>

<?php include "sidebar.php"; ?>
<div class="main-content">
    <h2>APP设置</h2>
    <br>
    <?php if (!empty($message)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>操作:</strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>

    <form method="post">
        <div class="form-group">
            <label>EPG（*.gz）：</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="url" name="epg" value="<?= htmlspecialchars($epg) ?>" style="width: 100%" placeholder="留空则不显示EPG。">
            <div style="margin-top: 8px;">
                <label style="font-weight: normal;">
                    <input type="checkbox" name="local_epg" value="1" <?= $local_epg ? 'checked' : '' ?>>
                    使用本地EPG缓存 <i class="fa-solid fa-circle-question" title="把填入的epg文件自动下载到服务器，再从服务器推送到客户端"></i>
                </label>
            </div>
        </div>
        <div class="form-group">
            <label>台标（*.png）：</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="url" name="logo" value="<?= htmlspecialchars($logo) ?>" style="width: 100%" placeholder="留空则不显示台标。">
        </div>
        <div class="form-group">
            <label style="font-weight: normal;">
                <input type="checkbox" name="local_logo" value="1" <?= $local_logo ? 'checked' : '' ?>>
                使用本地台标 <i class="fa-solid fa-circle-question" title="自动从填入的地址中下载台标文件到服务器，再从服务器推送到客户端"></i>
            </label>
            <textarea class="form-control" name="local_logo_urls" style="width: 100%; height: 100px; margin-bottom: 20px;" placeholder="Logo台标地址，每行一个。"><?= htmlspecialchars($local_logo_urls) ?></textarea>
        </div>
        <div class="form-group">
            <label>UA：</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="text" name="ua" value="<?= htmlspecialchars($ua) ?>" style="width: 100%; margin-bottom: 20px;" placeholder="默认okhttp或者留空。">
        </div>
        <button class="btn btn-primary" type="submit">保存</button>
    </form>
</div>

<div class="main-content">
    <h2>APP密钥设置</h2>
    <br>
    <form id="aeskeyForm">
        <div class="form-group">
            <label class="form-label" for="aeskey">Aeskey（32 字符 hex）：<i class="fa-solid fa-circle-question" title="刷新密钥后，需点击保存密钥按钮生效。"></i></label>
            <div class="input-group">
				<input type="text" class="form-control" name="aeskey" id="aeskey" pattern="[a-fA-F0-9]{32}" readonly>
				<input type="text" class="form-control" name="oldaeskey" id="oldaeskey" style="display: none;" readonly>
				<button class="btn btn-primary" type="button" id="refreshAeskey">
					<i class="fa-solid fa-arrows-rotate"></i> 刷新
				</button>
			</div>
        </div>
        <button class="btn btn-success" type="submit" id="saveAeskey"><i class="fa-solid fa-floppy-disk"></i> 保存密钥</button>
    </form>
    <br>
    <div class="form-group">
        <label class="form-label" for="auto_aeskey">自定义刷新aeskey地址</label>
        <input class="form-control" type="text" name="auto_aeskey" id="auto_aeskey" readonly>
    </div>

<div style="color:red;"><a id="reset" href="/init.php?del" style="text-decoration: none; color:red;">！点击此处重置程序, 谨慎操作 ！</a><span title="重置时将删除所有系统创建的数据和文件，恢复至未安装状态">  <i class="fa-solid fa-circle-question"></i></div>
 </div>
</div>
</body>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const checkbox = document.querySelector('input[name="local_logo"]');
    const textarea = document.querySelector('textarea[name="local_logo_urls"]');
    const logoInput = document.querySelector('input[name="logo"]');

    function toggleLogoFields() {
        if (checkbox.checked) {
            logoInput.readOnly = true;
            logoInput.style.backgroundColor = '#eee';
            textarea.style.display = 'block';
        } else {
            logoInput.readOnly = false;
            logoInput.style.backgroundColor = '';
            textarea.style.display = 'none';
        }
    }

    toggleLogoFields();
    checkbox.addEventListener('change', toggleLogoFields);

    fetch('../api/auto_crypto_update.php')
        .then(response => response.json())
        .then(data => {
            if (data.code === 200 && data.data && data.data.aeskey) {
                document.getElementById('aeskey').value = data.data.aeskey;
                document.getElementById('oldaeskey').value = data.data.aeskey;
                const host_url = data.data.protocol + '://' + data.data.domain + ':' + data.data.port + '/api/auto_crypto_update.php?refresh_token=' + data.data.refresh_token + '&autokey=1';
                document.getElementById('auto_aeskey').value = host_url;
                // 设置id="reset"的href属性
                document.getElementById('reset').href = '/init.php?del=1&refresh_token=' + data.data.refresh_token;
            }
        });

    document.getElementById('refreshAeskey').addEventListener('click', function () {
        const array = new Uint8Array(16);
        window.crypto.getRandomValues(array);
        let hex = '';
        array.forEach(b => {
            hex += ('0' + b.toString(16)).slice(-2);
        });
        document.getElementById('aeskey').value = hex;
    });

    document.getElementById('aeskeyForm').addEventListener('submit', function (e) {
        e.preventDefault();
        if (!confirm('确定要更新AES密钥吗？此操作将重新加密所有数据！')) return;
        const formData = new FormData(this);
        fetch('../api/auto_crypto_update.php', {
            method: 'POST',
            body: formData
        }).then(res => res.json()).then(data => {
            if (data.code === 200) {
                alert(data.msg);
                document.getElementById('oldaeskey').value = document.getElementById('aeskey').value;
            } else {
                alert('操作失败：' + (data.msg || '未知错误'));
            }
        }).catch(err => {
            alert('请求出错：' + err);
        });
    });
});
</script>
</html>
