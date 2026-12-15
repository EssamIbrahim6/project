# Relocate — دليل عملي لفهم الكود (PHP + MySQL)



## المحتويات

1. فكرة التطبيق ودورة تنفيذ الطلب
2. خريطة الملفات الحالية
3. اتصال MySQL وPDO
4. Session وAuthentication وAuthorization وCSRF
5. Signup وLogin وLogout
6. الصفحة الرئيسية والعقارات
7. Search وFiltering
8. تفاصيل العقار
9. Favorites من الزر إلى MySQL
10. Booking: إنشاء وإلغاء الحجز
11. Admin Dashboard وعمليات الإدارة
12. Local Image Upload
13. Profile
14. الجداول والعلاقات
15. JavaScript وCSS
16. Security وملاحظات التحسين
17. التشغيل على XAMPP
18. سيناريوهات اختبار
19. أسئلة المناقشة
20. حدود التوثيق

---

## 1. فكرة التطبيق ودورة تنفيذ أي Request

Relocate تطبيق عقارات مبني باستخدام PHP وMySQL. الزائر يقدر يشوف العقارات ويبحث عنها، والمستخدم المسجل يقدر يحفظ عقار في Favorites ويطلب حجز Tour، والـ Admin يقدر يدير العقارات ويتعامل مع طلبات الحجز.

### دورة تنفيذ الصفحة

عند فتح `index.php`:

1. المتصفح يرسل HTTP Request إلى Apache داخل XAMPP.
2. Apache يشغّل PHP Interpreter لمعالجة الملف.
3. PHP يحمّل ملفات الاتصال والمصادقة باستخدام `require_once`.
4. PHP ينفذ SQL Queries عن طريق PDO.
5. النتائج تتحول إلى PHP Arrays.
6. PHP يطبع HTML ويضع البيانات داخل الصفحة.
7. المتصفح يستقبل HTML، ثم يحمّل CSS وJavaScript والصور.
8. عند الضغط على زر يحتاج تعديل بيانات، يحصل Request جديد إلى PHP Endpoint.
9. Endpoint يتحقق من المستخدم والـ CSRF والمدخلات، ثم ينفذ SQL.
10. السيرفر يرجع Redirect أو JSON حسب نوع الطلب.

### الفرق بين PHP وJavaScript

- **PHP:** يعمل على Server. مسؤول عن الاتصال بقاعدة البيانات، التحقق الحقيقي، الصلاحيات، وتنفيذ INSERT/UPDATE/DELETE.
- **JavaScript:** يعمل في Browser. مسؤول عن تفاعل المستخدم وتحديث الواجهة وإرسال Fetch Requests.
- **HTML:** يحدد عناصر الصفحة.
- **CSS وBootstrap:** مسؤولان عن الشكل والتنسيق.

**قاعدة مهمة:** إخفاء زر Admin أو منع الضغط عليه في JavaScript لا يحمي العملية. أي صلاحية لازم تتفحص مرة أخرى في PHP قبل تنفيذ SQL.

### مثال `require_once`

```php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
```

- `__DIR__` يرجع المسار الكامل للمجلد الموجود فيه الملف الحالي.
- `require_once` يحمّل الملف مرة واحدة في Request الحالي، ويوقف التنفيذ لو الملف المطلوب غير موجود.
- `db.php` ينشئ متغير PDO اسمه `$pdo`.
- `auth.php` يبدأ Session ويعرّف دوال Authentication وCSRF وescaping.

استخدام `__DIR__` أفضل من الاعتماد على Current Working Directory؛ لأن مسار التنفيذ قد يختلف حسب الصفحة التي بدأت الطلب.

---

## 2. خريطة الملفات الموجودة حاليًا

### صفحات المستخدم

| الملف | المسؤولية |
|---|---|
| `index.php` | الصفحة الرئيسية وعرض العقارات المميزة |
| `welcome.php` | شاشة الترحيب والروابط الرئيسية |
| `search.php` | البحث والفلترة وعرض النتائج |
| `details.php` | تفاصيل عقار واحد، الصور، Amenities، وحالة الحجز |
| `signup.php` | إنشاء حساب جديد |
| `login.php` | التحقق من بيانات الدخول |
| `logout.php` | إنهاء Session |
| `profile.php` | بيانات المستخدم ومفضلاته وحجوزاته |
| `favorites.php` | عرض المفضلة وتنفيذ Add/Remove/Toggle |
| `booking.php` | إنشاء حجز Tour أو إلغاؤه |

### الإدارة والملفات المشتركة

| الملف | المسؤولية |
|---|---|
| `admin.php` | لوحة الإدارة والإحصائيات والبحث وإظهار Forms |
| `admin_actions.php` | تنفيذ عمليات Admin على السيرفر |
| `config/db.php` | إنشاء اتصال PDO بقاعدة البيانات |
| `includes/auth.php` | Session وLogin وAdmin وCSRF وHTML escaping |
| `includes/header.php` | عناصر HTML Head المشتركة |
| `includes/footer.php` | إغلاق الصفحة وتحميل Bootstrap JavaScript |
| `includes/image_upload.php` | التحقق من الصور ورفعها وحذف غير المستخدم |
| `js/favorites.js` | تفاعل أزرار Favorites باستخدام Fetch |
| `css/style.css` | ألوان وتنسيقات ومكونات واجهة المشروع |
| `css/bootstrap.min.css` | Bootstrap CSS |
| `js/bootstrap.bundle.min.js` | Bootstrap JavaScript |
| `image/` | الصور المحلية الموجودة داخل المشروع |

**ملاحظة:** ملف `import_properties.php` غير موجود في شجرة الملفات الحالية، ولا يعتمد عليه أي ملف من ملفات التطبيق التي تمت مراجعتها. لذلك لا يعتبر جزءًا من التشغيل الحالي ولا ينبغي الإشارة إليه كميزة موجودة.

---

## 3. الاتصال بقاعدة البيانات وPDO

الملف: `config/db.php`

هذا الملف هو نقطة الاتصال بين PHP وMySQL. الصفحات التي تحتاج بيانات من قاعدة البيانات تحمّله في البداية.

### إعدادات الاتصال

```php
date_default_timezone_set('Africa/Cairo');

$host = '127.0.0.1';
$port = '3307';
$dbname = 'real_estate_db';
$charset = 'utf8mb4';
$username = 'root';
$password = '';

$dsn = "mysql:host=$host;port=$port;dbname=$dbname;charset=$charset";
```

- `host`: عنوان MySQL Server على نفس الجهاز.
- `port`: منفذ MySQL. القيمة الموجودة حاليًا 3307؛ لازم تطابق إعداد MySQL عندك في XAMPP.
- `dbname`: اسم قاعدة البيانات.
- `charset`: `utf8mb4` لدعم Unicode والعربي.
- `username/password`: بيانات مستخدم MySQL.
- `DSN`: وصف الاتصال الذي يحدد Driver ونوع السيرفر والمنفذ واسم قاعدة البيانات والترميز.
- `date_default_timezone_set`: يحدد التوقيت الافتراضي لدوال التاريخ في PHP. لا يغير Time Zone الخاص بـ MySQL تلقائيًا.

### PDO Options

```php
$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];
```

- `ERRMODE_EXCEPTION`: أخطاء SQL تتحول إلى Exceptions.
- `FETCH_ASSOC`: كل Row يرجع Associative Array؛ مثل `$user['email']`.
- `EMULATE_PREPARES=false`: يطلب من PDO استخدام Prepared Statements أصلية عند دعمها من Driver.

### إنشاء الاتصال

```php
try {
    $pdo = new PDO($dsn, $username, $password, $options);
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database connection error.');
}
```

`new PDO` ينشئ الاتصال. لو فشل، السيرفر يرجع HTTP 500 ويوقف الصفحة برسالة عامة. عدم طباعة تفاصيل Exception للمستخدم يقلل تسريب معلومات السيرفر.

### Prepared Statements: ليه بنستخدمها؟

```php
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
```

1. `prepare()` يجهز SQL وفيه Placeholder اسمه `?`.
2. `execute()` يرسل قيمة البريد منفصلة عن نص SQL.
3. `fetch()` يجلب أول Row كـ Array، أو `false` لو لا توجد نتيجة.

الهدف الأساسي منع SQL Injection؛ لأن قيمة المستخدم لا تتحول إلى جزء من SQL Syntax.

