# Relocate — Real Estate Web Application (Developer & Maintenance Manual)

الدليل ده مش مجرّد وصف سطحي للمشروع — ده **مرجع تقني وتعليمي كامل** بيشرح كل سطر مهم في مشروع **Relocate** (مبني بـ **PHP 8 + MySQL/MariaDB + Bootstrap 5 + Vanilla JavaScript**)، إزاي الملفات بتتواصل مع بعضها، إزاي الـ Requests بتمشي من المتصفح لحد قاعدة البيانات، وليه كل قرار برمجي اتعمل بالشكل ده.

> **ملاحظة مهمة عن حالة المشروع الحالية:**
> - **Implemented:** التسجيل والدخول، عرض العقارات، البحث والفلترة، صفحة التفاصيل، المفضلة بـ AJAX، الحجوزات بقواعد منع التعارض، صفحة حجوزاتي (`profile.php`)، لوحة تحكم الأدمن (`admin.php` + `admin_actions.php`)، ورفع الصور محلياً في مجلد `image/`.
> - **Removed (تمت إزالتها بناءً على طلبك):** صفحة الخريطة `map.php`، وربط Cloudinary الخارجي، وملفات الـ SQL القديمة.
> - **Legacy / Unused at Runtime:** ملف `import_properties.php` هو سكريبت استيراد قديم مش بيتم استدعاؤه أثناء تشغيل الموقع اليومي.

---

## Part 1: Introduction (مقدمة عن المشروع)

### التطبيق بيعمل إيه؟
**Relocate** هو موقع عقارات (Real Estate) بيسمح للزوار والمستخدمين باستعراض الشقق والفيلات والبيوت (للبيع `For Sale` أو للإيجار `For Rent`)، البحث والفلترة، حفظ العقارات في المفضلة، وحجز معاينة (Tour Booking) مع متابعة حالة الحجز أو إلغائه.

### الأدوار الموجودة في النظام (User Roles)
1. **Visitor (زائر غير مسجل):** يقدر يتصفح الصفحة الرئيسية `index.php`، يبحث في `search.php`، ويشوف تفاصيل أي عقار في `details.php`.
2. **Ordinary User (مستخدم مسجل):** يقدر يعمل كل اللي بيعمله الزائر + يحفظ عقارات في `favorites.php`، يحجز معاينة من `details.php`، ويتابع حجوزاته ويلغيها من `profile.php`.
3. **Single Admin (أدمن وحيد):** الحساب الوحيد المسموح له يدخل لوحة التحكم هو `essamibrahim@fci.bu.edu.eg`. يقدر يضيف/يعدل/يمسح عقارات، يرفع ويدير صورها محلياً، ويوافق أو يرفض طلبات الحجز.

### التقنيات المستخدمة (Tech Stack)
- **Backend:** Plain PHP 8.2 (بدون Frameworks — كود Procedural بسيط وواضح).
- **Database:** MariaDB 10.4 / MySQL (شغال على بورت `3307` باسم `real_estate_db`) باستخدام **PDO**.
- **Frontend:** HTML5, CSS3 (`css/style.css`), Bootstrap 5.3.0, Font Awesome 6.4.0.
- **Client-Side Interactivity:** Vanilla JavaScript (`js/favorites.js` + التحقق من تاريخ الحجز في `details.php`).

---

## Part 2: How the Application Works (إزاي التطبيق بيشتغل ككل)

أي تفاعل في الموقع بيمشي في الدورة دي:

```text
[Browser (HTML / CSS / JS)]
        │
        │  HTTP Request (GET أو POST أو Fetch AJAX)
        ▼
[Apache + PHP File (e.g. search.php / booking.php / admin_actions.php)]
        │
        ├──► includes/auth.php   (التحقق من الـ Session، الصلاحيات، الـ CSRF)
        ├──► config/db.php       (استخدام كائن الاتصال $pdo)
        │
        ▼
[MySQL / MariaDB (real_estate_db)]
        │
        │  بيانات (Rows) أو نتيجة عملية (Insert/Update/Delete)
        ▼
[PHP يجهز الرد]
        ├──► صفحة HTML كاملة (لو طلب عادي)
        ├──► Redirect (Location: ...) بعد POST ناجح
        └──► JSON Response (لو طلب AJAX زي Favorites)
```

