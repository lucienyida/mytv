<?php
// admin/m3uTotxt.php
require_once "../admin/check_login.php";
require_once "../config/db.php";

?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <?php include "../admin/header.php"; ?>
    <title>IPTV-M3U转换工具</title>
    <style>
    :root {
      --primary-color: #3498db;
      --primary-dark: #2980b9;
      --secondary-color: #2ecc71;
      --secondary-dark: #27ae60;
      --danger-color: #e74c3c;
      --danger-dark: #c0392b;
      --dark-color: #2c3e50;
      --light-color: #ecf0f1;
      --gray-light: #f5f5f5;
      --gray: #ddd;
      --text-color: #333;
      --border-radius: 8px;
      --box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
      --transition: all 0.3s ease;
    }
    
    /* * {
      box-sizing: border-box;
      margin: 0;
      padding: 0;
    } */
    
    /* body {
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
      background-color: #f8f9fa;
      color: var(--text-color);
      line-height: 1.6;
      min-height: 100vh;
      display: flex;
    }
     */

    
    h2 {
      color: var(--dark-color);
      margin-bottom: 20px;
      padding-bottom: 10px;
      border-bottom: 2px solid var(--primary-color);
    }
    
    /* .card {
      background: white;
      border-radius: var(--border-radius);
      box-shadow: var(--box-shadow);
      padding: 24px;
      margin-bottom: 30px;
      transition: var(--transition);
    }
    
    .card:hover {
      box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
    }
    
    .card-title {
      font-size: 1.5rem;
      margin-bottom: 20px;
      color: var(--dark-color);
      font-weight: 600;
      border-bottom: 1px solid var(--gray);
      padding-bottom: 12px;
    } */
    
    /* .button-group {
      display: flex;
      gap: 12px;
      flex-wrap: wrap;
      margin-bottom: 20px;
    }
     */
    /* .button {
      padding: 5px 10px;
      border: none;
      border-radius: var(--border-radius);
      font-size: 1rem;
      font-weight: 500;
      cursor: pointer;
      transition: var(--transition);
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-width: 160px;
    } */
    
    /* .button-primary {
      background-color: var(--primary-color);
      color: white;
    }
    
    .button-primary:hover {
      background-color: var(--primary-dark);
      transform: translateY(-2px);
    }
    
    .button-secondary {
      background-color: var(--secondary-color);
      color: white;
    }
    
    .button-secondary:hover {
      background-color: var(--secondary-dark);
      transform: translateY(-2px);
    }
    
    .button-danger {
      background-color: var(--danger-color);
      color: white;
    }
    
    .button-danger:hover {
      background-color: var(--danger-dark);
      transform: translateY(-2px);
    }
    
    .button-outline {
      background-color: transparent;
      border: 2px solid var(--primary-color);
      color: var(--primary-color);
    }
    
    .button-outline:hover {
      background-color: var(--primary-color);
      color: white;
      transform: translateY(-2px);
    }
     */
    .form-group {
      margin-bottom: 20px;
    }
    
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 500;
      color: var(--dark-color);
    }
    
    .form-control {
      width: 100%;
      padding: 12px 16px;
      border: 2px solid var(--gray);
      border-radius: var(--border-radius);
      font-size: 1rem;
      transition: var(--transition);
    }
    
    .form-control:focus {
      border-color: var(--primary-color);
      outline: none;
      box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    }
    
    .preview-container {
      /* display: flex; */
      flex-wrap: wrap; 
      gap: 24px; 
      margin-top: 20px;
    }
    
    .preview-column {
      flex: 1;
      width:100%;
      /* min-width: 300px; */
    }
    
    .preview-header {
      /* display: flex; */
      justify-content: space-between;
      align-items: center;
      margin-bottom: 12px;
    }
    
    .preview-title {
      font-weight: 600;
      color: var(--dark-color);
      font-size: 1.2rem;
    }
    
    .preview-content {
      width: 100%;
      height: 400px;
      padding: 16px;
      border: 2px solid var(--gray);
      border-radius: var(--border-radius);
      background-color: white;
      font-family: 'Courier New', Courier, monospace;
      font-size: 0.95rem;
      resize: none;
      overflow-y: auto;
      transition: var(--transition);
    }
    
    .preview-content:focus {
      border-color: var(--primary-color);
      outline: none;
      box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
    }
    
    /* 动画效果 */
    @keyframes fadeIn {
      from { opacity: 0; transform: translateY(10px); }
      to { opacity: 1; transform: translateY(0); }
    }
    
    /* 工具提示 */
    .tooltip {
      position: relative;
      display: inline-flex;
    }
    
    .tooltip .tooltiptext {
      visibility: hidden;
      /* width: 200px; */
      background-color: #333;
      color: #fff;
      text-align: center;
      border-radius: 6px;
      padding: 8px;
      position: absolute;
      z-index: 100;
      bottom: 125%;
      left: 50%;
      transform: translateX(-50%);
      opacity: 0;
      transition: opacity 0.3s;
      font-size: 0.85rem;
      font-weight: normal;
    }
    
    .tooltip:hover .tooltiptext {
      visibility: visible;
      opacity: 1;
    }
    
    /* 拖拽区域样式 */
    #container {
      /* border: 2px dashed var(--gray); */
      /* border-radius: var(--border-radius); */
      /* padding: 20px; */
      transition: var(--transition);
    }
    
    #container.drag-over {
      border-color: var(--primary-color);
      background-color: rgba(52, 152, 219, 0.05);
    }
    
    /* 响应式设计 */

    
    
    /* 滚动条样式 */
    .preview-content::-webkit-scrollbar {
      width: 8px;
    }
    
    .preview-content::-webkit-scrollbar-track {
      background: #f1f1f1;
      border-radius: 0 4px 4px 0;
    }
    
    .preview-content::-webkit-scrollbar-thumb {
      background: #c1c1c1;
      border-radius: 4px;
    }
    
    .preview-content::-webkit-scrollbar-thumb:hover {
      background: #a8a8a8;
    }
  </style>
