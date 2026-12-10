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
        'version' => '1.0.0-phase01',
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
    | Permission catalog: group => [permission keys].
    | Keys are used directly as Gate abilities, e.g. Gate::allows('members.invite').
    */
    'permissions' => [
        'dashboard' => ['dashboard.view'],
        'members' => ['members.view', 'members.invite', 'members.update', 'members.suspend', 'members.remove'],
        'roles' => ['roles.view', 'roles.create', 'roles.update', 'roles.delete'],
        'settings' => ['settings.view', 'settings.update'],
        'audit' => ['audit.view'],
    ],

    /*
    | Role templates provisioned for every new factory. The "owner" role is a
    | locked system role; owners implicitly hold every permission.
    */
    'role_templates' => [
        'owner' => [
            'name_ar' => 'مالك المصنع', 'name_en' => 'Factory Owner', 'system' => true,
            'permissions' => ['*'],
        ],
        'admin' => [
            'name_ar' => 'مدير النظام', 'name_en' => 'Administrator', 'system' => false,
            'permissions' => ['*'],
        ],
        'manager' => [
            'name_ar' => 'مدير', 'name_en' => 'Manager', 'system' => false,
            'permissions' => ['dashboard.view', 'members.view', 'roles.view', 'settings.view', 'audit.view'],
        ],
        'viewer' => [
            'name_ar' => 'مستخدم اطلاع', 'name_en' => 'Viewer', 'system' => false,
            'permissions' => ['dashboard.view'],
        ],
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
        ['code' => 'F04/F05/F12', 'phase' => 2, 'key' => 'Organization, HR & Correspondence'],
        ['code' => 'F01/F02/F08/F13', 'phase' => 3, 'key' => 'Catalog, Suppliers, Procurement & Inventory'],
        ['code' => 'F07/F10/F14', 'phase' => 4, 'key' => 'Manufacturing, Assets & Quality'],
        ['code' => 'F03/F09/F11', 'phase' => 5, 'key' => 'Sales, Marketing & Competition'],
        ['code' => 'F06/F16', 'phase' => 6, 'key' => 'Accounting & Reporting'],
        ['code' => 'F17', 'phase' => 7, 'key' => 'AI & Integrations'],
    ],
];
