# 🎯 العرض التقديمي الشامل لمشروع مقرر فلاتر (الجانب العملي)
## تطبيق PharmaConnect للهواتف الذكية — جامعة إب
**إعداد الفريق الطلابي:** يعقوب المهاجري، سليمان العربي، مالك جبران  
**إشراف أستاذ المقرر:** م. سليمان الشوصي  
*كلية الحاسبات والعلوم التطبيقية — قسم علوم الحاسوب وتقنية المعلومات — 2026 م*

---

## 📑 فهرس شرائح العرض التقديمي (15 شريحة تفصيلية مع الأكواد ومفردات المحاضرات)

| الشريحة | موضوع الشريحة ومفردات المقرر | أدوات وودجات فلاتر المشروحة | الكود البرمجي المرفق |
| :---: | :--- | :--- | :--- |
| **01** | **الغلاف الأكاديمي والتعريف بالمشروع** | الهوية، جامعة إب، الفريق، والمشرف | - |
| **02** | **المحاضرة 1: المعمارية ونقطة الانطلاق** | main(), 
unApp(), MaterialApp, pubspec.yaml | main.dart |
| **03** | **المحاضرة 2: أساسيات Dart والأنواع الصارمة** | Type Safety, Null Safety ?, late, 
equired | MedicineModel |
| **04** | **المحاضرة 3: البرمجة الكائنية OOP والنماذج** | Classes, romMap, 	oMap, romJson, 	oJson | SavedMedicineModel |
| **05** | **المحاضرة 4: المفاهيم المتقدمة (Mixins & Enums)** | ValidationMixin, ReservationStatus, AppException | ValidationMixin |
| **06** | **المحاضرة 5: الودجات الأساسية وإدارة الحالة** | Stateless vs Stateful, initState, dispose, setState | MedicineSearchScreen |
| **07** | **المحاضرة 6: الكروت والقوائم التفاعلية** | Card, ListView.builder, ElevatedButton, Grid | MedicineCardWidget |
| **08** | **المحاضرة 7: الهيكل الأساسي والـ App Drawer** | Scaffold, AppBar, AppDrawerWidget, Themes | AppDrawerWidget |
| **09** | **المحاضرة 8: البرمجة غير المتزامنة والشبكة** | Future, sync/await, http, FutureBuilder, Sanctum | FutureBuilder API |
| **10** | **المحاضرة 9: قواعد البيانات المحلية SQFlite** | sqflite, Singleton DatabaseHelper, CRUD, Dialog | DatabaseHelper |
| **11** | **المحاضرة 10: عناصر الاختيار والتصفية** | DropdownButton, Radio, Checkbox, Switch | MedicineFilterCard |
| **12** | **ميزة إضافية: محرك مؤقت الحجز الذكي TTL** | Timer.periodic(1s), LinearProgressIndicator, Polling | ReservationTimer |
| **13** | **ميزة إضافية: نظام التصميم والثيمات** | ThemeData, Medical Emerald, Light & Dark Mode | AppTheme |
| **14** | **ميزة إضافية: بوابة ربط الصيدليات B2B** | DefaultTabController, TabBar, TabBarView | PharmacyApiScreen |
| **15** | **الجودة والاختبارات الآلية والخاتمة** | lutter test (100%), lutter analyze, APK | LocalDBTest |

---

### تفاصيل الشرائح والأكواد متاحة بصيغتين تنفيذيتين:
1. **عرض الويب التفاعلي الحديث:** [docs/presentation.html](presentation.html) — يدعم مفاتيح الأسهم والشاشة الكاملة ونصوص الإلقاء (S).
2. **عرض البوربوينت الرسمي:** [docs/PharmaConnect_Defense_Presentation.pptx](PharmaConnect_Defense_Presentation.pptx) — شرائح ملونة كاملة مجهزة للمناقشة.
