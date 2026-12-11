# ASAB SOFT — Smart Factory ERP
منصة عصب سوفت الذكية لإدارة المصانع | V1.0.0 — وثائق تأسيسية، 2026-12-09

A modular, bilingual, multi-tenant industrial ERP for factory operations, finance, quality, inventory, HR, correspondence, marketing and AI-assisted decision support.

## الهدف
منتج تجاري مستقل يصلح لمصانع متنوعة؛ مصنع الألمنيوم في إدلب حالة تطبيقية مستهدفة وليس قيداً على بنية النظام. الحفاظ على التكامل مع Odoo Cloud وExcel حيث يلزم، وعدم استبدال الأنظمة العاملة دون موافقة.

## الحالة
هذه الحزمة مواصفات ومهام تنفيذ وليست تطبيق Laravel جاهزاً أو مختبراً. اقرأ الملفات بالترتيب: SOURCES_AND_SCOPE_AR.md ثم REQUIREMENTS_AR.md ثم ARCHITECTURE_AR.md ثم ACCEPTANCE_AR.md ثم CLAUDE.md. نفّذ MASTER_PROMPT_AR.md دفعة واحدة أو ملفات prompts/ بالترتيب، لا الطريقتين بالتوازي.

## التقنية المستهدفة
Laravel 12 مثبت الإصدار، PHP 8.2+ (يفضل 8.4 بعد اختبار التوافق)، MySQL 8، Blade + Livewire عند الحاجة، Tailwind CSS، Alpine.js، Vite، PHPUnit، GitHub Actions. واجهات عربية RTL وإنجليزية LTR. Laravel 12 له نهاية تحديثات أمنية معلنة 2027-02-24؛ أنشئ خطة ترقية قبل ذلك.

## تشغيل التطبيق بعد أن ينفذه Claude
```bash
composer install
cp .env.example .env
php artisan key:generate
# Configure DB_DATABASE, DB_USERNAME, DB_PASSWORD and other local settings.
php artisan migrate --seed
npm ci
npm run build
php artisan test
php artisan serve
```
في نافذة مستقلة شغّل `php artisan queue:work` عند الحاجة. شغّل scheduler وفق دليل النشر. لا تضع بيانات عملاء أو أسرار في Git. Seeder تجريبي في local/testing فقط، وحساب الإنتاج ينشأ عبر أمر تفاعلي آمن.

## الحقوق
مشروع خاص بشركة ASAB SOFT. لا تضف رخصة مفتوحة المصدر دون موافقة. حقوق الأطراف الثالثة تبقى وفق رخصها.
