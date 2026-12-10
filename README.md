# ASAB SOFT — Smart Factory ERP (V1.0.0 · Phase 01)

منصة ERP صناعية متعددة المصانع (Multi‑Tenant SaaS) من **عصب سوفت**، مبنية على **Laravel 12**، تدعم العربية والإنجليزية (RTL/LTR) والوضعين الليلي والنهاري، وتصلح لمختلف أنواع الصناعات (ليست مقيدة بمصنع ألمنيوم).

> هذه النسخة تمثل **المرحلة 01: الأساس وتعدد المصانع (F15)**. باقي الوحدات (F01–F14, F16, F17) مجدولة في المراحل 02–08 — راجع `IMPLEMENTATION_STATUS.md`.

---

## ما الذي يعمل الآن

| المجال | التفاصيل |
|---|---|
| المصادقة | تسجيل دخول مع "تذكرني"، تقييد المحاولات (5 محاولات/حساب+IP، و10 طلبات/دقيقة/IP)، تسجيل خروج يُبطل الجلسة، إنشاء حساب ذاتي (ينشئ مستخدماً + مصنعاً يصبح مالكه)، نسيت كلمة المرور/إعادة التعيين، تأكيد البريد الإلكتروني، تعطيل الحساب. |
| تعدد المصانع | كل مصنع = Tenant بمسار `/f/{slug}/…`. محلل المصنع يتحقق من العضوية النشطة **قبل** ربط النماذج بالمسار؛ غير الأعضاء يحصلون على 404 (عدم كشف وجود المصنع). نطاق عام صارم (fail‑closed): بدون سياق مصنع لا تُعاد أي بيانات. |
| العزل على مستوى قاعدة البيانات | مفاتيح أجنبية مركّبة `(tenant_id, id)` تمنع ربط عضو من مصنع بدور من مصنع آخر حتى بـ SQL مباشر. حماية من الكتابة أو نقل صفوف لمصنع آخر. |
| العضويات | المستخدم حساب عام واحد يمكن أن يكون عضواً في عدة مصانع بأدوار مختلفة لكل مصنع، مع مبدّل مصانع. |
| الأدوار والصلاحيات (RBAC) | كتالوج صلاحيات مركزي (`config/erp.php`)، أدوار لكل مصنع (مالك مقفل، مدير نظام، مدير، اطلاع) + أدوار مخصصة، Policies للأعضاء والأدوار والمصانع. المالك يملك كل الصلاحيات ضمنياً. |
| إدارة الأعضاء | إضافة (الموجود يُربط مباشرة، الجديد يتلقى رابط تعيين كلمة مرور — لا كلمات مرور نصية)، تعديل الأدوار والمسمى، إيقاف/تفعيل، إزالة، بحث وتصفية. حماية المالك ومنع إيقاف/حذف الذات. |
| الإعدادات | ملف المصنع (الاسم عربي/إنجليزي، القطاع، الرقم الضريبي، السجل التجاري…) وتفضيلات إقليمية (اللغة الافتراضية، المنطقة الزمنية، العملة، تنسيق التاريخ، بداية السنة المالية والأسبوع). |
| سجل التدقيق | سجل إلحاقي غير قابل للتعديل أو الحذف: أحداث الدخول/الخروج/الفشل/إعادة التعيين، وكل إنشاء/تعديل/حذف للمصانع والأعضاء والأدوار والإعدادات والمستخدمين مع القيم القديمة والجديدة (تُستبعد كلمات المرور والرموز)، IP والمتصفح. عرض وتصفية لكل مصنع. |
| إدارة المنصة | مشغلو عصب سوفت (`is_platform_admin`) ينشئون المصانع ويعدلونها ويوقفونها — دون أن يصبحوا أعضاء فيها تلقائياً. |
| الواجهة | تصميم متجاوب (جوال/لوحي/سطح مكتب)، RTL/LTR، ليلي/نهاري/حسب النظام دون وميض، خطوط محلية (IBM Plex Sans Arabic + Inter)، صفحات أخطاء مخصصة ثنائية اللغة (403/404/419/429/500/503)، روابط تخطٍّ ومعالم وصول. |
| الأمان | CSRF، رؤوس أمان (X‑Frame‑Options, nosniff, Referrer‑Policy, Permissions‑Policy, HSTS على HTTPS)، تشفير الجلسة، Model strict mode في التطوير، سياسة كلمات مرور أقوى في الإنتاج. |

## المتطلبات

- PHP **8.2+** (تم الاختبار على 8.3) مع الامتدادات: `mbstring, intl, pdo_sqlite` أو `pdo_mysql`, `openssl, tokenizer, xml, ctype, fileinfo`
- Composer 2
- Node.js 20+ و npm
- قاعدة بيانات: SQLite (للتطوير) أو MySQL 8 / MariaDB 10.6+ (للإنتاج)

