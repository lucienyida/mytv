<?php
// config/crypto.php

function getAesKey() {
    static $aesKey = null;
    
    if ($aesKey === null) {
        $jsonFilePath = '../config/app_configpub.php';
        if ($jsonFilePath && is_readable($jsonFilePath)) {
            $jsonContents = file_get_contents($jsonFilePath);
            $jsonContents = preg_replace('/^<\?php.*?\?>\n?/', '', $jsonContents);
            $configData = json_decode($jsonContents, true);
            if (isset($configData['aeskey'])) {
                $aesKey = $configData['aeskey'];
                return $aesKey;
            }
        }   
    }
    
    return $aesKey;
}

// 加密内容
function encryptContent($plaintext,$key = null) {
    if ($key === null) {
        $key = getAesKey();
    }
    $iv = random_bytes(16);
    $cipher = openssl_encrypt($plaintext, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    return 'ENC:' . base64_encode($iv . $cipher); // 添加 ENC 前缀
}

// 解密内容
function decryptContent($ciphertext,$key = null) {
    if ($key === null) {
        $key = getAesKey();
    }
    
    // 如果有 ENC: 前缀则去除
    if (strpos($ciphertext, 'ENC:') === 0) {
        $ciphertext = substr($ciphertext, 4);
    }

    $data = base64_decode($ciphertext);
    if ($data === false || strlen($data) < 16) {
        return false; // 非法数据
    }

    $iv = substr($data, 0, 16);
    $cipher = substr($data, 16);
    return openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
}

// 兼容其他文件使用的命名
function aes_encrypt($plaintext,$key = null) {
    return encryptContent($plaintext,$key = null);
}

function aes_decrypt($ciphertext,$key = null) {
    return decryptContent($ciphertext,$key = null);
}

// 解密再加密
function decrypt_encrypt_File($old_aeskey, $new_aeskey) {
    // require_once "../config/crypto.php"; // 包含 encrypt 和 decrypt

    // 获取所有加密文件
    $subsDir = realpath(__DIR__ . '/../subs');
    $files =glob($subsDir . '/*[[]密[]].txt'); //
    foreach ($files as $file) {
        $content = file_get_contents($file); // 读取文件内容
        $decryptedContent = decryptContent($content, $old_aeskey); // 解密文件内容
        $encryptedContent = encryptContent($decryptedContent, $new_aeskey);
        safeFilePutContents($file, $encryptedContent);
    }
    
}
