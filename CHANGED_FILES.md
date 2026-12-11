# CHANGED_FILES — Phase 02

مقارنة مع فرع `main` (V1.0.0 — Phase 01). المسارات مطابقة لبنية المشروع؛ يمكن نسخ محتوى PATCH فوق المشروع مباشرة.

- ملفات جديدة: **212**
- ملفات معدّلة: **52**
- ملفات مقترح حذفها: **لا يوجد** (لم يُحذف أي ملف).

## الملفات المعدّلة

| الملف | سبب التعديل |
|---|---|
| `.env.example` | إضافة ERP_SEED_DEMO وتوثيق شروط البيانات التجريبية في الإنتاج |
| `.github/workflows/ci.yml` | PHP 8.2/8.3 × SQLite/MySQL، مهمة ترقية من المرحلة 01 دون fresh، composer/npm audit ظاهر، تشغيل erp:sync-role-templates |
| `CHANGELOG.md` | إصدار 1.0.0-phase02 |
| `IMPLEMENTATION_STATUS.md` | حالة المرحلة 02 |
| `README.md` | إضافة قسم المرحلة 02 للـ README التشغيلي (دون استبداله) |
| `app/Http/Controllers/Platform/TenantController.php` | إدارة تجارية: ترخيص، تجديد، حالات مع سبب، إحصائيات وفلاتر فعلية، صفحة تفاصيل وسجل |
| `app/Http/Controllers/Tenant/AuditLogController.php` | إخفاء حقول الرواتب في سجل التدقيق عن من لا يملك salary.view |
| `app/Http/Controllers/Tenant/DashboardController.php` | إحصائيات تشغيلية حقيقية للوحدات المرخصة والمسموحة فقط |
| `app/Http/Controllers/Tenant/MemberController.php` | منع إعادة تفعيل عضو عند بلوغ حد المستخدمين المرخص |
| `app/Http/Middleware/ResetTenantContext.php` | تصفير ذاكرة StaffDirectory بين الطلبات |
| `app/Http/Middleware/ResolveTenant.php` | صفحة حالة الترخيص (منتهٍ/موقوف/غير مفعّل) بدل رسالة عامة، دون حذف بيانات |
| `app/Http/Requests/Platform/TenantRequest.php` | حقول قانونية وتجارية وترخيص ووحدات، متوافق مع نماذج المرحلة 01 |
| `app/Models/Tenant.php` | حالات الترخيص، الحالة الفعلية حسب التاريخ، الوحدات، حد المستخدمين، سجل الترخيص |
| `app/Models/User.php` | العضويات النشطة تشمل المصانع trial/active |
| `app/Providers/AppServiceProvider.php` | فرض الوحدات المرخصة في Gate، morphMap للمرفقات، StaffDirectory |
| `app/Services/MemberInviter.php` | فرض حد المستخدمين على الخادم |
| `app/Services/PermissionRegistry.php` | الصلاحيات الحساسة، ربط الصلاحية بالوحدة، القالب *-sensitive |
| `app/Services/TenantProvisioner.php` | استخدام RoleTemplateSynchronizer لإنشاء الأدوار وتسجيل التوزيع |
| `bootstrap/app.php` | تسجيل middleware module |
| `composer.json` | تثبيت Pint ≤1.30.4 و platform php 8.2.0 (حل مشكلة Pint التي تتطلب PHP 8.3) |
| `composer.lock` | تغيير موثّق: laravel/pint v1.32.3→v1.30.4 فقط + platform-overrides + content-hash (37 سطراً) |
| `config/erp.php` | الوحدات، أنواع وحالات الترخيص، مجموعات صلاحيات المرحلة 02، الصلاحيات الحساسة، قوالب الأدوار الجديدة، المرفقات، إعدادات HR، إعدادات demo |
| `database/seeders/DatabaseSeeder.php` | مزامنة قوالب الأدوار + Phase02DemoSeeder + حارس الإنتاج |
| `database/seeders/DemoFactoriesSeeder.php` | قراءة كلمة مرور العرض من config (يعمل مع config:cache) — لا يغيّر كلمات المرور الحالية |
| `docs/DEVELOPER_GUIDE.md` | قواعد المرحلة 02 (وحدات، صلاحيات حساسة، مرفقات، مزامنة الأدوار) |
| `lang/ar.json` | ترجمات عربية لكل نصوص المرحلة 02 (489 نصاً) |
| `lang/ar/audit.php` | تحديث للمرحلة 02 |
| `lang/ar/permission_groups.php` | تحديث للمرحلة 02 |
| `lang/ar/permissions.php` | تحديث للمرحلة 02 |
| `lang/ar/status.php` | تحديث للمرحلة 02 |
| `lang/en/audit.php` | تحديث للمرحلة 02 |
| `lang/en/permission_groups.php` | تحديث للمرحلة 02 |
| `lang/en/permissions.php` | تحديث للمرحلة 02 |
| `lang/en/status.php` | تحديث للمرحلة 02 |
| `resources/css/app.css` | حالة التحميل للأزرار |
| `resources/js/app.js` | منع الإرسال المزدوج وحالة loading للنماذج |
| `resources/views/components/flash.blade.php` | رسالة النجاح أصبحت Toast؛ رسائل الخطأ باقية |
| `resources/views/components/icon.blade.php` | أيقونات جديدة |
| `resources/views/components/layouts/app.blade.php` | القائمة الجانبية بتسع مجموعات، عناصر مقفلة لغير المرخص، وحدات المراحل القادمة غير قابلة للنقر، Toast |
| `resources/views/components/select.blade.php` | دعم hint |
| `resources/views/platform/tenants/form.blade.php` | نموذج الترخيص والبيانات التجارية |
| `resources/views/platform/tenants/index.blade.php` | إحصائيات وفلاتر ومدة متبقية |
| `resources/views/tenant/audit.blade.php` | إخفاء قيم الرواتب |
| `resources/views/tenant/dashboard.blade.php` | بطاقات العمليات الحقيقية وتحديث حالة المراحل |
| `routes/console.php` | جدولة erp:licenses:expire يومياً |
| `routes/web.php` | تحميل routes/erp.php داخل مجموعة المصنع + مسارات تفاصيل وتجديد الترخيص |
| `tests/Feature/Auth/RegistrationTest.php` | تعديل تأكيد واحد: عدد الأدوار = عدد القوالب (8 بدل 4) |
| `tests/Feature/Platform/PlatformTenantTest.php` | تعديل تأكيد واحد: سبب الإيقاف أصبح إلزامياً |
| `tests/Feature/Tenant/RoleManagementTest.php` | تعديل تأكيد واحد: قالب Viewer يتضمن صلاحيات الخدمة الذاتية |
| `tests/TestCase.php` | مساعدات memberWith و employeeIn |
| `tests/Unit/PermissionRegistryTest.php` | قبول القالب *-sensitive |
| `tests/Unit/TranslationCoverageTest.php` | إصلاح خطأ في الاختبار كان يتجاهل الجمل المنتهية بنقطة؛ تجاهل البادئات الديناميكية فقط |