| الدالة | استخدامها |
|---|---|
| `prepare()` | تجهيز SQL يحتوي Parameters |
| `execute()` | تنفيذ Statement وإرسال القيم |
| `fetch()` | جلب صف واحد |
| `fetchAll()` | جلب كل الصفوف |
| `fetchColumn()` | جلب قيمة عمود واحد، مثل COUNT(*) |
| `query()` | تنفيذ Query ثابت لا يحتاج Parameters |
| `lastInsertId()` | قراءة ID آخر Row تم إدخاله |
| `beginTransaction()` | بداية Transaction |
| `commit()` | تثبيت التغييرات |
| `rollBack()` | إلغاء التغييرات غير المثبتة |

**متى أستخدم `query` ومتى `prepare`؟** `query` مناسب لاستعلام ثابت لا تدخل فيه قيمة من المستخدم. `prepare` مناسب لأي قيمة متغيرة مثل Email أو Property ID أو Search Text.

---

## 4. Session وAuthentication وAuthorization وCSRF

الملف الأساسي: `includes/auth.php`. هذا الملف لا يعرض صفحة؛ هو مجموعة Helpers تستخدمها بقية الصفحات.

### 4.1 بدء Session

```php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
```

- Session تحفظ بيانات مرتبطة بالمستخدم بين Requests.
- PHP يرسل Session Cookie للمتصفح، والمتصفح يعيد إرسالها في الطلبات التالية.
- `HttpOnly` يمنع JavaScript من قراءة Cookie مباشرة.
- `SameSite=Lax` يقلل إرسال Cookie في بعض Cross-Site Requests، لكنه لا يغني عن CSRF Token.
- `Strict Mode` يساعد على رفض Session IDs غير المعروفة.

البيانات الأساسية التي يعتمد عليها Login هي `user_id` داخل `$_SESSION`.

### 4.2 `is_logged_in()`

```php
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && (int)$_SESSION['user_id'] > 0;
}
```

ترجع `true` لو Session فيها user_id موجب. هي فحص سريع لحالة تسجيل الدخول، لكنها لا تستعلم وحدها من MySQL للتأكد أن الحساب ما زال موجودًا.

### 4.3 `require_login()`

```php
function require_login(): void {
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}
```

تستخدم في الصفحات التي لا يسمح للزائر بفتحها. لو المستخدم غير مسجل، يحصل Redirect إلى Login، وبعده `exit` لمنع تنفيذ باقي الصفحة.

### 4.4 `current_user_id()`

ترجع ID المستخدم كـ Integer، أو `null` إذا لا يوجد user_id في Session. تحويل القيمة إلى Integer يقلل التعامل مع ID كنص غير متوقع.

### 4.5 `current_user(PDO $pdo)`

هذه الدالة مهمة جدًا في صلاحيات Admin:

1. تقرأ user_id من Session.
2. لو غير موجود أو غير صالح ترجع null.
3. تستخدم `static` variables لعمل Cache داخل نفس Request فقط.
4. تنفذ SELECT على users لجلب id وfirst_name وlast_name وemail وrole وcreated_at.
5. لو المستخدم لم يعد موجودًا في DB، تفرغ Session وتدمرها.
6. ترجع بيانات المستخدم من قاعدة البيانات.

لماذا لا نخزن role داخل Session ونثق فيه؟ لأن الدور الحقيقي يجب أن يأتي من DB. لو تم تغيير Role في قاعدة البيانات، الدالة تقرأ القيمة الحالية عند Request جديد.

### 4.6 `is_admin()` و`require_admin()`

`is_admin` تفحص أن المستخدم مسجل وأن قيمة `role` القادمة من DB تساوي `admin`.

`require_admin` هي بوابة الحماية الفعلية:
- الزائر: يتم تحويله إلى Login أو يرجع 401 في وضع JSON.
- المستخدم العادي: يحصل على 403 Access Denied.
- Admin: يسمح له بإكمال التنفيذ.

يتم استدعاء `require_admin($pdo)` في بداية `admin.php` وكذلك `admin_actions.php`. وهذا مهم لأن حماية صفحة عرض لوحة التحكم وحدها لا تكفي؛ لازم حماية Endpoint الذي ينفذ عمليات التعديل أيضًا.

**إدارة Role:** Signup لا يستقبل role من المستخدم، وINSERT في `signup.php` لا يرسل role. بالتالي إنشاء الحساب العادي يعتمد على DEFAULT في جدول users. ترقية مستخدم إلى Admin تتم بتعديل role في قاعدة البيانات، وليس بإضافة Email في الواجهة.

لو عمود role غير موجود في جدول users أو لا يحتوي القيمة المتوقعة، صلاحيات Admin لن تعمل كما هو مقصود. ملف SQL لإنشاء العمود غير موجود داخل المستودع وقت المراجعة، لذلك راجع Schema قاعدة بياناتك.

### 4.7 CSRF Token

CSRF هو أن موقعًا آخر يحاول جعل متصفح المستخدم يرسل Request إلى موقعك وهو مسجل الدخول.

- `generate_csrf_token()`: تنشئ Token عشوائيًا باستخدام `random_bytes(32)` وتحفظه في Session.
- `verify_csrf_token($token)`: تقارن Token المرسل بالمحفوظ باستخدام `hash_equals`.
- `csrf_field()`: تطبع Hidden Input داخل Form.

داخل Form:

```php
<form method="post">
    <?php csrf_field(); ?>
    <!-- form fields -->
</form>
```

وعند استقبال POST:

```php
if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
    // Reject the request
}
```

استخدام `hash_equals` يقلل مخاطر Timing Attacks عند مقارنة القيم.

### 4.8 `e()`

```php
function e($str): string {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}
```

تستخدم عند عرض نصوص قادمة من المستخدم أو قاعدة البيانات داخل HTML:

```php
<h2><?php echo e($property['title']); ?></h2>
```

لو العنوان يحتوي HTML أو JavaScript، يتم عرضه كنص بدل تنفيذه كـ HTML. هذا يقلل XSS في سياق HTML Text. لو القيمة ستوضع داخل JavaScript أو URL أو CSS، يلزم Encoding مناسب للسياق.

### 4.9 `estate_image_path()`

تأخذ اسم ملف الصورة، تستخدم `basename` لإزالة أي مسار قبله، ثم ترجع مسارًا محليًا بالشكل `image/filename`. لو الاسم فارغ ترجع نصًا فارغًا. الهدف منع التعامل مع قيمة قاعدة البيانات كمسار ملفات مفتوح.

---

## 5. Signup وLogin وLogout

### 5.1 Signup — `signup.php`

**الهدف:** إضافة User جديد إلى جدول users.

تسلسل التنفيذ:

1. تحميل `db.php` و`auth.php`.
2. فحص أن Request من نوع POST.
3. التحقق من CSRF Token.
4. قراءة first_name وlast_name وemail وpassword وterms من POST.
5. إزالة المسافات الزائدة من الاسم والبريد باستخدام `trim`.
6. التأكد من أن الحقول المطلوبة ليست فارغة.
7. التأكد من موافقة المستخدم على Terms.
8. فحص صيغة البريد باستخدام `filter_var`.
9. تنفيذ SELECT للتأكد أن البريد غير مسجل.
10. تشفير كلمة المرور باستخدام `password_hash`.
11. تنفيذ INSERT.
12. عرض رسالة نجاح أو أخطاء Validation.

الجزء المهم:

```php
$hash = password_hash($password, PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    'INSERT INTO users (first_name, last_name, email, password)
     VALUES (?, ?, ?, ?)'
);
$stmt->execute([$first_name, $last_name, $email, $hash]);
```

**ليه `password_hash`؟** لا نخزن كلمة المرور نفسها. نخزن Hash، وعند Login نستخدم `password_verify` للمقارنة. `PASSWORD_DEFAULT` يسمح لـ PHP باختيار خوارزمية مناسبة افتراضيًا.

**ملاحظة مهمة:** INSERT لا يرسل `role`. هذه نقطة مقصودة حتى لا يستطيع المستخدم إنشاء حساب Admin من Form. يجب أن يكون في Schema عمود role له Default مناسب مثل user. وجود Default لم يتم إثباته من ملفات المشروع لأن SQL Schema غير مرفق.

### 5.2 Login — `login.php`

**الهدف:** التأكد من البريد وكلمة المرور وإنشاء Session للمستخدم.

1. تحميل اتصال DB وAuth.
2. قراءة Redirect المطلوب.
3. التأكد أن Redirect ضمن قائمة صفحات محلية مسموح بها.
4. عند POST، التحقق من CSRF.
5. فحص البريد وكلمة المرور.
6. تنفيذ SELECT للمستخدم بواسطة البريد.
7. لو المستخدم موجود، `password_verify` تقارن كلمة المرور بالـ Hash.
8. عند النجاح يتم تجديد Session ID.
9. تخزين user_id في Session.
10. Redirect إلى الصفحة المسموح بها.

