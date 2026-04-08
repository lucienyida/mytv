<!DOCTYPE html>
<html lang="zh-CN">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>使用声明</title>
  <style>
    * {
      box-sizing: border-box;
    }

    body {
      font-family: "Helvetica Neue", Arial, sans-serif;
      margin: 0;
      padding: 0;
      background-color: #f5f6fa;
      color: #333;
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
    }

    .container {
      background-color: white;
      padding: 30px 40px;
      border-radius: 12px;
      box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
      max-width: 860px;
      width: 90%;
    }

    h2 {
      color: #e74c3c;
      text-align: center;
      margin-bottom: 20px;
    }

    p {
      line-height: 1.6;
      margin-bottom: 10px;
    }

    .button-wrap {
      text-align: center;
      margin-top: 30px;
    }

    button {
      padding: 12px 24px;
      background-color: #27ae60;
      color: white;
      border: none;
      border-radius: 6px;
      font-size: 16px;
      cursor: pointer;
      transition: background-color 0.2s ease;
      margin: 0 10px;
    }

    button:hover {
      opacity: 0.9;
    }

    .decline {
      background-color: #bdc3c7;
      color: #2c3e50;
    }

    .disabled-overlay {
      position: fixed;
      top: 0;
      left: 0;
      width: 100%;
      height: 100%;
      background: rgba(255,255,255,0.9);
      display: flex;
      align-items: center;
      justify-content: center;
      font-size: 20px;
      color: red;
      z-index: 10000;
    }

    @media (max-width: 480px) {
      .container {
        padding: 20px;
      }

      .button-wrap {
        display: flex;
        flex-direction: column;
        gap: 10px;
      }

      button {
        width: 100%;
      }
    }
  </style>
  <script>
    function agreeToDisclaimer() {
      window.location.href = "init.php";
    }

    function declineDisclaimer() {
      document.body.innerHTML += `<div class="disabled-overlay">❌ 安装已结束</div>`;
    }
  </script>
</head>
<body>
  <div class="container">
  
<h2>使用条款及免责声明</h2>
<strong>项目性质：</strong><br>
本系统为开发者个人利用业余时间独立开发与维护的公益性技术平台，永久免费且不以任何形式盈利，旨在提供开放的技术服务支持。<br>
<strong>平台定位：</strong><br>
本系统作为中立技术工具，不集成、不存储、不分发任何第三方音视频内容（包括直播源、影音资源等），仅提供基础技术服务能力，不介入用户操作内容<br>
<strong>用户责任：</strong><br>
用户使用本系统即承诺：<br>
(1) 严格遵守《中华人民共和国著作权法》及相关国际版权公约；<br>
(2) 不得通过本系统处理任何侵犯知识产权的资源；<br>
(3) 对自身操作行为及传输内容承担全部法律责任。<br>
<strong>使用限制：</strong><br>
禁止以下行为：<br>
(1) 将本系统用于商业盈利活动<br>
(2) 任何违反中国法律法规及公序良俗的使用<br>
违规行为导致的一切责任由使用者自行承担。<br>
<strong>免责条款：</strong><br>
开发者责任范围仅限于，保障系统基础功能正常运行（作为通用技术平台），对用户行为及其产生的内容、纠纷、损失不承担任何连带责任。<br>
<strong>防骗提示：</strong><br>
本系统免费分发。如你通过付费获得此软件，请立即要求销售方退款<br>
<strong>服务条款：</strong><br>
开发者保留以下权利且无需提前通知：<br>
随时修改、暂停或终止服务，并不承诺服务的持续性与稳定性。<br>
使用过程中任何数据风险由使用者自行承担，包括且不限于数据泄露的可能。<br>
<strong>生效条款：</strong><br>
用户通过点击"我已阅读并同意"即视为：<br>
完全理解并接受本声明全部条款。

    <div class="button-wrap">
      <button onclick="agreeToDisclaimer()">我已阅读并同意</button>
      <button class="decline" onclick="declineDisclaimer()">不同意</button>
    </div>
  </div>
</body>
</html>