## التشغيل محلياً

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite          # أو اضبط DB_* لـ MySQL
php artisan migrate --seed               # ينشئ مصنعين تجريبيين
npm install && npm run build
php artisan serve
```

ثم افتح `http://127.0.0.1:8000`.

### MySQL

في `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=smartfactory_erp
DB_USERNAME=...
DB_PASSWORD=...
```

## الحسابات التجريبية

كلمة المرور لجميع الحسابات: `Demo@12345` (أو قيمة `ERP_DEMO_PASSWORD`). **للاستخدام المحلي فقط** — لا تُزرع البيانات التجريبية في بيئة `production` إلا إذا ضُبط `ERP_SEED_DEMO=true`.

| البريد | المصنع | الدور |
|---|---|---|
| `platform@asabsoft.test` | — | مشغّل منصة (إدارة المصانع) |
| `owner@aluminum.test` | مصنع الألمنيوم الحديث | مالك |
| `admin@aluminum.test` | مصنع الألمنيوم الحديث | مدير نظام |
| `manager@aluminum.test` | مصنع الألمنيوم الحديث | مدير (اطلاع على الإدارة) |
| `viewer@aluminum.test` | مصنع الألمنيوم الحديث | اطلاع |
| `owner@foods.test` | مصنع الأغذية المتحدة | مالك (واجهة إنجليزية) |
| `admin@foods.test` | مصنع الأغذية المتحدة | مدير نظام |
| `viewer@foods.test` | مصنع الأغذية المتحدة | اطلاع |
| `consultant@asabsoft.test` | **كلا المصنعين** | مدير في الألمنيوم، اطلاع في الأغذية (لتجربة مبدّل المصانع) |

جرّب: سجّل الدخول بـ `owner@aluminum.test` ثم افتح `/f/united-foods` ← ستحصل على 404.

## الاختبارات والجودة

```bash
php artisan test          # 117 اختباراً / 463 تأكيداً
vendor/bin/pint --test    # نمط الكود
npm run build             # بناء الواجهة
```

يشغّل CI (`.github/workflows/ci.yml`) الاختبارات على PHP 8.3 و8.4 مع SQLite **و MySQL 8.0**، إضافة إلى Pint وبناء الأصول وتخزين الإعدادات/المسارات/العروض مؤقتاً، والتراجع عن الترحيلات وإعادة تشغيلها.

## البنية (مختصر)

```
app/
  Tenancy/            TenantContext (سياق المصنع لكل طلب) · TenantScope (نطاق صارم) · MissingTenantException
  Models/Concerns/    BelongsToTenant (تعبئة tenant_id + منع الكتابة عبر المصانع) · Auditable
  Models/             Tenant · User · Membership · Role · Permission · TenantSetting · AuditLog
  Services/           TenantProvisioner · MemberInviter · PermissionRegistry · TenantSettings · AuditLogger
  Policies/           MembershipPolicy · RolePolicy · TenantPolicy
  Http/Middleware/    ResolveTenant · ResetTenantContext · SetLocale · EnsurePlatformAdmin · EnsureUserIsActive · SecurityHeaders
  Http/Controllers/   Auth/* · Tenant/* · Platform/* · Profile · Preference · Home · TenantSwitch
config/erp.php        كتالوج الصلاحيات، قوالب الأدوار، اللغات، القطاعات، العملات، افتراضيات الإعدادات
lang/                 ar.json + ملفات مجموعات ar/en (صلاحيات، أحداث تدقيق، قطاعات، تحقق…)
resources/views/      components/layouts (app, guest) · auth · tenant · platform · profile · errors
```

**قواعد للمراحل القادمة**

1. كل جدول تابع لمصنع يحتوي `tenant_id` ويستخدم النموذج `BelongsToTenant`.
2. العلاقات بين جداول المصنع الواحد تُحمى بمفاتيح أجنبية مركّبة `(tenant_id, …)`.
3. كل صلاحية جديدة تُضاف إلى `config/erp.php` مع تسمياتها في `lang/{ar,en}/permissions.php` (اختبار يتحقق من ذلك).
4. كل نص واجهة يُمرَّر عبر `__()` مع ترجمته في `lang/ar.json` (اختبار تغطية الترجمة يفشل عند النقص).
5. مسارات المصنع داخل مجموعة `f/{tenant}` مع middleware `tenant`.

راجع `docs/DEVELOPER_GUIDE.md` للتفاصيل.

## الترخيص

ملكية خاصة — © ASAB SOFT. هوية الشعار والألوان الحالية **مؤقتة** حتى توفير أصول الهوية الرسمية.