```php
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

**ليه `session_regenerate_id(true)`؟** لتغيير Session ID بعد تسجيل الدخول وتقليل خطر Session Fixation.

الصفحة تستخدم رسالة عامة `Invalid email or password` حتى لا تكشف هل البريد مسجل أم لا.

### 5.3 Logout — `logout.php`

يحمل `auth.php`، ثم ينفذ `session_destroy` ويبدأ Session جديدة وبعدها يحول المستخدم إلى `index.php`.

**ملاحظة أمنية:** الرابط الحالي Logout يتم عبر GET، وليس Form POST محميًا بـ CSRF. الأفضل مستقبلًا جعل Logout عملية POST مع CSRF، وإفراغ Session وإزالة Cookie أيضًا. لا تعتبر هذه التحسينات منفذة حاليًا.

---

## 6. عرض العقارات — `index.php`

الصفحة الرئيسية تحمل `db.php` و`auth.php`، ثم تنفذ Query للعقارات المميزة:

```sql
SELECT id, title, location, price, property_type, status,
       beds, baths, sqft, image_url, price_period, featured
FROM properties
WHERE featured = 1
ORDER BY created_at DESC
```

- `SELECT` يحدد الأعمدة التي تحتاجها Cards بدل جلب كل شيء.
- `FROM properties` يحدد الجدول.
- `WHERE featured = 1` يعرض العقارات المميزة فقط.
- `ORDER BY created_at DESC` يعرض الأحدث أولًا.

بعد ذلك `fetchAll` يرجع النتائج في Array اسمها properties، والصفحة تعمل Loop على كل عقار وتطبع Card.

### تحميل Favorites للمستخدم الحالي

لو المستخدم مسجل:

1. تجلب الصفحة IDs العقارات المعروضة.
2. تنشئ عددًا مساويًا من Placeholders.
3. تنفذ Query واحدة لجلب العقارات المحفوظة لهذا المستخدم من بين العقارات المعروضة.
4. تجلب العدد الكلي للمفضلة باستخدام `COUNT(*)`.

بدل تنفيذ Query منفصلة لكل Card، يتم جلب IDs دفعة واحدة. هذا يقلل عدد الاستعلامات.

الصفحة الرئيسية لا تعرض كل العقارات؛ الاستعلام يحتوي `WHERE featured = 1`. صفحة البحث `search.php` هي المسؤولة عن عرض النتائج حسب الفلاتر.

---

## 7. Search وFiltering — `search.php`

### المدخلات

تقرأ الصفحة قيم GET التالية:

- `search`: نص البحث.
- `property_type`: نوع العقار.
- `status`: For Sale أو For Rent.
- `min_price`: أقل سعر.
- `max_price`: أعلى سعر.

استخدام GET مناسب للبحث؛ لأن شروط البحث تظهر في URL، ويمكن نسخ الرابط أو إعادة تحميل الصفحة بنفس الفلاتر.

### بناء WHERE بشكل ديناميكي

```php
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(title LIKE ? OR location LIKE ? OR city LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}
```

- `where` مصفوفة شروط SQL.
- `params` مصفوفة القيم بنفس ترتيب الـ Placeholders.
- `LIKE` يبحث عن النص داخل العنوان أو المكان أو المدينة.
- `%` تعني أي عدد من الحروف قبل أو بعد النص.

بعد ذلك يتم فحص نوع العقار والحالة والسعر. الكود لا يقبل أي قيمة عشوائية للنوع أو الحالة؛ يستخدم `in_array` بقائمة القيم المسموح بها.

ثم يتم تجميع الشروط:

```php
$sql = 'SELECT ... FROM properties';

if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY featured DESC, created_at DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$properties = $stmt->fetchAll();
```

- `implode(' AND ', $where)` يربط الشروط؛ أي يجب أن تتحقق كلها.
- `featured DESC` يجعل العقارات المميزة أولًا.
- `created_at DESC` يجعل الأحدث بعد ذلك.
- القيم نفسها لا تدمج داخل SQL؛ ترسل إلى execute.

### دالة `priceLabel()`

تأخذ Array لعقار وتجهز نص السعر. لو `price_period` تساوي monthly تضيف `/mo`، وإلا تعرض السعر الإجمالي. هذه دالة Formatting للعرض وليست Query.

**حدود الفلترة الحالية:** القيم المسموح بها في الكود لأنواع العقار هي Apartment وVilla وHouse، والحالة For Sale وFor Rent. إضافة قيم جديدة في قاعدة البيانات وحدها لا تكفي؛ يجب تحديث Validation وقوائم Form عند الحاجة.

---

## 8. تفاصيل العقار — `details.php`

### تحديد العقار

```php
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = $pdo->prepare('SELECT * FROM properties WHERE id = ?');
$stmt->execute([$id]);
$property = $stmt->fetch();
```

ID يأتي من URL مثل `details.php?id=12`. يتم تحويله إلى Integer ثم إرساله إلى Query كـ Parameter. لو لا يوجد عقار، تظل property فارغة وتعرض الصفحة حالة Not Found.

### بيانات إضافية مرتبطة بالعقار

بعد العثور على العقار، الصفحة تنفذ استعلامات منفصلة:

| الجدول | البيانات |
|---|---|
| `properties` | بيانات العقار الأساسية والصورة الرئيسية |
| `property_images` | صور المعرض وترتيبها وصورة الغلاف |
| `property_amenities` | Amenities المرتبطة بالعقار |
| `bookings` | هل يوجد حجز نشط لهذا العقار؟ |
| `favorites` | هل المستخدم الحالي حفظ هذا العقار؟ |

العقار الواحد قد يكون له عدة صور وعدة Amenities وعدة Bookings عبر الزمن. فصل البيانات في جداول مرتبطة يمنع تكرار بيانات العقار الأساسية في كل صورة أو Amenity.

### حالة الحجز

الكود يعتبر الحالات `pending` و`approved` حالات نشطة. صفحة التفاصيل تفحص هل يوجد حجز نشط للعقار، كما تفحص هل المستخدم الحالي لديه حجز نشط آخر. الهدف عرض حالة مناسبة وتعطيل/توضيح الحجز حسب البيانات الحالية.

### JavaScript في نموذج الحجز

الصفحة تحتوي Validation للـ Date في المتصفح مثل منع تاريخ سابق وإظهار رسالة خطأ. هذا لتحسين User Experience فقط. الحماية الحقيقية موجودة مرة أخرى في `booking.php`.

---

## 9. Favorites — من الضغط على القلب إلى MySQL

الملفات المرتبطة:
- `index.php` و`search.php` و`details.php`: عرض زر القلب وحالته.
- `js/favorites.js`: التقاط الضغط وإرسال Fetch.
- `favorites.php`: تنفيذ العملية على السيرفر وعرض صفحة Favorites.
- `profile.php`: عرض المفضلات داخل Profile.

### 9.1 كيف يتعرف JavaScript على الزر؟

السكريبت يستخدم Event Delegation:

```javascript
document.addEventListener('click', function (e) {
    const btn = e.target.closest(
        '.favorite-btn, .btn-favorite, .btn-favorite-detail'
    );
    if (!btn) return;
});
```

بدل إضافة Listener لكل زر، يوجد Listener واحد على document. عند الضغط يبحث `closest` عن أقرب عنصر يحمل أحد Classes الخاصة بزر Favorite.

### 9.2 ماذا يحدث بعد الضغط؟

1. يتأكد السكريبت أن الضغط على Favorite Button.
2. يمنع السلوك الافتراضي أو انتقال الضغط إلى Card عند الحاجة.
3. يفحص قيمة `window.Relocate.isLoggedIn`.
4. لو المستخدم غير مسجل، يعرض تنبيه أو رابط Login.
5. يمنع الضغط المتكرر أثناء الطلب باستخدام حالة Loading.
6. يقرأ Property ID من data attributes.
7. يحدد هل العملية Add أم Remove حسب حالة القلب الحالية.
8. يقرأ CSRF Token.
9. يرسل Fetch POST إلى `favorites.php`.
10. يستقبل JSON ويتعامل مع حالات النجاح والفشل.
11. يحدث كل أزرار نفس العقار والعدادات في الواجهة.

### 9.3 Optimistic UI

السكريبت قد يغير شكل الزر قبل وصول رد السيرفر. هذا يسمى Optimistic UI: يشعر المستخدم أن العملية فورية. لكن لو السيرفر رجع Error، يجب إعادة الواجهة للحالة الصحيحة وإظهار رسالة. تغيير القلب في المتصفح وحده ليس دليلًا أن البيانات حفظت في DB.

### 9.4 `favorites.php` كـ Backend Endpoint

عند POST:

1. يتعرف هل الطلب AJAX أم Form عادي.
2. يتأكد من Login.
3. يتحقق من CSRF Token.
4. يقرأ `property_id` و`action`.
5. يتأكد أن العقار موجود في `properties`.
6. ينفذ العملية المطلوبة.
7. يحسب عدد Favorites الحالي.
8. يرجع JSON لطلب AJAX أو Redirect مع Flash Message للطلب العادي.

إضافة Favorite:

```sql
INSERT IGNORE INTO favorites (user_id, property_id)
VALUES (?, ?)
```

حذف Favorite:

```sql
DELETE FROM favorites
WHERE user_id = ? AND property_id = ?
```

الشرطين معًا مهمين: `user_id` و`property_id`. هذا يمنع المستخدم من حذف Favorite تخص مستخدمًا آخر بمجرد تغيير ID في Request.

عرض Favorites يستخدم JOIN:

```sql
SELECT p.id, p.title, p.location, p.city, p.price,
       p.image_url, f.created_at AS saved_at
