<?php
header('Content-Type: text/html; charset=utf-8');

// 检查安装锁文件
$installLockFile = __DIR__ . '/config/install.lock';
if (!file_exists($installLockFile)) {
    header('Location: agreement.php');
    exit;
}

// 获取模板
function getTemplates() {
    $templateDir = 'app/';
    $templateFiles = glob($templateDir . '*.apk');
    $templates = [];
    foreach ($templateFiles as $file) {
        $templateName = basename($file); // 去掉文件扩展名
        $templates[] = $templateName;
    }
    return $templates;
}
$templateFiles = getTemplates();

// 获取应用信息
$apkPath = __DIR__ . '/app/mytv.apk';
$SoftwareData = __DIR__ . '/config/app_configpub.php';
$content = file_get_contents($SoftwareData);
$jsonStart = strpos($content, '{');
$jsonData = substr($content, $jsonStart);
$SoftwareData = json_decode($jsonData, true) ?? []; // 解析失败时返回空数组
$fullVersion = $SoftwareData['version'] ?? '';
$apk_size = $SoftwareData['apk_size'] ?? '';
$md5 = $SoftwareData['md5'] ?? '';

// 提取主版本号
$lastDotPosition = strrpos($fullVersion, '.');
$mainVersion = ($lastDotPosition !== false) ? substr($fullVersion, 0, $lastDotPosition) : $fullVersion;

