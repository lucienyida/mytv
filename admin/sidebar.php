<style>
    .sidebar {
        position: fixed;
        top: 0;
        left: 0;
        width: 230px;
        height: 100%;
        background-color: #2c3e50;
        /* padding-top: 20px; */
        box-shadow: 2px 0 5px rgba(0,0,0,0.1);
        display: flex;
        flex-direction: column;
    }

    .sidebar .links h3 {
        padding: 20px;

        color: #ecf0f1;
        text-align: center;
        /* margin-bottom: 30px; */
        /* 边框透明 */
        border-bottom: 1px solid transparent;
        /* 设置边框宽度 */
        border-width: 1px;
        /* 设置边框圆角 */
        border-radius: 5px;
        /* 设置背景颜色 */
    }

    .sidebar a {
        display: block;
        color: #ecf0f1;
        padding: 12px 30px;
        text-decoration: none;
        transition: background 0.3s;
		letter-spacing: 2px;
    }

    .sidebar a:hover {
        background-color: #34495e;
        color: #ffffff;
        /* 泛光效果 */
        /* text-shadow: 0 0 2px rgb(11, 139, 244); */

    }

    .sidebar a.active {
        background-color:rgb(255, 255, 255);
        font-weight: bold;
        color: #34495e;
		/* font-size:1.2rem; */
	/* pointer-events: none; */
    }

    .main-content {
        margin-left: 260px;
        padding: 20px;
    }

    .sidebar .links {
        flex-grow: 1;
    }

    .sidebar .time-box {
        text-align: center;
        color: #bdc3c7;
        font-size: 16px;
        padding: 10px;
        margin-bottom: 30px;
        border-top: 1px solid #34495e;
        background-color: #2c3e50;
    }
</style>
<?php include "header.php"; ?>
<?php include "navbar.php"; ?>
<!-- 修正链接路径问题 -->
<?php

// 导航菜单项数组
$menuItems = [
    [
        'title' => '后台首页',
        'icon' => 'home',
        'link' => 'index.php' 
    ],
    [
        'title' => '资源管理',
        'icon' => 'square-rss',
        'link' => 'iptv_source_list.php' 
    ],
    [
        'title' => '授权模板',
        'icon' => 'pen-ruler',
        'link' => 'auth_template_list.php' 
    ],
    [
        'title' => '用户管理',
        'icon' => 'feather-pointed',
        'link' => 'user_list.php' 
    ],
    [
        'title' => '生成APK',
        'icon' => 'puzzle-piece',
        'link' => 'makeapp.php' 
    ],
    [
        'title' => 'APP升级',
        'icon' => 'circle-up',
        'link' => 'app_update.php' 
    ],
    [
        'title' => '账户管理',
        'icon' => 'users',
        'link' => 'admin_user_manage.php' 
    ],
    [
        'title' => '转换格式',
        'icon' => 'bars-staggered',
        'link' => 'm3uTotxt.php'
    ],
	[
        'title' => '系统设置',
        'icon' => 'wrench',
        'link' => 'app_setting.php' 
    ]//,
    //[
    //    'title' => '退出登录',
    //    'icon' => 'right-from-bracket',
    //    'link' => $rootRelativePath . 'logout.php' 
    //]
];
?>
  <style>
    :root {
      --primary-color: #3498db;
      --secondary-color: #2ecc71;
      --danger-color: #e74c3c;
      --dark-color: #2c3e50;
      --light-color: #ecf0f1;
      --border-radius: 6px;
      --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
      --transition: all 0.3s ease;
    }
    
    * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    }
    
    body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f5f7fa;
      color: #333;
      line-height: 1.6;
      min-height: 100vh;
      display: flex;
      flex-direction: column;
    }
    
    .header {
      background: linear-gradient(135deg, var(--primary-color), var(--secondary-color));
      color: white;
      padding: 1.5rem 0;
      text-align: center;
      box-shadow: var(--box-shadow);
      margin-bottom: 2rem;
    }
    
    .header h1 {
      font-size: 2rem;
      font-weight: 600;
      margin-bottom: 0.5rem;
    }
    
    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 1.5rem;
      flex: 1;
      width: 100%;
    }
    
    .card {
      background: white;
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
      padding: 1.5rem;
      margin-bottom: 2rem;
    }
    
    .card-title {
      font-size: 1.25rem;
      margin-bottom: 1rem;
      color: var(--dark-color);
      font-weight: 600;
      border-bottom: 1px solid #eee;
      padding-bottom: 0.5rem;
    }
    
    .button-group {
      display: flex;
      gap: 0.75rem;
      flex-wrap: wrap;
      margin-bottom: 1.5rem;
    }
    
    .button {
      padding: 0.75rem 1.25rem;
      border: none;
      border-radius: var(--border-radius);
      font-size: 0.95rem;
      font-weight: 500;
      cursor: pointer;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 0.5rem;
    }
    
    .button-primary {
      background-color: var(--primary-color);
      color: white;
    }
    
    .button-secondary {
      background-color: var(--secondary-color);
      color: white;
    }
    
    .button-danger {
      background-color: var(--danger-color);
      color: white;
    }
    
    .button-outline {
      background-color: transparent;
      border: 1px solid var(--primary-color);
      color: var(--primary-color);
    }
    
    .button:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 12px rgba(0, 0, 0, 0.1);
    }
    
    .file-input {
      margin-bottom: 1.5rem;
    }
    
    .file-input label {
      display: block;
      margin-bottom: 0.5rem;
      font-weight: 500;
      color: var(--dark-color);
    }
    
    .file-input input[type="file"] {
      width: 100%;
      padding: 0.75rem;
      border: 1px solid #ddd;
      border-radius: var(--border-radius);
      background-color: white;
    }
    
    .preview-container {
      display: flex;
      flex-wrap: wrap;
      gap: 1.5rem;
      margin-top: 1.5rem;
    }
    
    .preview-column {
      flex: 1;
      min-width: 300px;
    }
    
    .preview-header {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 0.75rem;
    }
    
    .preview-title {
      font-weight: 600;
      color: var(--dark-color);
    }
    
    .preview-content {
      width: 100%;
      height: 400px;
      padding: 1rem;
      border: 1px solid #ddd;
      border-radius: var(--border-radius);
      background-color: white;
      font-family: 'Courier New', Courier, monospace;
      font-size: 0.9rem;
      resize: none;
      overflow-y: auto;
    }
    
    .footer {
      text-align: center;
      padding: 1.5rem;
      margin-top: 2rem;
      background-color: var(--dark-color);
      color: white;
    }
    
    .footer .copyright {
      font-size: 0.9rem;
    }
    
    @media (max-width: 768px) {
      .preview-container {
        flex-direction: column;
      }
      
      .preview-column {
        width: 100%;
      }
      
      .button-group {
        flex-direction: column;
      }
    }
    
    /* 动画效果 */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    .card {
      animation: fadeIn 0.5s ease-out;
    }
    
    /* 工具提示 */
    .tooltip {
      position: relative;
      display: inline-block;
    }
    
    .tooltip .tooltiptext {
      visibility: hidden;
      width: 200px;
      background-color: #333;
      color: #fff;
      text-align: center;
      border-radius: 6px;
      padding: 5px;
      position: absolute;
      z-index: 1;
      bottom: 125%;
      left: 50%;
      transform: translateX(-50%);
      opacity: 0;
      transition: opacity 0.3s;
      font-size: 0.8rem;
    }
    
    .tooltip:hover .tooltiptext {
      visibility: visible;
      opacity: 1;
    }
  </style>