FROM favorites f
JOIN properties p ON p.id = f.property_id
WHERE f.user_id = ?
ORDER BY f.created_at DESC
```

`favorites` يخزن العلاقة بين المستخدم والعقار، و`properties` يحتوي تفاصيل العقار. JOIN يجمع البيانات في نتيجة واحدة.

**ملاحظة قاعدة البيانات:** `INSERT IGNORE` يتعامل مع التكرار وفق Unique Constraint الموجود في DB. يجب أن يكون هناك قيد فريد على `(user_id, property_id)` حتى يكون منع التكرار مضمونًا على مستوى قاعدة البيانات. ملف Schema غير موجود بالمستودع، لذلك لا أؤكد وجود هذا القيد دون فحص قاعدة البيانات نفسها.

---

## 10. Booking — إنشاء وإلغاء حجز Tour

الملفات المرتبطة:
- `details.php`: نموذج إنشاء الحجز.
- `booking.php`: التحقق والتنفيذ.
- `profile.php`: عرض الحجوزات وإرسال طلب الإلغاء.
- `admin.php`: عرض طلبات الحجز للإدارة.
- `admin_actions.php`: قبول أو رفض الطلب.

### 10.1 بيانات Form

نموذج `details.php` يرسل POST إلى `booking.php` ويحتوي:
- `property_id`: العقار المطلوب.
- `booking_date`: تاريخ الـ Tour.
- `message`: رسالة اختيارية.
- `csrf_token`: حماية CSRF.
- `action`: عند الإلغاء تكون `cancel`.
- `return_url`: الصفحة المحلية التي يرجع إليها المستخدم.

### 10.2 التحقق قبل INSERT

`booking.php` يفحص:
- المستخدم مسجل الدخول.
- Request من نوع POST.
- CSRF Token صحيح.
- Property ID رقم صالح.
- تاريخ الحجز غير فارغ.
- صيغة التاريخ تطابق `YYYY-MM-DD`.
- التاريخ تاريخ تقويمي صحيح، وليس مجرد نص يشبه التاريخ.
- التاريخ ليس قبل اليوم.
- الرسالة لا تتجاوز 1000 حرف.

التحقق من التاريخ يتم باستخدام Regex ثم `DateTime::createFromFormat` ومقارنة الناتج بالنص الأصلي. Regex وحده لا يكفي؛ لأن `2026-02-31` مثلًا يطابق شكل التاريخ لكنه ليس تاريخًا صحيحًا.

### 10.3 لماذا Transaction؟

عملية الحجز ليست INSERT فقط. قبل الإضافة يجب التأكد من المستخدم والعقار وعدم وجود حجز نشط متعارض. لو فحصنا ثم أضفنا بدون Transaction/Lock، يمكن أن يصل طلبان في نفس اللحظة ويجتازا الفحص معًا.

```php
$pdo->beginTransaction();

// SELECT ... FOR UPDATE
// validation queries
// INSERT booking

$pdo->commit();
```

لو حدثت مشكلة:

```php
if ($pdo->inTransaction()) {
    $pdo->rollBack();
}
```

- `beginTransaction` يبدأ مجموعة عمليات كوحدة واحدة.
- `FOR UPDATE` يطلب Lock على الصفوف المحددة حتى نهاية Transaction في محركات تدعم ذلك مثل InnoDB.
- `commit` يثبت العملية.
- `rollBack` يلغي التغييرات غير المثبتة.

### 10.4 قواعد الحجز التي يفحصها الكود

الحالات التي يعتبرها الكود Active هي `pending` و`approved`.

**Rule A — نفس المستخدم لا يحجز نفس العقار مرتين بحجز نشط:**

```sql
SELECT id
FROM bookings
WHERE user_id = ?
  AND property_id = ?
  AND status IN ('pending', 'approved')
LIMIT 1
FOR UPDATE
```

**Rule B — المستخدم لا يملك حجزًا نشطًا آخر في أي عقار:**

```sql
SELECT id
FROM bookings
WHERE user_id = ?
  AND status IN ('pending', 'approved')
LIMIT 1
FOR UPDATE
```

**Rule C — العقار لا يملك حجزًا نشطًا آخر:**

```sql
SELECT id
FROM bookings
WHERE property_id = ?
  AND status IN ('pending', 'approved')
LIMIT 1
FOR UPDATE
```

قبل الفحص، الكود يقفل Row المستخدم ثم Row العقار باستخدام `SELECT ... FOR UPDATE`. بعد نجاح الفحوصات يضيف الحجز بحالة `pending`:

```sql
INSERT INTO bookings
(user_id, property_id, booking_date, message, status)
VALUES (?, ?, ?, ?, ?)
```

### 10.5 لماذا نقفل المستخدم والعقار؟

- قفل المستخدم يساعد على تسلسل محاولات الحجز المتزامنة لنفس المستخدم.
- قفل العقار يساعد على تسلسل محاولات الحجز المتزامنة لنفس العقار.
- هذا يقلل Race Conditions بين Requests المتزامنة.

لكن صحة هذه الحماية تعتمد على Storage Engine المناسب، وعلى طريقة تعريف الجداول والقيود. الكود يتعامل أيضًا مع PDOException Code `23000` باعتباره تعارضًا محتملًا في Unique Constraint. **لا يمكن تأكيد وجود Unique Indexes المطلوبة من المستودع وحده لأن ملف Schema غير موجود.** يجب مراجعة قاعدة البيانات الفعلية للتأكد من أن القيود متوافقة مع قواعد العمل.

### 10.6 AJAX أم Form عادي؟

`booking.php` يتعرف على AJAX من Headers أو وجود `ajax` في POST.

- AJAX: يرجع JSON مع HTTP Status Code مناسب مثل 401 أو 403 أو 404 أو 422 أو 500.
- Form عادي: يخزن Flash Message في Session ثم يعمل Redirect.

### 10.7 إلغاء الحجز

عند `action=cancel`:

1. يقرأ `booking_id`.
2. يبدأ Transaction.
3. يبحث عن الحجز بشرط `booking_id` و`user_id` معًا.
4. يستخدم `FOR UPDATE`.
5. لو الحجز غير موجود أو لا يخص المستخدم يرفض العملية.
6. يسمح بالإلغاء فقط لو الحالة `pending` أو `approved`.
7. يحدث `status` إلى `cancelled` بدل حذف الصف.
8. لو كان Approved، يفحص هل يوجد حجز نشط آخر على العقار.
9. لو لا يوجد، يعيد `is_available` إلى 1.
10. ينفذ Commit.

الاستعلام المهم:

```sql
SELECT id, user_id, property_id, status
FROM bookings
WHERE id = ? AND user_id = ?
FOR UPDATE
```

إضافة `user_id` إلى WHERE هي Ownership Check، وتمنع مستخدمًا من إلغاء حجز شخص آخر بتغيير booking_id.

**لماذا لا نحذف الحجز؟** تغيير الحالة إلى `cancelled` يحافظ على History ويجعل الإدارة قادرة على معرفة أن الطلب تم إنشاؤه ثم إلغاؤه.

---

## 11. Admin Dashboard — إدارة العقارات والحجوزات

الملفات:
- `admin.php`: عرض Dashboard والبيانات والنماذج.
- `admin_actions.php`: Backend Actions.
- `includes/auth.php`: التأكد من Admin Role.
- `includes/image_upload.php`: رفع الصور.

### 11.1 حماية لوحة الإدارة

أول ما يحدث في `admin.php`:

```php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';

