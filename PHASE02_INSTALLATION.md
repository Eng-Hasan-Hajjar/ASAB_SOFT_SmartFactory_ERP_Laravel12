# PHASE02_INSTALLATION — ترقية الخادم من المرحلة 01 إلى المرحلة 02

**الهدف:** تحديث `https://factory.asabsoft.ai` (CloudPanel، PHP 8.3، MySQL، Node 22) من V1.0.0‑Phase01 إلى 1.0.0‑phase02 **دون فقدان أي بيانات ودون تغيير كلمات المرور.**

> ⛔ **ممنوع على الخادم:** `migrate:fresh` · `db:wipe` · `migrate:reset` · `migrate:refresh` · `php artisan test` · `key:generate` · استبدال `.env`.
> الترقية تضيف 4 ترحيلات جديدة فقط؛ لا تُعدّل أي جدول من المرحلة 01 إلا بإضافة أعمدة جديدة قابلة للقيمة NULL إلى `tenants`.

المسار على الخادم (حسب الإعداد الحالي): `/home/asabsoft-factory/htdocs/factory.asabsoft.ai` — المستخدم: `asabsoft-factory`.

---

## الجزء A — على جهازك المحلي

### A1. تطبيق الحزمة

```bash
cd ASAB_SOFT_SmartFactory_ERP_Laravel12           # نسختك المحلية من المستودع
git checkout main && git pull
git checkout -b phase-02

# فك PATCH فوق جذر المشروع (المسارات داخل الملف مطابقة لبنية المشروع)
unzip -o /path/to/ASAB_SOFT_SmartFactory_ERP_V1.0.0_Phase02_PATCH.zip -d .
git status                                          # راجع: 212 ملفاً جديداً و52 معدّلاً (انظر CHANGED_FILES.md)
```

> لا تحذف أي ملف — المرحلة 02 لا تقترح حذف أي ملف.

### A2. التحقق محلياً

```bash
composer install                    # composer.lock تغيّر فقط في laravel/pint (تطوير) — انظر CHANGELOG
npm ci && npm run build
cp -n .env.example .env && php artisan key:generate   # فقط إن لم يكن لديك .env محلي
touch database/database.sqlite
php artisan migrate --seed
php artisan test                    # المتوقع: 212 passed
vendor/bin/pint --test
php artisan serve                   # جرّب الحسابات في README
```

### A3. الرفع إلى GitHub (قرارك)

```bash
git add -A
git commit -m "Phase 02: licensing, organization (F12), HR (F04), correspondence (F05)"
git push -u origin phase-02          # افتح Pull Request وانتظر نجاح CI (SQLite + MySQL + upgrade-path)
# بعد المراجعة: ادمج في main من GitHub
```

مهمة CI `upgrade-path` تثبّت أول التزام (المرحلة 01) على MySQL 8، ثم تطبّق الكود الجديد بـ `migrate` عادي — وهي أقرب محاكاة لما سيحدث على خادمك.

---

## الجزء B — على الخادم (SSH بمستخدم الموقع)

```bash
ssh asabsoft-factory@<server>
cd /home/asabsoft-factory/htdocs/factory.asabsoft.ai
```

### B1. نسخة احتياطية (إلزامية)

```bash
mkdir -p ~/backups && STAMP=$(date +%Y%m%d-%H%M)

# 1) الالتزام الحالي (للتراجع)
git rev-parse HEAD | tee ~/backups/commit-before-phase02-$STAMP.txt

# 2) قاعدة البيانات — القيم من .env دون طباعتها
DB_DATABASE=$(grep ^DB_DATABASE= .env | cut -d= -f2-)
DB_USERNAME=$(grep ^DB_USERNAME= .env | cut -d= -f2-)
mysqldump --single-transaction --routines --triggers -u "$DB_USERNAME" -p "$DB_DATABASE" \
  | gzip > ~/backups/db-before-phase02-$STAMP.sql.gz      # سيطلب كلمة المرور
ls -lh ~/backups/                                          # تأكد أن الحجم ليس صفراً

# 3) .env والملفات المرفوعة
cp .env ~/backups/env-before-phase02-$STAMP
tar czf ~/backups/storage-app-$STAMP.tgz storage/app
```

يمكن أيضاً أخذ نسخة من **CloudPanel ← Databases ← Export** كنسخة ثانية.

### B2. وضع الصيانة

```bash
php artisan down --retry=60
```

### B3. سحب الكود

```bash
git status                     # يجب أن يكون نظيفاً (لا تعديلات يدوية على الخادم)
git fetch origin
git pull --ff-only origin main
```

### B4. التبعيات والواجهة

```bash
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
```

### B5. قاعدة البيانات

```bash
php artisan migrate:status                 # يجب أن تظهر 4 ترحيلات Pending بتاريخ 2026_12_10_*
php artisan migrate --pretend --force      # (اختياري) معاينة SQL دون تنفيذ
php artisan migrate --force                # ترحيل عادي فقط
php artisan migrate:status                 # كلها Ran
```