</head>
<body>
<?php include '../admin/sidebar.php'; ?>
<div class="main-content">
<h2>IPTV-M3U转换工具</h2>
<br>

<div class="row">
      <h2 class="card-title">转换操作</h2>
      <div class="button-group">
        <button class="button button-primary" onclick="convertToM3U()">
          <span>转换为M3U</span>
          <span class="tooltip">
            <span class="tooltiptext">将TXT/DIYP格式转换为M3U格式</span>
          </span>
        </button>
        <button class="button button-secondary" onclick="convertToDiyp()">
          <span>转换为DIYP（带分组）</span>
          <span class="tooltip">
            <span class="tooltiptext">将M3U格式转换为DIYP格式</span>
          </span>
        </button>
        <button class="button button-outline" onclick="convertToTXT()">
          <span>转换为TXT（不带分组）</span>
          <span class="tooltip">
            <span class="tooltiptext">将M3U格式转换为简单TXT格式</span>
          </span>
        </button>
      </div>
      
      <div class="form-group">
        <label for="fileInput">选择文件 (支持.txt, .m3u, .m3u8)</label>
    </div>
    <div class="form-group">
        <input class="form-control" type="file" id="fileInput" accept=".txt,.m3u,.m3u8" onchange="updatePreview('fileInput', 'previewBefore')">
      </div>
    </div>
    
    <div class="preview-container">
      <div class="preview-column" id="container">
        <div class="preview-header">
          <h3 class="preview-title">原始内容</h3>
          <button class="button button-danger" onclick="clearBefore()">清空</button>
        </div>
        <textarea id="previewBefore" class="preview-content" placeholder="请上传文件或拖拽文件到此处..."></textarea>
      </div>
    
      <div class="preview-column">
        <div class="preview-header">
          <h3 class="preview-title">转换结果</h3>
            <div>
                <button class="button button-danger" onclick="clearAfter()">清空</button>
                <button class="button button-primary" onclick="copyContent()">复制</button>
                <button class="button button-secondary" onclick="exportConvertedFile()">导出</button>
            </div>
        </div>
        <textarea id="previewAfter" class="preview-content" placeholder="转换结果将显示在这里...如果存在错误，请自行检查"></textarea>
      </div>
    </div>