require_admin($pdo);
```

يعني أن كل ما بعد ذلك لا ينفذ إلا بعد التأكد من صلاحية Admin. نفس الحماية موجودة في `admin_actions.php`؛ فلا يمكن تجاوز الصلاحيات بإرسال POST مباشر إلى Endpoint.

### 11.2 Dashboard Statistics

`admin.php` يحسب Total Estates من properties، وTotal Users من users، وTotal Bookings من bookings. أعداد الحجوزات حسب الحالة تأتي من:

```sql
SELECT status, COUNT(*) AS cnt
FROM bookings
GROUP BY status
```

`GROUP BY` يجمع الصفوف التي لها نفس status، و`COUNT` يحسب عددها. PHP يمر على النتائج ويضع كل عدد في مكانه داخل مصفوفة الإحصائيات.

### 11.3 البحث عن العقارات داخل Admin

المدخلات:
- `q`: نص يبحث في title وlocation وcity.
- `property_type`: نوع العقار.
- `status`: For Sale أو For Rent.
- `is_available`: متاح أو غير متاح.

نفس فكرة Dynamic WHERE في `search.php`: شروط اختيارية مع Parameters منفصلة. النتيجة ترتب بالأحدث.

### 11.4 البحث عن الحجوزات

`admin.php` يقرأ `booking_status` و`booking_q`. البحث النصي يكون في اسم المستخدم الأول والأخير والبريد الإلكتروني وعنوان العقار.

يستخدم JOIN:

```sql
FROM bookings b
JOIN users u ON u.id = b.user_id
JOIN properties p ON p.id = b.property_id
```

لأن booking يحتوي IDs، لكن اسم المستخدم وعنوان العقار موجودان في جداول أخرى. JOIN يجلب البيانات المرتبطة في Query واحدة.

الترتيب يستخدم `FIELD` لتقديم الحالات حسب ترتيب محدد في الكود: pending ثم approved ثم rejected ثم cancelled، وبعد ذلك الأحدث.

### 11.5 فصل العرض عن التنفيذ

`admin.php` يحتوي Forms تعرض بيانات العقار وتجمع المدخلات. عند Submit يتم إرسالها إلى `admin_actions.php`.

Form إنشاء أو تعديل عقار يستخدم:
- `method="post"`.
- `enctype="multipart/form-data"` لأن الطلب يحتوي ملفات.
- `action` hidden يحدد العملية.
- `property_id` في حالة التعديل.
- `csrf_token`.
- حقول العقار.
- `images[]` لرفع أكثر من صورة.

هذا الفصل يجعل `admin.php` مسؤولًا عن عرض الواجهة، و`admin_actions.php` مسؤولًا عن عمليات الكتابة.

### 11.6 `parse_estate_input()`

هذه Function داخل `admin_actions.php`، تستقبل POST Array وترجع `errors` و`data`.

وظيفتها:
1. قراءة الحقول وتحويلها إلى Strings.
2. استخدام trim لإزالة المسافات الخارجية.
3. التحقق من Title وLocation وأن طول كل منهما لا يتجاوز 100.
4. التحقق من City وطولها.
5. التأكد أن Price رقم موجب.
6. قبول `price_period` فقط total أو monthly.
7. قبول `property_type` فقط Apartment أو Villa أو House.
8. قبول `status` فقط For Sale أو For Rent.
9. التأكد أن beds وbaths أرقام غير سالبة.
10. التأكد أن sqft رقم موجب.
11. التأكد من صحة Virtual Tour URL لو تم إدخاله.
12. التحقق أن Latitude بين -90 و90 وأن Longitude بين -180 و180.
13. تجهيز القيم النهائية بأرقام أو null حسب الحاجة.

ليه نعمل Function منفصلة؟ حتى لا نكرر Validation نفسها في Create وUpdate، ويكون عندنا شكل موحد للبيانات قبل SQL.

### 11.7 Create Estate

عند `action=create_estate`:

1. ينادي `parse_estate_input`.
2. يقرأ الصور من `$_FILES['images']`.
3. يحول Multi-file input إلى قائمة ملفات مفردة بواسطة `normalize_image_files`.
4. يرفع كل صورة باستخدام `upload_estate_image`.
5. لو ظهر Error، يحذف الملفات الجديدة التي لم تعد مستخدمة ويوقف العملية.
6. يبدأ Transaction.
7. ينفذ INSERT في properties.
8. يقرأ ID الجديد باستخدام `lastInsertId`.
9. يضيف الصور إلى property_images.
10. أول صورة يتم تعليمها `is_cover=1` والباقي 0.
11. ينفذ Commit.
12. يخزن Flash Success ثم يرجع إلى Admin Estates.

الحقول التي يكتبها INSERT تشمل title وlocation وcity وdescription وprice وprice_period وproperty_type وstatus وavailability وfurnished وfeatured وsource_ref وbeds وbaths وsqft وimage_url وvirtual_tour_url وlatitude وlongitude.

### 11.8 Update Estate

عند `action=update_estate`:

1. يتأكد من property_id.
2. يعيد Validation باستخدام `parse_estate_input`.
3. يرفع الصور الجديدة إن وجدت.
4. يقرأ `remove_image_ids` لتحديد الصور المطلوب حذفها من Gallery.
5. يقرأ `cover_image_id` لتحديد صورة الغلاف.
6. يبدأ Transaction ويقفل صف العقار.
7. يتأكد أن العقار ما زال موجودًا.
8. يحذف صفوف الصور المحددة من property_images.
9. يضيف الصور الجديدة بترتيب sort_order جديد.
10. يختار صورة الغلاف من الصور المتبقية أو الجديدة.
11. يجعل `is_cover=0` لكل صور العقار ثم `is_cover=1` للصورة المختارة.
12. يحدث بيانات properties، بما فيها image_url للصورة الرئيسية.
13. Commit.
14. بعد نجاح DB update، يحاول حذف الصور المحلية التي لم تعد مستخدمة.

حذف Row الصورة من Gallery لا يعني حذف الملف مباشرة. يتم فحص هل الملف ما زال مستخدمًا في properties أو property_images قبل حذفه من مجلد image/.

### 11.9 Delete Estate

عند `action=delete_estate`:

1. يبدأ Transaction.
2. يقفل العقار ويتأكد أنه موجود.
3. يجمع أسماء الصور المرتبطة به.
4. يحذف صفوف property_images.
5. يحذف property_amenities.
6. يحذف Favorites الخاصة بالعقار.
7. يحذف Bookings الخاصة بالعقار.
8. يحذف العقار من properties.
9. Commit.
10. بعد نجاح الحذف، يفحص كل صورة ويحذف الملف فقط لو لم يعد مستخدمًا.

**تحذير مهم:** حذف العقار من Admin يحذف أيضًا الحجوزات المرتبطة به من قاعدة البيانات. هذا ليس مجرد تغيير Status؛ إنه حذف لسجل الحجز المرتبط بالعقار. لو مطلوب الاحتفاظ بسجل الحجوزات لأغراض تاريخية، يجب تغيير سياسة الحذف قبل استخدام النظام على بيانات حقيقية.

### 11.10 Approve Booking

عند `action=approve_booking`:

1. يبدأ Transaction.
2. يقفل صف الحجز.
3. يتأكد أن الحجز موجود وحالته pending.
4. يقفل العقار المرتبط.
5. يتأكد أن العقار موجود ومتاح.
6. يفحص عدم وجود حجز approved آخر لنفس العقار.
7. يحدث الحجز إلى approved.
8. يحدث العقار إلى `is_available=0`.
9. Commit.

إذًا الموافقة لا تغير Booking Status فقط؛ بل تغير Availability للعقار أيضًا.

### 11.11 Reject Booking

عند `action=reject_booking`:

1. يبدأ Transaction.
2. يقفل صف الحجز.
3. يتأكد أن الحجز موجود.
4. يسمح بالرفض فقط لو حالته pending.
5. يحدث الحالة إلى rejected.
6. Commit.

رفض الحجز لا يحذف السجل.

### 11.12 لماذا نستخدم POST وCSRF في Admin؟

`admin_actions.php` يرفض أي Request ليس POST، ويستدعي `require_admin` قبل تنفيذ أي Action، ويتحقق من CSRF، ويقرأ action ويختار العملية، ويستخدم Prepared Statements وTransactions، ثم يرجع Redirect إلى تبويب Estates أو Bookings.

لا يكفي أن يكون زر Delete مخفيًا عن المستخدم العادي؛ الحماية الحقيقية في Endpoint نفسه.

---

## 12. Local Image Upload — الصور داخل المشروع

الملف: `includes/image_upload.php`

المشروع الحالي يستخدم مجلد `image/` محليًا. قاعدة البيانات تحتفظ باسم الصورة في `image_url`، والملف نفسه موجود داخل مجلد المشروع. لا يتم تخزين محتوى الصورة Binary داخل MySQL في هذا المسار.

### 12.1 Constants

```php
define('ESTATE_IMAGE_DIR', __DIR__ . '/../image');
define('ESTATE_MAX_IMAGE_SIZE', 5 * 1024 * 1024);
```

- `ESTATE_IMAGE_DIR`: المسار الفعلي لمجلد image.
- `ESTATE_MAX_IMAGE_SIZE`: حد أقصى 5 MB لكل صورة.

### 12.2 `upload_estate_image()`

تستقبل Array تمثل ملفًا من `$_FILES` وترجع Array بنتيجة العملية.

الخطوات:
1. تقرأ Upload Error Code.
2. لو PHP أبلغ عن خطأ Upload، ترجع رسالة مناسبة.
3. تتأكد أن الملف Temporary Upload حقيقي باستخدام `is_uploaded_file`.
4. تتأكد أن الحجم أكبر من صفر ولا يتجاوز 5 MB.
5. تستخدم `getimagesize` لفحص محتوى الملف الفعلي.
6. تقبل JPEG وPNG وWEBP فقط.
7. تقارن Extension باسم الملف مع نوع الصورة الحقيقي.
8. تنشئ مجلد image لو غير موجود.
9. تنشئ اسمًا جديدًا يبدأ بـ `estate_` باستخدام `uniqid`.
10. تستخدم `move_uploaded_file` لنقل الملف إلى مجلد image.
11. ترجع اسم الملف الجديد.

نتيجة النجاح:

```php
['success' => true, 'filename' => $newFilename]
```

نتيجة الفشل:

```php
['success' => false, 'error' => '...']
```

### 12.3 لماذا لا نثق في `$_FILES['type']`؟

قيمة MIME المرسلة من المتصفح يمكن تزويرها. لذلك الكود يفحص محتوى الملف بواسطة `getimagesize`، ويتأكد من نوع الصورة الفعلي، ثم يطابقه مع Extension مسموح.

### 12.4 `normalize_image_files()`

HTML input الذي يستخدم `name="images[]"` يرسل Arrays متوازية مثل name وtmp_name وerror وsize.

الدالة تحولهم إلى List من Arrays، كل Array تمثل صورة واحدة. هذا يجعل Loop الرفع أبسط؛ كل مرة يتم استدعاء `upload_estate_image` بملف واحد.

### 12.5 `delete_local_image_if_unused()`

قبل حذف صورة:
1. تستخدم `basename` للحصول على اسم الملف فقط.
2. ترفض الاسم الفارغ أو الذي يحتوي `..`.
3. تبحث عن الاسم في `properties.image_url`.
4. لو ما زال مستخدمًا، لا تحذفه.
5. تبحث عنه في `property_images.image_url`.
6. لو ما زال مستخدمًا، لا تحذفه.
7. لو غير مستخدم في الجدولين، تحذف الملف من Disk باستخدام `unlink`.

هذا يمنع حذف صورة ما زال عقار آخر أو Gallery يستخدمها.

### 12.6 العلاقة بين اسم الصورة وDatabase

مثال:
- الملف الفعلي: `image/estate_example.jpg`
- القيمة المخزنة في DB: `estate_example.jpg`
- عند العرض: `estate_image_path` يرجع `image/estate_example.jpg`.

لا تخزن المسار المطلق من جهاز المطور في DB؛ لأنه لن يعمل على جهاز آخر.

**ملاحظة:** الصور القديمة داخل مجلد image/ لا يتم حذفها لمجرد أنها غير مرتبطة بعقار؛ دالة الحذف تعمل عند عمليات Admin المحددة فقط. لا تحذف ملفات الصور يدويًا قبل التأكد من عدم استخدامها في DB.

---

## 13. Profile — `profile.php`

الصفحة تبدأ بتحميل `db.php` و`auth.php` ثم تستدعي `require_login`. بالتالي لا يمكن للزائر الوصول إلى بيانات Profile.

### البيانات التي تجلبها

1. بيانات المستخدم من users باستخدام user_id القادم من Session.
2. Favorites من favorites مع JOIN على properties.
3. Bookings من bookings مع JOIN على properties.

جدول favorites لا يحتاج تكرار عنوان وصورة وسعر العقار؛ يكفيه تخزين user_id وproperty_id. عند فتح Profile، نربط الجدولين للحصول على بيانات العرض.

ونفس الفكرة في bookings: جدول الحجز يحتفظ ببيانات الحجز وIDs، بينما properties يحتفظ بتفاصيل العقار.

### إلغاء الحجز من Profile

Form الإلغاء يرسل إلى `booking.php` مع `action=cancel` و`booking_id` و`csrf_token`. لكن Profile لا يقرر وحده أن المستخدم يملك الحجز؛ `booking.php` يعيد التحقق من booking_id وuser_id على السيرفر.

### إزالة Favorite

Form إزالة المفضلة يرسل إلى `favorites.php` مع `action=remove` و`property_id` و`csrf_token`. والـ Backend يعيد التحقق من Login وCSRF ويستخدم user_id الحالي في SQL.

---

## 14. فهم الجداول والعلاقات من الكود

لا يوجد ملف SQL Schema داخل المستودع وقت التحديث، لذلك هذا القسم يشرح الجداول التي ظهرت في Queries وعمليات الكتابة، وليس بديلًا عن ERD أو CREATE TABLE script.

| الجدول | دوره كما يظهر من الكود |
|---|---|
| `users` | حسابات المستخدمين وبيانات الدخول وRole |
| `properties` | بيانات العقارات الأساسية |
| `favorites` | العلاقة بين المستخدم والعقار المحفوظ |
| `bookings` | طلبات حجز Tour وحالاتها |
| `property_images` | صور Gallery المرتبطة بالعقار |
| `property_amenities` | Amenities المرتبطة بالعقار |

### علاقات منطقية

- users إلى favorites: المستخدم يمكن أن يحفظ عدة عقارات.
- properties إلى favorites: العقار يمكن أن يكون Favorite عند عدة مستخدمين.
- users إلى bookings: المستخدم يمكن أن يكون لديه عدة سجلات حجز عبر الزمن.
- properties إلى bookings: العقار يمكن أن يكون له عدة سجلات حجز تاريخية.
- properties إلى property_images: العقار يمكن أن يحتوي عدة صور.
- properties إلى property_amenities: العقار يمكن أن يحتوي عدة Amenities.

### لماذا favorites جدول مستقل؟

لأن العلاقة بين Users وProperties هي Many-to-Many. جدول favorites يعمل كـ Junction Table ويحتفظ بالمفتاحين مع created_at.

### لماذا property_images جدول مستقل؟

لأن العقار قد يكون له صور كثيرة. لو وضعنا كل الصور في عمود واحد داخل properties سنضطر لتخزين قائمة معقدة في قيمة واحدة، ويصبح البحث والترتيب والحذف أصعب.

### لماذا bookings جدول مستقل؟

لأن الحجز له بيانات خاصة به مثل booking_date وmessage وstatus وcreated_at، وليس مجرد Boolean داخل properties. وجود جدول منفصل يسمح بتتبع تاريخ الطلبات.

### حالات الحجز التي يتعامل معها الكود

| Status | معناها في تدفق الكود |
|---|---|
| `pending` | طلب جديد ينتظر قرار Admin |
| `approved` | طلب تمت الموافقة عليه |
| `rejected` | طلب تم رفضه |
| `cancelled` | طلب ألغاه المستخدم |

الحالات `pending` و`approved` تعتبر Active عند فحوصات إنشاء حجز جديد.

### أهم الأعمدة التي يستخدمها الكود

**users:** `id`, `first_name`, `last_name`, `email`, `password`, `role`, `created_at`.

**properties:** `id`, `title`, `location`, `city`, `description`, `price`, `price_period`, `property_type`, `status`, `is_available`, `is_furnished`, `featured`, `source_ref`, `beds`, `baths`, `sqft`, `image_url`, `virtual_tour_url`, `latitude`, `longitude`, `created_at`.

**favorites:** `user_id`, `property_id`, `created_at`.

**bookings:** `id`, `user_id`, `property_id`, `booking_date`, `message`, `status`, `created_at`.

**property_images:** `id`, `property_id`, `image_url`, `is_cover`, `sort_order`.

**property_amenities:** `property_id` و`amenity`.

هذه أسماء الأعمدة التي ظهرت في الاستعلامات، وليست إثباتًا لأنواع Data Types أو كل Constraints. راجع قاعدة البيانات الفعلية قبل تعديل Schema.

---

## 15. JavaScript وCSS والواجهة

### `js/favorites.js`

مسؤول عن تفاعل Favorites فقط، وليس عن حفظ البيانات بنفسه. الحفظ الحقيقي يتم في `favorites.php`.

| الدالة | وظيفتها |
|---|---|
| `showToast(messageHtml, autoHideDelay)` | إظهار رسالة مؤقتة للمستخدم |
| `updateFavoriteButtonUI(btn, isFavorited)` | تحديث شكل زر القلب وحالته |
| `updateBadgeCounters(count)` | تحديث عدادات Favorites |
| `checkFavoritesEmptyState()` | التعامل مع حالة القائمة الفارغة |

### Event Delegation

Listener واحد على document يراقب الضغط على Buttons مطابقة. هذا يقلل عدد Event Listeners، ويجعل التعامل مع عناصر الصفحة المتكررة أسهل.

### Fetch

Fetch يرسل HTTP Request من JavaScript إلى PHP. في Favorites يتم إرسال POST Data، ثم قراءة JSON Response.

لازم نميز بين:
- Network Error: الاتصال نفسه فشل.
- HTTP Error: السيرفر رجع Status مثل 401 أو 403 أو 500.
- Application Error: السيرفر رجع JSON فيه success=false.
- Success: السيرفر أكد تنفيذ العملية.

### `css/style.css`

الملف يحتوي:
- CSS Variables للألوان والظلال والـ Radius.
- Global Styles للصفحة والخطوط.
- Button Styles.
- Navbar.
- Property Cards.
- Forms.
- Welcome Hero.
- Profile Tabs.
- Details Gallery.
- Favorite Buttons وAnimations.
- Booking Form وValidation Messages.
- Responsive Rules للموبايل.
- Focus styles لتحسين استخدام Keyboard.

Bootstrap يوفر Grid System وCards وForms وNavbar وUtilities. المشروع يستخدم Bootstrap CSS وBootstrap Bundle JS، بالإضافة إلى Font Awesome Icons وGoogle Fonts من CDN في الصفحات التي تشير إليها.

**ملاحظة:** وجود CSS classes خاصة بالخريطة لا يعني أن هناك Map Feature مكتملة؛ لا توجد صفحة Map مستقلة في شجرة الملفات الحالية التي تمت مراجعتها.

---

## 16. Security — ما الموجود وما الذي يحتاج مراجعة؟

| الموضوع | الموجود في الكود | ملاحظات |
|---|---|---|
| SQL Injection | PDO Prepared Statements في الاستعلامات ذات المدخلات | راجع أي Query جديدة بنفس القاعدة |
| Password Storage | `password_hash` | Login يستخدم `password_verify` |
| Session Cookie | HttpOnly وSameSite وStrict Mode | إعدادات الإنتاج تحتاج مراجعة HTTPS وSecure |
| Session Fixation | `session_regenerate_id` بعد Login | يجدد ID بعد المصادقة |
| CSRF | Token في Forms والتحقق في POST Endpoints الرئيسية | Logout الحالي GET ويحتاج تحسين |
| XSS | `e()` باستخدام htmlspecialchars | استخدم Encoding مناسبًا لكل Context |
| Admin Authorization | `require_admin` في الصفحة والـ Endpoint | يعتمد على role الفعلي في DB |
| Ownership | إلغاء الحجز يربط booking_id بـ user_id | يمنع إلغاء حجز مستخدم آخر |
| File Upload | فحص الحجم ومحتوى الصورة والامتداد | راجع صلاحيات المجلد وإعدادات PHP |
| File Cleanup | فحص استخدام الصورة قبل unlink | لا يحذف الصور المستخدمة في الجدولين |
| Booking Concurrency | Transactions و`FOR UPDATE` | يعتمد على InnoDB والـ Schema والـ Indexes |

### ملاحظات تحتاج مراجعة قبل Production

1. Logout حاليًا يعمل عبر GET؛ الأفضل تحويله إلى POST مع CSRF وإزالة Session Cookie.
2. تأكد من وجود Unique Index مناسب على `favorites(user_id, property_id)`.
3. راجع Unique Constraints الخاصة بالحجز؛ الكود يتعامل مع SQLSTATE 23000 لكن Schema غير موجود بالمستودع.
4. تأكد أن جداول العمليات التي تعتمد على Transactions وFOR UPDATE تستخدم InnoDB.
5. إعداد DB الحالي root بدون Password ومناسب لتجربة محلية فقط؛ لا تستخدمه على Server عام.
6. راجع إعداد HTTPS وSecure Cookie في Production.
7. حذف Estate يحذف Bookings المرتبطة به؛ هذا قد لا يناسب نظامًا يحتاج Booking History.
8. بعض الصفحات تعرض رسائل عامة عند Exception؛ هذا جيد لإخفاء التفاصيل، لكن Server Logging غير موضح في الملفات التي تمت مراجعتها.

---

## 17. إعداد وتشغيل المشروع على XAMPP

### المتطلبات

- XAMPP يحتوي Apache وPHP وMySQL/MariaDB.
- متصفح.
- قاعدة بيانات باسم `real_estate_db`.
- ملفات المشروع داخل `htdocs`.

### خطوات التشغيل

1. انسخ المشروع إلى `C:\xampp\htdocs\project`.
2. افتح XAMPP Control Panel.
3. شغّل Apache.
4. شغّل MySQL.
5. تأكد من Port الخاص بـ MySQL. الكود الحالي مضبوط على 3307.
6. أنشئ Database باسم `real_estate_db`.
7. جهّز الجداول والأعمدة التي يستخدمها الكود.
8. افتح `config/db.php` وتأكد من Host وPort وDatabase وUsername وPassword.
9. افتح `http://localhost/project/welcome.php`.
10. استخدم Sign Up لإنشاء حساب User، ثم Login.

