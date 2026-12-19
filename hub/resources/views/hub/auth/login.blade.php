<!DOCTYPE html>
<html lang="ar" dir="rtl" data-theme="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>تسجيل الدخول — {{ config('app.name', 'Monitor Hub') }}</title>
    <script>document.documentElement.dataset.theme = localStorage.getItem('hub-theme') || 'dark';</script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('hub/hub.css') }}?v={{ @filemtime(public_path('hub/hub.css')) }}">
</head>
<body class="login-page">
    <form method="post" action="{{ route('login') }}" class="panel login-box reveal">
        @csrf
        <div class="brand">
            <div class="brand-mark">M</div>
            <div>
                <div class="brand-name">Monitor Hub</div>
                <div class="brand-sub">مراقبة مركزية للأنظمة</div>
            </div>
        </div>

        @if($errors->any())
            <div class="flash bad" role="alert">{{ $errors->first() }}</div>
        @endif

        <div class="field">
            <label for="email">البريد الإلكتروني</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" autocomplete="username" dir="ltr" required autofocus>
        </div>
        <div class="field">
            <label for="password">كلمة المرور</label>
            <input type="password" name="password" id="password" autocomplete="current-password" dir="ltr" required>
        </div>
        <button class="btn" type="submit">دخول</button>
    </form>
</body>
</html>