</div>
  <script>
    // 保持原有的JavaScript功能不变
    function findLineNumber(text, searchText) {  
      var regex = new RegExp(searchText, 'g');  
      var lines = text.split('\n');  
      var lineNumber = 0;  
      
      for (var i = 0; i < lines.length; i++) {  
          if (lines[i].match(regex)) {  
              return lineNumber;  
          }  
          lineNumber++;  
      }  
      
      return -1;  
    }
    
    function TxtToM3U(txtPreview) {
      var m3uContent='';
      if(txtPreview == null || txtPreview=='') return '';
      var lines = txtPreview.split("\n");
      
      if (txtPreview.includes("#EXTM3U") || txtPreview.includes("#EXTINF")) {
        var errline=findLineNumber(txtPreview,"#EXTM3U");
        if(errline==-1){
          errline=findLineNumber(txtPreview,"#EXTINF");
        }
        m3uContent = "检测到"+ (errline+1) + "行包含特定字符EXTM3U或者EXTINF,请检查文本内容,可能已经是m3u格式";
        return m3uContent;
      }
      if(!txtPreview.includes(",")) {
        m3uContent = "文本内容不包含分隔','字符,无法转换";
        return m3uContent;
      }
      m3uContent = "#EXTM3U x-tvg-url=\"http://epg.51zmt.top:8000/e.xml,https://epg.112114.xyz/pp.xml\"\n";
      var tempUrls = [];
      var lastGroupName = '';
      lines.forEach(function(line) {
        if (line.trim() !== "") {
          if (line.includes("#genre#")) {
            var groupName = line.split(",")[0].trim();
            groupName = groupName.replace(/^\s*|\s*$/g, '');
            if (groupName != null && groupName !== "") {
              lastGroupName = groupName;
            }
          } else {
            if(line.includes(",")){
              var channelName = line.split(",")[0].trim();
              var channelUrl = line.split(",")[1].trim();

              if (channelName != '' && channelUrl != '' &&  !tempUrls.includes(channelUrl)) {
                if (lastGroupName !== "") {
                  m3uContent += "#EXTINF:-1 group-title=\"" + lastGroupName + "\"," + channelName + "\n";
                } else {
                  m3uContent += "#EXTINF:-1," + channelName + "\n";
                }
                m3uContent += channelUrl + "\n";
                tempUrls.push(channelUrl);
              }
            }
          }
        }
      });
      return m3uContent;
    }
    
    function convertToM3U() {
      var txtPreview = document.getElementById("previewBefore");
      var m3uPreview = document.getElementById("previewAfter");
      m3uPreview.value=TxtToM3U(txtPreview.value);
      convertedData = m3uPreview.value;		
    }
    
    function M3uToDiyp(m3uPreview) {
      var txtContent = "";
      if(m3uPreview == null || m3uPreview=='') return '';
      var lines = m3uPreview.split("\n");
      if (!m3uPreview.includes("#EXTM3U") && !m3uPreview.includes("#EXTINF")) {
        txtContent = "不是M3U格式,可能已经是DIYP/TXT格式,无法转换";
        return txtContent;
      }
      var lastgroupName = "";
      for (var i = 0; i < lines.length; i++) {
        var line = lines[i].trim();
        if (line.startsWith("#EXTINF")) {
          var groupName = getGroupName(line);
          if (groupName != null && groupName != '' && groupName != lastgroupName) {
            txtContent += groupName + ",#genre#\n";
            lastgroupName = groupName;
          }
          var name='频道名解析错误';
          var match = line.match(/tvg-name=\"([^\"]+)\"/);  
            
          if (match) {  
              name=match[1];
          } else {  
            var count = (line.match(/,/g) || []).length;
            if(count>1){
              name = line.split(",")[count].trim();
            }
            else{
              name = line.split(",")[1].trim();
            }
          }
          
          name=name.replace(/\s*/g, '');
          var url = lines[i + 1].trim();
          if(name!=''&&url!=''){
            txtContent += name + "," + url + "\n";
          }
        }
      }
      if (txtContent != '' && lastgroupName == '') {
        txtContent = "国际,#genre#\n" + txtContent;
      }
      return txtContent;
    }
    
    function convertToDiyp() {
      var m3uPreview = document.getElementById("previewBefore");
      var txtPreview = document.getElementById("previewAfter");
      txtPreview.value = M3uToDiyp(m3uPreview.value);
      convertedData = txtPreview.value;
    }

    function M3uToTXT(m3uPreview) {
      var txtContent = "";
      if(m3uPreview == null || m3uPreview=='') return '';
      var lines = m3uPreview.split("\n");
      if (!m3uPreview.includes("#EXTM3U") && !m3uPreview.includes("#EXTINF")) {
        txtContent = "不是M3U格式,可能已经是DIYP/TXT格式,无法转换";
        return txtContent;
      }

      for (var i = 0; i < lines.length; i++) {
        var line = lines[i].trim();

        if (line.startsWith("#EXTINF")) {
          var name='频道名解析错误';
          var count = (line.match(/,/g) || []).length;
          if(count>1){
            name = line.split(",")[count].trim();
          }
          else{
            name = line.split(",")[1].trim();
          }
          
          var url = lines[i + 1].trim();
          if(name!=''&&url!=''){
            txtContent += name + "," + url + "\n";
          }
        }
      }
      return txtContent;
    }

    function convertToTXT() {
      var m3uPreview = document.getElementById("previewBefore");
      var txtPreview = document.getElementById("previewAfter");
      txtPreview.value = M3uToTXT(m3uPreview.value);
      convertedData = txtPreview.value;
    }

    function updatePreview(inputId, previewId) {
      var fileInput = document.getElementById(inputId);
      var file = fileInput.files[0];
      var reader = new FileReader();

      reader.onload = function(e) {
        var contents = e.target.result;
        var preview = document.getElementById(previewId);
        preview.value = contents;
      };

      reader.readAsText(file);
    }
    
    function exportConvertedFile() {
      if (typeof convertedData == 'undefined' || convertedData == null || convertedData == '') {
        alert('没有可导出的内容！');
        return;
      }
      
      const blob = new Blob([convertedData], { type: 'text/plain' });
      const url = URL.createObjectURL(blob);
      const link = document.createElement('a');
      link.href = url;
      
      // 根据内容自动判断文件类型
      if (convertedData.includes("#EXTM3U")) {
        link.download = 'iptv_playlist.m3u';
      } else {
        link.download = 'iptv_channels.txt';
      }
      
      link.click();
      URL.revokeObjectURL(url);
    }

    function getGroupName(str) {
      const regex = /group-title\s*=\s*"(.*?)"/;
      const result = str.match(regex);

      if (result && result.length > 1) {
        const groupTitle = result[1];
        return groupTitle.replace(/^\s*|\s*$/g, '');
      }
    }

    function clearBefore() {
      var m3uPreview = document.getElementById("previewBefore");
      m3uPreview.value = '';
      var fileInput = document.getElementById("fileInput");
      fileInput.value = '';
    }

    function clearAfter() {
      var txtPreview = document.getElementById("previewAfter");
      txtPreview.value = '';
      convertedData = '';
    }
    
    function copyContent() {
      const m3uOutput = document.getElementById('previewAfter');
      m3uOutput.select();
      if(m3uOutput.value == '') {
        alert('没有内容可复制！');
        return;
      }
      document.execCommand('copy');
      alert('内容已复制到剪贴板！');
    }
    
    // 拖拽功能
    var box = document.getElementById('container');
    
    document.ondrop = function(e){
      e.preventDefault();
      box.classList.remove('drag-over');
    }
    
    document.ondragover = function(e){
      e.preventDefault();
    }
 
    box.ondragover = function(e) {
      e.preventDefault();
      box.classList.add('drag-over');
    };
    
    box.ondragleave = function() {
      box.classList.remove('drag-over');
    };
    
    box.ondrop = function(e){
      e.preventDefault();
      box.classList.remove('drag-over');
      var dataFile = e.dataTransfer.files[0];
      var fr = new FileReader();
      fr.readAsText(dataFile);
      fr.onload = function(){
        var data = fr.result;
        var ta = document.getElementById('previewBefore');
        ta.value = data;
      }
    }
    
    // Ctrl+S 快捷键保存
    window.addEventListener("keydown", function(e) {
      if((e.key=='s'||e.key=='S')&&(navigator.platform.match("Mac") ? e.metaKey : e.ctrlKey)){
        e.preventDefault();
        exportConvertedFile();
      }
    }, false);
  </script>
</body>
</html>