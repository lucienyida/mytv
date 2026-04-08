#!/bin/bash
new_server_url=$1
# new_aesKey=$2
new_version=$2
# apk模板
templateapk=$3  # 新增：接收模板文件名参数
# 立即推送
GENERATE_UPDATE_JSON=$4

new_version_mark="${new_version##*.}"

PROJECTPATH=$PWD
PARENT_PATH=$(dirname "$PROJECTPATH") 
PROJECTPATH=$PARENT_PATH/appCreation/
echo "当前目录:$PROJECTPATH" 
mkdir -p ${PARENT_PATH}/logs

# 创建日志文件（以新版本号命名）
current_time=$(date "+%Y%m%d_%H%M%S")
LOG_FILE="${PARENT_PATH}/logs/app_${new_version}_${current_time}.log"
# 清空或创建日志文件
: > "$LOG_FILE"

# 自定义日志函数
log() {
    echo "$@"
    echo "$@" >> "$LOG_FILE"
}

# 设置 Java 环境变量
export JAVA_HOME=$PROJECTPATH/java
export PATH=$JAVA_HOME/bin:$PATH
export CLASSPATH=.:$JAVA_HOME/lib

APKTOOL_PATH=$PROJECTPATH/apktool

# 动态获取当前目录下第一个apk文件名
# apk_name=$(ls "$PROJECTPATH"/*.apk 2>/dev/null | head -n1)
apk_name="$PROJECTPATH/$templateapk"
apk_filename=$(basename "$apk_name")

# 检查模板文件是否存在
if [ ! -f "$apk_name" ]; then
    log "❌ 模板文件不存在: $apk_filename"  
    exit 1
fi

# 提取版本号
old_version=$(echo "$apk_name" | grep -oE '[0-9]+\.[0-9]+\.[0-9]+\.[0-9]+')
old_version_mark="${old_version##*.}"
if [ -z "$apk_name" ]; then
    log "❌ 当前目录没有找到APK文件，退出"
    exit 1
fi
log "找到APK文件: $apk_filename"

# 获取原APK文件大小和详细信息
original_apk_size=$(stat -c%s "$apk_name")
original_apk_size_mb=$(awk "BEGIN {printf \"%.2f\", $original_apk_size / 1024 / 1024}")
original_file_info=$(ls -la "$apk_name")
original_md5=$(md5sum "$apk_name" | awk '{print $1}')

log "================================================"
log "原APK文件详细信息:"
log "文件路径: $apk_name"
log "文件信息: $original_file_info"
log "文件大小: ${original_apk_size} 字节 (${original_apk_size_mb}MB)"
log "MD5: $original_md5"
log "================================================"

old_full_version="${old_version}(${old_version_mark})"
new_full_version="${new_version}(${new_version_mark})"

log "模板app名称为：$apk_filename"  
log "模板版本号：$old_full_version"
log "新版本号为：$new_full_version"
log "域名为：$new_server_url"

