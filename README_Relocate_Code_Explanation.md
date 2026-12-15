# Relocate --- دليل فهم الكود (PHP + MySQL)

هذا الدليل مرجع مستقل لفهم تنفيذ المشروع، وليس تقريرًا عن التعديلات أو
ردًا على تعليمات AI. الهدف أن تتبع كل Feature من واجهة المتصفح إلى PHP ثم
SQL، وتفهم لماذا كُتب كل جزء وما النتيجة التي ينتجها.

الشرح بالمصري مع إبقاء أسماء الملفات والدوال ومصطلحات البرمجة
بالإنجليزية.

## المحتويات

1.  طريقة تنفيذ الصفحة
2.  خريطة الملفات
3.  اتصال قاعدة البيانات وPDO
4.  Authentication وSessions
5.  Signup وLogin وLogout
6.  العقارات والتفاصيل
7.  Search وFiltering
8.  Favorites
9.  Booking
10. Admin
11. Local Image Upload
12. Profile
13. JavaScript وCSS
14. قاعدة البيانات والعلاقات
15. الأمان
16. تشغيل المشروع والاختبار
17. أسئلة المناقشة
18. نقاط يلزم تأكيدها

------------------------------------------------------------------------

## 1. طريقة تنفيذ الصفحة

عند فتح `http://localhost/project/index.php`: 1. المتصفح يرسل HTTP
request إلى Apache. 2. Apache يمرر ملف PHP إلى PHP interpreter. 3.
`index.php` ينفذ PHP أعلى الصفحة. 4. الصفحة تحمل اتصال MySQL ودوال
Session. 5. PHP ينفذ SQL ويقرأ النتائج. 6. PHP يضع القيم داخل HTML. 7.
المتصفح يستقبل HTML الناتج، ثم يحمل CSS وJavaScript والصور. 8. عند الضغط
على زر Favorite، JavaScript قد يرسل POST جديدًا إلى `favorites.php`.

PHP يعمل على السيرفر ويتعامل مع قاعدة البيانات. JavaScript يعمل في
المتصفح لتحديث الواجهة. لا تعتبر JavaScript وسيلة حماية؛ التحقق النهائي
يجب أن يكون في PHP.

مثال بداية الصفحة:

``` php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
```

`__DIR__` يرجع المسار الفعلي لمجلد الملف الحالي. `require_once` يحمل
الملف مرة واحدة في request الحالي، ويوقف التنفيذ إذا كان الملف المطلوب
غير موجود. بعد السطر الأول يصبح `$pdo` متاحًا، وبعد الثاني تصبح دوال
Authentication متاحة.

## 2. خريطة الملفات

  -----------------------------------------------------------------------
  الملف                               دوره
  ----------------------------------- -----------------------------------
  `index.php`                         الصفحة الرئيسية والعقارات المميزة

  `search.php`                        البحث والفلترة

  `details.php`                       تفاصيل عقار وصوره ومرافقه وحالة
                                      الحجز

  `signup.php`                        إنشاء حساب

  `login.php`                         التحقق من بيانات الدخول

  `logout.php`                        إنهاء Session

  `welcome.php`                       صفحة ترحيب

  `profile.php`                       بيانات المستخدم والمفضلة والحجوزات

  `favorites.php`                     إضافة/حذف وعرض Favorites

  `booking.php`                       إنشاء الحجز وإلغاؤه

  `admin.php`                         لوحة تحكم الأدمن

  `admin_actions.php`                 تنفيذ عمليات الأدمن على السيرفر

  `import_properties.php`             استيراد بيانات العقارات

  `config/db.php`                     إنشاء PDO connection

  `includes/auth.php`                 Session وLogin checks وAdmin
                                      authorization وCSRF وescaping

  `includes/header.php`               HTML head والـ CSS وCSRF meta

  `includes/footer.php`               تحميل Bootstrap JS وإغلاق الصفحة

  `includes/image_upload.php`         التحقق من الصور ورفعها وتنظيف
                                      الملفات

  `js/favorites.js`                   تفاعل أزرار المفضلة عبر Fetch

  `css/style.css`                     تنسيقات المشروع

  `css/bootstrap.min.css`             Bootstrap CSS

  `js/bootstrap.bundle.min.js`        Bootstrap JavaScript

  `image/`                            ملفات الصور المحلية
  -----------------------------------------------------------------------

