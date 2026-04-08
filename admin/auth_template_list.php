<?php
require_once "../config/db.php";
require_once "check_login.php";

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

$db = DB::getInstance()->getPdo();

// 删除模板
if (isset($_GET['del'])) {
    $delId = intval($_GET['del']);
    
    // 检查要删除的模板是否为测试模板
    $checkStmt = $db->prepare("SELECT pending FROM auth_templates WHERE id = ?");
    $checkStmt->execute([$delId]);
    $template = $checkStmt->fetch();
    
    if ($template && $template['pending'] == '1') {
        // 如果是测试模板，禁止删除
        header("Location: auth_template_list.php?msg=无法删除试用模板！请先设置其他模板为试用模板，再删除此模板。");
        exit;
    } else {
        // 如果不是测试模板，正常删除
        $db->prepare("DELETE FROM auth_templates WHERE id = ?")->execute([$delId]);
        header("Location: auth_template_list.php?msg=模板删除成功！");
        exit;
    }
}

// 设置为测试模板
if (isset($_GET['set_test'])) {
    $testId = intval($_GET['set_test']);
    
    try {
        $db->beginTransaction();
        
        // 首先清除所有模板的测试状态
        $db->prepare("UPDATE auth_templates SET pending = '0'")->execute();
        
        // 设置指定模板为测试模板
        $db->prepare("UPDATE auth_templates SET pending = '1' WHERE id = ?")->execute([$testId]);
        
        // 更新iptv_users表中所有status='pending'的用户的template_id
        $db->prepare("UPDATE iptv_users SET template_id = ? WHERE status = 'pending'")->execute([$testId]);
        
        $db->commit();
        
        header("Location: auth_template_list.php?msg=试用模板设置成功！所有待审核用户的模板已更新。");
        exit;
    } catch (Exception $e) {
        $db->rollBack();
        header("Location: auth_template_list.php?msg=设置试用模板时发生错误：" . urlencode($e->getMessage()));
        exit;
    }
}

// ------------- 分页处理 --------------
// 获取每页显示条数（默认为10），支持通过GET参数切换
$perPageOptions = [5, 10, 15, 20, 30, 40, 50];
$perPage = isset($_GET['per_page']) && in_array(intval($_GET['per_page']), $perPageOptions) ? intval($_GET['per_page']) : 10;

// 获取当前页（默认为1）
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;

// 计算总记录数
$totalItems = $db->query("SELECT COUNT(*) FROM auth_templates")->fetchColumn();
$totalPages = ceil($totalItems / $perPage);

// 计算偏移量
$offset = ($page - 1) * $perPage;