## الملفات الجديدة

| الملف | الغرض |
|---|---|
| `CHANGED_FILES.md` | هذا الملف |
| `PHASE02_ACCEPTANCE_CHECKLIST.md` | وثيقة تسليم المرحلة 02 |
| `PHASE02_INSTALLATION.md` | وثيقة تسليم المرحلة 02 |
| `PHASE02_ROLLBACK_GUIDE.md` | وثيقة تسليم المرحلة 02 |
| `PHASE02_TEST_REPORT.md` | وثيقة تسليم المرحلة 02 |
| `app/Console/Commands/ExpireLicenses.php` | أمر Artisan |
| `app/Console/Commands/ResetDemoPasswords.php` | أمر Artisan |
| `app/Console/Commands/SyncRoleTemplates.php` | أمر Artisan |
| `app/Http/Controllers/Concerns/ManagesLifecycle.php` | سلوك مشترك للمتحكمات |
| `app/Http/Controllers/Tenant/AttachmentController.php` | متحكم |
| `app/Http/Controllers/Tenant/Attendance/AttendanceController.php` | متحكم |
| `app/Http/Controllers/Tenant/Attendance/ShiftAssignmentController.php` | متحكم |
| `app/Http/Controllers/Tenant/Attendance/ShiftController.php` | متحكم |
| `app/Http/Controllers/Tenant/Correspondence/CorrespondenceController.php` | متحكم |
| `app/Http/Controllers/Tenant/Hr/ContractController.php` | متحكم |
| `app/Http/Controllers/Tenant/Hr/EmployeeController.php` | متحكم |
| `app/Http/Controllers/Tenant/Hr/SalaryComponentController.php` | متحكم |
| `app/Http/Controllers/Tenant/Leaves/LeaveBalanceController.php` | متحكم |
| `app/Http/Controllers/Tenant/Leaves/LeaveRequestController.php` | متحكم |
| `app/Http/Controllers/Tenant/Leaves/LeaveTypeController.php` | متحكم |
| `app/Http/Controllers/Tenant/MeController.php` | متحكم |
| `app/Http/Controllers/Tenant/Organization/FacilityNodeController.php` | متحكم |
| `app/Http/Controllers/Tenant/Organization/JobTitleController.php` | متحكم |
| `app/Http/Controllers/Tenant/Organization/OrgUnitController.php` | متحكم |
| `app/Http/Controllers/Tenant/Organization/PositionController.php` | متحكم |
| `app/Http/Controllers/Tenant/Organization/TechnicalDocumentController.php` | متحكم |
| `app/Http/Controllers/Tenant/ReportController.php` | متحكم |
| `app/Http/Middleware/EnsureModuleLicensed.php` | Middleware |
| `app/Http/Requests/Correspondence/CorrespondenceRequest.php` | Form Request |
| `app/Http/Requests/Hr/EmployeeRequest.php` | Form Request |
| `app/Models/Attachment.php` | نموذج المرحلة 02 |
| `app/Models/AttendanceCorrection.php` | نموذج المرحلة 02 |
| `app/Models/AttendanceRecord.php` | نموذج المرحلة 02 |
| `app/Models/Concerns/HasAttachments.php` | سمة مشتركة |
| `app/Models/Concerns/HasLocalizedName.php` | سمة مشتركة |
| `app/Models/Concerns/PreventsCycles.php` | سمة مشتركة |
| `app/Models/Correspondence.php` | نموذج المرحلة 02 |
| `app/Models/CorrespondenceAction.php` | نموذج المرحلة 02 |
| `app/Models/CorrespondenceAssignment.php` | نموذج المرحلة 02 |
| `app/Models/Employee.php` | نموذج المرحلة 02 |
| `app/Models/EmploymentContract.php` | نموذج المرحلة 02 |
| `app/Models/FacilityNode.php` | نموذج المرحلة 02 |
| `app/Models/JobTitle.php` | نموذج المرحلة 02 |
| `app/Models/LeaveBalance.php` | نموذج المرحلة 02 |
| `app/Models/LeaveRequest.php` | نموذج المرحلة 02 |
| `app/Models/LeaveRequestAction.php` | نموذج المرحلة 02 |
| `app/Models/LeaveType.php` | نموذج المرحلة 02 |
| `app/Models/OrgUnit.php` | نموذج المرحلة 02 |
| `app/Models/Position.php` | نموذج المرحلة 02 |
| `app/Models/SalaryComponent.php` | نموذج المرحلة 02 |
| `app/Models/Shift.php` | نموذج المرحلة 02 |
| `app/Models/ShiftAssignment.php` | نموذج المرحلة 02 |
| `app/Models/TechnicalDocument.php` | نموذج المرحلة 02 |
| `app/Models/TenantLicenseEvent.php` | نموذج المرحلة 02 |
| `app/Policies/AttachmentPolicy.php` | سياسة صلاحيات |
| `app/Policies/AttendanceRecordPolicy.php` | سياسة صلاحيات |
| `app/Policies/CorrespondencePolicy.php` | سياسة صلاحيات |
| `app/Policies/EmployeePolicy.php` | سياسة صلاحيات |
| `app/Policies/EmploymentContractPolicy.php` | سياسة صلاحيات |
| `app/Policies/FacilityNodePolicy.php` | سياسة صلاحيات |
| `app/Policies/JobTitlePolicy.php` | سياسة صلاحيات |
| `app/Policies/LeaveRequestPolicy.php` | سياسة صلاحيات |
| `app/Policies/LeaveTypePolicy.php` | سياسة صلاحيات |
| `app/Policies/OrgUnitPolicy.php` | سياسة صلاحيات |
| `app/Policies/PositionPolicy.php` | سياسة صلاحيات |
| `app/Policies/ShiftPolicy.php` | سياسة صلاحيات |
| `app/Policies/TechnicalDocumentPolicy.php` | سياسة صلاحيات |
| `app/Policies/TenantResourcePolicy.php` | سياسة صلاحيات |
| `app/Services/AttachmentService.php` | خدمة أعمال |
| `app/Services/AttendanceService.php` | خدمة أعمال |
| `app/Services/CorrespondenceAccess.php` | خدمة أعمال |
| `app/Services/CorrespondenceService.php` | خدمة أعمال |
| `app/Services/DocumentSequence.php` | خدمة أعمال |
| `app/Services/LeaveService.php` | خدمة أعمال |
| `app/Services/LicenseManager.php` | خدمة أعمال |
| `app/Services/RoleTemplateSynchronizer.php` | خدمة أعمال |
| `app/Services/StaffDirectory.php` | خدمة أعمال |
| `app/Support/Navigation.php` | دعم/تنقل/قواعد تحقق |
| `app/Support/TenantRule.php` | دعم/تنقل/قواعد تحقق |
| `database/migrations/2026_12_10_000100_add_licensing_to_tenants.php` | Migration جديدة للمرحلة 02 (لا تعديل على migrations القديمة) |
| `database/migrations/2026_12_10_000200_create_organization_tables.php` | Migration جديدة للمرحلة 02 (لا تعديل على migrations القديمة) |
| `database/migrations/2026_12_10_000300_create_hr_tables.php` | Migration جديدة للمرحلة 02 (لا تعديل على migrations القديمة) |
| `database/migrations/2026_12_10_000400_create_correspondence_tables.php` | Migration جديدة للمرحلة 02 (لا تعديل على migrations القديمة) |
| `database/seeders/Phase02DemoSeeder.php` | بيانات تجريبية للمرحلة 02 (idempotent) |
| `docs/PHASE02_MYSQL_DDL_PREVIEW.sql` | SQL مولّد من migrations لمراجعة MySQL (غير منفّذ) |
| `docs/reference/ACCEPTANCE_AR.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/ARCHITECTURE_AR.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/CLAUDE.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/MASTER_PROMPT_AR.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/README.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/REQUIREMENTS_AR.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/SOURCES_AND_SCOPE_AR.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `docs/reference/prompts/02_Organization.md` | الوثائق المرجعية المرفقة من المالك (نسخة للرجوع) |
| `lang/ar/assign_status.php` | ملف ترجمة مجموعات |
| `lang/ar/att_source.php` | ملف ترجمة مجموعات |
| `lang/ar/att_status.php` | ملف ترجمة مجموعات |
| `lang/ar/attachment_category.php` | ملف ترجمة مجموعات |
| `lang/ar/confidentiality.php` | ملف ترجمة مجموعات |
| `lang/ar/contract_status.php` | ملف ترجمة مجموعات |
| `lang/ar/contract_type.php` | ملف ترجمة مجموعات |
| `lang/ar/corr_action.php` | ملف ترجمة مجموعات |
| `lang/ar/corr_status.php` | ملف ترجمة مجموعات |
| `lang/ar/corr_type.php` | ملف ترجمة مجموعات |
| `lang/ar/doc_status.php` | ملف ترجمة مجموعات |
| `lang/ar/doc_type.php` | ملف ترجمة مجموعات |
| `lang/ar/emp_status.php` | ملف ترجمة مجموعات |
| `lang/ar/emp_type.php` | ملف ترجمة مجموعات |
| `lang/ar/facility_type.php` | ملف ترجمة مجموعات |
| `lang/ar/leave_action.php` | ملف ترجمة مجموعات |
| `lang/ar/leave_status.php` | ملف ترجمة مجموعات |
| `lang/ar/license_event.php` | ملف ترجمة مجموعات |
| `lang/ar/license_type.php` | ملف ترجمة مجموعات |
| `lang/ar/module.php` | ملف ترجمة مجموعات |
| `lang/ar/nav.php` | ملف ترجمة مجموعات |
| `lang/ar/org_type.php` | ملف ترجمة مجموعات |
| `lang/ar/priority.php` | ملف ترجمة مجموعات |
| `lang/ar/salary_kind.php` | ملف ترجمة مجموعات |
| `lang/ar/shift_kind.php` | ملف ترجمة مجموعات |
| `lang/ar/tenant_status.php` | ملف ترجمة مجموعات |
| `lang/ar/tenant_unavailable.php` | ملف ترجمة مجموعات |
| `lang/en/assign_status.php` | ملف ترجمة مجموعات |
| `lang/en/att_source.php` | ملف ترجمة مجموعات |
| `lang/en/att_status.php` | ملف ترجمة مجموعات |
| `lang/en/attachment_category.php` | ملف ترجمة مجموعات |
| `lang/en/confidentiality.php` | ملف ترجمة مجموعات |
| `lang/en/contract_status.php` | ملف ترجمة مجموعات |
| `lang/en/contract_type.php` | ملف ترجمة مجموعات |
| `lang/en/corr_action.php` | ملف ترجمة مجموعات |
| `lang/en/corr_status.php` | ملف ترجمة مجموعات |
| `lang/en/corr_type.php` | ملف ترجمة مجموعات |
| `lang/en/doc_status.php` | ملف ترجمة مجموعات |
| `lang/en/doc_type.php` | ملف ترجمة مجموعات |
| `lang/en/emp_status.php` | ملف ترجمة مجموعات |
| `lang/en/emp_type.php` | ملف ترجمة مجموعات |
| `lang/en/facility_type.php` | ملف ترجمة مجموعات |
| `lang/en/leave_action.php` | ملف ترجمة مجموعات |
| `lang/en/leave_status.php` | ملف ترجمة مجموعات |
| `lang/en/license_event.php` | ملف ترجمة مجموعات |
| `lang/en/license_type.php` | ملف ترجمة مجموعات |
| `lang/en/module.php` | ملف ترجمة مجموعات |
| `lang/en/nav.php` | ملف ترجمة مجموعات |
| `lang/en/org_type.php` | ملف ترجمة مجموعات |
| `lang/en/priority.php` | ملف ترجمة مجموعات |
| `lang/en/salary_kind.php` | ملف ترجمة مجموعات |
| `lang/en/shift_kind.php` | ملف ترجمة مجموعات |
| `lang/en/tenant_status.php` | ملف ترجمة مجموعات |
| `lang/en/tenant_unavailable.php` | ملف ترجمة مجموعات |
| `resources/views/components/attachments.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/breadcrumbs.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/checkbox.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/confirm.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/history.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/list-filters.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/status-badge.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/textarea.blade.php` | مكوّن Blade مشترك |
| `resources/views/components/toast.blade.php` | مكوّن Blade مشترك |
| `resources/views/errors/module-unavailable.blade.php` | صفحة خطأ ترخيص/وحدة |
| `resources/views/errors/tenant-unavailable.blade.php` | صفحة خطأ ترخيص/وحدة |
| `resources/views/platform/tenants/show.blade.php` | واجهة |
| `resources/views/tenant/attendance/correct.blade.php` | واجهة |
| `resources/views/tenant/attendance/index.blade.php` | واجهة |
| `resources/views/tenant/attendance/report.blade.php` | واجهة |
| `resources/views/tenant/attendance/roster.blade.php` | واجهة |
| `resources/views/tenant/attendance/shifts/form.blade.php` | واجهة |
| `resources/views/tenant/attendance/shifts/index.blade.php` | واجهة |
| `resources/views/tenant/correspondence/form.blade.php` | واجهة |
| `resources/views/tenant/correspondence/index.blade.php` | واجهة |
| `resources/views/tenant/correspondence/print.blade.php` | واجهة |
| `resources/views/tenant/correspondence/show.blade.php` | واجهة |
| `resources/views/tenant/hr/contracts/form.blade.php` | واجهة |
| `resources/views/tenant/hr/contracts/index.blade.php` | واجهة |
| `resources/views/tenant/hr/contracts/renew.blade.php` | واجهة |
| `resources/views/tenant/hr/employees/form.blade.php` | واجهة |
| `resources/views/tenant/hr/employees/index.blade.php` | واجهة |
| `resources/views/tenant/hr/employees/show.blade.php` | واجهة |
| `resources/views/tenant/leaves/balances.blade.php` | واجهة |
| `resources/views/tenant/leaves/calendar.blade.php` | واجهة |
| `resources/views/tenant/leaves/form.blade.php` | واجهة |
| `resources/views/tenant/leaves/index.blade.php` | واجهة |
| `resources/views/tenant/leaves/show.blade.php` | واجهة |
| `resources/views/tenant/leaves/types/form.blade.php` | واجهة |
| `resources/views/tenant/leaves/types/index.blade.php` | واجهة |
| `resources/views/tenant/me.blade.php` | واجهة |
| `resources/views/tenant/org/documents/form.blade.php` | واجهة |
| `resources/views/tenant/org/documents/index.blade.php` | واجهة |
| `resources/views/tenant/org/documents/show.blade.php` | واجهة |
| `resources/views/tenant/org/facilities/form.blade.php` | واجهة |
| `resources/views/tenant/org/facilities/index.blade.php` | واجهة |
| `resources/views/tenant/org/facilities/show.blade.php` | واجهة |
| `resources/views/tenant/org/job-titles/form.blade.php` | واجهة |
| `resources/views/tenant/org/job-titles/index.blade.php` | واجهة |
| `resources/views/tenant/org/positions/form.blade.php` | واجهة |
| `resources/views/tenant/org/positions/index.blade.php` | واجهة |
| `resources/views/tenant/org/positions/show.blade.php` | واجهة |
| `resources/views/tenant/org/units/_chart-node.blade.php` | واجهة |
| `resources/views/tenant/org/units/chart.blade.php` | واجهة |
| `resources/views/tenant/org/units/form.blade.php` | واجهة |
| `resources/views/tenant/org/units/index.blade.php` | واجهة |
| `resources/views/tenant/org/units/show.blade.php` | واجهة |
| `resources/views/tenant/reports/headcount.blade.php` | واجهة |
| `resources/views/tenant/reports/index.blade.php` | واجهة |
| `routes/erp.php` | مسارات المرحلة 02 |
| `tests/Feature/Phase02/AttendanceShiftTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/BilingualUiTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/ContractSalaryTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/CorrespondenceTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/EmployeeTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/LeaveTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/LicensingTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/OrganizationTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/Phase02SeederTest.php` | اختبارات المرحلة 02 |
| `tests/Feature/Phase02/RoleTemplateSyncTest.php` | اختبارات المرحلة 02 |

## ملاحظات

- لم تُعدَّل أي Migration من المرحلة 01. كل تغييرات قاعدة البيانات في 4 ملفات جديدة بتاريخ `2026_12_10_*`.
- `composer.lock`: التغيير الوحيد هو تخفيض `laravel/pint` (تبعية تطوير فقط) إلى v1.30.4 الداعمة لـ PHP 8.2، وإضافة `platform-overrides`. لم تتغير أي تبعية تشغيلية.
- `package-lock.json`: **لم يتغير**.
- اختبارات المرحلة 01: عُدّلت 3 تأكيدات فقط بسبب تغييرات سلوك مقصودة وموثقة (انظر PHASE02_TEST_REPORT.md)، وأُصلح خطأ في اختبار تغطية الترجمة.