مخطط انتقال البيانات في Favorites:

``` text
index/search/details/profile
        -> favorite button (property ID)
        -> js/favorites.js click listener
        -> Fetch POST favorites.php
        -> Session + CSRF + SQL
        -> MySQL response as JSON
        -> JavaScript updates button and counter
```

## 3. اتصال قاعدة البيانات وPDO

الملف: `config/db.php`

``` php
date_default_timezone_set('Africa/Cairo');
$host = '127.0.0.1';
$port = '3307';
$dbname = 'real_estate_db';
$charset = 'utf8mb4';
$username = 'root';
$password = '';
$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
```

`date_default_timezone_set` يحدد توقيت PHP. `$host` و`$port` يحددان مكان
MySQL. `$dbname` اسم قاعدة البيانات. `utf8mb4` يدعم العربية وUnicode.
يجب أن يطابق Port إعداد XAMPP.

``` php
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
```

-   `ERRMODE_EXCEPTION`: أخطاء SQL تتحول إلى Exceptions.
-   `FETCH_ASSOC`: الصف يرجع كـ Associative Array مثل `$row['email']`.
-   `EMULATE_PREPARES=false`: يطلب Prepared Statements أصلية بدل
    محاكاتها في PHP.

``` php
try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection error.');
}
```

`new PDO` ينشئ الاتصال. عند الفشل يتم إرسال HTTP 500 وإيقاف الصفحة
برسالة عامة لا تكشف بيانات الاتصال.

### Prepared Statement

مثال من `login.php`:

``` php
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
```

`prepare()` يجهز SQL وفيه Placeholder. `execute()` يرسل القيمة منفصلة عن
SQL. `fetch()` يجلب صفًا واحدًا أو `false`. استخدم `fetchAll()` عند الحاجة
إلى مجموعة صفوف، و`fetchColumn()` عند الحاجة إلى قيمة عمود واحد.

`query()` مناسبة لاستعلام ثابت لا يحتوي مدخلات مستخدم. لا تدمج قيم
المستخدم في SQL string.

## 4. Authentication وSessions

الملف: `includes/auth.php`

``` php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
```

`session_status()` يمنع بدء Session ثانية. `HttpOnly` يمنع JavaScript من
قراءة Session Cookie. `SameSite=Lax` يقلل بعض طلبات Cross-Site لكنه لا
يغني عن CSRF token. `use_strict_mode` يرفض Session IDs غير المعروفة.

``` php
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}
```

الدالة تفحص وجود ID صالح في Session فقط؛ لا تثبت وحدها أن الحساب ما زال
موجودًا في DB.

``` php
function current_user_id(): ?int {
    return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
}
```

ترجع ID كـ Integer أو `null`.

`current_user(PDO $pdo)`: 1. تقرأ ID من Session. 2. ترجع `null` إذا لم
يوجد ID صالح. 3. تستخدم متغيرات `static` للاحتفاظ ببيانات المستخدم داخل
نفس request لتجنب تكرار Query. 4. تنفذ `SELECT` من `users` لجلب
`id, first_name, last_name, email, role, created_at`. 5. إذا لم يعد
الحساب موجودًا، تفرغ Session وتدمرها. 6. ترجع بيانات المستخدم.

الـ `static` cache لا تستمر بين Requests مختلفة.

`require_login()` يحول الزائر إلى `login.php` ثم يستخدم `exit` لمنع
إكمال الصفحة.

``` php
function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
```

تستخدم عند عرض نصوص داخل HTML لتقليل XSS، مثل
`echo e($property['title']);`.

## 5. Signup وLogin وLogout

### `signup.php`

الصفحة تحمل `db.php` و`auth.php`. عند POST: - تقرأ `$_POST`. - تتحقق من
CSRF. - تستخدم `trim()` لإزالة المسافات من الأسماء والبريد. - تتحقق من
الحقول المطلوبة وصحة البريد وCheckbox الشروط. - تبحث عن بريد مكرر في
`users`. - تستخدم `password_hash($password, PASSWORD_DEFAULT)`. - تنفذ
INSERT إلى `users`.

``` php
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare(
 'INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)'
);
$stmt->execute([$first_name, $last_name, $email, $hash]);
```

كلمة المرور لا تخزن كنص عادي. لاحظ أن INSERT لا يرسل `role`؛ لذلك يجب أن
يكون العمود في MySQL معرفًا بـ `DEFAULT 'user'`. لا تقرأ `role` من Signup
form مطلقًا.