### دور كل طبقة:
- **HTML & CSS (`css/style.css`):** بناء الواجهة وتنسيق الكروت والأزرار بألوان الموقع (`#073b3a` و `#16c8b9`).
- **JavaScript (`js/favorites.js`):** تحسين تجربة المستخدم (UX) بدون Reload في المفضلة، والتحقق المبدئي من التاريخ في فورم الحجز (`details.php`). **ممنوع الاعتماد على JS لوحده في الأمان أو البيانات.**
- **PHP:** العقل المدبر على السيرفر — بيتحقق من الـ Session، الصلاحيات، صحة المدخلات، وبيكلم قاعدة البيانات.
- **MySQL:** المخزن الدائم للبيانات والعلاقات والقيود (`UNIQUE`, `FOREIGN KEY`, `ENUM`).

---

## Part 3: Database Connection (الاتصال بقاعدة البيانات)

ملف الاتصال هو [`config/db.php`](file:///c:/xampp/htdocs/project/config/db.php). كل صفحة محتاجة قاعدة بيانات بتعمله `require_once __DIR__ . '/config/db.php';`.

### الكود الفعلي في `config/db.php`:
```php
<?php
date_default_timezone_set('Africa/Cairo');

$host = '127.0.0.1';
$port = '3307';
$dbname = 'real_estate_db';
$charset = 'utf8mb4';
$username = 'root';
$password = '';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection error.');
}
```

### شرح كل جزء مهم:
1. **`date_default_timezone_set('Africa/Cairo')`:** بيظبط التوقيت على القاهرة علشان `date('Y-m-d')` في حجز المواعيد يكون متطابق مع توقيت المستخدم في مصر.
2. **`$dsn` (Data Source Name):** بيحدد نوع القاعدة (`mysql`)، السيرفر (`127.0.0.1`)، البورت (`3307` — بورت MariaDB في XAMPP هنا)، اسم القاعدة (`real_estate_db`)، والترميز (`utf8mb4` علشان يدعم العربي والإيموجي).
3. **`PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`:** لو حصل أي خطأ SQL، PDO بيرمي `PDOException` نقدر نمسكه بـ `try/catch` بدل ما يكشف تفاصيل الخطأ للمستخدم.
4. **`PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`:** لما نعمل `fetch()` أو `fetchAll()` يرجّع Associative Array زي `['title' => '...']` بدل تكرار البيانات بالأرقام والأسماء.
5. **`PDO::ATTR_EMULATE_PREPARES => false`:** بيخلي MySQL نفسه يعمل Prepare للـ Query بشكل حقيقي (حماية أقوى ضد SQL Injection).
6. **`try { $pdo = new PDO(...); } catch`:** لو السيرفر واقع، بيوقف التنفيذ ويرجع كود `500` برسالة آمنة بدون فضح بيانات الاتصال.
7. **إعادة استخدام الاتصال:** لأننا بنستخدم `require_once`, الاتصال بيتفتح مرة واحدة بس في كل Request وبيتخزن في المتغير `$pdo` اللي بتستخدمه كل الصفحات.

### إزاي بننفذ العمليات بـ Prepared Statements؟
- **جلب صف واحد (`SELECT`):**
```php
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
```
- **إضافة سجل (`INSERT`):**
```php
$stmt = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)');
$stmt->execute([$first_name, $last_name, $email, $hash]);
```
- **تعديل (`UPDATE`):**
```php
$stmt = $pdo->prepare("UPDATE bookings SET status = 'cancelled' WHERE id = ? AND user_id = ?");
$stmt->execute([$booking_id, $user_id]);
```
- **حذف (`DELETE`):**
```php
$stmt = $pdo->prepare('DELETE FROM favorites WHERE user_id = ? AND property_id = ?');
$stmt->execute([$user_id, $property_id]);
```
علامة `?` اسمها Placeholder — القيم بتتبعت منفصلة عن نص الـ SQL، فمستحيل أي مدخل من المستخدم يتحول لكود SQL.

---

## Part 4: HTTP Requests: GET and POST

| الميزة | Method | السبب |
|---|---|---|
| البحث والفلترة في `search.php` | `GET` | البيانات في `$_GET` بتظهر في الـ URL، فالمستخدم يقدر يعمل Bookmark أو Share لرابط البحث. |
| فتح تفاصيل عقار `details.php?id=3` | `GET` | قراءة بيانات فقط بدون تعديل في قاعدة البيانات. |
| التبديل بين تبويبات الأدمن `admin.php?tab=bookings` | `GET` | تنقل وقراءة بيانات. |
| تسجيل الدخول `login.php` والتسجيل `signup.php` | `POST` | إرسال كلمات مرور وبيانات حساسة مينفعش تظهر في الـ URL. |
| حجز/إلغاء معاينة `booking.php` | `POST` | عملية بتغير حالة قاعدة البيانات (`INSERT`/`UPDATE`) ومحتاجة CSRF Token. |
| إضافة/تعديل/حذف عقار `admin_actions.php` | `POST` | تعديل بيانات ورفع ملفات عبر `$_FILES` (الـ `GET` لا يدعم رفع ملفات). |
| إضافة/حذف مفضلة `favorites.php` | `POST` | تغيير في قاعدة البيانات (عبر AJAX `fetch` أو Form). |

### نمط PRG (Post → Redirect → Get)
في `booking.php` و `admin_actions.php`: بعد ما السيرفر يخلص الـ `POST` ويحفظ في MySQL، بيعمل `header('Location: ...'); exit;`. ليه؟ علشان لو المستخدم عمل Refresh (`F5`)، المتصفح ميعيدش إرسال الفورم مرة تانية!

---

## Part 5: Authentication and Sessions (التسجيل والدخول والجلسات)

الملفات المسؤولة: [`includes/auth.php`](file:///c:/xampp/htdocs/project/includes/auth.php)، [`signup.php`](file:///c:/xampp/htdocs/project/signup.php)، [`login.php`](file:///c:/xampp/htdocs/project/login.php)، [`logout.php`](file:///c:/xampp/htdocs/project/logout.php).

1. **التسجيل (`signup.php`):**
   - يتحقق من CSRF Token، الحقول الفارغة، صحة الإيميل بـ `filter_var(..., FILTER_VALIDATE_EMAIL)`، وعدم تكرار الإيميل في `users`.
   - بيشفر كلمة المرور بـ `password_hash($password, PASSWORD_DEFAULT)` ويحفظها في `users`.
2. **تسجيل الدخول (`login.php`):**
   - بيجيب `id, password` من `users` بالإيميل.
   - بيتحقق من الباسورد بـ `password_verify($password, $user['password'])`.
   - لو صح: بيعمل `session_regenerate_id(true)` (لمنع Session Fixation) ويحفظ `$_SESSION['user_id'] = $user['id']`.
3. **إزاي التطبيق بيعرف مين المستخدم الحالي؟**
   - في أول `includes/auth.php` بيتعمل `session_start()` مع إعدادات أمان (`cookie_httponly => true`, `cookie_samesite => 'Lax'`, `use_strict_mode => true`).
   - دالة `is_logged_in()` بتشيك على وجود `$_SESSION['user_id']`.
   - دالة `current_user($pdo)` بتقرأ بيانات المستخدم الفعلية من MySQL بالـ `user_id` المخزن في الـ Session (مش بتثق في أي قيم مبعوتة من الفورم).
4. **حماية الصفحات:**
   - أي صفحة للمستخدمين المسجلين بس (زي `profile.php`) بتنادي `require_login()` في أولها، ولو مش مسجل بتحوله لـ `login.php`.
5. **تسجيل الخروج (`logout.php`):**
   - بينادي `session_destroy()` ويحول المستخدم لـ `index.php`.

---

## Part 6: Estate Management (إدارة العقارات والبحث)

- **العرض الرئيسي (`index.php`):** بيعرض العقارات المميزة (`WHERE featured = 1 ORDER BY created_at DESC`).
- **صفحة التفاصيل (`details.php?id=...`):** بتجيب بيانات العقار من `properties`، الصور من `property_images`، المميزات من `property_amenities`، وحالة المفضلة والحجز للمستخدم الحالي.
- **البحث والفلترة (`search.php`):**
  - بتستقبل `search`, `property_type`, `status`, `min_price`, `max_price` من `$_GET`.
  - بتبني مصفوفتين `$where` و `$params` ديناميكياً:
    - النص يبحث في 3 أعمدة: `(title LIKE ? OR location LIKE ? OR city LIKE ?)` مع `'%'.$search.'%'`.
    - الفلاتر التانية بتتضاف للـ `WHERE` لو قيمتها صالحة، وتتجمع بـ `implode(' AND ', $where)`.
    - الترتيب بيكون `ORDER BY featured DESC, created_at DESC`.
- **الإضافة والتعديل والحذف (Admin فقط):** في `admin.php` + `admin_actions.php` (`create_estate`, `update_estate`, `delete_estate`).

---

## Part 7: Local Image Management (رفع وإدارة الصور محلياً)

**النظام لا يستخدم أي خدمة خارجية (تمت إزالة Cloudinary بالكامل).** كل الصور بتتحفظ كملفات داخل مجلد `image/`، وقاعدة البيانات بتخزن **اسم الملف فقط** (مثل `estate_6b1ff2bca3b3f0.40737654.jpg`).

### خطوات رفع الصورة من جهاز الأدمن لحد عرضها:
1. الأدمن يختار صورة أو أكتر من جهازه في فورم `admin.php` اللي فيه `enctype="multipart/form-data"` و `<input type="file" name="images[]" accept=".jpg,.jpeg,.png,.webp" multiple>`.
2. PHP يستقبل الملفات في `$_FILES['images']`، ودالة `normalize_image_files()` ترتبها في مصفوفة بسيطة.
3. دالة `upload_estate_image($file)` في [`includes/image_upload.php`](file:///c:/xampp/htdocs/project/includes/image_upload.php):
   - تتأكد إن `error === UPLOAD_ERR_OK` وإن الملف مرفوع فعلاً بـ `is_uploaded_file()`.
   - تتأكد إن الحجم <= `5 MB`.
   - تستخدم `getimagesize($tmpPath)` لفحص محتوى الصورة الفعلي (مش بس الامتداد أو `$_FILES['type']` اللي ممكن يتزور!) وتقبل فقط `IMAGETYPE_JPEG`, `IMAGETYPE_PNG`, `IMAGETYPE_WEBP`.
   - تستخدم `pathinfo(..., PATHINFO_EXTENSION)` وتتأكد إن الامتداد مطابق للنوع الحقيقي.
   - تولد اسم فريد بـ `uniqid('estate_', true) . '.' . $originalExt` علشان متتمسحش صورة قديمة بنفس الاسم.
   - تنقل الصورة لمجلد `image/` باستخدام `move_uploaded_file($tmpPath, $destination)`.
4. `admin_actions.php` يحفظ اسم الملف في `properties.image_url` (للصورة الرئيسية) وفي جدول `property_images` (لكل الصور مع `is_cover` و `sort_order`).
5. في العرض، دالة `estate_image_path($filename)` بترجع `'image/' . rawurlencode(basename($filename))`، وبتتطبع جوه `<img src="<?php echo e($img); ?>">`. لو العقار معندوش صورة، بتظهر أيقونة Placeholder محلية.

### تعديل وحذف الصور المتعددة:
- في `admin.php?tab=estates&edit_id=...`:
  - الأدمن يقدر يختار **Main** (Radio button `cover_image_id`) لتغيير الصورة الرئيسية (`properties.image_url` و `property_images.is_cover`).
  - يقدر يعلم على **Remove** (`remove_image_ids[]`) لحذف صور معينة بدون ما يمسح باقي الصور.
  - يقدر يرفع صور جديدة تتضاف على الصور الباقية.
- دالة `delete_local_image_if_unused($pdo, $filename)` بتتأكد الأول إن اسم الملف مش مستخدم في أي صف تاني في `properties` أو `property_images` قبل ما تنفذ `@unlink()`.
- **أمان مجلد `image/`:** ملف [`image/.htaccess`](file:///c:/xampp/htdocs/project/image/.htaccess) بيمنع تشغيل أي ملفات `.php` أو سكريبتات جوه مجلد الصور.

---

## Part 8: Favorites Feature — Why JavaScript Instead of PHP Alone?

المفضلة موجودة في [`js/favorites.js`](file:///c:/xampp/htdocs/project/js/favorites.js) و [`favorites.php`](file:///c:/xampp/htdocs/project/favorites.php).

### ليه استخدمنا JavaScript (AJAX / `fetch`) بدل PHP لوحده؟
لو عملنا المفضلة بـ PHP Form عادي فقط، كل مرة المستخدم يدوس على علامة القلب، الصفحة كلها هتعمل Reload ويفقد مكانه في السكرول. باستخدام JavaScript مع `fetch()`:
- التغيير بيحصل فوراً قدام المستخدم (**Optimistic UI Update**) من غير ما الصفحة تحمل من أول وجديد.
- وفي نفس الوقت، **JavaScript لوحده مش كفاية** لأن أي حاجة في المتصفح (زي `localStorage`) بتضيع لو المستخدم فتح من جهاز تاني أو مسح الكاش، ومينفعش نحفظ بيها علاقات المستخدمين بأمان. علشان كده JS بيبعت طلب في الخلفية لـ PHP اللي بيحفظ العلاقة بشكل دائم في MySQL.

### تسلسل تنفيذ المفضلة خطوة بخطوة:
1. عند تحميل الصفحة، PHP بيجيب العقارات المحفوظة للمستخدم في `$favorited` وبيدي الزرار `data-property-id` و `data-favorited="1"` أو `"0"`.
2. المستخدم يدوس على الزرار -> `document.addEventListener('click', ...)` في `js/favorites.js` يلتقط الضغطة.
3. لو `window.Relocate.isLoggedIn` بـ `false` -> JS يظهر Toast فيه رابط لـ `login.php` ويقف.
4. لو مسجل -> يمنع الضغط المتكرر بـ `btn.dataset.loading = '1'`، يغير شكل القلب فوراً (`updateFavoriteButtonUI`)، ويبعت `fetch('favorites.php', { method: 'POST', ... })` مع `csrf_token`, `property_id`, `action` (`add`/`remove`), `ajax=1`.
5. في `favorites.php`: يتحقق من تسجيل الدخول، يتحقق من `verify_csrf_token()`, يتأكد إن العقار موجود في `properties`.
   - لو `add`: ينفذ `INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?, ?)` (الـ Primary Key المركب `(user_id, property_id)` بيمنع التكرار تماماً).
   - لو `remove`: ينفذ `DELETE FROM favorites WHERE user_id = ? AND property_id = ?`.
6. يرجع JSON فيه `success`, `favorited`, `total_favorites`, `message`.
7. JS يستقبل الـ JSON، يحدّث العداد (`updateBadgeCounters`)، ولو المستخدم جوه صفحة `favorites.php` وشال عقار، بيشيل الكارت بـ Animation ولو فضيت الصفحة بيعرض `checkFavoritesEmptyState()`. ولو حصل خطأ من السيرفر، JS بيرجّع شكل الزرار لحالته الأصلية.

---

## Part 9: Booking System (نظام الحجز ومنع التعارض)

الملفات: [`details.php`](file:///c:/xampp/htdocs/project/details.php)، [`booking.php`](file:///c:/xampp/htdocs/project/booking.php)، [`profile.php`](file:///c:/xampp/htdocs/project/profile.php)، [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php).

### حالات الحجز (Statuses)
- `pending` (قيد المراجعة — حجز نشط)
- `approved` (تمت الموافقة — حجز نشط ويخلي العقار `is_available = 0`)
- `rejected` (مرفوض من الأدمن — غير نشط)
- `cancelled` (ملغي من المستخدم — غير نشط)

### قواعد الحجز المطبقة فعلياً (Server-Side + Database-Level):
1. **حجز نشط واحد فقط لكل مستخدم (`One Active Booking Per User`):** المستخدم العادي مينفعش يكون عنده أكتر من حجز `pending` أو `approved` في نفس الوقت على مستوى الموقع كله.
2. **حجز نشط واحد فقط لكل عقار (`One Active Booking Per Estate`):** لو عقار عليه حجز `pending` أو `approved`، أي مستخدم تاني ممنوع يحجزه.
3. **منع التكرار (`No Duplicate Bookings`):** المستخدم مينفعش يحجز نفس العقار مرتين وهو عنده حجز نشط.
4. **حماية التزامن (`Concurrency Integrity`):**
   - في `booking.php`: بيفتح Transaction بـ `$pdo->beginTransaction()`، ويقفل صف المستخدم وصف العقار بـ `SELECT ... FOR UPDATE` قبل ما يتأكد من القواعد ويضيف الحجز.
   - في MySQL (`bookings` table): في عمودين محسوبين (`GENERATED ALWAYS AS ... STORED`) وهما `active_user_id` و `active_property_id` بياخدوا القيمة فقط لو الحالة `pending` أو `approved` (وغير كده `NULL`)، وعليهم `UNIQUE KEY`. ده بيضمن على مستوى قاعدة البيانات نفسها إن مستحيل يحصل تضارب حتى لو اتنين داسوا "حجز" في نفس اللحظة!
5. **إلغاء الحجز (`profile.php` -> `booking.php`):**
   - المستخدم يقدر يلغي حجوزاته هو بس (`WHERE id = ? AND user_id = ? FOR UPDATE`) لو حالتها `pending` أو `approved`.
   - الحالة بتتغير لـ `cancelled` (السجل مش بيتمسح)، ولو كان `approved` بيرجع `properties.is_available = 1`.

---

## Part 10: Admin Dashboard (لوحة تحكم الأدمن)

الملفات: [`admin.php`](file:///c:/xampp/htdocs/project/admin.php) و [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php).

- **التحقق من الأدمن:** في `includes/auth.php`:
  - `define('ADMIN_EMAIL', 'essamibrahim@fci.bu.edu.eg');`
  - دالة `is_admin($pdo)` بتجيب إيميل المستخدم من جدول `users` بالـ `user_id` اللي في الـ Session وتقارنه بـ `ADMIN_EMAIL` باستخدام `hash_equals()`.
  - `require_admin($pdo)` بتمنع أي زائر أو مستخدم عادي (HTTP `403` + Redirect).
- **الإحصائيات:** بتحسب من `properties`, `users`, و `bookings` (`GROUP BY status`): Total Estates, Total Users, Total Bookings, Pending, Approved, Rejected.
- **إدارة العقارات والحجوزات:** إضافة/تعديل/حذف عقار + صور محلية، بحث وفلترة العقارات، بحث وفلترة الحجوزات، وموافقة/رفض الحجوزات الـ `pending`.

### إزاي نضيف أكتر من أدمن في المستقبل؟ (Future Admin Expansion)
حالياً جدول `users` **لا يحتوي** على عمود `role`، والنظام معتمد على إيميل واحد ثابت (`ADMIN_EMAIL`). لو حبيت تخلي فيه أكتر من أدمن مستقبلاً:
1. ضيف عمود في `users`:
   ```sql
   ALTER TABLE users ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user';
   UPDATE users SET role = 'admin' WHERE email = 'essamibrahim@fci.bu.edu.eg';
   ```
2. في `includes/auth.php`: عدّل `current_user()` تجيب `role` في الـ `SELECT`، وعدّل `is_admin($pdo)` ترجع `($user['role'] === 'admin')` بدل مقارنة الإيميل الثابت.
3. **أهم قاعدة أمان:** في `signup.php` متسمحش أبداً بإن عمود `role` يتاخد من `$_POST` — دايماً الديفولت `user` في قاعدة البيانات، وأي ترقية لأدمن تحصل من قاعدة البيانات مباشرة أو من صفحة أدمن محمية بـ `require_admin()`.

---

## Part 11: Database Design (تصميم قاعدة البيانات الفعلي)

تم التحقق من الجداول التالية مباشرة من MySQL (`real_estate_db` على بورت `3307`):

1. **`users`**:
   - `id` (INT, PK, AI), `first_name` (VARCHAR 50), `last_name` (VARCHAR 50), `email` (VARCHAR 100, UNIQUE), `password` (VARCHAR 255), `created_at` (TIMESTAMP).
2. **`properties`**:
   - `id` (INT, PK, AI), `title` (VARCHAR 100), `location` (VARCHAR 100), `city` (VARCHAR 100 NULL), `description` (TEXT NULL), `price` (DECIMAL 10,2), `price_period` (ENUM `'total','monthly'`), `property_type` (VARCHAR 50), `status` (VARCHAR 20), `is_available` (TINYINT 1 DEFAULT 1), `is_furnished` (TINYINT 1 DEFAULT 0), `featured` (TINYINT 1 DEFAULT 0), `source_ref` (VARCHAR 100, UNIQUE), `beds` (INT), `baths` (INT), `sqft` (INT), `area_sqm` (DECIMAL 10,2 NULL), `image_url` (VARCHAR 255 DEFAULT `''`), `virtual_tour_url` (VARCHAR 255 NULL), `agent_source_ref` (VARCHAR 100 NULL), `created_at` (TIMESTAMP), `latitude`/`longitude` (DECIMAL 10,7 NULL).
3. **`property_images`** (1:N مع `properties`):
   - `id` (INT, PK, AI), `property_id` (INT, INDEX), `image_url` (VARCHAR 255), `is_cover` (TINYINT 1), `sort_order` (INT), `created_at` (TIMESTAMP).
4. **`property_amenities`** (1:N مع `properties`):
   - `id` (INT, PK, AI), `property_id` (INT), `amenity` (VARCHAR 100), `UNIQUE(property_id, amenity)`, `created_at`.
5. **`favorites`** (M:N Junction Table بين `users` و `properties`):
   - `user_id` (INT, PK/FK -> `users.id ON DELETE CASCADE`), `property_id` (INT, PK/FK -> `properties.id ON DELETE CASCADE`), `created_at`.
6. **`bookings`** (1:N مع `users` و 1:N مع `properties`):
   - `id` (INT, PK, AI), `user_id` (INT, FK -> `users.id ON DELETE CASCADE`), `property_id` (INT, FK -> `properties.id ON DELETE CASCADE`), `booking_date` (DATE), `message` (TEXT NULL), `status` (ENUM `'pending','approved','rejected','cancelled'`), `created_at`, `updated_at`, `active_user_id` (GENERATED STORED, UNIQUE), `active_property_id` (GENERATED STORED, UNIQUE).

### ترتيب اعتماد الجداول (Dependency Flow):
لازم `users` و `properties` يتنشأوا الأول، وبعدهم `property_images`, `property_amenities`, `favorites`, `bookings` لأنهم بيعتمدوا عليهم بـ `property_id` و `user_id`.

---

## Part 12: JavaScript Functions (دوال الجافاسكربت)

### في `js/favorites.js`:
- **`showToast(messageHtml, autoHideDelay = 4500)`:** بتنشئ/تعرض رسالة Bootstrap Toast في أسفل يمين الشاشة.
- **`updateFavoriteButtonUI(btn, isFavorited)`:** بتغير شكل الأيقونة (`fa-solid` / `fa-regular`)، الكلاس `is-favorited`، والنص (`Saved to Favorites` / `Save to Favorites`).
- **`updateBadgeCounters(count)`:** بتحدث أرقام العداد في `#navFavoritesCount` و `#profileFavoritesCount`.
- **`checkFavoritesEmptyState()`:** لو المستخدم مسح كل الكروت في `favorites.php`، بتعرض رسالة "No favorites saved yet".
- **Click Event Listener (`document.addEventListener('click', ...)`):** بيدير الضغطة، يتأكد من تسجيل الدخول، يبعت `fetch('favorites.php', { method: 'POST' })`، ويعالج الـ JSON أو يرجّع الحالة لو حصل خطأ.

### في `details.php` (Inline Script لفورم الحجز):
- **`getTodayStr()`:** بترجع تاريخ اليوم بصيغة `YYYY-MM-DD`.
- **`validateBookingDate()`:** بتتأكد إن التاريخ غير فاضي، صحيح تقويمياً، ومش قبل تاريخ النهاردة.
- **`showDateError(message)` / `clearDateError()`:** بتظهر أو تخفي كلاس `is-invalid` ورسالة الخطأ `#bookingDateFeedback`.
- **Submit Listener:** بيمنع الـ Double Submission بتعطيل زرار `#bookingSubmitBtn` أثناء الإرسال.

---

## Part 13: PHP Functions (دوال الـ PHP المهمة)

### المصادقة والأمان والصور في `includes/auth.php`:
- `is_logged_in(): bool` — تتأكد إن `$_SESSION['user_id'] > 0`.
- `require_login(): void` — تحول غير المسجلين لـ `login.php`.
- `current_user_id(): ?int` — ترجع `user_id` أو `null`.
- `current_user(PDO $pdo): ?array` — تجيب بيانات المستخدم من `users` (مع Cache في نفس الـ Request).
- `is_admin(?PDO $pdo = null): bool` — تتأكد إن إيميل المستخدم في DB يطابق `ADMIN_EMAIL`.
- `require_admin(PDO $pdo, bool $isJson = false): void` — تمنع غير الأدمن من دخول صفحات وأوامر الإدارة.
- `generate_csrf_token(): string` / `verify_csrf_token($token): bool` / `csrf_field(): void` — حماية الفورمز وطلبات AJAX.
- `e($str): string` — حماية ضد XSS بـ `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
- `estate_image_path(?string $filename): string` — ترجع `'image/' . rawurlencode(basename($filename))`.

### رفع وتنظيف الصور في `includes/image_upload.php`:
- `upload_estate_image(array $file): array` — تفحص الحجم، النوع الحقيقي بـ `getimagesize()`، الامتداد، وتحفظ الصورة في `image/` باسم فريد.
- `normalize_image_files(array $filesField): array` — ترتب مصفوفة `$_FILES['images']` المتعددة.
- `delete_local_image_if_unused(PDO $pdo, string $filename): void` — تمسح الملف من `image/` لو مش مستخدم في `properties` أو `property_images`.

### معالجة العقارات والأسعار:
- `parse_estate_input(array $post): array` (في `admin_actions.php`) — تتحقق من كل حقول العقار قبل الحفظ أو التعديل.
- `priceLabel(array $p): string` (في `search.php`) — تنسق السعر (`/mo` لو `monthly`).

---

## Part 14: Complete Feature Execution Flows (مسار التنفيذ الكامل)

1. **البحث (`search.php`):** المستخدم يكتب في فورم البحث → `GET search.php?search=...` → PHP يبني `WHERE` ديناميكي بـ `LIKE ?` → `execute($params)` → عرض الكروت بصور `image/`.
2. **المفضلة (`js/favorites.js` → `favorites.php`):** ضغطة على القلب → JS يغير الشكل مؤقتاً ويبعت `POST` AJAX → `favorites.php` يتحقق من `is_logged_in()` و `verify_csrf_token()` → `INSERT IGNORE` أو `DELETE` في `favorites` → يرجع JSON → JS يثبت الشكل ويحدث العداد.
3. **إنشاء حجز (`details.php` → `booking.php`):** المستخدم يختار تاريخ → JS يتحقق مبدئياً → `POST booking.php` → التحقق من تسجيل الدخول، CSRF، وصحة التاريخ → `beginTransaction()` + `FOR UPDATE` على `users` و `properties` و `bookings` → تطبيق قواعد 1 و 2 و 3 → `INSERT INTO bookings` بحالة `pending` → `commit()` → Redirect لـ `details.php` مع رسالة نجاح.
4. **إلغاء حجز (`profile.php` → `booking.php`):** المستخدم يدوس Cancel Booking → تأكيد JS `confirm()` → `POST booking.php` (`action=cancel`) → التحقق من الملكية (`user_id`) والحالة (`pending`/`approved`) → `UPDATE bookings SET status='cancelled'` + إرجاع `properties.is_available = 1` لو كان `approved`.
5. **إدارة الأدمن للعقار (`admin.php` → `admin_actions.php`):** الأدمن يدخل `admin.php` → `require_admin($pdo)` → يرفع صور ويملأ البيانات → `POST admin_actions.php` → `require_admin($pdo)` + CSRF + `parse_estate_input()` + `upload_estate_image()` → Transaction حفظ في `properties` و `property_images` → Redirect لـ `admin.php`.

---

## Part 15: How to Run the Project (تشغيل المشروع)

1. افتح **XAMPP Control Panel** وشغّل **Apache** و **MySQL** (تأكد إن MariaDB شغال على بورت `3307` زي ما هو متظبط في `config/db.php`).
2. تأكد إن قاعدة البيانات `real_estate_db` موجودة وفيها الجداول الستة (`users`, `properties`, `property_images`, `property_amenities`, `favorites`, `bookings`).
3. افتح المتصفح على: `http://localhost/project/` (أو `http://localhost/project/welcome.php`).
4. للدخول كأدمن: افتح `http://localhost/project/login.php` وسجل بحساب `essamibrahim@fci.bu.edu.eg`، وبعدها هتلاقي رابط **Admin** في شريط التنقل بيوديك على `http://localhost/project/admin.php`.

---

## Part 16: Troubleshooting (حل المشاكل الشائعة)

- **`Database connection error.`:** تأكد إن MySQL/MariaDB في XAMPP شغال على بورت `3307` (راجع `config/db.php`).
- **الصور مش بتترفع أو بتدي خطأ:** تأكد إن نوع الصورة JPG/PNG/WEBP وحجمها <= 5 MB، وإن مجلد `image/` موجود وله صلاحية الكتابة.
- **صفحة `admin.php` بتحولك للرئيسية برسالة Access Denied:** انت مسجل بحساب عادي مش `essamibrahim@fci.bu.edu.eg`.
- **الحجز مرفوض رغم إن العقار متاح:** راجع `profile.php?tab=tours` — غالباً عندك حجز تاني حالته `pending` أو `approved` (قاعدة حجز نشط واحد لكل مستخدم).

---

## Part 17: How to Extend the Project (إزاي تطور المشروع مستقبلاً)

- **إضافة حقل جديد للعقار (مثلاً `garage`):**
  1. أضف العمود في جدول `properties` في MySQL.
  2. افحص وعدّل `parse_estate_input()` و SQL الـ `INSERT`/`UPDATE` في `admin_actions.php`.
  3. أضف الحقل في فورم الإضافة والتعديل في `admin.php`، واعرضه في `details.php`.
- **إضافة فلتر بحث جديد:** افحص `search.php` وأضف قراءة `$_GET` والشرط المناسب لمصفوفة `$where` و `$params`، وأضفه في فورم البحث.
- **تعديل قواعد الحجز:** افحص `booking.php` (قواعد التحقق في PHP) وقيود `uniq_active_booking_user` / `uniq_active_booking_property` في جدول `bookings`.
- **إضافة أدمن جديد:** اتبع خطوات *Future Admin Expansion* في Part 10.

---

## Part 18: Security and Important Notes (الأمان وملاحظات مهمة)

- **SQL Injection:** محمي باستخدام PDO Prepared Statements (`ATTR_EMULATE_PREPARES => false`).
- **XSS:** محمي باستخدام دالة `e()` (`htmlspecialchars`) عند طباعة أي بيانات جاية من المستخدم أو قاعدة البيانات.
- **CSRF:** محمي بـ `csrf_field()` و `verify_csrf_token()` في كل عمليات الـ POST المهمة.
- **Authorization & IDOR:** الأدمن محمي بـ `require_admin($pdo)` على السيرفر، وإلغاء الحجز محمي بشرط `WHERE id = ? AND user_id = ?`.
- **File Upload Security:** فحص حقيقي بـ `getimagesize()` + فحص الامتداد + اسم فريد + ملف `image/.htaccess` لمنع تنفيذ السكريبتات.
- **تنبيه:** لا يتم حفظ أي كلمات مرور أو أسرار في ملفات التوثيق.
