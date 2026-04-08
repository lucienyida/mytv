<?php
require_once "../config/db.php";
require_once "../admin/check_login.php";

if (isset($_GET['msg'])) {
    $message = $_GET['msg'];
}

$db = DB::getInstance()->getPdo();
$message = "";

// 处理新增或修改
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['id'] ?? 0);
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if ($username === '') {
        $message = "用户名不能为空";
    } elseif ($id > 0) {
        // 修改
        if ($password !== '') {
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $db->prepare("UPDATE admin_user SET username = ?, password = ? WHERE id = ?");
            $stmt->execute([$username, $hashed, $id]);
        } else {
            $stmt = $db->prepare("UPDATE admin_user SET username = ? WHERE id = ?");
            $stmt->execute([$username, $id]);
        }
        $message = "修改成功";
    } else {
        // 新增
        if ($password === '') {
            $message = "密码不能为空";
        } else {
            $stmt = $db->prepare("SELECT id FROM admin_user WHERE username = ?");
            $stmt->execute([$username]);
            if ($stmt->fetch()) {
                $message = "用户名已存在";
            } else {
                $hashed = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $db->prepare("INSERT INTO admin_user (username, password) VALUES (?, ?)");
                $stmt->execute([$username, $hashed]);
                $message = "新增成功";
            }
        }
    }
}

// 获取所有用户
$users = $db->query("SELECT id, username FROM admin_user ORDER BY id DESC")->fetchAll();
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>管理账户</title>
    <style>
        .form-control {
            margin-bottom: 5px;
        }
        </style>
</head>
<body>
<?php include "sidebar.php"; ?>
<div class="main-content">
    <h2>管理账户</h2>
    <?php if (isset($message) && $message): ?>
        <!-- 弹出提示信息 -->
         <div class="alert alert-success alert-dismissible fade show" role="alert">
            <strong>操作:</strong> <?= htmlspecialchars($message) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    <br>
    <div class="col-12 col-md-4 col-lg-4">
    <form method="post">
        <div class="form-group">
            <label class="label" >新增账户</label>
        </div>
        <div class="form-group">
            <input class="form-control" type="text" name="username" placeholder="用户名" required>
    </div>
    <div class="form-group">
        <input class="form-control" type="password" name="password" placeholder="密码" required>
    </div>
    <div class="form-group">
        <button class="btn btn-primary" type="submit">新增</button>
    </div>
    </form>
    </div>
        <hr>
    <div class="col-12">
    <div class="form-group">
        <label class="label" >所有账户</label>
    </div>
    <form method="post" class="inline-form">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>用户名</th>
                    <th>修改账户/密码</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= $u['id'] ?></td>
                        <td><?= htmlspecialchars($u['username']) ?>
                            <input type="hidden" name="id" value="<?= $u['id'] ?>">
                        </td>
                        <td>
                            <input class="form-control" type="text" name="username" value="<?= htmlspecialchars($u['username']) ?>" required>
                            <input class="form-control" type="password" name="password" placeholder="新密码（可留空）">
                        </td>
                        <td>
                            <button class="btn btn-primary" type="submit">保存</button>
                            
                        </td>
                    </tr>
                <?php endforeach ?>
				
            </tbody>
        </table>
    </form>
</div>

</body>
</html>