### `login.php`

الصفحة تتحقق من CSRF والمدخلات، ثم:

``` php
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();

if ($user && password_verify($password, $user['password'])) {
    session_regenerate_id(true);
    $_SESSION['user_id'] = $user['id'];
    header('Location: ' . $redirect);
    exit;
}
```

`password_verify` تقارن Password بالـ Hash.
`session_regenerate_id(true)` يجدد Session ID بعد الدخول لتقليل Session
Fixation. يتم تخزين `user_id` في Session ثم Redirect. الصفحة تتحقق من
Redirect مقابل قائمة مسموح بها لتجنب تحويل المستخدم إلى رابط خارجي غير
موثوق.

### `logout.php`

يحمل `auth.php` ثم ينفذ `session_destroy()` ويبدأ Session جديدة ويحول
المستخدم إلى `index.php`. يمكن تحسينه مستقبلًا بإفراغ Session وإزالة
Cookie واستخدام POST محمي بـ CSRF.

## 6. العقارات والتفاصيل

### `index.php`

ينفذ Query للعقارات المميزة:

``` sql
SELECT id, title, location, price, property_type, status,
       beds, baths, sqft, image_url, price_period, featured
FROM properties
WHERE featured = 1
ORDER BY created_at DESC
```

`WHERE featured=1` يختار العقارات المميزة، و`ORDER BY ... DESC` يرتب
الأحدث أولًا. `fetchAll()` يحول النتائج إلى Array تعرضها الصفحة في Cards.

الصفحة تجلب أيضًا IDs العقارات المحفوظة للمستخدم الحالي من `favorites`
حتى تعرض القلب بحالته الصحيحة. عند وجود عدة IDs تستخدم placeholders في
`IN (...)` بدل Query لكل Card.

### `details.php`

تقرأ ID من URL:

``` php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
```

ثم تستخدم Prepared Statement لجلب العقار من `properties`. بعده تجلب: -
الصور من `property_images` مرتبة حسب `sort_order`. - Amenities من
`property_amenities`. - الحجز النشط للعقار من `bookings`. - حالة
Favorite للمستخدم الحالي. - هل المستخدم لديه حجز نشط آخر.

يوجد `properties.image_url` للصورة الأساسية، و`property_images` لمعرض
الصور. `is_cover` يحدد صورة الغلاف و`sort_order` يحدد ترتيب العرض.

## 7. Search وFiltering

الملف: `search.php`

يقرأ معايير البحث من GET مثل `search`, `property_type`, `status`,
`min_price`, `max_price`. GET مناسب للبحث لأنه يجعل الشروط ظاهرة في URL
وقابلة للمشاركة وإعادة التحميل.

يبدأ SQL بـ SELECT من `properties`، ثم يضيف شروط WHERE حسب الفلاتر التي
أرسلها المستخدم. يجب تمرير القيم كـ Prepared Statement parameters لا
دمجها في SQL. بعد التنفيذ تستخدم الصفحة `fetchAll()` لعرض النتائج.

تحتوي الصفحة Function باسم `priceLabel(array $p)` لتجهيز نص السعر حسب
بيانات العقار وفترة السعر.

## 8. Favorites

الملفات: `js/favorites.js`, `favorites.php`, `index.php`, `search.php`,
`details.php`, `profile.php`.

### JavaScript click flow

``` javascript
document.addEventListener('click', function(e) {
    const btn = e.target.closest(
      '.favorite-btn, .btn-favorite, .btn-favorite-detail'
    );
    if (!btn) return;
});
```

هذا Event Delegation: Listener واحد على document يلتقط الضغط على زر
مطابق. `e.target` هو العنصر المضغوط، و`closest()` يبحث عن أقرب زر
Favorite.

السكريبت: 1. يمنع السلوك الافتراضي وانتقال الضغط إلى Card. 2. يعرض Login
message إذا `window.Relocate.isLoggedIn` غير صحيح. 3. يمنع الضغط المتكرر
باستخدام `data-loading`. 4. يقرأ Property ID من `data-property-id` أو
`data-property`. 5. يحدد هل العملية add أو remove. 6. يحدث الزر مؤقتًا
باستخدام Optimistic UI. 7. يقرأ CSRF token. 8. يرسل Fetch POST إلى
`favorites.php`. 9. يعالج 401 وأخطاء HTTP وJSON. 10. عند النجاح يزامن كل
أزرار العقار ويحدث Counter، وعند الفشل يعيد الحالة المناسبة ويعرض Toast.

