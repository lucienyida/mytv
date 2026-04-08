<?php
require_once "../admin/check_login.php";
require_once "../config/db.php";
$db = DB::getInstance()->getPdo();

$id = isset($_GET['id']) ? intval($_GET['id']) : 0;
$template = null;

if ($id > 0) {
    $stmt = $db->prepare("SELECT * FROM auth_templates WHERE id = ?");
    $stmt->execute([$id]);
    $template = $stmt->fetch();
    if (!$template) {
        $message = "模板不存在";
        // exit("模板不存在");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name']);
    $sources = $_POST['sources'] ?? [];
    $ordered_sources = $_POST['ordered_sources'] ?? '';
    
    // 处理排序后的源数据
    if (!empty($ordered_sources)) {
        // 如果是逗号分隔的字符串，转换为数组
        if (is_string($ordered_sources)) {
            $ordered_sources = explode(',', $ordered_sources);
            // 过滤空值
            $ordered_sources = array_filter($ordered_sources, function($value) {
                return !empty(trim($value));
            });
            // 重新索引数组
            $ordered_sources = array_values($ordered_sources);
        }
    } else {
        // 如果没有排序数据，使用普通选择的源
        $ordered_sources = $sources;
    }
    
    // 使用排序后的源列表
    $json = json_encode($ordered_sources, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    if ($id > 0) {
        $stmt = $db->prepare("UPDATE auth_templates SET name = ?, source_names = ? WHERE id = ?");
        $stmt->execute([$name, $json, $id]);
    } else {
        // 检查是否有pending=1的模板
        $checkPendingStmt = $db->prepare("SELECT COUNT(*) FROM auth_templates WHERE pending = '1'");
        $checkPendingStmt->execute();
        $hasPendingTemplate = $checkPendingStmt->fetchColumn() > 0;
        
        // 如果没有pending=1的模板，则将新插入的设置为测试模板
        $pendingValue = $hasPendingTemplate ? '0' : '1';
        
        $stmt = $db->prepare("INSERT INTO auth_templates (name, source_names, pending) VALUES (?, ?, ?)");
        $stmt->execute([$name, $json, $pendingValue]);
    }

    header("Location: ../admin/auth_template_list.php?msg=保存成功");
    exit;
}

// 收集订阅源
$seen = [];
$names = [];

$rows = $db->query("SELECT name, type FROM iptv_sources")->fetchAll();
foreach ($rows as $r) {
    $type = (int)$r['type'];
        switch ($type) {
            case 1:
                $label = '🔒️';
                break;
            case 2:
                $label = '⌨️';
                break;
            case 3:
                $label = '🛜';
                break;
            case 4:
                $label = '📁';
                break;
            default:
                $label = '[未知]';
                break;
        }
    $name = $r['name'];
    if (!isset($seen[$name])) {
        $names[] = ['name' => $name, 'label' => $label];
        $seen[$name] = true;
    }
}
foreach (glob("../files/*") as $file) {
    if (!is_file($file)) continue;  // 忽略目录
    
    // 忽略文件名中包含Demo的文件
    if (stripos($file, 'Demo') !== false) {
        continue;
    }

    $name = pathinfo($file, PATHINFO_FILENAME);
    if (!isset($seen[$name])) {
        $names[] = ['name' => $name, 'label' => '[文件]'];
        $seen[$name] = true;
    }
}

$selected = json_decode($template['source_names'] ?? '[]', true);
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title><?= $id > 0 ? '编辑' : '新增' ?>授权模板</title>
    <style>
        a:hover {
            text-decoration: underline;
        }
        .sources-container {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 10px;
            margin: 10px;
        }
        .selected-sources {
            margin-top: 20px;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: 5px;
            background-color: #f9f9f9;
        }
        .selected-sources-container {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
            min-height: 60px;
            padding: 10px;
            background-color: #f0f8ff;
            border-radius: 5px;
            border: 1px dashed #ccc;
        }
        .source-item {
            padding: 8px 12px;
            background-color: #e3f2fd;
            border: 1px solid #bbdefb;
            border-radius: 5px;
            cursor: move;
            display: flex;
            align-items: center;
            gap: 8px;
            white-space: nowrap;
            transition: all 0.2s ease;
        }
        .source-item:hover {
            background-color: #bbdefb;
            transform: translateY(-2px);
            box-shadow: 0 2px 5px rgba(0,0,0,0.1);
        }
        .sortable-ghost {
            opacity: 0.5;
            background-color: #ffcdd2;
        }
        .sortable-chosen {
            background-color: #bbdefb;
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        .drag-handle {
            cursor: move;
            color: #666;
            font-size: 14px;
        }
        .remove-btn {
            cursor: pointer;
            color: #dc3545;
            font-size: 14px;
            padding: 2px;
            border-radius: 50%;
            width: 18px;
            height: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            background-color: #fff;
        }
        .remove-btn:hover {
            background-color: #dc3545;
            color: white;
        }
        .sources {
            padding: 10px;
            border: 1px solid gray;
            border-radius: 4px;
        }
        .selected-title {
            margin-bottom: 10px;
            font-weight: bold;
            color: #333;
        }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.14.0/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const checkboxes = document.querySelectorAll('input[name="sources[]"]');
            const selectedContainer = document.getElementById('selected-sources');
            const hiddenInput = document.getElementById('ordered-sources');
            
            // 初始化排序功能 - 设置为水平排序
            const sortable = new Sortable(selectedContainer, {
                animation: 150,
                ghostClass: 'sortable-ghost',
                chosenClass: 'sortable-chosen',
                dragClass: 'sortable-drag',
                direction: 'horizontal', // 设置为水平方向
                onEnd: function() {
                    updateOrderedSources();
                }
            });
            
            // 初始化已选源列表
            updateSelectedSources();
            
            // 为所有checkbox添加事件监听
            checkboxes.forEach(checkbox => {
                checkbox.addEventListener('change', updateSelectedSources);
            });
            
            // 更新已选源列表
            function updateSelectedSources() {
                const checkedSources = Array.from(checkboxes)
                    .filter(cb => cb.checked)
                    .map(cb => cb.value);
                
                // 清空当前列表
                selectedContainer.innerHTML = '';
                
                // 添加已选源
                checkedSources.forEach(source => {
                    const item = document.createElement('div');
                    item.className = 'source-item';
                    item.dataset.source = source;
                    
                    const dragHandle = document.createElement('span');
                    dragHandle.className = 'drag-handle';
                    dragHandle.innerHTML = '║';
                    dragHandle.title = '拖动排序';
                    
                    const sourceText = document.createElement('span');
                    sourceText.textContent = source;
                    sourceText.style.flex = '1';
                    
                    const removeBtn = document.createElement('span');
                    removeBtn.className = 'remove-btn';
                    removeBtn.innerHTML = '×';
                    removeBtn.title = '移除';
                    removeBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        const checkbox = document.querySelector(`input[name="sources[]"][value="${source}"]`);
                        if (checkbox) {
                            checkbox.checked = false;
                            updateSelectedSources();
                        }
                    });
                    
                    item.appendChild(dragHandle);
                    item.appendChild(sourceText);
                    item.appendChild(removeBtn);
                    
                    selectedContainer.appendChild(item);
                });
                
                // 显示/隐藏已选源区域
                document.getElementById('selected-container').style.display = 
                    checkedSources.length > 0 ? 'block' : 'none';
                
                updateOrderedSources();
            }
            
            // 更新隐藏的排序后源列表
            function updateOrderedSources() {
                const sources = Array.from(selectedContainer.querySelectorAll('.source-item'))
                    .map(item => item.dataset.source);
                // 直接存储为逗号分隔的字符串
                hiddenInput.value = sources.join(',');
                console.log('排序后的源:', hiddenInput.value); // 调试用
            }
            
            // 添加移除按钮事件委托
            selectedContainer.addEventListener('click', function(e) {
                if (e.target.classList.contains('remove-btn')) {
                    const source = e.target.closest('.source-item').dataset.source;
                    const checkbox = document.querySelector(`input[name="sources[]"][value="${source}"]`);
                    if (checkbox) {
                        checkbox.checked = false;
                        updateSelectedSources();
                    }
                }
            });
            
            // 表单提交前确保数据正确
            document.querySelector('form').addEventListener('submit', function(e) {
                updateOrderedSources(); // 确保最后更新一次排序数据
                console.log('提交前的数据:', hiddenInput.value); // 调试用
            });
        });
    </script>