?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8">
  <?php include "admin/header.php"; ?>
  <title>电视直播TV - 专业电视直播解决方案</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="description" content="电视直播TV - 专为智能电视打造的高清直播应用，支持多种设备，提供流畅的观看体验">
  <style>
    :root {
      --primary: #2563eb;
      --primary-dark: #1d4ed8;
      --secondary: #3b82f6;
      --accent: #ef4444;
      --light: #f8fafc;
      --dark: #1e293b;
      --text: #334155;
      --text-light: #64748b;
      --card-bg: #ffffff;
      --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
      --border: #e2e8f0;
    }

    [data-theme="dark"] {
      --primary: #3b82f6;
      --primary-dark: #2563eb;
      --secondary: #60a5fa;
      --accent: #f87171;
      --light: #1e293b;
      --dark: #0f172a;
      --text: #e2e8f0;
      --text-light: #94a3b8;
      --card-bg: #1e293b;
      --card-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.25), 0 2px 4px -1px rgba(0, 0, 0, 0.15);
      --border: #334155;
    }

    body {
      font-family: 'Inter', 'PingFang SC', 'Microsoft YaHei', sans-serif;
      background-color: var(--light);
      color: var(--text);
      line-height: 1.6;
      transition: background-color 0.3s ease, color 0.3s ease;
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 1rem;
    }

    /* 头部区域 */
    .header {
      background: linear-gradient(135deg, var(--primary), var(--primary-dark));
      color: white;
      padding: 4rem 0;
      border-radius: 0 0 2rem 2rem;
      margin-bottom: 1rem;
      text-align: center;
      box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }

    .header-title {
      font-size: 2.5rem;
      font-weight: 800;
      margin-bottom: 1rem;
    }

    .header-subtitle {
      font-size: 1.25rem;
      opacity: 0.9;
      max-width: 700px;
      margin: 0 auto;
    }

    .version-badge {
      display: inline-block;
      background: rgba(255, 255, 255, 0.2);
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.875rem;
      font-weight: 600;
      margin-left: 0.75rem;
      vertical-align: middle;
    }

    /* 卡片样式 */
    .card {
      background: var(--card-bg);
      border-radius: 1rem;
      box-shadow: var(--card-shadow);
      overflow: hidden;
      margin-bottom: 1.5rem;
      border: 1px solid var(--border);
      transition: transform 0.3s ease, box-shadow 0.3s ease;
    }

    .card:hover {
      transform: translateY(-0.25rem);
      box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }

    .card-header {
      background: linear-gradient(135deg, var(--primary), var(--secondary));
      color: white;
      padding: 1.25rem 1.5rem;
      font-size: 1.25rem;
      font-weight: 600;
    }

    .card-body {
      padding: 1.5rem;
    }

    /* 应用信息区域 */
    .app-info {
      display: flex;
      flex-wrap: wrap;
      gap: 2rem;
      align-items: center;
    }

    .app-details {
      flex: 1;
      min-width: 300px;
    }

    .app-title {
      font-size: 1.5rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .app-description {
      color: var(--text-light);
      margin-bottom: 1.5rem;
    }

    .app-stats {
      display: flex;
      flex-wrap: wrap;
      gap: 1rem;
      margin-bottom: 1.5rem;
    }

    .stat-item {
      flex: 1;
      min-width: 120px;
      background: rgba(59, 130, 246, 0.1);
      border-radius: 0.75rem;
      padding: 1rem;
      text-align: center;
      border: 1px solid var(--border);
    }

     .stat-item a{
      color: var(--primary);
      text-decoration: none;
    }

    .stat-value {
      font-size: 1.25rem;
      font-weight: 700;
      color: var(--primary);
      margin-bottom: 0.25rem;
    }

    .stat-label {
      font-size: 0.875rem;
      color: var(--text-light);
    }

    .download-btn {
      display: inline-block;
      background: var(--primary);
      color: white;
      padding: 0.75rem 1.5rem;
      border-radius: 0.5rem;
      font-weight: 600;
      text-decoration: none;
      transition: background-color 0.3s ease;
    }

    .download-btn:hover {
      background: var(--primary-dark);
    }

    .md5-hash {
      font-family: monospace;
      background: rgba(0, 0, 0, 0.05);
      padding: 0.5rem;
      border-radius: 0.25rem;
      word-break: break-all;
      margin: 1rem 0;
      color: var(--text);
    }

    .md5 {
      color: var(--text-light);

      margin: 15px 0;
      padding: 10px 15px;
      background-color: var(--card-bg);
      border-radius: 8px;
      font-size: 0.9rem;
      border-left: 3px solid #3a96ff;
    }

    .compatibility-tags {
      display: flex;
      flex-wrap: wrap;
      gap: 0.5rem;
      margin-top: 1rem;
    }

    .tag {
      display: inline-block;
      background: rgba(59, 130, 246, 0.1);
      color: var(--primary);
      padding: 0.25rem 0.75rem;
      border-radius: 9999px;
      font-size: 0.875rem;
      font-weight: 500;
      border: 1px solid var(--border);
    }

    /* 功能列表 */
    .feature-list {
      list-style: none;
      padding: 0;
    }

    .feature-item {
      display: flex;
      align-items: flex-start;
      padding: 0.75rem 0;
      border-bottom: 1px solid var(--border);
    }

    .feature-item:last-child {
      border-bottom: none;
    }

    .feature-icon {
      color: var(--primary);
      margin-right: 1rem;
      font-size: 1.25rem;
      flex-shrink: 0;
    }

    /* 图片展示 */
    .app-screenshot {
      width: 100%;
      border-radius: 0.75rem;
      box-shadow: var(--card-shadow);
      margin-bottom: 1.5rem;
    }

    /* 规格网格 */
    .specs-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }

    .spec-item {
      background: var(--card-bg);
      border-radius: 0.75rem;
      padding: 1.5rem;
      text-align: center;
      border: 1px solid var(--border);
    }

    .spec-icon {
      color: var(--primary);
      font-size: 2rem;
      margin-bottom: 1rem;
    }

    .spec-title {
      font-weight: 600;
      margin-bottom: 0.75rem;
    }

    /* 技术支持 */
    .support-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
      gap: 1.5rem;
      margin-top: 1.5rem;
    }

    .support-card {
      background: var(--card-bg);
      border-radius: 0.75rem;
      padding: 1.5rem;
      text-align: center;
      border: 1px solid var(--border);
    }

    .support-icon {
      font-size: 2.5rem;
      color: var(--primary);
      margin-bottom: 1rem;
    }

    /* 页脚 */
    .footer {
      text-align: center;
      padding: 2rem 0;
      margin-top: 3rem;
      color: var(--text-light);
      border-top: 1px solid var(--border);
    }

    .compatibility-badge {
      display: inline-block;
      background: #e6f7ff;
      color: #1890ff;
      padding: 0.3rem 0.8rem;
      border-radius: 4px;
      font-weight: 500;
      margin: 0.2rem;
      font-size: 0.85rem;
    }

    /* 主题切换 */
    .theme-toggle {
      position: fixed;
      top: 1rem;
      right: 1rem;
      z-index: 100;
      display: flex;
      justify-content: center;
      height: 1.3rem;
      align-items: center;
      background: var(--card-bg);
      padding: 0.1rem;
      border-radius: 9999px;
      box-shadow: var(--card-shadow);
      /* border: 1px solid var(--border); */
    }

    .theme-btn {
      width: 2rem; /* 增加尺寸 */
      height: 2rem; /* 增加尺寸 */
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      cursor: pointer;
      transition: background-color 0.3s ease, transform 0.2s ease; /* 添加变换动画 */
      font-size: 0.9rem; /* 调整图标大小 */
      color: var(--text-light); /* 使用CSS变量 */
    }

    .theme-btn:hover {
      background: rgba(59, 130, 246, 0.1);
      transform: scale(1.05); /* 添加悬停放大效果 */
    }

    .theme-btn.active {
      background-color: rgba(59, 130, 246, 0.2);
      color: var(--primary); /* 激活时使用主色 */
    }

    /* 响应式设计 */
    @media (max-width: 768px) {
      .header {
        padding: 3rem 0;
      }
      
      .header-title {
        font-size: 2rem;
      }
      
      .header-subtitle {
        font-size: 1.1rem;
      }
      
      .app-stats {
        flex-direction: column;
      }
      
      .stat-item {
        width: 100%;
      }
    }

    /* 动画效果 */
    @keyframes fadeInUp {
      from {
        opacity: 0;
        transform: translateY(20px);
      }
      to {
        opacity: 1;
        transform: translateY(0);
      }
    }

    .animate {
      animation: fadeInUp 0.6s ease forwards;
    }

    .delay-1 {
      animation-delay: 0.1s;
    }

    .delay-2 {
      animation-delay: 0.2s;
    }

    .delay-3 {
      animation-delay: 0.3s;
    }

    .delay-4 {
      animation-delay: 0.4s;
    }
  </style>
