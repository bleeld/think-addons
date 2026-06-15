<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>跳转提示</title>
    <style>
        * { padding: 0; margin: 0; }
        body { background: #fff; font-family: 'Microsoft Yahei', Arial, sans-serif; color: #333; font-size: 16px; }
        .system-message { padding: 24px 48px; }
        .system-message h1 { font-size: 100px; font-weight: normal; line-height: 120px; margin-bottom: 12px; }
        .system-message .jump { padding-top: 10px; }
        .system-message .jump a { color: #333; }
        .system-message .success { color: #e6f9e6; background: #5fb95f; border-color: #dff0d8; -webkit-animation: bounceIn .7s; animation: bounceIn .7s; }
        .system-message .error { color: #fbeaea; background: #f55244; border-color: #ebccd1; -webkit-animation: bounceIn .7s; animation: bounceIn .7s; }
        .system-message .info { color: #e6f9e6; background: #5fb95f; border-color: #dff0d8; -webkit-animation: bounceIn .7s; animation: bounceIn .7s; }
        .system-message .alert { padding: 10px; margin-bottom: 20px; border-radius: 4px; }
        @-webkit-keyframes bounceIn {
            from, 20%, 40%, 60%, 80%, to { -webkit-animation-timing-function: cubic-bezier(0.215, 0.610, 0.355, 1.000); animation-timing-function: cubic-bezier(0.215, 0.610, 0.355, 1.000); }
            0% { opacity: 0; -webkit-transform: scale3d(.3, .3, .3); transform: scale3d(.3, .3, .3); }
            20% { -webkit-transform: scale3d(1.1, 1.1, 1.1); transform: scale3d(1.1, 1.1, 1.1); }
            40% { -webkit-transform: scale3d(.9, .9, .9); transform: scale3d(.9, .9, .9); }
            60% { opacity: 1; -webkit-transform: scale3d(1.03, 1.03, 1.03); transform: scale3d(1.03, 1.03, 1.03); }
            80% { -webkit-transform: scale3d(.97, .97, .97); transform: scale3d(.97, .97, .97); }
            to { opacity: 1; -webkit-transform: scale3d(1, 1, 1); transform: scale3d(1, 1, 1); }
        }
        @keyframes bounceIn {
            from, 20%, 40%, 60%, 80%, to { -webkit-animation-timing-function: cubic-bezier(0.215, 0.610, 0.355, 1.000); animation-timing-function: cubic-bezier(0.215, 0.610, 0.355, 1.000); }
            0% { opacity: 0; -webkit-transform: scale3d(.3, .3, .3); transform: scale3d(.3, .3, .3); }
            20% { -webkit-transform: scale3d(1.1, 1.1, 1.1); transform: scale3d(1.1, 1.1, 1.1); }
            40% { -webkit-transform: scale3d(.9, .9, .9); transform: scale3d(.9, .9, .9); }
            60% { opacity: 1; -webkit-transform: scale3d(1.03, 1.03, 1.03); transform: scale3d(1.03, 1.03, 1.03); }
            80% { -webkit-transform: scale3d(.97, .97, .97); transform: scale3d(.97, .97, .97); }
            to { opacity: 1; -webkit-transform: scale3d(1, 1, 1); transform: scale3d(1, 1, 1); }
        }
    </style>
</head>
<body>
    <div class="system-message {$code ? 'success' : 'error'}">
        <div class="alert">
            <h1>{$code ? '✔' : '✘'}</h1>
            <p>{$msg}</p>
            <p class="jump">
                页面自动 <a id="href" href="{$url}">跳转</a> 等待时间： <b id="wait">{$wait}</b>
            </p>
        </div>
    </div>
    <script type="text/javascript">
        (function(){
            var wait = document.getElementById('wait'),
                href = document.getElementById('href').href;
            var interval = setInterval(function(){
                var time = --wait.innerHTML;
                if(time <= 0) {
                    location.href = href;
                    clearInterval(interval);
                };
            }, 1000);
        })();
    </script>
</body>
</html>