### إعداد Admin

الكود يقرأ role من جدول users. لإنشاء Admin يجب أن يكون عمود role موجودًا في DB، وأن يتم تعيين القيمة admin للحساب المطلوب من خلال أداة إدارة قاعدة البيانات بعد التأكد من البريد الصحيح.

مثال SQL توضيحي فقط، بشرط أن يكون عمود role موجودًا:

```sql
UPDATE users
SET role = 'admin'
WHERE email = 'admin@example.com';
```

لا تضف Role إلى Signup Form؛ لأن ذلك يسمح لأي مستخدم بطلب صلاحية Admin.

### الصور

تأكد أن مجلد `image/` موجود وقابل للكتابة بواسطة PHP/Apache. رفع الصور يحتاج Form يستخدم `enctype="multipart/form-data"`. إعدادات PHP مثل `upload_max_filesize` و`post_max_size` يجب أن تسمح بالملفات المطلوبة؛ حد التطبيق للصورة الواحدة 5 MB، لكن إعدادات PHP قد تمنع الملف قبل وصوله إلى الكود.

### مشاكل شائعة

| المشكلة | ما الذي تراجعه؟ |
|---|---|
| Database connection error | MySQL شغال؟ Port صحيح؟ DB موجودة؟ Username/Password صحيحان؟ |
| Unknown database | أنشئ real_estate_db أو صحح الاسم في db.php |
| Table doesn't exist | Schema غير مستورد أو أسماء الجداول مختلفة |
| Unknown column role | أضف/صحح عمود role حسب تصميم قاعدة البيانات |
| Admin Access Denied | تأكد أن المستخدم موجود وأن role في DB تساوي admin |
| Image upload failed | صلاحيات مجلد image وإعدادات PHP وحجم الصورة |
| Booking لا يتم | حالة is_available والتاريخ والـ Active Bookings وSchema |
| الصور لا تظهر | تأكد أن القيمة المخزنة اسم ملف موجود داخل image/ |