</head>
<body>

<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
    <h2><?= $id > 0 ? '编辑模板' : '新增模板' ?></h2>
    <br>
    <?php if (isset($message) && $message): ?>
        <!-- 弹出提示信息 -->
         <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>操作:</strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <form method="post">
        <div class="form-group">
            <label class="label">模板名称：</label>
        </div>
         <div class="form-group">
            <input class="form-control" type="text" name="name" required value="<?= htmlspecialchars($template['name'] ?? '') ?>" placeholder="请输入模板名称">
        </div>
        <div class="form-group">
            <div class="form-group">
                <label>选择订阅源：</label>
            </div>
            <div class="sources-container">
                <?php foreach ($names as $item): ?>
                    <label class="sources">
                        <input type="checkbox" name="sources[]" value="<?= htmlspecialchars($item['name']) ?>"
                            <?= in_array($item['name'], $selected ?? []) ? 'checked' : '' ?>>
                        <?= htmlspecialchars($item['label']) ?> <?= htmlspecialchars($item['name']) ?>
                    </label>
                <?php endforeach ?>
            </div>

            <div id="selected-container" class="selected-sources" style="display: none;">
                <div class="selected-title">已选订阅源（拖动排序）：</div>
                <div id="selected-sources" class="selected-sources-container"></div>
                <input type="hidden" name="ordered_sources" id="ordered-sources" value="">
            </div>
        </div>
        <button class="btn btn-primary" type="submit">保存模板</button> | <a class="btn btn-secondary" href="../admin/auth_template_list.php">返回</a>
    </form>
</div>
</body>
</html>