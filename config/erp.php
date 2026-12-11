<?php

/*
|--------------------------------------------------------------------------
| ASAB SOFT Smart Factory ERP — platform configuration
|--------------------------------------------------------------------------
|
| Central catalog for permissions, default role templates, supported
| locales/themes and tenant setting defaults. Later phases append their
| permission groups here (inventory, manufacturing, sales, accounting...).
|
*/

return [

    'product' => [
        'name' => 'ASAB SOFT Smart Factory ERP',
        'vendor' => 'ASAB SOFT',
        'version' => '1.0.0-phase02',
    ],

    // Demo data (local/demo only). Read through config so it works with config:cache.
    'demo' => [
        'seed' => (bool) env('ERP_SEED_DEMO', false),
        'password' => env('ERP_DEMO_PASSWORD'),
    ],

    // Allow public self-service signup (creates a user + a new factory).
    'allow_registration' => (bool) env('ERP_ALLOW_REGISTRATION', true),

    'locales' => [
        'ar' => ['name' => 'العربية', 'dir' => 'rtl'],
        'en' => ['name' => 'English', 'dir' => 'ltr'],
    ],

    'themes' => ['light', 'dark', 'system'],

    'industries' => [
        'metal', 'aluminum', 'food', 'plastics', 'chemicals', 'textiles',
        'furniture', 'pharma', 'construction_materials', 'electronics', 'packaging', 'other',
    ],

    'currencies' => ['SYP', 'USD', 'EUR', 'SAR', 'AED', 'TRY', 'JOD', 'EGP', 'IQD', 'LBP'],

    'date_formats' => ['Y-m-d', 'd/m/Y', 'm/d/Y', 'd-m-Y'],

    /*
    |--------------------------------------------------------------------------
    | Licensable modules (Phase 02)
    |--------------------------------------------------------------------------
    | A factory's `enabled_modules` lists the module keys it may use; NULL means
    | every module (keeps Phase 01 factories working after the upgrade).
    | Core features (dashboard, members, roles, settings, audit) are always on.
    */
    'modules' => [
        'organization' => ['permission_groups' => ['organization', 'technical']],
        'hr' => ['permission_groups' => ['employees', 'contracts', 'salary']],
        'attendance' => ['permission_groups' => ['attendance', 'shifts']],
        'leaves' => ['permission_groups' => ['leaves']],
        'correspondence' => ['permission_groups' => ['correspondence']],
    ],

    // Licence options — flexible labels only; no prices are defined here.
    'license_types' => ['trial', 'standard', 'professional', 'enterprise', 'custom'],
    'tenant_statuses' => ['trial', 'active', 'suspended', 'expired', 'inactive'],
    'license_expiry_warning_days' => 30,

    /*
    | Permission catalog: group => [permission keys].
    | Keys are used directly as Gate abilities, e.g. Gate::allows('members.invite').
    */
    'permissions' => [
        'dashboard' => ['dashboard.view'],
        'members' => ['members.view', 'members.invite', 'members.update', 'members.suspend', 'members.remove'],
        'roles' => ['roles.view', 'roles.create', 'roles.update', 'roles.delete'],
        'settings' => ['settings.view', 'settings.update'],
        'audit' => ['audit.view'],
        // Phase 02
        'organization' => ['organization.view', 'organization.manage'],
        'technical' => ['technical.view', 'technical.manage'],
        'employees' => ['employees.view', 'employees.create', 'employees.update', 'employees.archive', 'employees.documents', 'employees.link_user'],
        'contracts' => ['contracts.view', 'contracts.manage'],
        'salary' => ['salary.view', 'salary.manage'],
        'attendance' => ['attendance.view', 'attendance.manage', 'attendance.correct', 'attendance.self'],
        'shifts' => ['shifts.view', 'shifts.manage'],
        'leaves' => ['leaves.view', 'leaves.request', 'leaves.approve', 'leaves.manage'],
        'correspondence' => [
            'correspondence.view', 'correspondence.create', 'correspondence.assign', 'correspondence.reply',
            'correspondence.close', 'correspondence.archive', 'correspondence.export',
            'correspondence.confidential_view', 'correspondence.top_secret_view',
        ],
    ],

    /*
    | Sensitive permissions are NEVER granted automatically to existing roles
    | when the catalog grows; a factory owner must grant them explicitly.
    */
    'sensitive_permissions' => [
        'salary.view', 'salary.manage', 'contracts.view', 'contracts.manage', 'employees.documents',
        'correspondence.confidential_view', 'correspondence.top_secret_view',
        'attendance.correct', 'employees.link_user',
    ],

    /*
    | Role templates provisioned for every factory.
    | '*'            = every permission
    | '*-sensitive'  = every permission except the sensitive list
    | The "owner" role is a locked system role; owners implicitly hold everything.
    | Templates are re-synced idempotently by `php artisan erp:sync-role-templates`.
    */
    'role_templates' => [
        'owner' => [
            'name_ar' => 'مالك المصنع', 'name_en' => 'Factory Owner', 'system' => true,
            'permissions' => ['*'],
        ],
        'admin' => [
            'name_ar' => 'مدير النظام', 'name_en' => 'Administrator', 'system' => false,
            'permissions' => ['*-sensitive'],
        ],
        'manager' => [
            'name_ar' => 'مدير', 'name_en' => 'Manager', 'system' => false,
            'permissions' => [
                'dashboard.view', 'members.view', 'roles.view', 'settings.view', 'audit.view',
                'organization.view', 'technical.view', 'employees.view',
                'attendance.view', 'shifts.view', 'leaves.view', 'leaves.approve', 'leaves.request', 'attendance.self',
                'correspondence.view', 'correspondence.create', 'correspondence.reply',
            ],
        ],
        'viewer' => [
            'name_ar' => 'مستخدم اطلاع', 'name_en' => 'Viewer', 'system' => false,
            'permissions' => ['dashboard.view', 'leaves.request', 'attendance.self'],
        ],
        'hr_manager' => [
            'name_ar' => 'مدير الموارد البشرية', 'name_en' => 'HR Manager', 'system' => false,
            'permissions' => [
                'dashboard.view', 'organization.view', 'technical.view',
                'employees.view', 'employees.create', 'employees.update', 'employees.archive', 'employees.documents', 'employees.link_user',
                'contracts.view', 'contracts.manage', 'salary.view', 'salary.manage',
                'attendance.view', 'attendance.manage', 'attendance.correct', 'attendance.self',
                'shifts.view', 'shifts.manage', 'leaves.view', 'leaves.request', 'leaves.approve', 'leaves.manage',
            ],
        ],
        'department_manager' => [
            'name_ar' => 'مدير قسم', 'name_en' => 'Department Manager', 'system' => false,
            'permissions' => [
                'dashboard.view', 'organization.view', 'technical.view', 'employees.view',
                'attendance.view', 'attendance.self', 'shifts.view', 'leaves.view', 'leaves.request', 'leaves.approve',
                'correspondence.view', 'correspondence.create', 'correspondence.reply',
            ],
        ],
        'correspondence_officer' => [
            'name_ar' => 'مسؤول المراسلات', 'name_en' => 'Correspondence Officer', 'system' => false,
            'permissions' => [
                'dashboard.view', 'organization.view',
                'correspondence.view', 'correspondence.create', 'correspondence.assign', 'correspondence.reply',
                'correspondence.close', 'correspondence.archive', 'correspondence.export', 'correspondence.confidential_view',
            ],
        ],
        'employee' => [
            'name_ar' => 'موظف', 'name_en' => 'Employee', 'system' => false,
            'permissions' => ['dashboard.view', 'leaves.request', 'attendance.self'],
        ],
    ],

    // Attachments (private disk). The file CONTENT must match an allowed
    // extension (server-side MIME sniffing); executables are always rejected.
    'attachments' => [
        'disk' => 'local',
        'max_kb' => 10240,
        'extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'jpg', 'jpeg', 'png', 'webp'],
    ],

    'hr' => [
        'contract_expiry_warning_days' => 30,
        'overtime_threshold_minutes' => 15,
    ],

    // Tenant preference defaults (stored in tenant_settings when changed).
    'setting_defaults' => [
        'locale' => 'ar',
        'timezone' => 'Asia/Damascus',
        'currency' => 'USD',
        'date_format' => 'Y-m-d',
        'fiscal_year_start_month' => 1,
        'week_start' => 6, // 0=Sunday ... 6=Saturday
    ],

    // Read-only roadmap shown on the dashboard (no fake links).
    'roadmap' => [
        ['code' => 'F01/F02/F08/F13', 'phase' => 3, 'key' => 'Catalog, Suppliers, Procurement & Inventory'],
        ['code' => 'F07/F10/F14', 'phase' => 4, 'key' => 'Manufacturing, Assets & Quality'],
        ['code' => 'F03/F09/F11', 'phase' => 5, 'key' => 'Sales, Marketing & Competition'],
        ['code' => 'F06/F16', 'phase' => 6, 'key' => 'Accounting & Reporting'],
        ['code' => 'F17', 'phase' => 7, 'key' => 'AI & Integrations'],
    ],
];
