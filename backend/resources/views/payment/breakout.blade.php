<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <title>Yönlendiriliyor...</title>
</head>
<body style="margin:0; display:flex; align-items:center; justify-content:center; height:100vh; font-family: system-ui, -apple-system, sans-serif; background:#0b0f17; color:#e2e8f0;">
    <p>Yönlendiriliyorsunuz... Otomatik yönlendirilmezseniz <a href="{{ $url }}" style="color:#6ea8fe;">buraya tıklayın</a>.</p>
    <script>
        (window.top ?? window).location.href = @json($url);
    </script>
</body>
</html>
