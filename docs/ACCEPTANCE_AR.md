# بوابات الجودة والتسليم
- تثبيت نظيف من clone، composer install وnpm ci وnpm run build وmigrate على MySQL تجريبي، دون ملفات .env أو vendor أو node_modules أو مفاتيح أو بيانات حقيقية في المستودع.
- `php artisan test` و`vendor/bin/pint --test` و`composer audit`؛ CI على GitHub Actions باستخدام MySQL service. أبلغ عن audit أو الاختبارات الفاشلة ولا تخفها. اختبارات SQLite إضافية فقط إن أمكن، لا بديل عن اختبار قفل ومعاملات MySQL.
- مستخدم A لا يستطيع الوصول لسجلات B بالـ URL/API/بحث/تصدير/تحميل ملفات/queue/AI أو ربط ID عابر للمصنع؛ اختبر platform admin وعضوية موقوفة ومستخدم غير مخول.
- اختبر registration/login/reset/email verification/invitations، قيود آخر مالك، صلاحيات ومسارات الموافقة، الأرقام المكررة، حالات المنافسة على الرصيد، الاستلام الجزئي والمرتجعات والجودة والحجر، قيد متوازن وفترة مقفلة، منع ترحيل مزدوج، مطابقة الحسابات والتقارير، تتبع الخام والمنتج.
- اختبر جميع F01–F17 وفق REQUIREMENTS_AR.md؛ لكل وحدة اختبار نجاح وفشل وصلاحية وعزل، مع شاشة فعلية وتدفق موثق. لا قبول لقائمة تنقل تؤدي إلى placeholder. صفحات المساعد تعمل بحالة disabled مفهومة عندما لا يوجد مفتاح.
- اختبار يدوي RTL/LTR وdark/light، هاتف وسطح مكتب، لوحة مفاتيح، مرفقات وتصدير وطباعة وتحقق رسائل الخطأ. راجع الأداء عبر pagination وتجنب N+1.
- بيانات عرض خيالية: مصنع ألمنيوم تجريبي ومصنع ثان مختلف؛ منتجات ومواد وموردون وموظفون ومراسلات ومنافسون وسيناريوهات دورة كاملة. لا بيانات فعلية. وثق كيفية إنشاء الحسابات محلياً دون أسرار ثابتة للإنتاج.
- التسليم: source كامل مع lockfiles، migrations/factories/seeders، tests، README، .env.example، CI، ERD وAPI documentation، CHANGELOG، DEPLOYMENT، UAT_CHECKLIST، IMPLEMENTATION_STATUS (معرف كل F، الملفات، الاختبارات، حالة Done/Partial/Blocked والأسباب). ZIP نظيف قابل للبناء، checksum إن أمكن. لا تدّع تنفيذ اختبار لم ينفذ. لا push أو deploy دون إذن.