**تنبيه:** المستودع لا يحتوي SQL file لإنشاء قاعدة البيانات في النسخة التي تمت مراجعتها. لذلك لا يمكن تشغيل نسخة جديدة من الصفر بمجرد Clone من غير توفير Schema الصحيح من قاعدة البيانات المستخدمة في المشروع.

---

## 18. سيناريوهات اختبار عملية

### Authentication

- أنشئ User جديد.
- جرّب تسجيل الدخول ببريد غير صحيح.
- جرّب كلمة مرور خاطئة.
- تأكد أن المستخدم بعد Login يستطيع فتح Profile.
- افتح `profile.php` في نافذة Private بدون Login وتأكد من Redirect.

### Favorites

- افتح عقارًا واضغط القلب.
- تأكد أن صفًا أضيف إلى favorites.
- اضغط مرة أخرى وتأكد من إزالة العلاقة.
- جرّب إضافة نفس العقار مرتين.
- جرّب إرسال property_id غير موجود.
- جرّب تنفيذ Request بدون CSRF Token.

### Booking

- احجز عقارًا بتاريخ اليوم أو تاريخ مستقبلي.
- جرّب تاريخًا سابقًا.
- جرّب تاريخًا غير صحيح.
- حاول حجز عقار غير متاح.
- حاول إنشاء حجز نشط آخر لنفس المستخدم.
- جرّب مستخدمًا آخر مع عقار عليه حجز نشط.
- ألغِ حجزًا Pending.
- تأكد أن السجل أصبح cancelled ولم يتم حذفه.
- جرّب إلغاء Booking ID يخص مستخدمًا آخر.

