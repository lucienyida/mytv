<?php
require_once "../config/db.php";
require_once "../admin/check_login.php";

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

$db = DB::getInstance()->getPdo();

// 所有模板
$templates = $db->query("SELECT id, name FROM auth_templates")->fetchAll(PDO::FETCH_KEY_PAIR);

// 处理授权/撤销授权/禁用提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id']);
    $remark = $_POST['remark'] ?? '';
    $remark = preg_replace('/[^\p{Han}a-zA-Z0-9]/u', '', $remark);
    $remark = substr($remark, 0, 150);
    
    if (isset($_POST['authorize'])) {
        $tplId = intval($_POST['template_id']);
        
        $stmt = $db->prepare("UPDATE iptv_users SET template_id = :tpl, status = 'authorized' WHERE id = :id");
        $stmt->execute([':tpl' => $tplId, ':id' => $id]);
        $stmt = $db->prepare("UPDATE iptv_users SET remark = :remark WHERE id = :id");
        $stmt->execute([':remark' => $remark, ':id' => $id]);
        header("Location: user_list.php?msg=授权成功!");
    } elseif (isset($_POST['revoke'])) {
    	// $stmt = $db->prepare("UPDATE iptv_users SET template_id = 1, status = 'pending' WHERE id = :id");
        $stmt = $db->prepare("UPDATE iptv_users SET status = 'pending' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $db->prepare("UPDATE iptv_users SET remark = :remark WHERE id = :id");
        $stmt->execute([':remark' => $remark, ':id' => $id]);
        header("Location: user_list.php?msg=撤销成功!");
    } elseif (isset($_POST['delete'])) {
        $stmt = $db->prepare("UPDATE iptv_users SET status = 'block' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $stmt = $db->prepare("UPDATE iptv_users SET remark = :remark WHERE id = :id");
        $stmt->execute([':remark' => $remark, ':id' => $id]);
        header("Location: user_list.php?msg=用户已禁用!");
    }
    
    exit;
}

// ------------- 分页、筛选和搜索处理 --------------
$perPageOptions = [5, 10, 15, 20, 30, 40, 50];
$perPage = isset($_GET['per_page']) && in_array(intval($_GET['per_page']), $perPageOptions) ? intval($_GET['per_page']) : 10;
$page = isset($_GET['page']) && intval($_GET['page']) > 0 ? intval($_GET['page']) : 1;

// 获取筛选状态
$statusFilter = isset($_GET['status']) ? $_GET['status'] : 'all';
$statusWhere = '';
if ($statusFilter === 'pending') {
    $statusWhere = " WHERE status = 'pending'";
} elseif ($statusFilter === 'authorized') {
    $statusWhere = " WHERE status = 'authorized'";
} elseif ($statusFilter === 'block') {
    $statusWhere = " WHERE status = 'block'";
}

// 获取搜索关键词
$searchKeyword = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchWhere = '';
$params = [];

if ($searchKeyword !== '') {
    $searchWhere = ($statusWhere === '' ? ' WHERE ' : ' AND ') . 
                  "(android_id LIKE :search OR remark LIKE :search OR template_id IN " .
                  "(SELECT id FROM auth_templates WHERE name LIKE :template_search))";
    $params[':search'] = '%' . $searchKeyword . '%';
    $params[':template_search'] = '%' . $searchKeyword . '%';
}

// 计算偏移量
$offset = ($page - 1) * $perPage;

// 构建查询语句
$baseQuery = "SELECT iptv_users.* FROM iptv_users" . $statusWhere . $searchWhere;
$countQuery = "SELECT COUNT(*) FROM iptv_users" . $statusWhere . $searchWhere;
$query = $baseQuery . " ORDER BY created_at DESC LIMIT $perPage OFFSET $offset";

// 执行查询
$stmt = $db->prepare($countQuery);
$stmt->execute($params);
$total = $stmt->fetchColumn();
$totalPages = ceil($total / $perPage);

$stmt = $db->prepare($query);
$stmt->execute($params);
$users = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>用户授权管理</title>
    <style>
        .table-responsive { overflow-x: auto; }
        .btn-group { display: flex; gap: 5px; }
        .btn-sm { padding: 0.25rem 0.5rem; font-size: 0.875rem; }
        .pagination-container {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 15px;
            padding: 10px 0;
        }
        .per-page-selector {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .pagination .page-item.active .page-link {
            background-color: #007bff;
            border-color: #007bff;
        }
        .status-filter {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        .status-filter .btn {
            min-width: 80px;
        }
        @media (max-width: 768px) {
            .btn-group { flex-direction: column; }
            .pagination-container { flex-direction: column; gap: 10px; }
            .status-filter { flex-direction: column; }
        }
        .search-box {
            margin-bottom: 15px;
            display: flex;
            gap: 10px;
        }
        .search-box input {
            flex: 1;
            max-width: 500px;
        }
        .status-badge {
            padding: 3px 6px;
            border-radius: 3px;
            font-size: 12px;
        }
        .status-pending { background-color: #ffc107; color: #000; }
        .status-authorized { background-color: #28a745; color: #fff; }
        .status-block { background-color: #dc3545; color: #fff; }
        @media (max-width: 768px) {
            .search-box {
                flex-direction: column;
            }
            .search-box input {
                max-width: 100%;
            }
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

        // 改变状态筛选
        function changeStatusFilter(status) {
            var url = new URL(window.location.href);
            url.searchParams.set('status', status);
            url.searchParams.set('page', 1); // 重新加载第一页
            window.location.href = url.toString();
        }

        // 跳转到指定页
        function goPage(page) {
            var url = new URL(window.location.href);
            url.searchParams.set('page', page);
            window.location.href = url.toString();
        }
        
        // 添加表单提交加载指示器
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.auth-form').forEach(form => {
                form.addEventListener('submit', function(e) {
                    // 如果是授权操作，检查是否选择了模板
                    if (this.querySelector('[name="authorize"]')?.contains(e.submitter)) {
                        const select = this.querySelector('[name="template_id"]');
                        if (!select.value) {
                            e.preventDefault();
                            alert('请选择授权模板');
                            return;
                        }
                    }
                    
                    // 如果是删除操作，确认
                    if (this.querySelector('[name="delete"]')?.contains(e.submitter)) {
                        if (!confirm('确定要禁用此用户吗？禁用后用户将无法使用服务！')) {
                            e.preventDefault();
                            return;
                        }
                    }
                    
                    const submitBtns = this.querySelectorAll('[type="submit"]');
                    submitBtns.forEach(btn => {
                        btn.disabled = true;
                        if (btn.name === 'authorize') {
                            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 处理中...';
                        } else if (btn.name === 'revoke') {
                            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 撤销中...';
                        } else if (btn.name === 'delete') {
                            btn.innerHTML = '<i class="fa fa-spinner fa-spin"></i> 禁用中...';
                        }
                    });
                });
            });
        });
        
        // 搜索函数
        function doSearch() {
            var search = document.getElementById('searchInput').value.trim();
            var url = new URL(window.location.href);
            if (search) {
                url.searchParams.set('search', search);
            } else {
                url.searchParams.delete('search');
            }
            url.searchParams.set('page', 1); // 重置到第一页
            window.location.href = url.toString();
        }
        
        // 清除搜索
        function clearSearch() {
            var url = new URL(window.location.href.split('?')[0]);
            // 保留状态筛选
            if (new URL(window.location.href).searchParams.get('status')) {
                url.searchParams.set('status', new URL(window.location.href).searchParams.get('status'));
            }
            window.location.href = url.toString();
        }
        
        // 回车键搜索
        document.getElementById('searchInput').addEventListener('keypress', function(e) {
            if (e.key === 'Enter') {
                doSearch();
            }
        });
    </script>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
    <h2>用户列表</h2>
    <br>
    <?php if (isset($message) && $message): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>操作:</strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- 搜索框 -->
    <div class="search-box">
        <div class="input-group">
            <input type="text" id="searchInput" class="form-control" 
                   placeholder="搜索设备ID、备注或模板名称..." value="<?= htmlspecialchars($searchKeyword) ?>">
            <button class="btn btn-primary" type="button" onclick="doSearch()">
                <i class="fa fa-search"></i> 搜索
            </button>
            <?php if ($searchKeyword): ?>
                <button class="btn btn-outline-secondary" type="button" onclick="clearSearch()">
                    <i class="fa fa-times"></i> 清除
                </button>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- 状态筛选按钮 -->
    <div class="status-filter">
        <button class="btn <?= $statusFilter === 'all' ? 'btn-primary' : 'btn-outline-primary' ?>" onclick="changeStatusFilter('all')">全部用户</button>
        <button class="btn <?= $statusFilter === 'pending' ? 'btn-primary' : 'btn-outline-primary' ?>" onclick="changeStatusFilter('pending')">待授权</button>
        <button class="btn <?= $statusFilter === 'authorized' ? 'btn-primary' : 'btn-outline-primary' ?>" onclick="changeStatusFilter('authorized')">已授权</button>
        <button class="btn <?= $statusFilter === 'block' ? 'btn-primary' : 'btn-outline-primary' ?>" onclick="changeStatusFilter('block')">已禁用</button>
    </div>
    
    <div class="table-responsive">
        <div class="form-group">
            <label class="label label-info">用户总数：<?= $total ?> 条。</label>
            <?php if ($searchKeyword): ?>
                <span class="badge bg-info">搜索: <?= htmlspecialchars($searchKeyword) ?></span>
            <?php endif; ?>
        </div>
        <div class="form-group">
            <label class="label label-info">提醒: <span style="color:red;">待授权</span>用户，默认为第一个模板。</label>
        </div>              
        <table class="table table-bordered table-striped">
            <thead>
                <tr>
                    <th>用户ID</th>
                    <th>设备ID</th>
                    <th>状态</th>
                    <th>授权模板</th>
                    <th>创建时间</th>
                    <th>最后登陆</th>
                    <th>登陆地址</th>
                    <th tyle="max-width:60px">备注</th>
                    <th style="max-width:60px">选择授权模板</th>
                    <th>授权管理</th>
                </tr>
            </thead>
            <tbody>
                <?php $index = ($page - 1) * $perPage + 1; ?>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= htmlspecialchars($u['id']) ?></td>
                        <td><?= htmlspecialchars($u['android_id']) ?></td>
                        <td>
                            <?php
                            $statusClass = '';
                            $statusText = '';
                            if ($u['status'] === 'authorized') {
                                $statusClass = 'status-authorized';
                                $statusText = '已授权';
                            } elseif ($u['status'] === 'pending') {
                                $statusClass = 'status-pending';
                                $statusText = '待授权';
                            } elseif ($u['status'] === 'block') {
                                $statusClass = 'status-block';
                                $statusText = '已禁用';
                            } else {
                                $statusText = htmlspecialchars($u['status']);
                            }
                            ?>
                            <span class="status-badge <?= $statusClass ?>"><?= $statusText ?></span>
                        </td>
                        <td><?= $u['template_id'] ? ($templates[$u['template_id']] ?? '无模板') : '---' ?></td>
                        <td><?= date('Y-m-d H:i', strtotime($u['created_at'])) ?></td>
                        <td><?= $u['login_at'] ? date('Y-m-d H:i', strtotime($u['login_at'])) : '从未登录' ?></td>
                        <td><?= $u['login_ip'] ?: '---' ?></td>
                        
                        <td style="text-align:center">
                            <form method="post" class="auth-form">
                                <input type="text" name="remark" class="form-control form-control-sm" value="<?= htmlspecialchars($u['remark']) ?>" style="min-width: 60px;" placeholder="中/英/数" maxlength="100" oninput="this.value = this.value.replace(/[^a-zA-Z0-9\u4e00-\u9fa5]/g, '')">
                        </td>
                        <td style="text-align:center">
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                            <select name="template_id" class="form-control form-control-sm"  style="min-width: 60px;" <?= $u['status'] === 'authorized' ? '' : 'required' ?>>
                                <option value="">-- 请选择 --</option>
                                <?php foreach ($templates as $tid => $tname): ?>
                                    <option value="<?= $tid ?>" <?= $tid == $u['template_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tname) ?>
                                    </option>
                                <?php endforeach ?>
                            </select>
                        </td>
                        <td>
                            <div class="btn-group">
                                <?php if ($u['status'] === 'authorized'): ?>
                                    <button class="btn btn-danger btn-sm" type="submit" name="revoke">
                                        <i class="fa fa-times"></i> 撤销
                                    </button>
                                <?php endif; ?>
                                <button class="btn btn-primary btn-sm" type="submit" name="authorize">
                                    <i class="fa fa-check"></i> <?= $u['status'] === 'authorized' ? '更新' : '授权' ?>
                                </button>
                                <?php if ($u['status'] !== 'block'): ?>
                                    <button class="btn btn-dark btn-sm" type="submit" name="delete">
                                        <i class="fa fa-ban"></i> 禁用
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-success btn-sm" type="submit" name="authorize">
                                        <i class="fa fa-check"></i> 恢复
                                    </button>
                                <?php endif; ?>
                            </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <!-- 分页控制 -->
    <div class="pagination-container">
        <!-- 每页选择 -->
        <div class="per-page-selector">
            <label for="perPageSelect">每页：</label>
            <select id="perPageSelect" class="form-select form-select-sm" onchange="changePerPage()" style="width: auto;">
                <?php foreach ($perPageOptions as $option): ?>
                    <option value="<?= $option ?>" <?= $option == $perPage ? 'selected' : '' ?>><?= $option ?></option>
                <?php endforeach; ?>
            </select>
            <span>条</span>
        </div>

        <!-- 页码按钮 -->
        <?php if ($totalPages > 1): ?>
            <nav style="background-color: transparent;">
                <ul class="pagination mb-0">
                    <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $page - 1 ?>)" aria-label="Previous">
                                <span aria-hidden="true">&laquo;</span>
                            </a>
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
                            <a class="page-link" href="javascript:void(0)" onclick="goPage(<?= $page + 1 ?>)" aria-label="Next">
                                <span aria-hidden="true">&raquo;</span>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        <?php endif; ?>
    </div>
</div>
</body>
</html>