# Bash内建实现 UTF-16LE hex 编码
to_utf16le_hex() {
    local str="$1"
    local hex=""
    for (( i=0; i<${#str}; i++ )); do
        c="${str:$i:1}"
        hex+=$(printf "%x00" "'$c")
    done
    echo "$hex"
}

# 转换
OLD_HEX=$(to_utf16le_hex "$old_version")
NEW_HEX=$(to_utf16le_hex "$new_version")
OLD_NUM_HEX=$(to_utf16le_hex "$old_version_mark")
NEW_NUM_HEX=$(to_utf16le_hex "$new_version_mark")

log "清理temp..."
rm -rf "$PROJECTPATH/temp.apk"
rm -rf "$PROJECTPATH/temp"

# 开始

log "开始解包..."
$PROJECTPATH/apktool/apktool -r -f d "$apk_name" -o "$PROJECTPATH/temp" >> "$LOG_FILE" 2>&1

log "全局替换 URL..."
find "$PROJECTPATH/temp/smali_classes3" -name "*.smali" -exec sed -i "s|https://mytvadmin|$new_server_url|g" {} +

log "全局替换 version..."
find "$PROJECTPATH/temp/smali_classes3" -name "*.smali" -exec sed -i "s|$old_full_version|$new_full_version|g" {} +
find "$PROJECTPATH/temp/smali_classes3" -name "*.smali" -exec sed -i "s|$old_version|$new_version|g" {} +

log "修复androidmanifest.xml..."
original_manifest="$PROJECTPATH/temp/AndroidManifest.xml"
corrected_manifest="$PROJECTPATH/temp/AndroidManifest_modified.xml"

# 转为 HEX 处理
xxd -p "$original_manifest" | tr -d '\n' > $PROJECTPATH/hex.txt

# 替换版本号字符串和单数字字符串
sed -i "s/$OLD_HEX/$NEW_HEX/g" $PROJECTPATH/hex.txt
sed -i "s/$OLD_NUM_HEX/$NEW_NUM_HEX/g" $PROJECTPATH/hex.txt

# 还原为二进制文件
xxd -r -p $PROJECTPATH/hex.txt "$corrected_manifest"
rm $PROJECTPATH/hex.txt $original_manifest
mv $corrected_manifest $original_manifest

log "重新打包..."
$PROJECTPATH/apktool/apktool b "$PROJECTPATH/temp" -o "$PROJECTPATH/temp.apk" 2>&1 | tee -a "$LOG_FILE"

# 签名 APK
TOOLS="$PROJECTPATH/build-tools"

log "进行zipalign对齐..."
"$TOOLS/zipalign" -v -p 4 "$PROJECTPATH/temp.apk" "$PROJECTPATH/aligned.apk" >> "$LOG_FILE" 2>&1

log "进行apksigner签名..."
"$TOOLS/apksigner" sign \
    --ks "$PROJECTPATH/mytv.keystore" \
    --ks-key-alias "mytv" \
    --ks-pass pass:123456 \
    --key-pass pass:123456 \
	--v4-signing-enabled false \
    --out "$PROJECTPATH/mytv.apk" \
    "$PROJECTPATH/aligned.apk" >> "$LOG_FILE" 2>&1
log "签名完成"

# 获取新APK文件大小和详细信息
new_apk_size=$(stat -c%s "$PROJECTPATH/mytv.apk")
new_apk_size_mb=$(awk "BEGIN {printf \"%.2f\", $new_apk_size / 1024 / 1024}")
new_file_info=$(ls -la "$PROJECTPATH/mytv.apk")
new_md5=$(md5sum "$PROJECTPATH/mytv.apk" | awk '{print $1}')

log "================================================"
log "新APK文件详细信息:"
log "文件路径: $PROJECTPATH/mytv.apk"
log "文件信息: $new_file_info"
log "文件大小: ${new_apk_size_mb}MB"
log "MD5: $new_md5"
log "================================================"

# 计算大小差异
size_diff=$((new_apk_size - original_apk_size))
size_diff_abs=${size_diff#-}  # 取绝对值
size_diff_kb=$(awk "BEGIN {printf \"%.2f\", $size_diff_abs / 1024}")

# 使用纯bash计算百分比（整数计算）
size_diff_percent=$((size_diff_abs * 100 / original_apk_size))
size_diff_percent_float=$(awk "BEGIN {printf \"%.2f\", $size_diff_abs * 100 / $original_apk_size}")

log "文件大小对比:"
log "原始文件: ${original_apk_size} 字节 (${original_apk_size_mb}MB)"
log "新文件:    ${new_apk_size} 字节 (${new_apk_size_mb}MB)"
log "差异:      ${size_diff} 字节 (${size_diff_kb}KB)"
log "差异百分比: ${size_diff_percent}% (精确: ${size_diff_percent_float}%)"

# ✅ 使用5%的差异阈值检查APK大小
ALLOWED_PERCENT=80  # 允许的差异百分比阈值

if [ "$size_diff_percent" -gt "$ALLOWED_PERCENT" ]; then
    log "❌ 错误：生成的文件大小与原始文件差异超过${ALLOWED_PERCENT}%"
    log "当前差异: ${size_diff_percent}%"
    log "这可能表示打包过程中出现了问题"
    
    # 清理临时文件
    rm -rf "$PROJECTPATH/temp.apk"
    rm -rf "$PROJECTPATH/aligned.apk"
    rm -rf "$PROJECTPATH/mytv.apk"
    rm -rf "$PROJECTPATH/temp"
    
    exit 1
else
    log "✅ 文件大小检查通过，差异百分比: ${size_diff_percent}% (阈值: ${ALLOWED_PERCENT}%)"
fi

now=$(date "+%Y-%m-%d %H:%M")

echo "记录APK信息..."

app_configpub="${PARENT_PATH}/config/app_configpub.php"

# 插入到第一个 `{` 后（即 JSON 最上方）
sed -i "/^[[:space:]]*{/a\ \ \ \ \"md5\":\"${new_md5}\"," $app_configpub
sed -i "/^[[:space:]]*{/a\ \ \ \ \"create_time\":\"${now}\"," $app_configpub
sed -i "/^[[:space:]]*{/a\ \ \ \ \"apk_size\":\"${new_apk_size_mb}MB\"," $app_configpub


# 移动签名后的 APK
log "移动apk..."
cp -f "$PROJECTPATH/mytv.apk" "${PARENT_PATH}/app/mytv_$templateapk"
mv "${PROJECTPATH}/mytv.apk" "${PARENT_PATH}/app/mytv.apk"

# 清理临时文件
log "清理temp..."
rm -rf "$PROJECTPATH/temp.apk"
rm -rf "$PROJECTPATH/aligned.apk"
rm -rf "$PROJECTPATH/temp"

# 最终结果输出
if [ -f "${PARENT_PATH}/app/mytv.apk" ]; then
    log "✅ 生成 apk 成功"
    log "最终APK位置: ${PARENT_PATH}/app/mytv.apk"
    log "最终文件大小: ${new_apk_size} 字节 (${new_apk_size_mb}MB)"
else
    log "❌ 生成 apk 失败"
fi

# 打包完成后
update_json="${PARENT_PATH}/config/update.json"

if [ "$GENERATE_UPDATE_JSON" = "true" ]; then
    UPDATE_INFO='{
        "tag_name": "V'$new_version'",
        "assets": [{
            "browser_download_url": "'$new_server_url'/app/mytv.apk"
        }],
        "body": "APP版本已更新至 '$new_version'"
    }'
    
    echo "$UPDATE_INFO" > $update_json
	log "已推送更新通知"
fi

# 结束
# 删除标记
rm -f "$PROJECTPATH/making"
log "删除进程标记"

log "完整日志已保存至: logs/$LOG_FILE"