### Admin

- افتح `admin.php` كزائر.
- افتح `admin.php` كمستخدم role=user.
- افتح `admin.php` كمستخدم role=admin.
- أضف عقارًا بدون صورة.
- أضف عقارًا بصور متعددة.
- عدّل بيانات عقار.
- غيّر صورة الغلاف.
- احذف صورة من Gallery وتأكد أنها لا تحذف من Disk إذا كانت مستخدمة في مكان آخر.
- وافق على Booking Pending.
- حاول الموافقة على Booking ليست Pending.
- ارفض Booking Pending.
- اختبر حذف Estate وتأكد أنك فاهم أن الحجوزات والمفضلات المرتبطة به تُحذف أيضًا.

### PHP Syntax

من Terminal داخل مجلد المشروع:

```powershell
php -l index.php
php -l admin.php
php -l admin_actions.php
php -l booking.php
php -l favorites.php
php -l details.php
php -l profile.php
php -l search.php
php -l signup.php
php -l login.php
```

هذا يفحص Syntax فقط؛ لا يثبت أن الاتصال بقاعدة البيانات أو كل Feature يعمل وقت التشغيل.

---

## 19. أسئلة مناقشة وإجابات نموذجية

**Q1: What is PDO?**  
PDO اختصار PHP Data Objects. واجهة في PHP للاتصال بقواعد البيانات وتنفيذ SQL. في المشروع استخدمناها لإنشاء Connection وتنفيذ Prepared Statements وقراءة النتائج.

**Q2: Why Prepared Statements?**  
لفصل SQL عن User Input وتقليل SQL Injection. نجهز الاستعلام بعلامة `?`، ثم نرسل القيمة إلى execute.

**Q3: What is the difference between GET and POST?**  
GET يستخدم غالبًا لجلب البيانات والبحث، والقيم تظهر في URL. POST يستخدم لإرسال بيانات أو تنفيذ عمليات مثل إنشاء حساب أو حجز أو تعديل. POST وحده لا يوفر حماية؛ نحتاج Validation وCSRF.

**Q4: What is a Session?**  
وسيلة للاحتفاظ بحالة المستخدم بين Requests. في التطبيق نخزن user_id بعد Login، وبعد ذلك نستخدمه لتحديد صاحب Favorites وBookings.

**Q5: Why do we hash passwords?**  
حتى لا نخزن كلمات المرور كنص واضح. `password_hash` ينشئ Hash، و`password_verify` تتحقق منه عند Login.

**Q6: Authentication vs Authorization?**  
Authentication: هل المستخدم سجل الدخول فعلًا؟ Authorization: هل المستخدم مسموح له بتنفيذ العملية؟ المستخدم العادي Authenticated، لكنه ليس Authorized لفتح Admin Dashboard.

**Q7: What is CSRF?**  
هجوم يجعل متصفح مستخدم مسجل الدخول يرسل طلبًا غير مقصود. نستخدم Token محفوظًا في Session ونقارنه بالـ Token المرسل مع Form/Request.

**Q8: What is XSS?**  
إدخال نص ضار يتم تفسيره كـ HTML أو JavaScript في المتصفح. `e()` تستخدم htmlspecialchars عند عرض النصوص داخل HTML.

**Q9: Why use JOIN?**  
لأن البيانات موزعة على جداول مرتبطة. مثلًا Booking يحتفظ user_id وproperty_id، وJOIN يجلب اسم المستخدم وعنوان العقار.

**Q10: Why use a Junction Table for Favorites?**  
لأن User يمكن أن يحفظ عدة Properties، والـ Property يمكن أن يحفظها عدة Users. favorites تمثل Many-to-Many Relationship.

**Q11: Why use a Transaction in Booking?**  
لأن إنشاء الحجز يحتاج عدة Checks قبل INSERT. Transaction تجمع الفحوصات والتعديل كوحدة واحدة، وFOR UPDATE يساعد على منع تعارض Requests المتزامنة.

**Q12: What does FOR UPDATE do?**  
يقفل الصفوف التي تم اختيارها داخل Transaction حتى لا تعدلها Transaction أخرى بشكل متعارض قبل انتهاء العملية، مع اعتماد السلوك على DB Engine ومستوى العزل.

**Q13: Why do we cancel a booking instead of deleting it?**  
حتى نحتفظ بتاريخ الطلب وحالته. تغيير status إلى cancelled يحافظ على السجل.

**Q14: Why store image filename instead of the whole image in MySQL?**  
الملف يتم تخزينه على Disk داخل image/، وقاعدة البيانات تحتفظ باسم الملف. هذا يبقي DB أخف ويسمح بعرض الملف من مساره المحلي.

**Q15: Why check whether an image is still used before deleting it?**  
لأن نفس اسم الملف قد يكون مرتبطًا بأكثر من Record. حذف الملف قبل فحص الاستخدام قد يجعل صور عقارات أخرى تختفي.

**Q16: Why protect admin_actions.php separately?**  
لأن المستخدم يستطيع إرسال HTTP Request مباشرة حتى لو لم يظهر له زر Admin. لذلك يجب فحص Role داخل Endpoint نفسه.

**Q17: What happens when Admin approves a booking?**  
يتم التأكد أن الحجز Pending وأن العقار متاح، ثم يتغير Booking Status إلى approved وتتغير is_available للعقار إلى 0 داخل Transaction.

**Q18: What happens if the SQL operation fails inside a Transaction?**  
يتم تنفيذ rollBack لإلغاء التغييرات غير المثبتة، وتظهر رسالة خطأ مناسبة بدل اعتبار العملية ناجحة.

**Q19: Does JavaScript validation secure the application?**  
لا. JavaScript لتحسين تجربة المستخدم فقط. أي Validation مهم يجب أن يتكرر في PHP لأن المستخدم يستطيع تعطيل JavaScript أو إرسال Request يدويًا.

**Q20: Is the database schema included in the repository?**  
لا يوجد SQL Schema/Dump في شجرة الملفات التي تمت مراجعتها. لذلك يجب توفير Schema الصحيح عند تسليم المشروع أو تشغيله على جهاز جديد.

---

## 20. حدود التوثيق وملاحظات مهمة

- هذا الشرح مبني على الملفات الموجودة في `main` وقت المراجعة، وليس على نسخة محلية غير مرفقة.
- تم التأكد أن `import_properties.php` غير موجود في شجرة الملفات الحالية، وتم عدم إدراجه ضمن خريطة الملفات أو خطوات التشغيل.
- لم يتم اختراع وظائف غير ظاهرة في الكود.
- أسماء الجداول والأعمدة المذكورة مستخرجة من Queries وINSERT/UPDATE/DELETE الموجودة.
- لا يمكن تأكيد Data Types أو Foreign Keys أو Unique Indexes أو Defaults دون SQL Schema أو فحص قاعدة البيانات الفعلية.
- وجود Validation في JavaScript لا يعني وجود حماية Server-Side؛ المرجع هو PHP Endpoint.
- لا يوجد في شجرة الملفات الحالية ملف SQL لتجهيز DB من الصفر.
- قراءة الملفات من GitHub لا تعني أن التطبيق تم تشغيله أو اختباره على XAMPP. اختبارات التشغيل المذكورة هي خطوات مقترحة للتنفيذ، وليست ادعاءً أنها نجحت بالفعل.
- لا تعتبر التطبيق Production-ready قبل مراجعة إعدادات السيرفر وSchema والـ Constraints وHTTPS وSession Cookie وعمليات الحذف.

**أفضل طريقة للمذاكرة:** اختار Feature واحدة، وافتح الملفات المذكورة فيها، وامشِ بالترتيب: Form أو Button → JavaScript إن وجد → PHP Endpoint → Session/CSRF/Validation → SQL → Response → تحديث الواجهة. لما تفهم السلسلة دي هتقدر تشرح الكود بدل ما تحفظ أسماء الملفات.