`updateFavoriteButtonUI()` تغير data attributes وARIA label وtitle وCSS
class وأيقونة القلب والنص. `updateBadgeCounters()` تحدث عدادات
Navbar/Profile. `checkFavoritesEmptyState()` تعرض حالة القائمة الفارغة.

### PHP handler --- `favorites.php`

الملف يتحقق من Login وCSRF ثم يقرأ `property_id` و`action`. يتأكد أن
العقار موجود في `properties`، ثم يفحص العلاقة في `favorites`.

Add:

``` sql
INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?, ?)
```

Remove:

``` sql
DELETE FROM favorites WHERE user_id = ? AND property_id = ?
```

وجود `user_id` مع `property_id` يمنع حذف Favorite لشخص آخر.
`INSERT IGNORE` يتعامل مع duplicate وفق قيود DB؛ يجب أن يوجد Unique
index على الزوج `(user_id, property_id)` لضمان منع التكرار على مستوى
قاعدة البيانات.

بعد التعديل يحسب العدد:

``` sql
SELECT COUNT(*) FROM favorites WHERE user_id = ?
```

AJAX يرجع JSON. الطلب العادي يستخدم Flash message وRedirect.

عرض القائمة يستخدم JOIN بين `favorites` و`properties` لأن جدول Favorites
يخزن العلاقة بينما تفاصيل العقار في Properties.

## 9. Booking

الملفات: `details.php`, `booking.php`, `profile.php`, `admin.php`,
`admin_actions.php`.

### إنشاء الحجز

Form في `details.php` يرسل POST إلى `booking.php` ويحتوي `property_id`,
`booking_date`, `message`, وCSRF token. JavaScript يتحقق من التاريخ
لتحسين UX، لكن PHP يعيد التحقق لأن JavaScript يمكن تجاوزه.

`booking.php`: 1. يحمل DB وAuth. 2. يتأكد من Login وCSRF. 3. يقرأ
`action`، إما `create` أو `cancel`. 4. يتحقق من ID والتاريخ والرسالة. 5.
يبدأ Transaction. 6. يقفل صف المستخدم والعقار باستخدام
`SELECT ... FOR UPDATE`. 7. يتأكد أن العقار موجود و`is_available=1`. 8.
يفحص عدم وجود حجز نشط. 9. ينشئ Booking بحالة `pending`. 10. ينفذ
`commit()`، أو `rollBack()` عند الفشل.

التاريخ يجب أن يطابق `YYYY-MM-DD`، ثم يتم التحقق منه باستخدام
`DateTime::createFromFormat` حتى لا يقبل تاريخ شكلي غير حقيقي مثل يوم
غير موجود في الشهر. لا يسمح بتاريخ سابق لليوم، والرسالة لا تتجاوز 1000
حرف.

### قواعد الحجز الموجودة في الكود

الحجز النشط يعني `pending` أو `approved`.

**A --- نفس المستخدم لا يحجز نفس العقار مرتين نشطًا:**

``` sql
SELECT id FROM bookings
WHERE user_id = ? AND property_id = ?
AND status IN ('pending', 'approved')
LIMIT 1 FOR UPDATE
```

**B --- المستخدم لا يمتلك حجزًا نشطًا آخر في أي عقار:**

``` sql
SELECT id FROM bookings
WHERE user_id = ?
AND status IN ('pending', 'approved')
LIMIT 1 FOR UPDATE
```

**C --- العقار لا يمتلك حجزًا نشطًا آخر:**

``` sql
SELECT id FROM bookings
WHERE property_id = ?
AND status IN ('pending', 'approved')
LIMIT 1 FOR UPDATE
```

بعد اجتياز الشروط:

``` sql
INSERT INTO bookings (user_id, property_id, booking_date, message, status)
VALUES (?, ?, ?, ?, ?)
```

ثم `commit()` يثبت العملية. `rollBack()` يلغي التغييرات غير المثبتة عند
الخطأ.

### إلغاء الحجز

