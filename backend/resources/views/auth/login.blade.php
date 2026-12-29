<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>تسجيل دخول الصيدلية - PharmaConnect</title>
    @include('auth._styles')
</head>
<body>
    <div class="login-card">
        <div class="brand-header">
            <div class="logo-box">💊</div>
            <h1 class="brand-title">PharmaConnect</h1>
            <p class="brand-desc">بوابة إدارة المخزون للصيدليات المعتمدة</p>
        </div>

        @if($errors->any())
            <div class="alert-danger">
                ⚠️ {{ $errors->first() }}
            </div>
        @endif

        <form action="/login" method="POST">
            @csrf
            <div class="form-group">
                <label for="email">البريد الإلكتروني للصيدلية:</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus placeholder="example@pharmacy.com">
            </div>

            <div class="form-group">
                <label for="password">كلمة المرور:</label>
                <input type="password" id="password" name="password" required placeholder="••••••••">
            </div>

            <button type="submit" class="btn-submit">تسجيل الدخول إلى البوابة</button>
        </form>

        <a href="{{ route('register') }}" class="switch-link">ليس لديك حساب؟ سجّل صيدليتك</a>
    </div>
</body>
</html>
