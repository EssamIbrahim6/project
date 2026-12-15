# Relocate — Deep Code Explanation & Learning Guide (PHP + MySQL)

الدليل ده مكتوب مخصوص عشان **تَفهم الكود الحقيقي سطر بسطر** وتقدر تشرحه بثقة قدام الدكتور أو أي مطور تاني، من غير ما تعتمد على الحفظ أو الذكاء الاصطناعي.
كل شرح هنا مبني على **الكود الفعلي الموجود في مشروعك** (`C:\xampp\htdocs\project`)، ومُحدّث بعد إزالة `map.php` و Cloudinary، وبعد تطبيق نظام الصلاحيات المعتمد على قاعدة البيانات (`users.role`).

---

## Table of Contents (فهرس المواضيع)

1. [Topic 1 — Project Execution and PHP Fundamentals](#topic-1--project-execution-and-php-fundamentals)
2. [Topic 2 — Database Connection (`PDO` & Prepared Statements)](#topic-2--database-connection)
3. [Topic 3 — Authentication, Registration, Login, and Sessions](#topic-3--authentication-registration-login-and-sessions)
4. [Topic 4 — Admin System and Role-Based Authorization (`users.role`)](#topic-4--admin-system-and-role-based-authorization)
5. [Topic 5 — Properties / Estates Management (CRUD & Display)](#topic-5--properties--estates-management)
6. [Topic 6 — Local Image Upload and Image Management (`image/`)](#topic-6--local-image-upload-and-image-management)
7. [Topic 7 — Favorites (PHP + JavaScript AJAX/Fetch)](#topic-7--favorites)
8. [Topic 8 — Booking System & Concurrency Integrity](#topic-8--booking-system)
9. [Topic 9 — Search and Filtering](#topic-9--search-and-filtering)
10. [Topic 10 — JavaScript and Browser Interaction](#topic-10--javascript-and-browser-interaction)
11. [Topic 11 — GET, POST, FILES, Redirects, and HTTP](#topic-11--get-post-files-redirects-and-http)
12. [Topic 12 — Complete Database Explanation](#topic-12--complete-database-explanation)
13. [Topic 13 — Important PHP Functions and Data Flow](#topic-13--important-php-functions-and-data-flow)
14. [Topic 14 — Security Explained Through the Code](#topic-14--security-explained-through-the-code)
15. [Topic 15 — How to Run and Test the Project](#topic-15--how-to-run-and-test-the-project)
16. [Topic 16 — How to Modify and Extend the Project](#topic-16--how-to-modify-and-extend-the-project)

---

## Topic 1 — Project Execution and PHP Fundamentals

### A. فين الكود؟
- نقطة البداية لأي صفحة في المشروع هي طلب المتصفح لملف `.php` زي: `index.php`, `search.php`, `details.php`, `login.php`, `admin.php`.
- كل صفحة بتبدأ باستدعاء ملفات مشتركة عبر `require_once`:
  - `config/db.php` (للاتصال بقاعدة البيانات)
  - `includes/auth.php` (للـ Session، التحقق من الدخول، الصلاحيات، الـ CSRF، والـ XSS escaping)

### B. شرح الكود والمفاهيم الأساسية
لما تكتب `http://localhost/project/index.php` في المتصفح:
1. **Apache** يستقبل الطلب، يلاقي إن الامتداد `.php`، فيبعت الملف لمفسر **PHP**.
2. **PHP** ينفذ الكود على السيرفر (**Server-Side**): يفتح الـ Session، يتصل بـ MySQL، يجيب البيانات، ويعوضها جوه HTML.
3. الناتج النهائي اللي بيرجع للمتصفح هو **HTML + CSS + JS فقط** (المتصفح عمره ما بيشوف كود PHP!).
4. بعد ما الصفحة تفتح في المتصفح (**Client-Side**)، **JavaScript** (`js/favorites.js` أو كود التحقق في `details.php`) يشتغل لما المستخدم يدوس زرار أو يغير تاريخ.

#### مثال فعلي من `index.php` (السطور 1–3):
```php
<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth.php';
```
- **`__DIR__`**: ثابت في PHP بيرجع المسار الكامل للمجلد الحالي (`C:\xampp\htdocs\project`). لو شيلناه وكتبنا `'config/db.php'` ممكن يحصل خطأ لو الملف اتنادى من مسار تاني.
- **`require_once` vs `include`**:
  - `require_once`: لو الملف مش موجود يوقف الصفحة فوراً بـ Fatal Error (مناسب لـ `db.php` و `auth.php` لأن الصفحة متقدرش تشتغل من غيرهم)، وكلمة `_once` بتضمن إنه ميتحملش مرتين في نفس الطلب.
  - `include`: لو الملف مش موجود يطلع Warning بس ويكمل تنفيذ.

#### الفروق الأساسية:
- **PHP vs JavaScript:** PHP بيتنفذ على السيرفر وبيكلم MySQL وبيتحقق من الأمان؛ JavaScript بيتنفذ في المتصفح لتحسين التجربة (UX) بدون إعادة تحميل الصفحة.
- **GET vs POST:** `GET` للقراءة والبحث (البيانات في الـ URL)، `POST` لتغيير البيانات أو إرسال كلمات مرور أو ملفات.

### C. أسئلة الدكتور المتوقعة (Instructor Q&A)
- **س: ليه بنستخدم `require_once` بدل `require`؟**
  - ج: عشان لو ملف زي `auth.php` اتطلب في `header.php` وكمان في الصفحة الرئيسية، مايتعرفش الدوال مرتين ويضرب `Cannot redeclare function`.
- **س: هل المستخدم يقدر يشوف كود `config/db.php` لو عمل View Source في المتصفح؟**
  - ج: لأ، لأن Apache بيشغل PHP على السيرفر ويبعت مخرجات الـ HTML فقط.

---

## Topic 2 — Database Connection

### A. فين الكود؟
- الملف: [`config/db.php`](file:///c:/xampp/htdocs/project/config/db.php) (السطور 1–25).
- بيُستدعى في: `index.php`, `search.php`, `details.php`, `login.php`, `signup.php`, `favorites.php`, `booking.php`, `profile.php`, `admin.php`, `admin_actions.php`.

### B. شرح الكود سطر بسطر
```php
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
1. **`$dsn`**: النص اللي بيوصف الاتصال: نوع القاعدة `mysql`، السيرفر `127.0.0.1`، البورت `3307` (بورت MariaDB في XAMPP هنا)، اسم القاعدة `real_estate_db`، والترميز `utf8mb4` (عشان العربي والرموز). لو البورت اتغير لـ `3306` غلط، الاتصال هيفشل.
2. **`PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION`**: بيخلي أي خطأ SQL يرمي Exception نقدر نمسكه بـ `try/catch` بدل ما يطبع خطأ مكشوف للمستخدم.
3. **`PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC`**: بيخلي `fetch()` يرجع Associative Array زي `['id' => 1, 'email' => '...']` فقط، ويوفر الذاكرة.
4. **`PDO::ATTR_EMULATE_PREPARES => false`**: بيخلي MySQL نفسه يعمل Prepare حقيقي للـ Query — ده خط الدفاع الأول ضد SQL Injection.
5. **`try / catch (PDOException $e)`**: لو السيرفر واقع، السكريبت يوقف فوراً بكود `500` ورسالة عامة من غير ما يفضح اسم المستخدم أو البورت.

### C. دورة تنفيذ Prepared Statement في المشروع
مثال من [`login.php`](file:///c:/xampp/htdocs/project/login.php#L26-L28):
```php
$stmt = $pdo->prepare('SELECT id, password FROM users WHERE email = ?');
$stmt->execute([$email]);
$user = $stmt->fetch();
```
1. **`prepare(...)`**: يبعت قالب الاستعلام لـ MySQL بعلامة `?` كـ Placeholder.
2. **`execute([$email])`**: يبعت القيمة منفصلة عن الكود، فلو المستخدم كتب `' OR 1=1 --` هتتعامل كنص عادي مش كأمر SQL.
3. **`fetch()` vs `fetchAll()`**: `fetch()` بترجع **صف واحد** (أو `false` لو مفيش)، ودي مثالية لتسجيل الدخول أو تفاصيل عقار واحد. أما `fetchAll()` بترجع **كل الصفوف** في Array (زي نتائج البحث في `search.php`).
4. **`query()` vs `prepare()`**: `query()` بنستخدمها فقط لما الاستعلام **مفيهوش أي متغيرات** جاية من بره (زي `SELECT COUNT(*) FROM properties` في `admin.php`). لو فيه أي متغير، لازم `prepare()`.

### D. أسئلة الدكتور المتوقعة
- **س: ليه استخدمت PDO بدل MySQLi؟**
  - ج: PDO بيدعم قواعد بيانات متعددة، الـ API بتاعه أنضف مع `try/catch`، وتمرير المصفوفات في `execute([...])` أسهل بكتير من `bind_param` في MySQLi.
- **س: لو شيلنا `ATTR_EMULATE_PREPARES => false` إيه اللي يتغير؟**
  - ج: PHP هيحاكي الـ Prepare محلياً بدل ما يسيبه لـ MySQL، وده أقل أماناً وممكن يسبب مشاكل في أنواع الأرقام مع `LIMIT`.

---

## Topic 3 — Authentication, Registration, Login, and Sessions

### A. فين الكود؟
- [`signup.php`](file:///c:/xampp/htdocs/project/signup.php) (السطور 1–46)
- [`login.php`](file:///c:/xampp/htdocs/project/login.php) (السطور 1–39)
- [`logout.php`](file:///c:/xampp/htdocs/project/logout.php) (السطور 1–6)
- [`includes/auth.php`](file:///c:/xampp/htdocs/project/includes/auth.php) (السطور 1–60)

### B. شرح الكود خطوة بخطوة

#### 1. إنشاء الجلسة في `includes/auth.php` (السطور 3–9):
```php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
        'use_strict_mode' => true,
    ]);
}
```
- بتشتغل في بداية كل صفحة بتستدعي `auth.php`.
- `cookie_httponly => true`: تمنع JavaScript من قراءة كوكي الـ Session (`document.cookie`) للحماية من سرقة الجلسة عبر XSS.
- `cookie_samesite => 'Lax'`: حماية إضافية ضد هجمات CSRF.

#### 2. التسجيل في `signup.php` (السطور 28–43):
```php
$stmt = $pdo->prepare('SELECT id FROM users WHERE email = ?');
$stmt->execute([$email]);
if ($stmt->fetch()) {
    $errors[] = 'Email already registered.';
}
// ...
$hash = password_hash($password, PASSWORD_DEFAULT);
$stmt = $pdo->prepare('INSERT INTO users (first_name, last_name, email, password) VALUES (?, ?, ?, ?)');
$stmt->execute([$first_name, $last_name, $email, $hash]);
```
- بيتأكد الأول إن الإيميل مش متكرر.
- `password_hash(..., PASSWORD_DEFAULT)`: بيشفر الباسورد بخوارزمية آمنة (bcrypt) بـ Salt عشوائي — مستحيل يرجع لأصله.
- لاحظ إن الـ `INSERT` بيدخل 4 أعمدة فقط؛ عمود `role` بياخد القيمة الافتراضية `'user'` من MySQL تلقائياً.

#### 3. تسجيل الدخول في `login.php` (السطور 26–34):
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
- `password_verify($password, $user['password'])`: بتقارن الباسورد اللي كتبه المستخدم بالـ Hash المخزن.
- `session_regenerate_id(true)`: بتغير رقم الـ Session ID أول ما يدخل عشان تمنع هجوم **Session Fixation**.
- `$_SESSION['user_id'] = $user['id']`: بتخزن **رقم الـ ID فقط** في السيرفر.

#### 4. إزاي النظام بيعرف المستخدم الحالي؟ (`current_user` في `includes/auth.php` السطور 32–61):
```php
function current_user(PDO $pdo): ?array {
    static $cachedUserId = null;
    static $cachedUser = null;

    $uid = current_user_id();
    if ($uid === null || $uid <= 0) {
        return null;
    }
    if ($cachedUserId === $uid && $cachedUser !== null) {
        return $cachedUser;
    }

    $stmt = $pdo->prepare('SELECT id, first_name, last_name, email, role, created_at FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$uid]);
    $user = $stmt->fetch();
    // ...
```
- متغير `static` بيخلي الدالة تعمل Query واحدة بس لـ MySQL في نفس الـ Request حتى لو اتنادت 5 مرات!
- لو الحساب اتمسح من MySQL والمستخدم لسه فاتح الـ Session، الكود بيفضي `$_SESSION` ويعمل `session_destroy()`.

#### 5. تسجيل الخروج (`logout.php`):
بينادي `session_destroy();` ويفتح Session فاضية جديدة ويحول المستخدم لـ `index.php`.

### C. مسار التنفيذ (Login Flow)
```text
User submits login.php (POST: email, password, csrf_token)
  → verify_csrf_token()
  → SELECT id, password FROM users WHERE email = ?
  → password_verify()
  → session_regenerate_id(true) + $_SESSION['user_id'] = $user['id']
  → header('Location: profile.php') (or validated redirect)
```

---

## Topic 4 — Admin System and Role-Based Authorization

### A. فين الكود؟
- Migration: [`database/add_user_role_migration.sql`](file:///c:/xampp/htdocs/project/database/add_user_role_migration.sql)
- Auth helpers: [`includes/auth.php`](file:///c:/xampp/htdocs/project/includes/auth.php) (`current_user()`, `is_admin()`, `require_admin()`)
- Admin UI: [`admin.php`](file:///c:/xampp/htdocs/project/admin.php)
- Admin API/Actions: [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php)

### B. ليه غيرنا من الإيميل الثابت لنظام الـ `role` في قاعدة البيانات؟
في الأول كان الكود بيستخدم ثابت `ADMIN_EMAIL` لمقارنة الإيميل. دلوقتي بقى النظام **Database-Driven Role System**:
1. أضفنا عمود `role ENUM('user', 'admin') NOT NULL DEFAULT 'user'` في جدول `users`.
2. رقّينا الحساب الأساسي `essamibrahim@fci.bu.edu.eg` لـ `role = 'admin'`.
3. أي مستخدم جديد بيسجل في `signup.php` بياخد `role = 'user'` إجباري من الديفولت، لأن `signup.php` لا يقرأ `$_POST['role']` نهائياً.

### C. شرح الكود في `includes/auth.php` (السطور 66–112)
```php
function is_admin(?PDO $pdo = null): bool {
    if (!is_logged_in()) {
        return false;
    }
    if ($pdo === null) {
        if (isset($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
            $pdo = $GLOBALS['pdo'];
        } else {
            return false;
        }
    }
    $user = current_user($pdo);
    return $user !== null && ($user['role'] ?? 'user') === 'admin';
}
```
- **إيه اللي بيحصل هنا؟**
  1. لو مش مسجل دخول (`!is_logged_in()`) -> `false` فوراً.
  2. بيجيب `$user` من `current_user($pdo)` اللي بتسحب `role` من جدول `users` في MySQL مباشرة.
  3. بيتأكد إن `$user['role'] === 'admin'`.
- **ليه بنقرأ `role` من قاعدة البيانات مش من `$_SESSION['role']`؟**
  - لأن لو الأدمن سحب صلاحية من شخص في قاعدة البيانات وهو لسه فاتح الجلسة، `current_user($pdo)` هتشوف التغيير فوراً وتمنعه! وكمان يمنع أي تلاعب بقيم الجلسة أو الفورم.

```php
function require_admin(PDO $pdo, bool $isJson = false): void {
    if (!is_logged_in()) {
        // Redirect to login.php?redirect=admin.php (or 401 JSON)
    }
    if (!is_admin($pdo)) {
        http_response_code(403);
        $_SESSION['flash_error'] = 'Access denied. Administrator privileges required.';
        header('Location: index.php');
        exit;
    }
}
```
- أي ملف إداري (`admin.php` أو `admin_actions.php`) بيبدأ بـ `require_admin($pdo);` قبل أي HTML أو SQL. لو مستخدم عادي كتب `admin.php` في المتصفح أو بعت `POST` مباشر لـ `admin_actions.php`، هيتصدّ بكود `403` ويتحول لـ `index.php` من غير ما ينفذ أي سطر بعده (`exit;`).

### D. إحصائيات وأفعال لوحة التحكم (`admin.php` & `admin_actions.php`)
- في `admin.php` (السطور 21–32):
  - `SELECT COUNT(*) FROM properties` -> إجمالي العقارات.
  - `SELECT COUNT(*) FROM users` -> إجمالي المستخدمين.
  - `SELECT COUNT(*) FROM bookings` -> إجمالي الحجوزات.
  - `SELECT status, COUNT(*) AS cnt FROM bookings GROUP BY status` -> بيجمع عدد الحجوزات لكل حالة (`pending`, `approved`, `rejected`, `cancelled`) في Query واحدة بدل 4 Queries!
- في `admin_actions.php`:
  1. يتأكد من `require_admin($pdo)`، وإن الطلب `POST`، وإن `verify_csrf_token()` صحيح.
  2. يقرأ `$_POST['action']`: `create_estate`, `update_estate`, `delete_estate`, `approve_booking`, `reject_booking`.
  3. في `approve_booking`: يفتح Transaction، يقفل صف الحجز وصف العقار بـ `FOR UPDATE`، يتأكد إن الحجز `pending` وإن العقار `is_available = 1`، يغير حالة الحجز لـ `approved` ويخلي `properties.is_available = 0`.

### E. إزاي تضيف أو تسحب صلاحية Admin مستقبلاً؟
بما إننا دلوقتي بنستخدم `users.role`، الموضوع بيتم من MySQL مباشرة (والحساب لازم يكون مسجل الأول):
```sql
-- ترقية مستخدم موجود لأدمن:
UPDATE users SET role = 'admin' WHERE email = 'another-admin@example.com';

-- سحب صلاحية الأدمن:
UPDATE users SET role = 'user' WHERE email = 'another-admin@example.com';
```

---

## Topic 5 — Properties / Estates Management

### A. فين الكود؟
- العرض الرئيسي: [`index.php`](file:///c:/xampp/htdocs/project/index.php) (السطر 11)
- صفحة التفاصيل: [`details.php`](file:///c:/xampp/htdocs/project/details.php) (السطور 5–45)
- الإدارة: [`admin.php`](file:///c:/xampp/htdocs/project/admin.php) و [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php)

### B. شرح العمليات والمسار
1. **عرض العقارات المميزة (`index.php`):**
   `SELECT id, title, location, price, property_type, status, beds, baths, sqft, image_url, price_period, featured FROM properties WHERE featured = 1 ORDER BY created_at DESC`
2. **انتقال الـ `id` لصفحة التفاصيل (`details.php`):**
   كل كارت عقار فيه رابط `details.php?id=<?php echo (int)$prop['id']; ?>`. في `details.php` بنقرأه بـ `(int)($_GET['id'] ?? 0)` (التحويل لـ `int` حماية إضافية).
3. **إنشاء عقار (`admin_actions.php` -> `create_estate`):**
   - `parse_estate_input($_POST)` بتتحقق من الاسم، السعر (`> 0`)، النوع (`Apartment`/`Villa`/`House`)، الحالة (`For Sale`/`For Rent`)، الغرف، المساحة.
   - بتولد `source_ref = 'admin_' . bin2hex(random_bytes(8))` لأن عمود `source_ref` في الجدول `NOT NULL UNIQUE`.
   - جوه `beginTransaction()` بتعمل `INSERT INTO properties` وتاخد `$newPropertyId = (int)$pdo->lastInsertId()` عشان تربط بيه الصور في `property_images`.
4. **تعديل وحذف العقار (`update_estate` & `delete_estate`):**
   - الحذف بيتم جوه Transaction: بيمسح من `property_images`, `property_amenities`, `favorites`, `bookings`, وبعدين `properties`، وبعد الـ `commit()` بينادي `delete_local_image_if_unused()` عشان ينضف ملفات الصور من `image/` بأمان.

---

## Topic 6 — Local Image Upload and Image Management

### A. فين الكود؟
- [`includes/image_upload.php`](file:///c:/xampp/htdocs/project/includes/image_upload.php)
- [`includes/auth.php`](file:///c:/xampp/htdocs/project/includes/auth.php#L139-L145) (`estate_image_path()`)
- [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php)
- [`image/.htaccess`](file:///c:/xampp/htdocs/project/image/.htaccess)

### B. شرح الرفع سطر بسطر (`upload_estate_image` في `includes/image_upload.php`)
الفورم في `admin.php` لازم يكون فيه `enctype="multipart/form-data"` وإلا `$_FILES` هتبقى فاضية!

```php
$tmpPath = $file['tmp_name'] ?? '';
if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
    return ['success' => false, 'error' => 'Invalid uploaded file.'];
}

$size = (int)($file['size'] ?? 0);
if ($size <= 0 || $size > ESTATE_MAX_IMAGE_SIZE) { // 5 MB
    return ['success' => false, 'error' => 'Each image must be between 1 byte and 5 MB.'];
}

$imageInfo = @getimagesize($tmpPath);
if ($imageInfo === false) {
    return ['success' => false, 'error' => 'Uploaded file is not a valid image.'];
}
```
1. **`is_uploaded_file($tmpPath)`**: بتتأكد إن الملف جاي فعلاً من طلب HTTP Upload مش مسار ملف نظام مزيف.
2. **`getimagesize($tmpPath)`**: بتقرأ الهيدر الحقيقي للملف وتحدد نوعه (`IMAGETYPE_JPEG`, `IMAGETYPE_PNG`, `IMAGETYPE_WEBP`). لو حد غيّر امتداد ملف `shell.php` لـ `shell.jpg`، `getimagesize()` هترفضه فوراً!
3. **`pathinfo(..., PATHINFO_EXTENSION)`**: بتجيب الامتداد وتتأكد إنه مطابق للنوع الحقيقي اللي رجعته `getimagesize()`.
4. **`uniqid('estate_', true) . '.' . $originalExt`**: بتولد اسم فريد عشان صورة جديدة متمسحش صورة قديمة بنفس الاسم.
5. **`move_uploaded_file($tmpPath, $destination)`**: بتنقل الملف من المجلد المؤقت لمجلد `image/`.
6. **تخزين الاسم فقط في MySQL**: الجدول بيخزن مثلاً `estate_6b1ff2bca3b3f0.40737654.jpg` فقط (مفيش روابط خارجية ولا Binary).

### C. إدارة الصور المتعددة وتغيير الصورة الرئيسية
- المشروع بيدعم **صور متعددة لكل عقار** عن طريق جدول `property_images` (`property_id`, `image_url`, `is_cover`, `sort_order`)، بالإضافة لعمود `properties.image_url` للصورة الرئيسية.
- في شاشة التعديل (`admin.php?tab=estates&edit_id=...`):
  - تقدر ترفع صور إضافية (تتضاف بـ `sort_order` جديد).
  - تقدر تعلم على **Remove** (`remove_image_ids[]`) لحذف صور معينة من `property_images` ومن مجلد `image/` (بشرط مفيش عقار تاني بيستخدم نفس الملف عبر `delete_local_image_if_unused()`).
  - تقدر تختار **Main** (`cover_image_id`) لتحديث `is_cover = 1` و `properties.image_url`.
- للعرض في HTML: `estate_image_path($filename)` بترجع `'image/' . rawurlencode(basename($filename))`، ولو فاضي بتظهر أيقونة Placeholder محلية.

---

## Topic 7 — Favorites

### A. فين الكود؟
- Frontend JS: [`js/favorites.js`](file:///c:/xampp/htdocs/project/js/favorites.js)
- Backend PHP: [`favorites.php`](file:///c:/xampp/htdocs/project/favorites.php)

### B. ليه استخدمنا JavaScript مع PHP؟
- **ليه مش PHP لوحده؟** لأن PHP لوحده محتاج Submit لـ Form و Page Reload مع كل ضغطة قلب. JavaScript بتبعت الطلب في الخلفية بـ `fetch()` وتحدث شكل القلب والعداد فوراً (**Optimistic UI**).
- **ليه مش JavaScript لوحده؟** لأن المتصفح مش مخزن آمن ولا دائم — لو المستخدم فتح من موبايل تاني، الـ `localStorage` مش هتبقى معاه. MySQL عبر PHP هي اللي بتحفظ المفضلة بشكل دائم ومربوط بالـ `user_id`.

### C. تسلسل التنفيذ الفعلي (Execution Sequence)
```mermaid
sequenceDiagram
    participant U as User
    participant JS as js/favorites.js
    participant PHP as favorites.php
    participant DB as MySQL (favorites)

    U->>JS: Click .favorite-btn
    JS->>JS: Check window.Relocate.isLoggedIn
    JS->>JS: Optimistic updateFavoriteButtonUI()
    JS->>PHP: POST fetch('favorites.php', csrf_token, property_id, action, ajax=1)
    PHP->>PHP: is_logged_in() + verify_csrf_token()
    PHP->>DB: INSERT IGNORE / DELETE FROM favorites
    DB-->>PHP: Success + COUNT(*)
    PHP-->>JS: JSON {success:true, favorited, total_favorites}
    JS->>JS: Update badge counters & showToast()
```
- **منع التكرار:** جدول `favorites` له `PRIMARY KEY (user_id, property_id)`، وPHP بتستخدم `INSERT IGNORE INTO favorites (user_id, property_id) VALUES (?, ?)`، فلو الطلب اتبعت مرتين قاعدة البيانات بتمنع التكرار من غير Crash.
- **حالة الخطأ:** لو السيرفر رجع `401` أو فشل الشبكة، الـ `.catch()` في `favorites.js` بيرجع الزرار لحالته قبل الضغطة (`currentlyFav`) ويعرض Toast بالخطأ.

---

## Topic 8 — Booking System

### A. فين الكود؟
- نموذج الحجز وحالة التوفر: [`details.php`](file:///c:/xampp/htdocs/project/details.php#L18-L45) و [`details.php`](file:///c:/xampp/htdocs/project/details.php#L298-L390)
- معالجة الإنشاء والإلغاء: [`booking.php`](file:///c:/xampp/htdocs/project/booking.php)
- صفحة حجوزاتي: [`profile.php`](file:///c:/xampp/htdocs/project/profile.php#L30-L43) و [`profile.php`](file:///c:/xampp/htdocs/project/profile.php#L225-L310)
- موافقة/رفض الأدمن: [`admin_actions.php`](file:///c:/xampp/htdocs/project/admin_actions.php#L380-L470)

### B. الحالات والقواعد المطبقة فعلياً
الحالات في `bookings.status` هي `ENUM('pending', 'approved', 'rejected', 'cancelled')`.
الحجز النشط = `pending` أو `approved`.

في [`booking.php`](file:///c:/xampp/htdocs/project/booking.php#L168-L235)، عند إنشاء حجز:
1. يتحقق من تسجيل الدخول، `POST`، `verify_csrf_token()`، وصحة التاريخ (`YYYY-MM-DD` ومش قبل اليوم).
2. يفتح Transaction بـ `$pdo->beginTransaction()`.
3. يقفل صف المستخدم (`SELECT id FROM users WHERE id = ? FOR UPDATE`) وصف العقار (`SELECT id, is_available FROM properties WHERE id = ? FOR UPDATE`) لمنع تعارض طلبين في نفس اللحظة (**Race Condition Protection**).
4. يفحص 3 قواعد بالترتيب:
   - العقار متاح (`is_available === 1`).
   - المستخدم معندوش حجز نشط على نفس العقار أو أي عقار تاني (`One Active Booking Per User`).
   - العقار معليهوش حجز نشط من أي مستخدم تاني (`One Active Booking Per Estate`).
5. **حماية إضافية على مستوى MySQL:** جدول `bookings` فيه عمودين محسوبين `active_user_id` و `active_property_id` وعليهم `UNIQUE KEY` — فحتى لو اتنين وصلوا في نفس الميكروثانية، MySQL هيرفض التاني بكود `23000`.
6. **الإلغاء (IDOR Protection):** في `booking.php` (`action === 'cancel'`)، الشرط هو `WHERE id = ? AND user_id = ? FOR UPDATE`. يعني مستحيل مستخدم يلغي حجز مستخدم تاني لو غيّر `booking_id` في الـ POST! ولو الحجز كان `approved`، الإلغاء بيرجع `properties.is_available = 1`.

---

## Topic 9 — Search and Filtering

### A. فين الكود؟
- [`search.php`](file:///c:/xampp/htdocs/project/search.php) (السطور 7–58)

### B. شرح بناء الـ SQL ديناميكياً
```php
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(title LIKE ? OR location LIKE ? OR city LIKE ?)';
    $like = '%' . $search . '%';
    $params[] = $like; $params[] = $like; $params[] = $like;
}
if ($property_type !== '' && in_array($property_type, ['Apartment', 'Villa', 'House'], true)) {
    $where[] = 'property_type = ?';
    $params[] = $property_type;
}
// ... (status, min_price, max_price)
$sql = 'SELECT ... FROM properties';
if (!empty($where)) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY featured DESC, created_at DESC';
```
- بتستخدم `GET` عشان رابط البحث يتشارك ويتحفظ.
- القوائم المسموحة (`in_array(..., true)`) بتمنع قيم عشوائية، والأسعار بتتأكد بـ `is_numeric()`.
- كل قيمة بتدخل `$params` وتتبعت لـ `$stmt->execute($params)`.

---

## Topic 10 — JavaScript and Browser Interaction

### 1. `js/favorites.js`
- **`showToast(messageHtml, autoHideDelay = 4500)`**: تنشئ عنصر Toast وتعرضه بـ `bootstrap.Toast.getOrCreateInstance()`.
- **`updateFavoriteButtonUI(btn, isFavorited)`**: تحدث `btn.dataset.favorited` (`'1'`/`'0'`)، الأيقونة، والنص `.fav-label`.
- **`updateBadgeCounters(count)`**: تحدث `#navFavoritesCount` و `#profileFavoritesCount`.
- **`checkFavoritesEmptyState()`**: تفحص لو `#favoritesContainer` فضي وتعرض كارت الحالة الفارغة.
- **Global Click Listener**: `document.addEventListener('click', ...)` يستخدم **Event Delegation** (`e.target.closest(...)`) عشان يشتغل على أي زرار مفضلة حتى لو اتضاف ديناميكياً، ويبعت `fetch('favorites.php', { method: 'POST', ... })`.

### 2. `details.php` (السطور 435–532)
- **`getTodayStr()`**: يرجع تاريخ اليوم `YYYY-MM-DD`.
- **`validateBookingDate()`**: يفحص إن التاريخ موجود، تقويمي صحيح (`new Date()`), ومش قبل اليوم.
- **`showDateError()` / `clearDateError()`**: يضيف/يشيل كلاس `is-invalid` في Bootstrap.
- **Submit Listener**: لو التاريخ غلط يمنع الإرسال بـ `e.preventDefault()`, ولو صح يقفل الزرار (`submitBtn.disabled = true`) عشان يمنع الضغط مرتين.

---

## Topic 11 — GET, POST, FILES, Redirects, and HTTP

- **`$_GET`**: قراءة معاملات الرابط (`search.php?search=Cairo`, `details.php?id=3`, `admin.php?tab=bookings`).
- **`$_POST`**: استقبال بيانات الفورمز الحساسة والمعدّلة للبيانات (`login.php`, `booking.php`, `admin_actions.php`).
- **`$_FILES`**: استقبال الملفات المرفوعة في `admin_actions.php` بشرط وجود `enctype="multipart/form-data"` في `<form>`.
- **`$_SESSION`**: تخزين `user_id`، `csrf_token`، ورسائل التنبيه المؤقتة (`flash_success`, `flash_error`).
- **`$_SERVER`**: التحقق من `$_SERVER['REQUEST_METHOD'] === 'POST'` و `HTTP_X_REQUESTED_WITH` لمعرفة طلبات AJAX.
- **`header('Location: ...'); exit;`**: إعادة التوجيه بعد `POST` (نمط PRG) — `exit;` ضرورية جداً عشان الكود اللي تحتها مايتنفذش!

---

## Topic 12 — Complete Database Explanation

قاعدة البيانات `real_estate_db` (InnoDB, `utf8mb4`):

| الجدول | الغرض | المفاتيح والعلاقات |
|---|---|---|
| `users` | حسابات المستخدمين والأدمن | `id` (PK), `email` (UNIQUE), `role` (`ENUM('user','admin') DEFAULT 'user'`) |
| `properties` | العقارات | `id` (PK), `source_ref` (UNIQUE), `image_url` (اسم الملف الرئيسي), `is_available` |
| `property_images` | صور المعرض المتعددة | `id` (PK), `property_id` (1:N مع `properties`) |
| `property_amenities` | مميزات العقار | `id` (PK), `UNIQUE(property_id, amenity)` |
| `favorites` | مفضلة المستخدمين (M:N Junction) | `PRIMARY KEY(user_id, property_id)`, FKs مع `ON DELETE CASCADE` |
| `bookings` | حجوزات المعاينة | `id` (PK), FKs لـ `users` و `properties`, `status` ENUM, `active_user_id` (UNIQUE), `active_property_id` (UNIQUE) |

### ترتيب الاعتماد (Dependency Order):
`users` و `properties` يتنشأوا الأول، وبعدهم `property_images`, `property_amenities`, `favorites`, `bookings`.

---

## Topic 13 — Important PHP Functions and Data Flow

- **`includes/auth.php`**:
  - `is_logged_in(): bool` — يفحص `$_SESSION['user_id']`.
  - `require_login(): void` — يحول غير المسجل لـ `login.php`.
  - `current_user(PDO $pdo): ?array` — يجلب `id, first_name, last_name, email, role, created_at` من `users` مع Cache في نفس الطلب.
  - `is_admin(?PDO $pdo): bool` — يتحقق إن `$user['role'] === 'admin'`.
  - `require_admin(PDO $pdo, bool $isJson = false): void` — يحمي صفحات وأفعال الأدمن.
  - `generate_csrf_token()` / `verify_csrf_token()` / `csrf_field()` — حماية CSRF.
  - `e($str): string` — حماية XSS.
  - `estate_image_path(?string $filename): string` — يبني مسار `'image/' . rawurlencode(basename($filename))`.
- **`includes/image_upload.php`**:
  - `upload_estate_image(array $file): array` — فحص وحفظ الصورة محلياً.
  - `normalize_image_files(array $filesField): array` — ترتيب مصفوفة `$_FILES['images']`.
  - `delete_local_image_if_unused(PDO $pdo, string $filename): void` — حذف آمن للملف غير المستخدم.
- **`admin_actions.php`**:
  - `parse_estate_input(array $post): array` — التحقق من حقول العقار قبل الحفظ.

---

## Topic 14 — Security Explained Through the Code

| الحماية | الحالة | كيف تطبق في الكود |
|---|---|---|
| SQL Injection | **Implemented** | PDO Prepared Statements (`ATTR_EMULATE_PREPARES => false`) في كل الاستعلامات. |
| XSS | **Implemented** | دالة `e()` (`htmlspecialchars`) عند طباعة أي نص في HTML. |
| Password Hashing | **Implemented** | `password_hash()` و `password_verify()` في `signup.php` و `login.php`. |
| Session Security | **Implemented** | `httponly`, `samesite=Lax`, `use_strict_mode=true`, و `session_regenerate_id(true)` عند الدخول. |
| Admin Authorization | **Implemented** | `users.role` في MySQL + `require_admin($pdo)` في `admin.php` و `admin_actions.php`. |
| IDOR Prevention | **Implemented** | `WHERE id = ? AND user_id = ?` في `booking.php` و `favorites.php`. |
| CSRF Protection | **Implemented** | `csrf_field()` + `verify_csrf_token()` في كل الـ POST forms و AJAX. |
| File Upload Security | **Implemented** | `is_uploaded_file()`, `getimagesize()`, فحص الامتداد، اسم فريد، و `image/.htaccess`. |

---

## Topic 15 — How to Run and Test the Project

1. شغّل **Apache** و **MySQL** (على بورت `3307`) من **XAMPP Control Panel**.
2. تأكد من إعدادات الاتصال في `config/db.php` (`127.0.0.1`, port `3307`, `real_estate_db`).
3. لو بتطبق عمود الصلاحيات على نسخة جديدة من القاعدة، نفّذ:
   ```bash
   mysql -h localhost -P 3307 -u root real_estate_db < database/add_user_role_migration.sql
   ```
4. افتح المشروع على: `http://localhost/project/`.
5. سجّل الدخول بحساب الأدمن (`essamibrahim@fci.bu.edu.eg`) للوصول لـ `http://localhost/project/admin.php`.
6. تأكد إن مجلد `image/` متاح للكتابة من PHP، وإن الـ PHP Extensions `pdo_mysql` و `gd` أو `fileinfo` مفعّلة.

---

## Topic 16 — How to Modify and Extend the Project

- **إضافة حقل جديد للعقار:** أضف العمود في `properties` -> حدّث `parse_estate_input()` و `INSERT`/`UPDATE` في `admin_actions.php` -> أضف الحقل في فورم `admin.php` -> اعرضه في `details.php`.
- **إضافة فلتر بحث جديد:** افتح `search.php` وأضف قراءة `$_GET` والشرط في `$where` و `$params`، وأضفه في فورم البحث.
- **إضافة أدمن جديد:** نفّذ `UPDATE users SET role = 'admin' WHERE email = '...';` في MySQL على حساب مسجل بالفعل.
- **تعديل قواعد الحجز:** افحص الشروط في `booking.php` (السطور 180–230) والـ Unique Indexes (`uniq_active_booking_user`, `uniq_active_booking_property`) في جدول `bookings`.