<div class="sidebar">
    <div class="links">
            <!-- <img src="../assets/img/logo.png" alt="Logo" style="width: 100px; height: 100px; margin-bottom: 10px;"> -->
        <h3>IPTV 管理系统</h3>
        <!-- 修正链接路径问题 -->
        <?php foreach ($menuItems as $item): ?>            
                <a href="<?php echo $item['link']; ?>" 
                   class="<?php echo basename($_SERVER['PHP_SELF']) == basename($item['link']) ? 'active' : ''; ?>">
                    <i class="fa-solid fa-<?php echo $item['icon']; ?>"></i>
                    <span><?php echo $item['title']; ?></span>
                </a>
        <?php endforeach; ?>
        <?php if (isset($_SESSION['admin_user']))  : ?>
                <a href="logout.php"
                   class="<?php echo basename($_SERVER['PHP_SELF']) == 'logout.php' ? 'active' : ''; ?>"
                   id="logout-link" >
                    <i class="fa-solid fa-right-from-bracket"></i>
                    <span>退出登录</span>
                </a>
        <?php endif; ?>      
    </div>

    <div class="time-box">
        <div id="current-time">--:--:--</div>
		<a href="../index.php" style="color: #bdc3c7;"><i class="fa fa-earth" aria-hidden="true"></i>  返回首页</a>
    </div>
</div>

<script>
    function updateTime() {
        const now = new Date();
        const timeStr = now.toLocaleTimeString('zh-CN', { hour12: false });
        document.getElementById("current-time").textContent = timeStr;
    }

    updateTime();
    setInterval(updateTime, 1000);
</script>
<script>
document.getElementById('logout-link').addEventListener('click', function(e) {
    e.preventDefault();
    if (confirm('确定要退出吗？')) {
        window.location.href = 'logout.php';
    }
});
// 打印版权信息
// 生成彩色控制台输出


</script>
<script>
// 生成精美的控制台版权信息
console.log(
`%c
IPTV Admin v1.0.0 | © 2025
开发者 by Giraff & Laok & 天堂Ж
%c`,
  "background: linear-gradient(135deg, #1a2a6c, #b21f1f, #fdbb2d); color: transparent; padding: 5px 0; font-family: 'Courier New', monospace; -webkit-background-clip: text; background-clip: text;",
  "color: #e0e0ff; font-family: 'Segoe UI', Tahoma, sans-serif; font-size: 14px; text-align: center; padding: 5px 0;"
);

// 功能标签
console.log(
  "%c 稳定运行 %c 安全可靠 %c 高效管理 %c",
  "background: #3498db; border-radius: 3px 0 0 3px; color: white; padding: 2px 6px;",
  "background: #e74c3c; color: white; padding: 2px 6px;",
  "background: #2ecc71; border-radius: 0 3px 3px 0; color: white; padding: 2px 6px;",
  ""  // 空样式用于分隔
);

// 系统状态指示器
console.log(
  "%cStatus: %c● OPERATIONAL %c| %cVersion: %c1.0.0",
  "color: #aaa;", 
  "color: #2ecc71; font-weight: bold;",
  "color: #555;",
  "color: #aaa;",
  "color: #f1c40f; font-weight: bold;",
);



</script>