### B6. الصلاحيات والأدوار (آمن للتكرار)

```bash
php artisan erp:sync-role-templates
```

ما يفعله: يضيف إلى جدول الصلاحيات مفاتيح المرحلة 02، وينشئ لكل مصنع الأدوار: مدير الموارد البشرية، مدير قسم، مسؤول الديوان، موظف (دون أعضاء)، ويمنح الأدوار القائمة **فقط** الصلاحيات الجديدة **غير الحساسة**. لا يمس كلمات المرور ولا العضويات ولا أي صلاحية أزلتموها. الرواتب والعقود والمراسلات السرية يمنحها المالك يدوياً من «الأدوار».

### B7. البيانات التجريبية للمرحلة 02 (اختياري — فقط إن كان الخادم للعرض)

الخادم يعمل بـ `APP_ENV=production`، لذلك يُرفض الزرع التجريبي إلا بشرطين. **عدّل `.env` يدوياً (لا تستبدله)** وأضف:

```dotenv
ERP_SEED_DEMO=true
ERP_DEMO_PASSWORD=<كلمة مرور قوية 12 حرفاً على الأقل وليست Demo@12345>
```

ثم:

```bash
php artisan config:clear
php artisan db:seed --class=Phase02DemoSeeder --force
```

- الحسابات الموجودة (`owner@aluminum.test`…) **تحتفظ بكلمات مرورها الحالية**.
- الحسابات الجديدة `hr@aluminum.test` و`corr@aluminum.test` و`hr@foods.test` تأخذ `ERP_DEMO_PASSWORD`.
- إن أردت توحيد كلمات مرور الحسابات التجريبية (`*.test` فقط) عمداً: `php artisan erp:demo:reset-passwords --force` (يطلب كلمة المرور بشكل مخفي).
- بعد الانتهاء يُفضّل إعادة `ERP_SEED_DEMO=false`.

إن كان المصنعان التجريبيان غير موجودين على الخادم، سيتخطاهما الزرع برسالة ولن ينشئ شيئاً.

### B8. التخزين المؤقت والملفات

```bash
mkdir -p storage/app/private && chmod -R ug+rwX storage bootstrap/cache
php artisan optimize:clear
php artisan config:cache && php artisan route:cache && php artisan view:cache
```

المرفقات تُحفظ في `storage/app/private/tenants/{id}/…` وليست قابلة للوصول من الويب؛ لا حاجة إلى `storage:link` لها.

### B9. المجدول (انتهاء التراخيص)

في **CloudPanel ← Sites ← factory.asabsoft.ai ← Cron Jobs** أضف (إن لم يكن موجوداً):

```
* * * * *   /usr/bin/php8.3 /home/asabsoft-factory/htdocs/factory.asabsoft.ai/artisan schedule:run >> /dev/null 2>&1
```

حتى دون المجدول، الوصول لمصنع منتهي الترخيص يُمنع لأن الحالة الفعلية تُحسب من تاريخ الانتهاء؛ الأمر يثبّت الحالة ويسجّل الحدث فقط.

### B10. إنهاء الصيانة والفحص

```bash
php artisan up
php artisan about | head -20
curl -sI https://factory.asabsoft.ai/up | head -1        # HTTP/2 200
tail -n 50 storage/logs/laravel.log                       # لا أخطاء جديدة
```

ثم نفّذ قائمة `PHASE02_ACCEPTANCE_CHECKLIST.md` من المتصفح.

> **لا تشغّل `php artisan test` على الخادم.** مع وجود `config:cache` قد تستخدم الاختبارات إعدادات الإنتاج المخزنة وتمسح قاعدة البيانات الحقيقية (`RefreshDatabase`). الاختبارات مكانها جهازك أو CI.

---

## إن حدثت مشكلة

راجع `PHASE02_ROLLBACK_GUIDE.md`. الأخطاء الشائعة:

| العرض | السبب المرجح | الحل |
|---|---|---|
| 500 مع `Vite manifest not found` | لم يُشغَّل `npm run build` | B4 |
| `Class ... not found` | autoload قديم | `composer dump-autoload -o && php artisan optimize:clear` |
| القوائم الجديدة لا تظهر لمدير النظام | B6 لم يُنفّذ | `php artisan erp:sync-role-templates` |
| مستخدم لا يرى الرواتب | سلوك مقصود (صلاحية حساسة) | المالك يمنح `salary.view` من «الأدوار» |
| «الترخيص منتهٍ» لمصنع | تاريخ انتهاء مضبوط في الماضي | تجديد من «إدارة المنصة ← المصانع» |
| تحذير `Demo data skipped` | الإنتاج يتطلب كلمة مرور تجريبية قوية | B7 |