// 获取当前页的模板数据
$templates = $db->query("SELECT * FROM auth_templates ORDER BY id DESC LIMIT $offset, $perPage")->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "header.php"; ?>
    <title>授权模板管理</title>
    <style>
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 20px;
        }
        .per-page-selector {
            display: flex;
            align-items: center;
        }
        .per-page-selector label {
            margin-right: 10px;
            margin-bottom: 0;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .table-container {
            overflow-x: auto;
        }
        .actions a {
            margin-right: 10px;
        }
        .test-badge {
            background-color: #dc3545;
            color: white;
            padding: 3px 8px;
            border-radius: 4px;
            font-size: 12px;
            margin-left: 5px;
        }
        .alert-danger {
            color: #721c24;
            background-color: #f8d7da;
            border-color: #f5c6cb;
            padding: 10px;
            border-radius: 4px;
            margin-bottom: 15px;
        }
    </style>
    <script>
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
        
        // 删除模板前的确认检查
        function confirmDelete(templateId, isTestTemplate) {
            if (isTestTemplate) {
                alert('无法删除试用模板！请先设置其他模板为试用模板，再删除此模板。');
                return false;
            }
            return confirm('确认删除该模板？');
        }
    </script>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <div class="main-content">
        <h2>授权模板列表</h2>
        <br>
        <?php if (isset($_GET['del'])): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <strong>操作:</strong> 模板删除成功！
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (isset($message) && $message): ?>
            <!-- 弹出提示信息 -->
            <?php if (strpos($message, '无法删除') !== false): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <strong>错误:</strong> <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php else: ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <strong>操作:</strong> <?= htmlspecialchars($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endif; ?>
        <?php endif; ?>

        <p>
            <a class="btn btn-primary" href="auth_template_edit.php">+ 新增模板</a>
        </p>
        
        <div class="table-container">
            <div class="form-group">
                <label class="label label-info">模板总数：<?= $totalItems ?> 条。</label>
            </div>
            <table class="table table-bordered table-striped">
                <thead class="thead">
                    <tr>
                        <th>序号</th>
                        <!-- <th>ID</th> -->
                        <th>模板名称</th>
                        <th>订阅源</th>
                        <th>操作</th>
                    </tr>
                </thead>
                <tbody class="tbody">
                    <?php $index = ($page - 1) * $perPage + 1; ?>
                    <?php foreach ($templates as $tpl): ?>
                        <tr class="<?= $tpl['pending'] == '1' ? 'test-template' : '' ?>">
                            <td><?= $index++ ?></td>
                            <!-- <td><?= htmlspecialchars($tpl['id']) ?></td> -->
                            <td>
                                <?= htmlspecialchars($tpl['name']) ?>
                                <?php if ($tpl['pending'] == '1'): ?>
                                    <span class="test-badge">试用模板</span>
                                <?php endif; ?>
                            </td>
                            <td><?= htmlspecialchars(implode(', ', json_decode($tpl['source_names'], true) ?: [])) ?></td>
                            <td class="actions">
                                <a class="btn btn-sm btn-info" href="auth_template_edit.php?id=<?= $tpl['id'] ?>"><i class="fa fa-edit"></i> 编辑</a>
                                <a class="btn btn-sm btn-warning" href="?set_test=<?= $tpl['id'] ?>" onclick="return confirm('确认将此模板设置为试用模板？所有待审核用户的模板将被更新。')"><i class="fa-solid fa-flag-checkered"></i> 设为试用</a>
                                <a class="btn btn-sm btn-danger" href="?del=<?= $tpl['id'] ?>" onclick="return confirmDelete(<?= $tpl['id'] ?>, <?= $tpl['pending'] == '1' ? 'true' : 'false' ?>)"><i class="fa fa-trash"></i> 删除</a>
                            </td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            
            <!-- 分页控制 -->
            <div class="pagination-container">
                <!-- 每页选择 -->
                <div class="per-page-selector">
                    <label for="perPageSelect">每页：</label>
                    <select id="perPageSelect" class="form-control form-control-sm" onchange="changePerPage()" style="width: auto;">
                        <?php foreach ($perPageOptions as $option): ?>
                            <option value="<?= $option ?>" <?= $option == $perPage ? 'selected' : '' ?>><?= $option ?></option>
                        <?php endforeach; ?>
                    </select>
                    <span style="margin-left: 10px;">条</span>
                </div>

                <!-- 页码按钮 -->
                <?php if ($totalPages > 1): ?>
                    <nav style="background-color: transparent;">
                        <ul class="pagination pagination-sm">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $page - 1 ?>)"><span aria-hidden="true">&laquo;</span></a>
                                </li>
                            <?php endif; ?>
                            
                            <?php 
                            // 计算起始页码和结束页码
                            $startPage = max(1, $page - 2);
                            $endPage = min($totalPages, $page + 2);
                            
                            // 确保显示5个页码
                            if ($endPage - $startPage < 4) {
                                if ($startPage == 1) {
                                    $endPage = min($totalPages, 5);
                                } else {
                                    $startPage = max(1, $endPage - 4);
                                }
                            }
                            
                            for ($p = $startPage; $p <= $endPage; $p++): 
                            ?>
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
</body>
</html>