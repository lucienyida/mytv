<?php

// 检查是否存在install.lock文件
$installLockFile = __DIR__ . '/../config/install.lock'; // 安装锁文件路径
if (!file_exists($installLockFile)) {  // 没有安装，跳转到安装页面
    header('Location: ../init.php');
    exit;
}
// 可跳转至各管理页
require_once "check_login.php";
include "../config/config.php";

// 引入数据更新脚本
include "update.php";

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>管理后台</title>
    <!-- <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> -->
    <style>
		.chart-container {
			width: 100%;
			max-width: 1200px;
			height: 450px;
			margin: 30px auto;
			position: relative;
		}
        .loading {
            text-align: center;
            font-size: 18px;
            padding: 100px;
        }
        .error {
            color: red;
            text-align: center;
        }
    .stats-card {
            background: linear-gradient(135deg, #3498db, #2c3e50);
            color: white;
            padding: 15px;
            margin: 15px auto;

            border-radius: 8px;
            /* margin-bottom: 20px; */
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        
        .stats-card h5 {
            margin-bottom: 15px;
            font-weight: 600;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            padding-bottom: 10px;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .stat-item {
            background: rgba(255,255,255,0.15);
            padding: 12px;
            border-radius: 6px;
            text-align: center;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 5px;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
        }
		.stats-grid a{
			color: white !important;
			text-decoration:none !important;
		}
		.stats-grid a:hover{
			color: #ff6384 !important;
		}
        
        @media (max-width: 768px) {
            .pagination-container {
                flex-direction: column;
                gap: 15px;
            }
            
            .btn-group {
                flex-direction: column;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
</style>
</head>
<body>
    <?php include 'sidebar.php'; ?>
    <?php 
    
        require_once "../config/db.php";
        $db = DB::getInstance()->getPdo(); 
        
        $total = $db->query("SELECT COUNT(*) FROM iptv_users")->fetchColumn();
    ?>
    <div class="main-content">
        <!-- 统计卡片 -->
        <div class="stats-card">
            <h5>用户统计</h5>
            <div class="stats-grid">
			<a href="user_list.php">
                <div class="stat-item">
                    <div class="stat-value"><?= $total ?></div>
                    <div class="stat-label">总用户数</div>
                </div>
				</a>
				<a href="user_list.php?status=authorized">
                <div class="stat-item">
                    <div class="stat-value"><?= $db->query("SELECT COUNT(*) FROM iptv_users WHERE status = 'authorized'")->fetchColumn() ?></div>
                    <div class="stat-label">已授权用户</div>
                </div>
				</a>
				<a href="user_list.php?status=pending">
                <div class="stat-item">
                    <div class="stat-value"><?= $db->query("SELECT COUNT(*) FROM iptv_users WHERE status = 'pending'")->fetchColumn() ?></div>
                    <div class="stat-label">待授权用户</div>
                </div>
				</a>
				<a href="auth_template_list.php">
                <div class="stat-item">
                    <div class="stat-value"><?= $db->query("SELECT COUNT(*) FROM auth_templates")->fetchColumn() ?></div>
                    <div class="stat-label">可用模板</div>
                </div>
				</a>
            </div>
        </div>
        <style>
            .stats-card img{
                padding: 15px;
                width: 100%;
                height: auto;
            }
        </style>
        <div class="stats-card">
            <h5>客户端登陆记录统计</h5>
    
    <div class="chart-container">
        <canvas id="statsChart"></canvas>
        <div id="loading" class="loading">数据加载中...</div>
        <div id="error" class="error" style="display: none;"></div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('statsChart');
            const loadingEl = document.getElementById('loading');
            const errorEl = document.getElementById('error');
            
            // 隐藏图表初始状态
            ctx.style.display = 'none';
            
            fetch('../api/log_count.php')
                .then(response => {
                    if (!response.ok) {
                        throw new Error('网络响应不正常');
                    }
                    return response.json();
                })
                .then(data => {
                    // 打印日志
                    // console.log(data);
                    if (!data.success) {
                        throw new Error(data.message || '获取数据失败');
                    }
                    
                    loadingEl.style.display = 'none';
                    ctx.style.display = 'block';
                    
                    new Chart(ctx, {
                        type: 'line',
                        data: {
                            labels: data.data.labels,
                            datasets: [
                                {
                                    label: '独立用户数',
                                    data: data.data.datasets.user,
                                    borderColor: 'rgb(75, 192, 192)',
                                    backgroundColor: 'rgba(75, 192, 192, 0.2)',
                                    borderWidth: 3,
                                    tension: 0.1,
                                    pointRadius: 5,
                                    pointHoverRadius: 7
                                },
                                {
                                    label: '总请求数',
                                    data: data.data.datasets.request,
                                    borderColor: 'rgb(255, 99, 132)',
                                    backgroundColor: 'rgba(255, 99, 132, 0.2)',
                                    borderWidth: 3,
                                    tension: 0.1,
                                    pointRadius: 5,
                                    pointHoverRadius: 7
                                }
                            ]
                        },
                        options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: {
                            labels: {
                                color: 'white',
                                font: {
                                    size: 14
                                }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(0,0,0,0.7)',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            borderColor: 'rgba(255,255,255,0.2)',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        x: {
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: 'white',
                                font: {
                                    size: 12
                                }
                            }
                        },
                        y: {
                            grid: {
                                color: 'rgba(255,255,255,0.1)'
                            },
                            ticks: {
                                color: 'white',
                                font: {
                                    size: 12
                                }
                            }
                        }
                    }
                }
                    });
                })
                .catch(error => {
                    loadingEl.style.display = 'none';
                    errorEl.style.display = 'block';
                    errorEl.textContent = '加载失败: ' + error.message;
                    console.error('Error:', error);
                });
        });
    </script>
        </div>
	<?php include 'footer.php'; ?>
    </div>
</body>
</html>