</head>
<body>
<!-- 调整按钮尺寸和间距 -->
<div class="theme-toggle">
  <div class="theme-btn active light-theme" id="light-theme" title="浅色模式">
    <i class="fas fa-sun"></i>
  </div>
  <div class="theme-btn dark-theme" id="dark-theme" title="深色模式">
    <i class="fas fa-moon"></i>
  </div>
</div>

  <!-- 头部区域 -->
  <header class="header">
    <div class="container">
      <h1 class="header-title">
        电视直播TV
        <span class="version-badge">v<?php echo htmlspecialchars($mainVersion, ENT_QUOTES, 'UTF-8'); ?></span>
      </h1>
      <p class="header-subtitle">
        专为智能电视打造的高清直播解决方案，提供流畅稳定的观看体验
      </p>
    </div>
  </header>

  <main class="container">
    <!-- 应用截图 -->
    <!-- 应用截图 -->
<img src="admin/images/white.jpg" alt="电视直播TV应用截图" class="app-screenshot animate" id="app-screenshot">

    <!-- 下载区域 -->
    <section class="card animate delay-1">
      <div class="card-header">
        <i class="fas fa-download"></i> 软件下载与安装
      </div>
      <div class="card-body">
        <div class="app-info">
          <div class="app-details">
            <h3 class="app-title">电视直播TV</h3>
            <p class="app-description">
              一款专为智能电视优化的直播应用，支持高清频道、多线路切换和个性化设置，为您带来极致的观看体验。
            </p>
            
            <div class="app-stats">
              <div class="stat-item">
                <div class="stat-value"><?php echo htmlspecialchars($fullVersion, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">当前版本</div>
              </div>
              <div class="stat-item">
                <div class="stat-value"><?php echo htmlspecialchars($apk_size, ENT_QUOTES, 'UTF-8'); ?></div>
                <div class="stat-label">应用大小</div>
              </div>
              <div class="stat-item">
                <div class="stat-value">Android 5.0+</div>
                <div class="stat-label">系统要求</div>
              </div>
              <div class="stat-item">
               <?php if (!empty($md5)) {?>
                <div class="stat-value">
                  <a class="btn-download" href="app/mytv.apk" title="下载电视直播TV应用"
                    download="mytv_android_v<?= htmlspecialchars($fullVersion, ENT_QUOTES, 'UTF-8') ?>.apk" 
                    target="_blank">
                    <i class="fa fa-download"></i>下载
					          <div class="stat-label">立即获取</div>
                  </a>                  
                </div>
               <?php }else{ ?>
                <div class="stat-value">                  
                    <i class="fa fa-download"></i> APP不存在
                </div>
                <div class="stat-label">请联系管理员</div>
               <?php }?>
              </div>
            
            </div>
          
            <div class="md5">当前版本MD5: <?php echo htmlspecialchars($md5, ENT_QUOTES, 'UTF-8');?><br>下载后请核对APP信息，谨防篡改APP导致个人信息泄露，甚至财产损失！</div>
            <div class="compatibility">
              <div class="stat-value">其他版本</div>
              <select class="form-control" id="version-select" style="width: 100%; max-width: 200px; margin: 8px 0; padding: 8px 12px; border-radius: 6px; border: 1px solid var(--border); background: var(--card-bg); color: var(--text);">
                  <option value="">选择其他版本</option>
                  <?php
                  foreach ($templateFiles as $file) {
                      echo "<option value='{$file}'>{$file}</option>";
                  }
                  ?>
              </select>
              <a href="app/<?php echo !empty($templateFiles[0]) ? urlencode($templateFiles[0]) : ''; ?>" 
                class="download-other-btn" 
                id="download-other-btn"
                style="display: inline-block; background: var(--primary); color: white; padding: 8px 16px; border-radius: 6px; text-decoration: none; margin-top: 8px; font-size: 14px; transition: background-color 0.3s ease;"
                download>
                  <i class="fas fa-download"></i> 下载选中版本
              </a>
            </div>
            <div class="compatibility-tags">
              <span class="tag">Android TV</span>
              <span class="tag">小米盒子</span>
              <span class="tag">当贝市场</span>
              <span class="tag">Fire TV</span>
              <span class="tag">智能电视</span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- 功能特点 -->
    <section class="card animate delay-2">
      <div class="card-header">
        <i class="fas fa-star"></i> 功能特点
      </div>
      <div class="card-body m-4">
        <div class="row">
          <div class="col-md-6">
            <ul class="feature-list">
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-tv"></i></h2>
                </div>
                <div>
                  <h3>高清流畅</h3>
                  <p>支持1080P/4K高清直播源，智能线路切换确保流畅观看</p>
                </div>
              </li>
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-list"></i></h2>
                </div>
                <div>
                  <h3>频道丰富</h3>
                  <p>央视、卫视、地方台、特色频道一应俱全</p>
                </div>
              </li>
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-magic"></i></h2>
                </div>
                <div>
                  <h3>智能解码</h3>
                  <p>自动选择最佳解码方式，兼容各种设备</p>
                </div>
              </li>
            </ul>
          </div>
          <div class="col-md-6">
            <ul class="feature-list">
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-hand-pointer"></i></h2>
                </div>
                <div>
                  <h3>手势操作</h3>
                  <p>支持触摸屏手势控制，操作更便捷</p>
                </div>
              </li>
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-cog"></i></h2>
                </div>
                <div>
                  <h3>个性化设置</h3>
                  <p>自定义频道列表、画面比例、解码方式等</p>
                </div>
              </li>
              <li class="feature-item">
                <div class="feature-icon">
                  <h2><i class="fas fa-sync-alt"></i></h2>
                </div>
                <div>
                  <h3>自动更新</h3>
                  <p>频道源自动更新，无需手动维护</p>
                </div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <!-- 操作指南 -->
    <section class="card animate delay-3">
      <div class="card-header">
        <i class="fas fa-hand-paper"></i> 操作指南
      </div>
      <div class="card-body m-4">
        <div class="row">
          <div class="col-md-6">
            <h3>遥控器操作</h3>
            <ul class="feature-list">
              <li class="feature-item">
                <i class="fas fa-arrow-up feature-icon"></i>
                <div>上下方向键：频道切换</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-arrow-left feature-icon"></i>
                <div>左右方向键：线路切换</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-check feature-icon"></i>
                <div>确认键：播放/暂停</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-ellipsis-h feature-icon"></i>
                <div>菜单键：打开设置</div>
              </li>
            </ul>
          </div>
          <div class="col-md-6">
            <h3>触摸屏手势</h3>
            <ul class="feature-list">
              <li class="feature-item">
                <i class="fas fa-arrows-alt-v feature-icon"></i>
                <div>上下滑动：频道切换</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-arrows-alt-h feature-icon"></i>
                <div>左右滑动：线路切换</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-hand-pointer feature-icon"></i>
                <div>单击：播放/暂停</div>
              </li>
              <li class="feature-item">
                <i class="fas fa-hand-holding feature-icon"></i>
                <div>长按：打开设置</div>
              </li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <!-- 系统要求 -->
    <section class="card animate delay-4">
      <div class="card-header">
        <i class="fas fa-info-circle"></i> 系统要求
      </div>
      <div class="card-body">
        <div class="specs-grid">
          <div class="spec-item">
            <i class="fas fa-microchip spec-icon"></i>
            <h3 class="spec-title">硬件要求</h3>
            <ul class="list-unstyled">
              <li>Android 5.0及以上系统</li>
              <li>1GB以上内存</li>
              <li>支持H.264/H.265</li>
              <li>支持硬件解码</li>
            </ul>
          </div>
          <div class="spec-item">
            <i class="fas fa-wifi spec-icon"></i>
            <h3 class="spec-title">网络要求</h3>
            <ul class="list-unstyled">
              <li>10Mbps以上带宽</li>
              <li>推荐有线连接</li>
              <li>UDP端口开放</li>
              <li>IPv4/IPv6兼容</li>
            </ul>
          </div>
          <div class="spec-item">
            <i class="fas fa-tv spec-icon"></i>
            <h3 class="spec-title">屏幕要求</h3>
            <ul class="list-unstyled">
              <li>支持1080P/4K分辨率<</li>
              <li>HDR兼容</li>
              <li>60Hz刷新率</li>
              <li>支持触控操作</li>
            </ul>
          </div>
		  <div class="spec-item">
            <i class="fas fa-shield-alt spec-icon"></i>
            <h3 class="spec-title">安全说明</h3>
            <ul class="list-unstyled">
              <li>仅从官方渠道下载</li>
              <li>定期更改管理密码</li>
              <li>及时更新应用版本</li>
              <li>定期检查设备安全</li>
            </ul>
          </div>
        </div>
      </div>
    </section>

    <!-- 技术支持 -->
    <section class="card">
      <div class="card-header">
        <i class="fas fa-headset"></i> 技术支持
      </div>
      <div class="card-body">
        <div class="support-grid">
          <div class="support-card">
            <i class="fas fa-envelope support-icon"></i>
            <h3>邮件支持</h3>
            <p>support@mytv.com</p>
            <p>工作日24小时内回复</p>
          </div>
          <div class="support-card">
            <i class="fab fa-github support-icon"></i>
            <h3>GitHub</h3>
            <p>github.com/mytvapp</p>
            <p>提交问题与建议</p>
          </div>
          <div class="support-card">
            <i class="fab fa-qq support-icon"></i>
            <h3>QQ群</h3>
            <p>123456789</p>
            <p>实时交流与帮助</p>
          </div>
        </div>
        
        <div style="margin-top: 2rem; padding: 1.5rem; background: rgba(239, 68, 68, 0.1); border-radius: 0.75rem;">
          <h3><i class="fas fa-exclamation-triangle"></i> 免责声明</h3>
          <p>本软件仅提供播放技术支持，不提供任何直播内容。用户需自行负责所使用直播源的合法性。请遵守当地法律法规，合理使用本应用。</p>
        </div>
      </div>
    </section>
  </main>

  <footer class="footer">
    <div class="container">
      <p>© 2025 电视直播TV - 版权所有</p>
      <p>版本 <?php echo htmlspecialchars($fullVersion, ENT_QUOTES, 'UTF-8'); ?> | 仅供个人非商业用途</p>
    </div>
  </footer>

  <script>
document.addEventListener('DOMContentLoaded', function() {
    const versionSelect = document.getElementById('version-select');
    const downloadBtn = document.getElementById('download-other-btn');
    
    // 初始化下载链接
    updateDownloadLink();
    
    // 下拉菜单变化时更新下载链接
    versionSelect.addEventListener('change', function() {
        updateDownloadLink();
    });
    
    function updateDownloadLink() {
        const selectedFile = versionSelect.value;
        if (selectedFile) {
            // 更新下载链接的href属性
            downloadBtn.href = 'app/' + encodeURIComponent(selectedFile);
            // 更新download属性（可选，确保下载的文件名正确）
            downloadBtn.download = selectedFile;
        }
    }
});
</script>
  

<script>
  // 主题切换功能
  const lightThemeBtn = document.getElementById('light-theme');
  const darkThemeBtn = document.getElementById('dark-theme');
  const screenshot = document.getElementById('app-screenshot');
  const htmlEl = document.documentElement;

  // 检查本地存储的主题偏好
  const savedTheme = localStorage.getItem('theme');

  // 应用主题
  function applyTheme(theme) {
    if (theme === 'dark') {
      htmlEl.setAttribute('data-theme', 'dark');
      // 更新截图
      screenshot.src = 'admin/images/black.jpg';
      // 更新按钮状态
      lightThemeBtn.classList.remove('active');
      darkThemeBtn.classList.add('active');
    } else {
      htmlEl.removeAttribute('data-theme');
      // 更新截图
      screenshot.src = 'admin/images/white.jpg';
      // 更新按钮状态
      darkThemeBtn.classList.remove('active');
      lightThemeBtn.classList.add('active');
    }
    // 保存主题到本地存储
    localStorage.setItem('theme', theme);
  }

  // 初始化主题
  if (savedTheme) {
    applyTheme(savedTheme);
  } else {
    // 默认使用浅色主题
    applyTheme('light');
  }

  // 切换主题事件
  lightThemeBtn.addEventListener('click', () => applyTheme('light'));
  darkThemeBtn.addEventListener('click', () => applyTheme('dark'));

  // 动画效果 - 滚动时触发
  function animateOnScroll() {
    const elements = document.querySelectorAll('.animate');
    
    elements.forEach(element => {
      const elementPosition = element.getBoundingClientRect().top;
      const screenPosition = window.innerHeight / 1.2;
      
      if (elementPosition < screenPosition) {
        element.style.opacity = '1';
      }
    });
  }

  // 初始加载时触发动画
  window.addEventListener('load', animateOnScroll);
  // 滚动时触发动画
  window.addEventListener('scroll', animateOnScroll);
  </script>
</body>
</html>