في `action=cancel` يتم البحث باستخدام `booking_id` و`user_id` معًا. هذا
Ownership Check يمنع مستخدمًا من إلغاء حجز شخص آخر. يسمح بالإلغاء إذا
كانت الحالة `pending` أو `approved`، ويحدثها إلى `cancelled` بدل حذف
السجل. بعد ذلك يفحص وجود حجوزات نشطة أخرى للعقار، وقد يعيد
`is_available=1`.

### Admin booking decision

الموافقة: - تقفل الحجز والعقار. - تتأكد أن الحجز Pending والعقار متاح. -
تمنع وجود Approved آخر للعقار. - تحدث الحجز إلى Approved والعقار إلى
unavailable. - تنفذ Commit.

الرفض: - يتأكد أن الحجز Pending. - يحدثه إلى Rejected. - ينفذ Commit.

`FOR UPDATE` يعمل داخل Transaction، ويجب أن تكون الجداول InnoDB. كما يجب
مراجعة Unique indexes الفعلية؛ لا يمكن إثبات قيود DB من كود PHP وحده.

## 10. Admin

الملفات: `includes/auth.php`, `admin.php`, `admin_actions.php`.

### الصلاحية

`current_user()` يجلب `role` من جدول `users` بناءً على `user_id` في
Session. `is_admin()` يقارن Role القادم من DB بـ `'admin'`:

``` php
return $user !== null && ($user['role'] ?? 'user') === 'admin';
```

`require_admin($pdo)` يمنع الزائر أو المستخدم العادي من الوصول. في JSON
requests يرجع 401 أو 403 مع JSON، وفي صفحات HTML يستخدم Redirect ورسالة
Flash. يجب استدعاؤه في بداية كل Admin page/endpoint قبل عرض البيانات أو
تنفيذ أي تعديل.

### عمود role

الكود الحالي يتوقع وجود `users.role`. لا يوجد SQL schema أو مجلد
`database` ظاهر في المستودع الذي تمت مراجعته. إذا لم يكن العمود موجودًا،
وبعد Backup والتأكد من عدم وجوده، نفذ:

``` sql
ALTER TABLE users
ADD COLUMN role ENUM('user', 'admin') NOT NULL DEFAULT 'user';
```

ترقية الحساب الإداري الأساسي:

``` sql
UPDATE users
SET role = 'admin'
WHERE email = 'essamibrahim@fci.bu.edu.eg';
```

تأكد أولًا أن الحساب موجود. لا تكرر ALTER إذا كان العمود موجودًا.

إضافة Admin آخر تتطلب حسابًا موجودًا، ثم:

``` sql
UPDATE users SET role = 'admin'
WHERE email = 'another-admin@example.com';
```

لسحب الصلاحية:

``` sql
UPDATE users SET role = 'user'
WHERE email = 'another-admin@example.com';
```

لا تسمح لـ `signup.php` بقراءة `role` من `$_POST`. أي Signup جديد يجب أن
يحصل على `user` من DB default.

### `admin.php`

تعرض إحصائيات:

``` sql
SELECT COUNT(*) FROM properties;
SELECT COUNT(*) FROM users;
SELECT COUNT(*) FROM bookings;
SELECT status, COUNT(*) AS cnt
FROM bookings GROUP BY status;
```

`COUNT(*)` يعد الصفوف، و`GROUP BY status` يجمع الحجوزات حسب الحالة.

كما تقرأ فلاتر GET للعقارات والحجوزات، وتجلب الحجوزات مع JOIN إلى
`users` و`properties` لعرض اسم المستخدم وبيانات العقار. وتحتوي Forms
لإضافة وتعديل وحذف العقارات، وإدارة الصور، والموافقة أو الرفض.

### `admin_actions.php`

أول التنفيذ: 1. يحمل `db.php`. 2. يحمل `auth.php`. 3. يحمل
`image_upload.php`. 4. ينفذ `require_admin($pdo)`. 5. يسمح بـ POST فقط.
6. يتحقق من CSRF. 7. يقرأ `$_POST['action']`.

`parse_estate_input()` تقرأ بيانات العقار وتتحقق من العنوان والموقع
والسعر والنوع والحالة والغرف والمساحة وURL الجولة والإحداثيات. ترجع
`errors` و`data` حتى يعاد استخدام نفس Validation في Create وUpdate.

`create_estate`: يتحقق من البيانات، يجهز الصور من `$_FILES['images']`،
يرفعها، يبدأ Transaction، يضيف `properties` ثم `property_images`، ثم
Commit.

