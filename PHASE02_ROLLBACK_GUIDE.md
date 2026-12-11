# PHASE02_ROLLBACK_GUIDE — التراجع عن المرحلة 02

اختر المسار حسب الموقف. **ابدأ دائماً بوضع الصيانة ونسخة احتياطية من الحالة الحالية** (حتى لو كانت معطوبة) قبل أي تراجع.

```bash
cd /home/asabsoft-factory/htdocs/factory.asabsoft.ai
php artisan down --retry=60
STAMP=$(date +%Y%m%d-%H%M)
DB_DATABASE=$(grep ^DB_DATABASE= .env | cut -d= -f2-); DB_USERNAME=$(grep ^DB_USERNAME= .env | cut -d= -f2-)
mysqldump --single-transaction -u "$DB_USERNAME" -p "$DB_DATABASE" | gzip > ~/backups/db-at-rollback-$STAMP.sql.gz
```

---

## المسار 1 — التراجع عن الكود فقط (المفضّل، دون فقدان بيانات)

مناسب عندما تعمل الترحيلات لكن هناك مشكلة في الواجهة أو السلوك.
جداول المرحلة 02 وأعمدة الترخيص الجديدة **إضافية** ولا يستخدمها كود المرحلة 01، لذلك يعمل كود المرحلة 01 فوقها دون حذفها.

```bash
PREV=$(cat ~/backups/commit-before-phase02-*.txt | tail -1)     # من الخطوة B1
git checkout "$PREV"                 # أو: git reset --hard "$PREV" إن كان الفرع main محلياً على الخادم
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

ملاحظات:
- أي مصنع **أوقفته** أو **ضبطت له تاريخ انتهاء** في المرحلة 02: كود المرحلة 01 يقرأ عمود `status` فقط؛ الحالات الجديدة (`trial`, `expired`, `inactive`) سيعاملها كمصنع غير نشط. أعد ضبطها إلى `active` من واجهة المرحلة 02 **قبل** التراجع إن أردت بقاءها متاحة.
- الأدوار الجديدة (hr_manager… ) ستبقى ظاهرة في «الأدوار» بأسمائها، وصلاحياتها الجديدة مجهولة لكود المرحلة 01 فتُتجاهل.
- للعودة لاحقاً إلى المرحلة 02: `git checkout main && git pull` ثم الخطوات B4–B10 (الترحيلات مسجلة مسبقاً فلن تُعاد).

## المسار 2 — استعادة النسخة الاحتياطية الكاملة (عودة تامة إلى ما قبل الترقية)

مناسب إن فشلت الترحيلات في منتصفها أو أردت حالة المرحلة 01 بالضبط.
⚠️ **يفقد كل ما أُدخل بعد الترقية** (موظفون، مراسلات، مرفقات المرحلة 02، تعديلات الترخيص، وأي بيانات من المرحلة 01 أُدخلت بعد النسخة).

```bash
# 1) الكود
git checkout "$(cat ~/backups/commit-before-phase02-*.txt | tail -1)"
composer install --no-dev --optimize-autoloader --no-interaction
npm ci && npm run build

# 2) قاعدة البيانات — استيراد النسخة فوق القاعدة نفسها
gunzip -c ~/backups/db-before-phase02-<STAMP>.sql.gz | mysql -u "$DB_USERNAME" -p "$DB_DATABASE"
```

تنبيه: ملف `mysqldump` يعيد إنشاء الجداول التي كانت موجودة عند النسخ فقط، ولا يحذف جداول المرحلة 02. بعد الاستيراد احذفها يدوياً **فقط إن كنت متأكداً**، أو استورد في قاعدة فارغة جديدة من CloudPanel ثم وجّه `DB_DATABASE` إليها (أسلم):

```bash
# البديل الأسلم: قاعدة جديدة
#   CloudPanel ← Databases ← Add Database  (مثلاً factory_restore)
gunzip -c ~/backups/db-before-phase02-<STAMP>.sql.gz | mysql -u <user> -p factory_restore
#   عدّل DB_DATABASE في .env يدوياً إلى factory_restore
```

```bash
# 3) الملفات المرفوعة (إن لزم)
tar xzf ~/backups/storage-app-<STAMP>.tgz
# 4) التخزين المؤقت والتشغيل
php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan up
```

## المسار 3 — `migrate:rollback` للترحيلات الأربعة (غير مُفضّل)

```bash
php artisan migrate:rollback --step=4 --force
```

⚠️ **يحذف نهائياً** كل جداول المرحلة 02 وبياناتها (الموظفون، العقود، الحضور، الإجازات، المراسلات، سجلات المرفقات، سجل الترخيص) وأعمدة الترخيص من `tenants`. الملفات في `storage/app/private/tenants` تبقى على القرص. استخدمه فقط إن لم تُدخل بيانات حقيقية بعد، وبعد نسخة احتياطية. الترحيلات مكتوبة لتعمل على MySQL وSQLite (حذف المفاتيح الأجنبية بالاسم في MySQL).

ثم نفّذ خطوات الكود في المسار 1.

---

## بعد أي تراجع

- `php artisan migrate:status` — طابق المتوقع.
- سجّل الدخول بحساب مالك وتأكد من: لوحة التحكم، الأعضاء، الأدوار، الإعدادات، سجل التدقيق.
- `tail -n 100 storage/logs/laravel.log`.
- أبلغ عن سبب التراجع ليُعالج قبل إعادة المحاولة.
