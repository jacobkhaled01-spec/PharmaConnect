@echo off
chcp 65001 > nul
echo ========================================================
echo   تشغيل تطبيق فلاتر - مشروع PharmaConnect
echo   مقرر فلاتر (الجانب العملي) - جامعة إب
echo ========================================================
cd 02_كود_مشروع_فلاتر_Flutter_Source_Code
echo [1/2] جاري جلب حزم فلاتر...
call flutter pub get
echo [2/2] جاري تشغيل التطبيق...
call flutter run
pause
