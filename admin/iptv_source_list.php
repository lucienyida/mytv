<?php

require_once "../config/db.php";
require_once "check_login.php";

// 自动获取当前请求协议和域名
$protocol = (
    (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
    || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https')
    || (isset($_SERVER['HTTP_FRONT_END_HTTPS']) && $_SERVER['HTTP_FRONT_END_HTTPS'] === 'on')
) ? 'https' : 'http';

$domain = $_SERVER['HTTP_HOST'] ?? '127.0.0.1';
$host = $protocol . "://" . $domain;

// 获取参数GET参数msg信息
if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

$db = DB::getInstance()->getPdo();

$sources = [];

// 数据库中订阅源
$rows = $db->query("SELECT id, name, type, url, ua FROM iptv_sources ORDER BY id DESC")->fetchAll();
foreach ($rows as $row) {
    $sources[$row['name']] = [
        'id' => $row['id'],
        'name' => $row['name'],
        'type' => $row['type'], // 1=在线编辑[加密]，2=在线编辑，3=订阅地址，4=本地文件
        'url' => $row['url'],
        'ua' => $row['ua'],
        'source' => '数据库',
        'editable' => true,
    ];
}


// ------------- 分页处理 --------------
// 获取每页显示条数（默认为10），支持通过GET参数切换
$perPageOptions = [5, 10, 15, 20, 30, 40, 50];
$perPage = isset($_GET['per_page']) && in_array(intval($_GET['per_page']), $perPageOptions) ? intval($_GET['per_page']) : 10;

// 获取当前页（默认为1）
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;

// 排序后，获得所有源，之后进行分页
ksort($sources);
$totalItems = count($sources);
$totalPages = ceil($totalItems / $perPage);

// 计算当前页对应的数组索引范围
$startIndex = ($page - 1) * $perPage;
$sourcesPaged = array_slice($sources, $startIndex, $perPage, true);

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<?php include "header.php"; ?>
<title>资源管理</title>
<style>
    table { border-collapse: collapse; }
    th, td { padding: 8px 12px; border: 1px solid #ccc; }
</style>
<script>
    // 域名常量，PHP传入JS
    const baseDomain = <?= json_encode($host) ?>;

    function confirmDelete(name, id) {
        if (confirm("确定要删除订阅源 [" + name + "] 吗？")) {
            window.location = "iptv_source_delete.php?id=" + id;
        }
    }
    function confirmDeleteFile(name) {
        if (confirm("确定要删除本地文件订阅 [" + name + "] 吗？")) {
            window.location = "iptv_source_delete_file.php?name=" + encodeURIComponent(name);
        }
    }

    // 改变每页条数
    function changePerPage() {
        var perPage = document.getElementById('perPageSelect').value;
        var url = new URL(window.location.href);
        url.searchParams.set('per_page', perPage);
        url.searchParams.set('page', 1); // 重新加载第一页
        window.location.href = url.toString();
    }

    // 跳转到指定页
    function goPage(page) {
        var url = new URL(window.location.href);
        url.searchParams.set('page', page);
        window.location.href = url.toString();
    }

    function copyUrltype2(name) {
		const text = `${baseDomain}/subs/${name}.txt`;
		if (navigator.clipboard) {
			navigator.clipboard.writeText(text).then(() => {
				alert('复制成功: ' + text);
			}).catch(err => {
				fallbackCopyText(text);
			});
		} else {
			fallbackCopyText(text);
		}
	}

    function copyUrltype4(filename) {
		const text = `${baseDomain}/files/${filename}`;
		if (navigator.clipboard) {
			navigator.clipboard.writeText(text).then(() => {
				alert('复制成功: ' + text);
			}).catch(err => {
				fallbackCopyText(text);
			});
		} else {
			fallbackCopyText(text);
		}
	}

	
function fallbackCopyText(text) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.top = '0';
    textarea.style.left = '0';
    textarea.style.width = '1px';
    textarea.style.height = '1px';
    textarea.style.padding = '0';
    textarea.style.border = 'none';
    textarea.style.outline = 'none';
    textarea.style.boxShadow = 'none';
    textarea.style.background = 'transparent';
    document.body.appendChild(textarea);
    textarea.focus();
    textarea.select();

    try {
        const successful = document.execCommand('copy');
        if (successful) {
            alert('复制成功: ' + text);
        } else {
            alert('复制失败，请手动复制: ' + text);
        }
    } catch (err) {
        alert('复制失败，请手动复制: ' + text);
    }

    document.body.removeChild(textarea);
}


</script>

</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
<h2>资源管理</h2>
<br>
    <?php if (isset($message) && $message): ?>
        <!-- 弹出提示信息 -->
         <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>操作:</strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
<div class="col-12">
    <input type="button" class="btn btn-primary" value="刷新" onclick="location.reload()">
    <a class="btn btn-primary" href="iptv_source_edit_encrypt.php" title="新增订阅-加密">新增加密订阅 <i class="fa fa-lock"></i></a>
    <a class="btn btn-primary" href="iptv_source_edit_nonencrypt.php" title="新增订阅-非加密">新增非密订阅 <i class="fa fa-unlock"></i></a>
    <a class="btn btn-primary" href="iptv_source_edit_url.php" title="新增订阅地址 [非加密]">新增订阅地址 <i class="fa fa-unlock"></i></a>
    <a class="btn btn-primary" href="iptv_source_edit_file.php" title="上传本地文件订阅 [可自行加密] ">上传文件订阅 <i class="fa fa-upload"></i></a>
</div>

<!-- 表格显示滚动条 -->
<div class="col-12" style="max-width: 100%; overflow-x: auto; margin-top: 10px;">
    <div class="form-group" style="margin-bottom: 10px;">
        <label class="label label-info">订阅源总数：<?= $totalItems ?> 条。</label>
    </div>
    <table class="table table-bordered table-striped">
        <thead>
        <tr>
            <th>序号</th>
            <th>订阅名称</th>
            <th>类型</th>
            <th>地址/文件名</th>
            <th>专属UA</th>
            <th>操作</th>
        </tr>
        </thead>
        <tbody>
        <?php $index = $startIndex + 1; ?>
        <?php foreach ($sourcesPaged as $s): ?>
            <tr>
                <td><?= $index++ ?></td>
                <td><?= htmlspecialchars($s['name']) ?></td>
                <td>
                    <?php
                    if ($s['type'] == 1) echo '⌨️在线编辑 <i class="fa fa-lock"></i>';
                    elseif ($s['type'] == 2) echo '⌨️在线编辑';
                    elseif ($s['type'] == 3) echo '🛜订阅地址';
                    elseif ($s['type'] == 4) echo '📁本地文件';
                    else echo '未知';
                    ?>
                </td>
                <td class="limit-text"><?= htmlspecialchars($s['url'] ?? '-') ?></td>
                <td><?= htmlspecialchars($s['ua'] ?? '-') ?></td>
                <td>
                    <?php if ($s['type'] == 1): ?>
                        <a class="btn btn-sm btn-primary" href="iptv_source_edit_encrypt.php?id=<?= $s['id'] ?>"><i class="fa fa-edit"></i> 编辑</a>
                        <a class="btn btn-sm btn-danger" href="javascript:void(0)" onclick="confirmDelete('<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>', <?= $s['id'] ?>)"><i class="fa fa-trash"></i> 删除</a>
                    <?php elseif ($s['type'] == 2): ?>
                        <a class="btn btn-sm btn-primary" href="iptv_source_edit_nonencrypt.php?id=<?= $s['id'] ?>"><i class="fa fa-edit"></i> 编辑</a>
                        <button class="btn btn-sm btn-secondary" onclick="copyUrltype2('<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>')"><i class="fa fa-copy"></i> 订阅</button>
                        <a class="btn btn-sm btn-danger" href="javascript:void(0)" onclick="confirmDelete('<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>', <?= $s['id'] ?>)"><i class="fa fa-trash"></i> 删除</a>
                    <?php elseif ($s['type'] == 3): ?>
                        <a class="btn btn-sm btn-primary" href="iptv_source_edit_url.php?id=<?= $s['id'] ?>"><i class="fa fa-edit"></i> 编辑</a>
                        <a class="btn btn-sm btn-danger" href="javascript:void(0)" onclick="confirmDelete('<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>', <?= $s['id'] ?>)"><i class="fa fa-trash"></i> 删除</a>
                    <?php elseif ($s['type'] == 4): ?>
						<button class="btn btn-sm btn-secondary" onclick="copyUrltype4('<?= htmlspecialchars($s['url'], ENT_QUOTES) ?>')"><i class="fa fa-copy"></i> 订阅</button>
                        <a class="btn btn-sm btn-danger" href="javascript:void(0)" onclick="confirmDeleteFile('<?= htmlspecialchars($s['name'], ENT_QUOTES) ?>')"><i class="fa fa-trash"></i> 删除</a>
                    <?php else: ?>
                        -
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <!-- 分页控制 -->
    <div class="d-flex justify-content-between align-items-center mt-3">
        <!-- 每页选择 -->
        <div>
            <label for="perPageSelect" class="form-label mb-0 me-2">每页：</label>
            <select id="perPageSelect" class="form-select d-inline-block w-auto" onchange="changePerPage()">
                <?php foreach ($perPageOptions as $option): ?>
                    <option value="<?= $option ?>" <?= $option == $perPage ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
            <span class="ms-2">条</span>
        </div>

        <!-- 页码按钮 -->
        <?php if ($totalPages > 1): ?>
            <nav style="background-color: transparent;">
                <ul class="pagination mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $page - 1 ?>)"><span aria-hidden="true">&laquo;</span></a>
                        </li>
                    <?php endif; ?>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p == $page ? 'active' : '' ?>">
                            <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $p ?>)"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                        <li class="page-item">
                            <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $page + 1 ?>)"><span aria-hidden="true">&raquo;</span></a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>

</div>
<script>
document.querySelectorAll('td.limit-text').forEach(td => {
    let text = td.textContent.trim();
    if (text.length > 30) {
        td.textContent = text.substring(0, 30) + '...';
    }
});
</script>
</body>
</html>