`update_estate`: يقرأ `property_id`، يقفل العقار، يحذف صور Gallery
المحددة، يضيف الصور الجديدة، يعيد تحديد Cover Image وSort Order، يحدث
بيانات العقار، ثم Commit. الملفات التي لم تعد مستخدمة تنظف بعد نجاح DB
changes.

`delete_estate`: يحذف صور Gallery وAmenities وFavorites وBookings
المرتبطة ثم العقار. **تنبيه:** الكود الحالي يحذف تاريخ الحجوزات المرتبط
بالعقار أيضًا. إذا كان مطلوبًا الاحتفاظ بالتاريخ، يجب تغيير هذا السلوك إلى
Soft Delete أو سياسة حذف أخرى قبل اعتماده.

`approve_booking` و`reject_booking` ينفذان انتقالات الحالات مع
Transactions وRow Locks.

## 11. Local Image Upload

الملف: `includes/image_upload.php`. الصور ملفات حقيقية داخل `image/`،
والـ DB تخزن filename فقط.

``` php
define('ESTATE_IMAGE_DIR', __DIR__ . '/../image');
define('ESTATE_MAX_IMAGE_SIZE', 5 * 1024 * 1024);
```

`ESTATE_IMAGE_DIR` يحدد مسار المجلد انطلاقًا من `includes`. الحجم الأقصى
5MB.

`upload_estate_image(array $file)`: 1. يفحص `$_FILES['error']`. 2. يتأكد
أن الملف Uploaded باستخدام `is_uploaded_file`. 3. يفحص الحجم. 4. يستخدم
`getimagesize()` لفحص المحتوى الحقيقي. 5. يقبل JPEG وPNG وWEBP. 6. يقارن
امتداد الملف بالصيغة المكتشفة. 7. ينشئ اسمًا جديدًا. 8. يستخدم
`move_uploaded_file()` لنقل الملف إلى `image/`. 9. يرجع `success`
و`filename` أو `error`.

لا تعتمد على MIME الذي يرسله المتصفح وحده؛ يمكن تزويره.

`normalize_image_files()` يحول شكل `$_FILES` الخاص بـ multiple upload
إلى قائمة ملفات منفردة.

`delete_local_image_if_unused()`: - ينظف الاسم باستخدام `basename`. -
يفحص `properties.image_url`. - يفحص `property_images.image_url`. - لا
يحذف الملف إذا كان مستخدمًا. - إذا لم يعد مستخدمًا، يتأكد من وجوده ثم
`unlink()`.

`estate_image_path()` في `auth.php` يبني مسار `image/<filename>` بعد
تنظيف الاسم وترميزه.

يجب أيضًا إعداد Apache لمنع تنفيذ PHP scripts داخل `image/`؛ ففحص PHP
وحده لا يغني عن إعداد السيرفر.

## 12. Profile

`profile.php` يحمل DB وAuth ويستدعي `require_login()`. يجلب: - بيانات
المستخدم من `users`. - المفضلة بربط `favorites` و`properties`. -
الحجوزات بربط `bookings` و`properties`.

يقرأ Tab من GET (`saved` أو `tours`). حذف Favorite يرسل Form إلى
`favorites.php`. إلغاء Booking يرسل Form إلى `booking.php` مع
`action=cancel`. لا يجب أن يحدد المستخدم صاحب البيانات من ID مرسل من
المتصفح؛ Session هي مصدر الهوية.

## 13. JavaScript وCSS

`js/favorites.js` يحتوي Helpers أساسية: - `showToast()`: ينشئ ويعرض
Bootstrap Toast. - `updateFavoriteButtonUI()`: يحدث شكل الزر وحالته. -
`updateBadgeCounters()`: يحدث أرقام Favorites. -
`checkFavoritesEmptyState()`: يعرض Empty State إذا أصبحت القائمة
فارغة. - Click listener: يلتقط الضغط على زر Favorite. - Fetch chain:
يرسل POST ويقرأ JSON ويتعامل مع 401 وأخطاء HTTP والنجاح والفشل.

`includes/header.php` يحمل `auth.php` ويضيف Meta CSRF وBootstrap وFonts
وFont Awesome و`style.css`. `includes/footer.php` يحمل Bootstrap bundle
ويغلق body/html.

