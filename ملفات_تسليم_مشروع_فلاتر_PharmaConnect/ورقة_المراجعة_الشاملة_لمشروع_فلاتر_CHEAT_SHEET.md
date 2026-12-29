# ⚡ ورقة المراجعة الشاملة والمكثفة لمشروع PharmaConnect (Master Cheat Sheet)
## الدليل الأكاديمي والتقني الشامل أمام لجنة المناقشة — مقرر فلاتر (الجانب العملي) ومقرر خادم وعميل
### جامعة إب — كلية الحاسبات والعلوم التطبيقية — قسم علوم الحاسوب وتقنية المعلومات
* **إعداد الفريق الطلابي:** يعقوب المهاجري | سليمان العربي | مالك جبران
* **إشراف أستاذ المقرر:** م. سليمان الشوصي
* **العام الجامعي:** 2025 / 2026 م

---

## 📑 فهرس محتويات الدليل السريع:
1. [ملخص المشروع في 30 ثانية (Elevator Pitch)](#section-1)
2. [مصفوفة الأرقام والمقاييس الهندسية الحاسمة](#section-2)
3. [خريطة ملفات الكود المصدري أين يقع كل شيء؟ (File Locator)](#section-3)
4. [مفردات مقرر فلاتر العملي (محاضرات 1 إلى 10 مع الأكواد الحية)](#section-4)
5. [بنية الخادم المركزي وقواعد البيانات الموزعة (Laravel & 3NF)](#section-5)
6. [مصفوفة واجهات المشروع الـ 20 كاملة (15 هاتف + 5 ويب)](#section-6)
7. [مصفوفة مسارات واجهات برمجة التطبيقات (REST API Endpoints)](#section-7)
8. [أهم 15 سؤال فخ في المناقشة مع إجابات البرق النموذجية](#section-8)
9. [أوامر التيرمينال وحسابات التجربة السريعة](#section-9)
10. [خطة العرض الحي والتنقل في 3 دقائق أمام المشرف](#section-10)

---

<a name="section-1"></a>
## ⏱️ 1. ملخص المشروع في 30 ثانية (Elevator Pitch)
> **"نظام فارما-كونكت (PharmaConnect) هو منظومة متقدمة بنمط خادم وعميل (Client-Server Architecture) تربط تطبيق هاتف ذكي هجين (Flutter) بخادم مركزي قوي (Laravel 11) وبوابات ويب للصيادلة مع واجهات تكامل B2B للأنظمة المحاسبية. يحل النظام معضلة البحث العشوائي عن الأدوية الحيوية والشحيحة في الصيدليات عبر استعلام جغرافي دقيق بالمسافات (Haversine)، مع إمكانية الحجز المؤقت الفوري للدواء لمدة 30 دقيقة بتذكرة رقمية ذكية مشفرة، وحماية مطلقة للمخزون من البيع المزدوج باستخدام القفل التشاؤمي (Pessimistic Concurrency Locking) مع دعم كامل للعمل أوفلاين بقاعدة بيانات SQLite محلية."**

---

<a name="section-2"></a>
## 📊 2. مصفوفة الأرقام والمقاييس الهندسية الحاسمة
| المقياس التقني | القيمة في المشروع | دلالته الهندسية أمام الأستاذ واللجنة |
| :--- | :---: | :--- |
| **النمط المعماري** | 3-Tier Distributed System | عزل طبقة العرض (Flutter/Blade) عن منطق الأعمال (Services) وقواعد البيانات. |
| **إجمالي الواجهات التطبيقية** | 20 واجهة موثقة بالكامل | 15 واجهة لتطبيق الهاتف (Flutter) + 5 واجهات لبوابة الويب (Laravel Blade). |
| **محاضرات فلاتر المغطاة** | 10 محاضرات كاملة (100%) | تطبيق عملي لكافة مفردات المقرر من الأساسيات إلى SQFlite وعناصر الاختيار. |
| **جداول قاعدة البيانات** | 7 جداول بالشكل المعياري (3NF) | انعدام التكرار التام، تكامل مرجعي بروابط المفاتيح الخارجية، وحفظ سلامة البيانات. |
| **مهلة الحجز المؤقت (TTL)** | 30 دقيقة (Countdown) | موازنة عادلة بين حق المريض في الوصول وحق الصيدلي في تصريف الدواء. |
| **خوارزمية حساب المسافات** | Haversine Formula | قياس المسافة الكروية بدقة الأمتار بالاعتماد على إحداثيات GPS (Lat/Lng). |
| **منع التزامن والبيع المزدوج** | lockForUpdate() + Transaction | معالجة ذرية للمخزون ومنع الـ Race Condition بنسبة أخطاء 0.00%. |
| **حجم تطبيق الأندرويد (APK)** | 54.6 ميجابايت جاهز للتثبيت | تطبيق مجمع ومعتمد بأحدث حزم Android SDK ليعمل على كافة الهواتف. |
| **نسبة اجتياز الاختبارات** | 100% نجاح مؤتمت | اجتياز 10 اختبارات وحدة وواجهات بفلاتر، و12 اختبار تكاملي بالخادم، و 0 أخطاء فحص. |

---

<a name="section-3"></a>
## 🗺️ 3. خريطة ملفات الكود المصدري أين يقع كل شيء؟ (File Locator)
*عندما يطلب منك المشرف فتح ملف أو كود معين، انتقل فوراً للمسارات التالية:*

| الميزة / العنصر البرمجي | المسار الدقيق في المشروع | الدالة أو الكلاس المميز |
| :--- | :--- | :--- |
| **قاعدة البيانات المحلية (SQFlite)** | `frontend/lib/data/local/database_helper.dart` | `DatabaseHelper.instance` وعمليات الـ CRUD |
| **موديل الدواء المحلي (SQLite)** | `frontend/lib/data/models/saved_medicine_model.dart` | دوال `fromMap` و `toMap` |
| **القائمة الجانبية (Custom Drawer)** | `frontend/lib/presentation/widgets/app_drawer_widget.dart` | كلاس `AppDrawerWidget` مع مفتاح الثيم والروابط |
| **بطاقة التصفية (عناصر الاختيار)** | `frontend/lib/presentation/widgets/medicine_filter_card.dart` | `Dropdown`, `Radio`, `Checkbox`, `Switch` |
| **بطاقة الدواء (الكروت والأزرار)** | `frontend/lib/presentation/widgets/medicine_card_widget.dart` | `Card`, `ElevatedButton`, `IconButton` |
| **مؤقت الـ TTL والتذكرة الذكية** | `frontend/lib/presentation/screens/reservation_details_screen.dart` | `Timer.periodic(Duration(seconds: 1))` |
| **نظام الثيمات الفاتح والليلي** | `frontend/lib/core/theme/app_theme.dart` | كلاس `AppTheme` ولوحة ألوان الزمرد |
| **مكسين التحقق والتعدادات** | `frontend/lib/core/utils/validation_mixin.dart` | `mixin ValidationMixin` و `enum ReservationStatus` |
| **خدمة استهلاك الـ REST APIs** | `frontend/lib/core/network/api_service.dart` | كلاس `ApiService` مع توكن Bearer Token |
| **خوارزمية هافرسين لحساب المسافة** | `backend/app/Repositories/Eloquent/EloquentMedicineRepository.php` | دالة `calculateHaversineDistance()` |
| **قفل التزامن والـ Race Condition** | `backend/app/Services/ReservationService.php` | `lockForUpdate()` داخل `DB::transaction` |
| **بوابة ربط الصيدليات (B2B API)** | `backend/app/Http/Controllers/Api/V1/PartnerIntegrationApiController.php` | دوال `syncInventory()` و `fulfill()` |
| **واجهة طلب الـ API Key بفلاتر** | `frontend/lib/presentation/screens/pharmacy_api_screen.dart` | `DefaultTabController` و `TabBarView` |

---

<a name="section-4"></a>
## 📱 4. مفردات مقرر فلاتر العملي (محاضرات 1 إلى 10 مع الأكواد الحية)

### المحاضرة 1: هيكلية فلاتر وتعدد المنصات والتهيئة العامة
* **المفاهيم المطبقة:** معمارية Clean Architecture، ملف `pubspec.yaml`، ودجت الجذر `MaterialApp`، نقطة الانطلاق `main()`.
* **كود المشروع الحي (`lib/main.dart`):**
```dart
void main() async {
  WidgetsFlutterBinding.ensureInitialized();
  await DatabaseHelper.instance.database; // تهيئة SQLite أوفلاين
  runApp(const PharmaConnectApp());
}
```

### المحاضرة 2: أساسيات Dart والأنواع الصارمة و Null Safety
* **المفاهيم المطبقة:** الأنواع الصارمة (`int, double, String, bool, DateTime`)، Sound Null Safety (`?`, `late`, `required`).
* **كود المشروع الحي (`lib/data/models/medicine_model.dart`):**
```dart
class MedicineModel {
  final int id;
  final String tradeName;
  final double price;
  final int availableQuantity;
  final String? imageUrl; // حقل اختياري يقبل null بأمان

  MedicineModel({
    required this.id,
    required this.tradeName,
    required this.price,
    required this.availableQuantity,
    this.imageUrl,
  });
}
```

### المحاضرة 3: البرمجة كائنية التوجه OOP ونمذجة البيانات
* **المفاهيم المطبقة:** المشيدات المسماة، Factory Constructors، دوال التحويل المزدوجة `fromMap` و `toMap` لقاعدة SQLite ودوال `fromJson` و `toJson` للـ APIs.
* **كود المشروع الحي (`lib/data/models/saved_medicine_model.dart`):**
```dart
factory SavedMedicineModel.fromMap(Map<String, dynamic> map) {
  return SavedMedicineModel(
    id: map['id'] as int?,
    name: map['name'] as String,
    price: (map['price'] as num).toDouble(),
    pharmacyName: map['pharmacy_name'] as String,
    savedAt: map['saved_at'] as String,
  );
}
Map<String, dynamic> toMap() => {
  'id': id, 'name': name, 'price': price,
  'pharmacy_name': pharmacyName, 'saved_at': savedAt,
};
```

### المحاضرة 4: المفاهيم المتقدمة: المكسينات، التعدادات، والاستثناءات
* **المفاهيم المطبقة:** مكسين التحقق `ValidationMixin` بالـ Regex، تعدادات الحالات `ReservationStatus`، وكلاسات الاستثناءات المخصصة `AppException`.
* **كود المشروع الحي (`lib/core/utils/validation_mixin.dart`):**
```dart
mixin ValidationMixin {
  String? validateEmail(String? val) {
    if (val == null || val.trim().isEmpty) return 'يرجى إدخال البريد';
    if (!RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(val)) {
      return 'صيغة البريد الإلكتروني غير صالحة';
    }
    return null;
  }
}
enum ReservationStatus { pending, confirmed, cancelled, expired }
```

### المحاضرة 5: الودجات الأساسية ودورة الحياة وإدارة الحالة
* **المفاهيم المطبقة:** الفرق بين `Stateless` و `Stateful`، دورة الحياة (`initState`, `dispose`) لمنع تسريب الذاكرة، والتحديث اللحظي بـ `setState()`.
* **كود المشروع الحي:**
```dart
@override
void initState() {
  super.initState();
  _searchController = TextEditingController();
}
@override
void dispose() {
  _searchController.dispose(); // تحرير الذاكرة ومنع تسريب الموارد
  super.dispose();
}
void updateResults() => setState(() => _isLoading = false);
```

### المحاضرة 6: الكروت والقوائم التفاعلية والوسائط
* **المفاهيم المطبقة:** بطاقة الدواء `MedicineCardWidget` عبر `Card`، القوائم المعزولة `ListView.builder`، الشبكات `GridView.builder`، وأزرار `ElevatedButton` و `IconButton`.
* **كود المشروع الحي (`lib/presentation/widgets/medicine_card_widget.dart`):**
```dart
Card(
  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
  elevation: 2,
  child: ListTile(
    title: Text(med.tradeName, style: const TextStyle(fontWeight: FontWeight.bold)),
    subtitle: Text('${med.price} ر.ي — ${med.pharmacyName}'),
    trailing: ElevatedButton(
      onPressed: med.isInStock ? () => reserve(med) : null,
      child: const Text('حجز فوري'),
    ),
  ),
)
```

### المحاضرة 7: الهيكل الأساسي والتنقل والـ Drawer
* **المفاهيم المطبقة:** هيكل `Scaffold`، شريط `AppBar`، والقائمة الجانبية المخصصة `AppDrawerWidget` بكامل عناصرها: ترويسة المستخدم، عداد الحجوزات، مفتاح الثيم، والروابط.
* **كود المشروع الحي (`lib/presentation/widgets/app_drawer_widget.dart`):**
```dart
Drawer(
  child: ListView(
    children: [
      UserAccountsDrawerHeader(
        accountName: const Text('خالد علي (مريض موثق)'),
        accountEmail: const Text('patient@pharmaconnect.ye'),
        currentAccountPicture: const CircleAvatar(child: Icon(Icons.person)),
      ),
      ListTile(
        leading: const Icon(Icons.bookmark),
        title: const Text('أدويتي المحفوظة (أوفلاين)'),
        trailing: const Chip(label: Text('SQLite')),
        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const SavedMedicinesScreen())),
      ),
      SwitchListTile(
        secondary: const Icon(Icons.dark_mode),
        title: const Text('الوضع الليلي'),
        value: Theme.of(context).brightness == Brightness.dark,
        onChanged: (val) => toggleTheme(val),
      ),
    ],
  ),
)
```

### المحاضرة 8: البرمجة غير المتزامنة والاتصال بالشبكة
* **المفاهيم المطبقة:** البرمجة بـ `Future` و `async/await`، استهلاك مسارات REST API بمكتبة `http`، وودجت `FutureBuilder` مع توكن Sanctum Bearer Token.
* **كود المشروع الحي:**
```dart
FutureBuilder<List<MedicineModel>>(
  future: ApiService.searchMedicines(query),
  builder: (context, snapshot) {
    if (snapshot.connectionState == ConnectionState.waiting) {
      return const Center(child: CircularProgressIndicator());
    }
    if (snapshot.hasError) return Text('خطأ: ${snapshot.error}');
    return ListView.builder(
      itemCount: snapshot.data!.length,
      itemBuilder: (ctx, i) => MedicineCardWidget(medicine: snapshot.data![i]),
    );
  },
)
```

### المحاضرة 9: قواعد البيانات المحلية أوفلاين مع SQFlite
* **المفاهيم المطبقة:** حزمة `sqflite` بنمط المفرد Singleton في كلاس `DatabaseHelper`، إنشاء الجداول، وعمليات الـ CRUD الأربع كاملة، وحوار الإضافة `SavedMedicineDialog`.
* **كود المشروع الحي (`lib/data/local/database_helper.dart`):**
```dart
class DatabaseHelper {
  static final DatabaseHelper instance = DatabaseHelper._init();
  static Database? _database;
  DatabaseHelper._init();

  Future<int> insert(SavedMedicineModel med) async {
    final db = await instance.database;
    return await db.insert('saved_medicines', med.toMap());
  }
  Future<List<SavedMedicineModel>> getAll() async {
    final db = await instance.database;
    final res = await db.query('saved_medicines', orderBy: 'id DESC');
    return res.map((m) => SavedMedicineModel.fromMap(m)).toList();
  }
  Future<int> delete(int id) async {
    final db = await instance.database;
    return await db.delete('saved_medicines', where: 'id = ?', whereArgs: [id]);
  }
}
```

### المحاضرة 10: عناصر الاختيار والتحكم بالقوائم والتصفية
* **المفاهيم المطبقة:** بطاقة التصفية `MedicineFilterCard` المجمعة لكافة أدوات الإدخال: `DropdownButtonFormField`, `RadioListTile`, `CheckboxListTile`, `SwitchListTile`.
* **كود المشروع الحي (`lib/presentation/widgets/medicine_filter_card.dart`):**
```dart
// 1. القائمة المنسدلة
DropdownButtonFormField<String>(
  value: selectedDistrict,
  items: districts.map((d) => DropdownMenuItem(value: d, child: Text(d))).toList(),
  onChanged: (val) => setState(() => selectedDistrict = val),
),
// 2. أزرار الراديو للترتيب
RadioListTile<SortOption>(
  title: const Text('الأرخص سعراً أولاً'),
  value: SortOption.priceAsc,
  groupValue: sort,
  onChanged: (val) => setState(() => sort = val!),
),
// 3. مربع الاختيار للوصفات
CheckboxListTile(
  title: const Text('أدوية بدون وصفة (OTC)'),
  value: otcOnly,
  onChanged: (val) => setState(() => otcOnly = val!),
),
// 4. مفتاح الصيدليات المفتوحة
SwitchListTile(
  title: const Text('صيدليات مفتوحة الآن'),
  value: openOnly,
  onChanged: (val) => setState(() => openOnly = val),
)
```

---

<a name="section-5"></a>
## 🗄️ 5. بنية الخادم المركزي وقواعد البيانات الموزعة (Laravel & 3NF)
### مخطط الكيانات والعلاقات (3NF Schema):
```text
[users] ──(1:1)──> [pharmacies] ──(1:M)──> [pharmacy_medicines] <──(M:1)── [medicines] <──(M:1)── [categories]
                          │                         │
                        (1:M)                     (1:M)
                          ▼                         ▼
                    [reservations] ──(1:M)──> [reservation_items]
```
* **جدول `users`:** الحسابات والمصادقة (مرضى، صيادلة، مشرف عام).
* **جدول `pharmacies`:** بيانات الصيدليات، إحداثيات GPS (خط الطول ودائرة العرض)، ورقم الهاتف والترخيص.
* **جدول `medicines`:** الدليل الدوائي المركزي الموحد (الاسم التجاري والعلمي، العيار، والباركود).
* **جدول `pharmacy_medicines`:** حلقة الوصل المحاسبية (مخزون الصيدلية الخاص، السعر بالريال اليمني، والكمية المتوفرة).
* **جدول `reservations`:** تذاكر الحجز اللحظية، رمز الحجز المشفر، حالة الحجز، وتاريخ انتهاء الصلاحية `expires_at`.
* **جدول `reservation_items`:** تفاصيل الأصناف المحجوزة في كل تذكرة والكميات والأسعار المعتمدة.

---

<a name="section-6"></a>
## 🖼️ 6. مصفوفة واجهات المشروع الـ 20 كاملة (15 هاتف + 5 ويب)

### أولاً: واجهات تطبيق الهاتف المحمول (Flutter Client - 15 واجهة):
1. **واجهة تسجيل الدخول (Login Screen):** `lib/presentation/screens/login_screen.dart` — مصادقة Sanctum وتجربة سريعة وزر ضيف.
2. **واجهة إنشاء حساب جديد (Register Screen):** `lib/presentation/screens/register_screen.dart` — تسجيل مريض جديد بالتحقق من الحقول.
3. **واجهة البحث والاستكشاف:** `lib/presentation/screens/home_search_screen.dart` — شريط بحث فوري وخريطة تفاعلية بدون مفتاح.
4. **واجهة نتائج البحث بالوفرة والمسافة:** استعراض بطاقات الأدوية والمسافة بالكيلومتر والسعر والكميات.
5. **شاشة تطبيق الوضع الليلي (Dark Theme):** استعراض التباين العالي للقراءة الليلية والوصولية.
6. **بطاقة التصفية المتقدمة (Filter Card):** تطبيق عناصر المحاضرة 10 (Dropdown, Radio, Checkbox, Switch).
7. **واجهة تفاصيل الدواء والصيدلية:** استعراض الخريطة الحقيقية لموقع الصيدلية وأوقات الدوام.
8. **نافذة تأكيد الحجز الفوري:** حوار تأكيد الكمية والاسم وتوليد تذكرة الـ 30 دقيقة.
9. **واجهة التذكرة الذكية المؤقتة (Live Pass):** مؤقت العد التنازلي الحي (TTL) ورمز الباركود والاستطلاع الخلفي.
10. **واجهة سجل الحجوزات السابقة:** استعراض الحجوزات المكتملة وقيد الانتظار والملغاة.
11. **حوار إضافة دواء في SQLite أوفلاين:** `SavedMedicineDialog` مع التحقق من صحة الاسم والسعر.
12. **واجهة الأدوية المحفوظة محلياً (SQLite Screen):** استعراض وإدارة الأدوية المخزنة بذاكرة الهاتف بدون إنترنت.
13. **واجهة القائمة الجانبية (Custom AppDrawer):** استعراض ترويسة العميل، عداد التذاكر، ومفتاح الثيم.
14. **واجهة الملف الشخصي والإعدادات:** إدارة بيانات المريض ورقم الهاتف وإحصائيات الحجوزات.
15. **بوابة ربط الصيدليات (B2B API Key Screen):** نموذج طلب المفتاح السري، دليل الربط، والـ Endpoints.

### ثانياً: واجهات منصة وبوابة الويب (Laravel Blade Portal - 5 واجهات):
16. **بوابة تسجيل الدخول المركزية:** `resources/views/auth/login.blade.php` — دخول المشرف العام والصيادلة.
17. **لوحة التحكم والإدارة المركزية:** استعراض الإحصائيات العامة ومفتاح الربط B2B API ومسار المزامنة.
18. **واجهة إدارة المخزون الدوائي والتسعير:** جدول تفاعلي لتعديل الأسعار والكميات وحفظها فورياً.
19. **شاشة الحجوزات الواردة والتحديث التلقائي:** استقبال طلبات المرضى بمؤقت TTL وزر تأكيد التسليم الأخضر.
20. **شاشة تأكيد الصرف وإتمام المعاملة:** رسالة النجاح الخضراء وتحول حالة الحجز إلى "مكتمل".

---

<a name="section-7"></a>
## 📡 7. مصفوفة مسارات واجهات برمجة التطبيقات (REST API Endpoints)
| Method | المسار البرمجي (Endpoint) | Headers المطلوبة | Body أو المعاملات | الوظيفة البرمجية |
| :---: | :--- | :--- | :--- | :--- |
| **GET** | `/api/v1/medicines/search` | `Accept: application/json` | `?q=...&lat=...&lng=...` | البحث الجغرافي اللحظي وترتيب الأقرب |
| **POST** | `/api/v1/auth/login` | `Content-Type: application/json` | `{"email": "...", "password": "..."}` | تسجيل الدخول وإصدار توكن Sanctum |
| **POST** | `/api/v1/auth/register` | `Content-Type: application/json` | `{"name": "...", "email": "...", ...}` | إنشاء حساب جديد وتوليد توكن |
| **POST** | `/api/v1/reservations` | `Bearer Token` | `{"pharmacy_medicine_id": 1, ...}` | حجز دواء بقفل التزامن والـ TTL |
| **GET** | `/api/v1/reservations/my` | `Bearer Token` | لا يوجد | استرجاع كافة حجوزات المريض المسجل |
| **GET** | `/api/v1/reservations/{code}` | `Accept: application/json` | `codeOrId` في الرابط | الاستعلام عن تذكرة وتحديث حالتها |
| **POST** | `/api/v1/reservations/{id}/cancel` | `Bearer Token` أو رمز الحجز للزائر | معرف الحجز في الرابط و `reservation_code` | إلغاء الحجز وإعادة الكميات للمخزون |
| **POST** | `/api/v1/partner/inventory/sync` | `X-Api-Key: pck_...` | `{"items": [{"medicine_id": 1, ...}]}` | مزامنة جماعية لمخزون الصيدلية (B2B) |
| **POST** | `/api/v1/partner/inventory/update-item` | `X-Api-Key: pck_...` | `{"medicine_id": 1, "quantity": 10}` | تحديث فوري لصنف واحد من الكاشير |
| **POST** | `/api/v1/partner/reservations/{id}/fulfill` | `X-Api-Key: pck_...` | معرف الحجز في الرابط | تأكيد تسليم الدواء بماسح الباركود |

---

<a name="section-8"></a>
## 💬 8. أهم 15 سؤال فخ في المناقشة مع إجابات البرق النموذجية

### س1: ما هو نمط التصميم المتبع في تطبيق فلاتر وكيف نظمت الكود؟
* **إجابة البرق:** "طبقنا معمارية **Clean Architecture**؛ فصلنا التطبيق إلى 3 طبقات رئيسية: طبقة `core` للخدمات العامة والثيمات والمكسينات، وطبقة `data` لنماذج البيانات (Models) وقاعدة SQLite المحلية، وطبقة `presentation` للشاشات والودجات، مما يضمن مبدأ المسؤولية الواحدة (Single Responsibility)."

### س2: لماذا استخدمتم كلاس DatabaseHelper بنمط Singleton في فلاتر؟
* **إجابة البرق:** "نمط المفرد (**Singleton Pattern**) يضمن وجود نسخة اتصال واحدة فقط بقاعدة بيانات SQLite طوال دورة حياة التطبيق، مما يمنع تعارض عمليات القراءة والكتابة (Database Locks) ويحسن استهلاك الذاكرة والمعالج."

### س3: ما الفرق بين دوال fromMap و toMap ودوال fromJson و toJson؟
* **إجابة البرق:** "دوال `fromMap` و `toMap` مخصصة للتعامل مع قاعدة البيانات المحلية **SQLite** التي تستقبل وتعيد مصفوفات `Map<String, dynamic>`. بينما دوال `fromJson` و `toJson` مخصصة لتبادل البيانات عبر شبكة الإنترنت مع خادم **Laravel REST API** بصيغة سلاسل JSON المشفرة."

### س4: كيف تحمي واجهات فلاتر من تسريب الذاكرة (Memory Leaks)؟
* **إجابة البرق:** "نلتزم بدورة حياة ودجات StatefulWidget بدقة؛ حيث نقوم بتحرير وإلغاء كافة وحدات التحكم `TextEditingController` ومؤقتات `Timer.periodic` داخل ميثود `dispose()` فور مغادرة المستخدم للشاشة."

### س5: كيف تم تطبيق المحاضرة 10 الخاصة بعناصر الاختيار في المشروع؟
* **إجابة البرق:** "أنشأنا ودجت متكامل `MedicineFilterCard` يدمج القوائم المنسدلة `DropdownButtonFormField` لاختيار المنطقة، وأزرار الراديو `RadioListTile` لفرز الأسعار، ومربعات `CheckboxListTile` لتصفية أدوية الوصفة الطبية، ومفتاح `SwitchListTile` للصيدليات المناوبة."

### س6: ما هو الـ Race Condition وكيف منعتموه عند حجز آخر علبة دواء؟
* **إجابة البرق:** "استخدمنا القفل التشاؤمي `lockForUpdate()` داخل معاملة ذرية `DB::transaction()` في الخادم. محرك قاعدة البيانات يقفل صف الدواء حصرياً؛ فيدخل الطلب الأول ويحجز العلبة، والطلب الثاني الذي وصل في نفس الجزء من الثانية يُرفض فورياً بكود 422 لنفاد الكمية."

### س7: ما فائدة الـ TTL (مهلة الـ 30 دقيقة) وكيف تدار برمجياً؟
* **إجابة البرق:** "الـ TTL (Time-To-Live) هو مؤقت حجز عادل يمنع احتكار الأدوية الحيوية. في فلاتر يعمل مؤقت `Timer.periodic` تنازلي يظهر للمريض. وفي الخادم يفحص مجدول النظام الحجوزات المعلقة، وإذا انقضت المهلة دون استلام تُعاد الكمية المحجوزة فورياً للمخزون العام."

### س8: كيف تم احتساب المسافات بين المريض والصيدليات؟
* **إجابة البرق:** "عبر **خوارزمية هافرسين (Haversine Formula)** في طبقة المستودعات بالخادم، حيث تقيس المسافة الكروية بدقة الأمتار على سطح الأرض بالاعتماد على إحداثيات خطوط الطول ودوائر العرض (GPS)."

### س9: كيف يعمل التطبيق في وضع عدم الاتصال (Offline Mode)؟
* **إجابة البرق:** "بفضل بنية **Offline-First**، يتيح التطبيق عبر حزمة `sqflite` تصفح وإضافة وتعديل وحذف الأدوية المفضلة بذاكرة الهاتف المحلية مع توفير مؤشر تنبيه مرئي يوضح العمل دون اتصال."

### س10: ما هي المكسينات (Mixins) وكيف استفدتم منها في فلاتر؟
* **إجابة البرق:** "المكسين هو نمط لإعادة استخدام الدوال دون وراثة متعددة؛ شيدنا `ValidationMixin` ودمجناه في شاشات تسجيل الدخول والربط البرمجي لفحص صحة البريد والهاتف بعبارات التعبير القياسي Regex."

### س11: لماذا لم تستخدموا Google Maps واستبدلتموها بـ OpenStreetMap؟
* **إجابة البرق:** "تجنباً لمتطلبات بطاقات الدفع البنكية ومفاتيح الـ API التجارية التي قد تنتهي صلاحيتها فجأة أثناء التشغيل؛ لذا بنينا ويدجت تعتمد على مربعات OpenStreetMap و CartoDB المجانية الموثوقة 100% عبر بروتوكول HTTP."

### س12: ما الفرق بين StatelessWidget و StatefulWidget؟
* **إجابة البرق:** "ودجت `StatelessWidget` لا تملك حالة متغيرة ويتم بناؤها مرة واحدة (مثل بطاقة عرض نصية)، بينما ودجت `StatefulWidget` تملك كائن حالة `State` يعاد بناؤه تفاعلياً بواسطة `setState()` استجابة لمدخلات المستخدم أو وصول بيانات الشبكة."

### س13: كيف تتكامل أنظمة الصيدليات المحاسبية الخارجية مع نظامكم؟
* **إجابة البرق:** "عبر بوابة **B2B Partner API**؛ حيث يرسل نظام الصيدلية طلب `POST /api/v1/partner/inventory/sync` بمفتاح الصيدلية السري (`X-Api-Key`) لتحديث الكميات والأسعار آلياً دون الحاجة لتدخل الصيدلي يدوياً."

### س14: كيف تم تطبيق الثيم الليلي (Dark Mode) في فلاتر؟
* **إجابة البرق:** "عبر كلاس `AppTheme` الذي يعرف `ThemeData.light()` و `ThemeData.dark()` بألوان الزمرد والكحلي الطبي، مع مفتاح تبديل في القائمة الجانبية يستدعي تغيير النمط بسلاسة لحظية."

### س15: كيف تأكدتم من خلو الكود من الأخطاء والعيوب البرمجية؟
* **إجابة البرق:** "أخضعنا الكود لأدوات الفحص المؤتمتة الصارمة: `flutter analyze` بصفر أخطاء وصفر تحذيرات، واجتياز اختبارات `flutter test` بنسبة 100%، وتنسيق كود الخادم بأداة `Laravel Pint` واجتياز كافة اختبارات التكامل."

---

<a name="section-9"></a>
## 💻 9. أوامر التيرمينال وحسابات التجربة السريعة

### أوامر الفحص والتشغيل المباشرة:
```bash
# 1. تشغيل سيرفر الـ API المركزي (Laravel)
cd backend
php artisan serve

# 2. تشغيل تطبيق الهاتف (Flutter) على الويندوز أو المحاكي
cd frontend
flutter run

# 3. فحص كود فلاتر والتأكد من خلوه من الأخطاء (0 issues)
flutter analyze

# 4. تشغيل اختبارات فلاتر المؤتمتة (100% Pass)
flutter test
```

### حسابات الدخول التجريبية الجاهزة للفحص الفوري:
| الدور | البريد الإلكتروني | كلمة المرور | ملاحظات الاستخدام |
| :--- | :--- | :--- | :--- |
| **المريض (Flutter Client)** | `patient@pharmaconnect.ye` | `password123` | يتوفر زر "تجربة سريعة" بالواجهة للدخول الفوري بنقرة واحدة |
| **مشرف النظام (Web Portal)** | `admin@pharmaconnect.ye` | `password123` | لوحة التحكم المركزية وإدارة مفاتيح الـ B2B API |
| **صيدلية الشفاء (Web Portal)** | `shifa@pharmaconnect.ye` | `password123` | استعراض المخزون وتأكيد الحجوزات الواردة |
| **صيدلية الأمل (Web Portal)** | `amal@pharmaconnect.ye` | `password123` | تعديل الأسعار والكميات وتحديث الوفرة |

---

<a name="section-10"></a>
## ⏱️ 10. خطة العرض الحي والتنقل في 3 دقائق أمام المشرف
1. **الدقيقة الأولى [00:00 - 01:00]:**
   - افتح تطبيق فلاتر واضغط زر **"تجربة سريعة"** لتسجيل الدخول الفوري.
   - افتح القائمة الجانبية **Drawer**، وأبرز ترويسة المستخدم، واضغط على مفتاح **الوضع الليلي** لإظهار سلاسة الثيم الطبي.
   - ادخل على شاشة **"أدويتي المحفوظة (أوفلاين)"** وأظهر الأدوية المحفوظة محلياً في **SQLite** واضغط زر إضافة دواء لتجربة الحوار.
2. **الدقيقة الثانية [01:00 - 02:00]:**
   - عد للشاشة الرئيسية وابحث عن دواء **Panadol Extra** وافتح بطاقة التصفية المتقدمة لاستعراض عناصر المحاضرة 10 (Dropdown, Radio, Checkbox, Switch).
   - اضغط على بطاقة الدواء، استعرض الخريطة الحقيقية لموقع الصيدلية، ثم اضغط **"تأكيد الحجز الفوري"**.
   - تظهر شاشة **التذكرة الذكية**: أظهر لمشرف المقرر مؤقت العد التنازلي الحي (30 دقيقة) وشريط التقدم اللوني والباركود.
3. **الدقيقة الثالثة [02:00 - 03:00]:**
   - افتح نافذة المتصفح بجانب التطبيق على بوابة الويب (صيدلية الشفاء)، واضغط **"[✓ تأكيد التسليم]"** للحجز.
   - أظهر للمشرف كيف تلتقط شاشة فلاتر التأكيد فورياً في الخلفية وتتحول لشارة النجاح الخضراء المكتملة.
   - افتح التيرمينال ونفذ أمر `flutter test` وأمر `flutter analyze` لإثبات نجاح كافة الاختبارات وخلو الكود من أي تحذيرات بنسبة 100%.
