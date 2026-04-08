<?php
// config/db.php

class DB {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // 数据库连接信息
        // 判断../config/config.php是否存在
        if (!file_exists('../config/config.php')) {
            exit("请先初始化数据库，缺少 config.php 文件");
        }
        $config = require('../config/config.php');
        $host = $config['host'];
        $dbname = $config['dbname'];
        $user = $config['user'];
        $pass = $config['pass'];
        $charset = $config['charset'];

        $dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";
        
        

        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);

            // 检查admin_user表是否存在并查询数据
            try {
                $stmt = $this->pdo->query("SELECT COUNT(*) as count FROM admin_user");
                $count = $stmt->fetch()['count'] ?? 0;
            } catch (PDOException $e) {
                exit("请先初始化数据库，缺少 admin_user 表或表结构异常：" . $e->getMessage());
            }

            if ($count == 0) {
                echo "admin_user 表为空，准备插入默认管理员用户...<br>";
                $defaultUser = 'admin';
                $defaultPass = password_hash('admin123', PASSWORD_DEFAULT);
                $this->pdo->prepare("INSERT INTO admin_user (username, password, is_default) VALUES (?, ?, 1)")
                          ->execute([$defaultUser, $defaultPass]);
                echo "默认管理员用户插入成功！用户名：admin 密码：admin123<br>";
            }

        } catch (PDOException $e) {
            exit("数据库连接失败：" . $e->getMessage());
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new DB();
        }
        return self::$instance;
    }

    public function getPdo() {
        return $this->pdo;
    }

    public function fetch($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetch();
    }

    public function fetchAll($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function execute($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute($params);
    }

    public function insert($sql, $params = []) {
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $this->pdo->lastInsertId();
    }
}
?>