`css/bootstrap.min.css` مكتبة Bootstrap. `css/style.css` تنسيقات المشروع
المخصصة. `js/bootstrap.bundle.min.js` مكتبة Bootstrap JavaScript، ولا
يُنصح بتعديل ملفات المكتبة المضغوطة مباشرة.

## 14. قاعدة البيانات والعلاقات

الجداول التي تظهر في SQL داخل الكود:

  الجدول                 الغرض
  ---------------------- ---------------------------------
  `users`                الحسابات وبيانات المستخدم وrole
  `properties`           بيانات العقارات وحالتها وتوفرها
  `bookings`             الحجوزات وحالاتها
  `favorites`            ربط المستخدم بالعقار المحفوظ
  `property_images`      صور Gallery للعقار
  `property_amenities`   مرافق العقار

العلاقات التي تظهر من الاستعلامات: - `users` واحد إلى متعدد
`bookings`. - `properties` واحد إلى متعدد `bookings`. - `users` متعدد
إلى متعدد `properties` عبر `favorites`. - `properties` واحد إلى متعدد
`property_images`. - `properties` واحد إلى متعدد `property_amenities`.

مثال JOIN:

``` sql
SELECT p.id, p.title, p.price, f.created_at AS saved_at
FROM favorites f
JOIN properties p ON p.id = f.property_id
WHERE f.user_id = ?
```

`favorites` يخزن العلاقة، و`properties` يحتوي بيانات العقار؛ JOIN
يجمعهما.

**لا يوجد Schema SQL ظاهر في المستودع الذي تمت مراجعته.** لذلك لا يصح
اختراع Data Types أو Foreign Keys أو Unique constraints. استخرجها من
قاعدة البيانات نفسها:

``` sql
SHOW TABLES;
SHOW CREATE TABLE users;
SHOW CREATE TABLE properties;
SHOW CREATE TABLE bookings;
SHOW CREATE TABLE favorites;
SHOW CREATE TABLE property_images;
SHOW CREATE TABLE property_amenities;
```

وتحقق من InnoDB وUnique indexes وForeign Keys وDefault values، خصوصًا
`users.role` وUnique `(user_id, property_id)` في Favorites.

## 15. استيراد العقارات

`import_properties.php` سكريبت استيراد، وليس صفحة تفاعل عادية. يستخدم DB
وFunctions مثل `inferPropertyType()` و`sourceRef()`، ويبدأ Transaction،
ويستخدم `INSERT ... ON DUPLICATE KEY UPDATE` لإضافة العقار أو تحديثه عند
إعادة الاستيراد. يعيد إدخال Gallery وAmenities ثم Commit، أو Rollback
عند Exception.

هذا الأسلوب يعتمد على Unique key مثل `source_ref`. يجب تشغيل السكريبت
يدويًا بعد Backup، وعدم إتاحته للعامة عبر المتصفح؛ لأنه يكتب ويحدث
بيانات.

## 16. الأمان

  -----------------------------------------------------------------------
  الحماية                             مكانها
  ----------------------------------- -----------------------------------
  SQL Injection                       PDO Prepared Statements

  Password storage                    `password_hash()` في Signup

  Password verification               `password_verify()` في Login

  Session Cookie flags                `includes/auth.php`

  Session Fixation                    `session_regenerate_id(true)`

  CSRF                                `generate_csrf_token()`,
                                      `csrf_field()`,
                                      `verify_csrf_token()`

  XSS                                 `e()`

  Admin authorization                 `is_admin()` و`require_admin()`

  Ownership                           شرط `user_id` في عمليات المستخدم

  Image validation                    `getimagesize()`, size, extension,
                                      `move_uploaded_file()`
  -----------------------------------------------------------------------

لا تعتبر إخفاء زر Admin حماية. الـ endpoint نفسه يجب أن ينفذ
`require_admin()`. ولا تعتمد على JavaScript في Validation الحساس؛ أعد
التحقق في PHP.

## 17. تشغيل المشروع والاختبار

1.  ضع مجلد المشروع داخل `C:\xampp\htdocs\project`.
2.  شغل Apache وMySQL من XAMPP.
3.  أنشئ/استورد قاعدة `real_estate_db` من نسخة قاعدة البيانات المتوفرة
    لديك.
4.  طابق Port واسم DB وبيانات الدخول مع `config/db.php`.
5.  تأكد أن PHP يستطيع الكتابة داخل `image/`.
6.  افتح `http://localhost/project/`.
7.  تأكد أن عمود `users.role` موجود قبل فتح Admin.

