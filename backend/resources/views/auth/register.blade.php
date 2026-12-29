<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>تسجيل صيدلية جديدة - PharmaConnect</title>
    @include('auth._styles')
</head>
<body>
    <div class="login-card" style="max-width: 640px;">
        <div class="brand-header">
            <div class="logo-box">💊</div>
            <h1 class="brand-title">تسجيل صيدلية جديدة</h1>
            <p class="brand-desc">تظهر الصيدلية للمرضى بعد مراجعة المشرف لرقم الترخيص واعتماده</p>
        </div>

        @if($errors->any())
            <div class="alert-danger">
                @foreach($errors->all() as $error)
                    <div>⚠️ {{ $error }}</div>
                @endforeach
            </div>
        @endif

        <form action="{{ route('register.post') }}" method="POST">
            @csrf
            <div class="form-row">
                <div class="form-group">
                    <label for="pharmacy_name">اسم الصيدلية:</label>
                    <input type="text" id="pharmacy_name" name="pharmacy_name" value="{{ old('pharmacy_name') }}" required>
                </div>
                <div class="form-group">
                    <label for="license_number">رقم الترخيص:</label>
                    <input type="text" id="license_number" name="license_number" value="{{ old('license_number') }}" required>
                </div>
            </div>
            <div class="form-group">
                <label for="address">العنوان:</label>
                <input type="text" id="address" name="address" value="{{ old('address') }}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="latitude">خط العرض:</label>
                    <input type="number" id="latitude" name="latitude" value="{{ old('latitude') }}" required step="any" min="-90" max="90">
                </div>
                <div class="form-group">
                    <label for="longitude">خط الطول:</label>
                    <input type="number" id="longitude" name="longitude" value="{{ old('longitude') }}" required step="any" min="-180" max="180">
                </div>
            </div>
            <button type="button" id="locate-btn" class="btn-secondary">📍 استخدام موقعي الحالي (من داخل الصيدلية)</button>
            <div class="form-row">
                <div class="form-group">
                    <label for="name">اسم الصيدلي المسؤول:</label>
                    <input type="text" id="name" name="name" value="{{ old('name') }}" required>
                </div>
                <div class="form-group">
                    <label for="phone">رقم الهاتف:</label>
                    <input type="tel" id="phone" name="phone" value="{{ old('phone') }}" required>
                </div>
            </div>
            <div class="form-group">
                <label for="email">البريد الإلكتروني:</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="form-row">
                <div class="form-group">
                    <label for="password">كلمة المرور:</label>
                    <input type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                </div>
                <div class="form-group">
                    <label for="password_confirmation">تأكيد كلمة المرور:</label>
                    <input type="password" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn-submit">إرسال طلب التسجيل</button>
        </form>

        <a href="{{ route('login') }}" class="switch-link">لديك حساب؟ سجّل الدخول</a>
    </div>

    <script>
        const locateBtn = document.getElementById('locate-btn');
        const locateFailed = () => { locateBtn.textContent = '⚠️ تعذر تحديد الموقع، يرجى إدخال الإحداثيات يدوياً'; };
        locateBtn.addEventListener('click', () => {
            if (!navigator.geolocation) return locateFailed();
            locateBtn.textContent = 'جارٍ تحديد الموقع...';
            navigator.geolocation.getCurrentPosition((pos) => {
                document.getElementById('latitude').value = pos.coords.latitude.toFixed(6);
                document.getElementById('longitude').value = pos.coords.longitude.toFixed(6);
                locateBtn.textContent = '✅ تم تحديد الموقع';
            }, locateFailed, { enableHighAccuracy: true, timeout: 10000 });
        });
    </script>
</body>
</html>
