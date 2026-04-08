<style>
/* 侧边栏占用宽度不变，导航栏样式调整 */
nav {
    margin-left: 230px; /* 与侧边栏宽度匹配 */
    height: 60px;
    background-color:#2c3e50; /* 蓝色背景 */
    display: flex; /* 使用Flex布局 */
    justify-content: space-between; /* 两端对齐 */
    align-items: center; /* 垂直居中内容 */
    padding: 0 20px; /* 两侧内边距，可以调整 */
}

.user-info {
    color: #fff;
    font-size: 16px;
    /* 不需要margin-right，因为用Flex布局靠右 */
}
.user-info a{
    color: #fff;
    text-decoration: none;
}
</style>
<nav class="navbar navbar-expand-lg navbar-light">
    <div class="container-fluid" style="display: flex; justify-content: space-between; align-items: center;">
        <!-- 其他左侧内容（如有可放这里） -->
        <div></div>
        <!-- 右侧用户信息 -->
        <div class="user-info">
            <i class="fa fa-user" aria-hidden="true"></i>
            <?php if (isset($_SESSION['admin_user'])) {
                echo "<span>欢迎您，" . $_SESSION['admin_user'] . "</span>";
                
            }else{
                echo "<span><a href='login.php'>请登录</a></span>";
            }
            ?>
        </div>
    </div>
</nav>