اختبارات أساسية: - Signup ثم تحقق أن Role الافتراضي user. - Login
وLogout. - Search بفلاتر متعددة. - فتح تفاصيل عقار. - Favorite كزائر ثم
كمستخدم. - إضافة وحذف Favorite والتحقق من العداد. - إنشاء Booking بتاريخ
صحيح، ثم تجربة تاريخ قديم وغير صحيح. - محاولة Booking ثانية أثناء وجود
حجز نشط. - إلغاء الحجز من حساب صاحبه. - فتح Admin بحساب عادي ثم بحساب
Admin. - إضافة عقار بصور متعددة، وتغيير Cover، وحذف صورة. - Approve
وReject لحجز Pending. - حذف عقار تجريبي ومراجعة أثره على الحجوزات
والصور.

## 18. أسئلة المناقشة

**ما الفرق بين Authentication وAuthorization؟**\
Authentication يثبت هوية المستخدم وتسجيل دخوله. Authorization يحدد
الصلاحيات التي يملكها، مثل Admin.

**لماذا PDO؟**\
للاتصال بقاعدة البيانات واستخدام Prepared Statements والتعامل مع
Exceptions.

**لماذا Password Hash؟**\
حتى لا تخزن كلمة المرور الأصلية. `password_verify()` تقارنها بالـ Hash
عند Login.

**لماذا Favorites تستخدم JavaScript وPHP معًا؟**\
JavaScript يتعامل مع الضغط ويحدث الواجهة. PHP يتحقق من Session وCSRF
وينفذ SQL.

**لماذا Booking تستخدم Transaction؟**\
لأن التحقق من المستخدم والعقار والحجوزات والإدخال عملية مترابطة؛ إما
تثبت كلها أو تلغى كلها.

**ما فائدة FOR UPDATE؟**\
يقفل الصفوف المختارة داخل Transaction لتقليل التعارض بين Requests
متزامنة.

**لماذا نستخدم JOIN؟**\
لجلب بيانات مرتبطة من أكثر من جدول، مثل تفاصيل العقار مع سجل Favorite.

**لماذا لا يكفي JavaScript للتحقق من التاريخ؟**\
لأن العميل يستطيع تعطيل JavaScript أو إرسال HTTP request مباشرة؛ لذلك
PHP يعيد التحقق.

**كيف تضيف Admin آخر؟**\
يكون الحساب موجودًا، ثم يتم تغيير `users.role` إلى `admin` من قاعدة
البيانات. لا يسمح Signup بتحديد الدور.

## 19. نقاط يجب تأكيدها قبل اعتبار التوثيق نهائيًا

1.  المستودع الظاهر لا يحتوي ملف Schema SQL أو مجلد `database`، رغم أن
    الكود يتوقع وجود `users.role`.
2.  أنواع الأعمدة والـ Foreign Keys والـ Unique indexes لا يمكن إثباتها
    من PHP وحده؛ استخرج `SHOW CREATE TABLE`.
3.  تأكد من وجود InnoDB والقيود التي تدعم قواعد Booking.
4.  `admin_actions.php` يحذف Bookings عند حذف Property؛ هذا يمسح تاريخ
    الحجوزات المرتبط بالعقار.
5.  `logout.php` يمكن تحسينه بإزالة Session Cookie واستخدام POST + CSRF.
6.  يجب منع تنفيذ Scripts داخل `image/` من إعدادات Apache.
7.  إعدادات DB الحالية محلية ويجب عدم استخدامها كما هي في Production.
8.  قراءة الكود لا تثبت أن كل Feature تعمل على قاعدة بيانات الجهاز؛ نفذ
    الاختبارات العملية.

## منهج فهم أي Feature

ابدأ من الصفحة التي تحتوي Form أو Button. اقرأ `action` و`method` وأسماء
الحقول. افتح PHP handler. تتبع Authentication وCSRF، ثم قراءة
GET/POST/FILES، ثم Validation، ثم SQL، ثم معالجة النتيجة. في النهاية
تابع هل الرد HTML أو Redirect أو JSON، وإذا كان JSON فتابع JavaScript
الذي يقرأه ويحدث DOM.

بهذا تكون فاهم رحلة البيانات كاملة بدل حفظ اسم الملف ووظيفته فقط.
