<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\Correspondence;
use App\Models\Employee;
use App\Models\EmploymentContract;
use App\Models\FacilityNode;
use App\Models\JobTitle;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Membership;
use App\Models\OrgUnit;
use App\Models\Position;
use App\Models\Role;
use App\Models\Shift;
use App\Models\TechnicalDocument;
use App\Models\Tenant;
use App\Models\User;
use App\Services\AttendanceService;
use App\Services\CorrespondenceService;
use App\Services\LeaveService;
use App\Tenancy\TenantContext;
use Illuminate\Database\Seeder;

/**
 * Phase 02 demo data for the two demo factories (organization, HR,
 * attendance, leaves, correspondence). IDEMPOTENT: every record is looked
 * up by a natural key first; running it again creates nothing new.
 *
 * - Never changes passwords or roles of existing accounts.
 * - New demo accounts (hr@…, corr@…) use ERP_DEMO_PASSWORD.
 * - Refuses to run in production unless ERP_SEED_DEMO=true AND a strong
 *   ERP_DEMO_PASSWORD (not the documented local default) is configured.
 */
class Phase02DemoSeeder extends Seeder
{
    public const LOCAL_DEFAULT_PASSWORD = 'Demo@12345';

    public function run(TenantContext $context): void
    {
        if (! self::demoAllowed()) {
            $this->command?->warn('Phase02DemoSeeder skipped: production requires ERP_SEED_DEMO=true and a strong ERP_DEMO_PASSWORD.');

            return;
        }

        foreach (['modern-aluminum' => $this->aluminum(), 'united-foods' => $this->foods()] as $slug => $spec) {
            $tenant = Tenant::query()->where('slug', $slug)->first();
            if (! $tenant) {
                $this->command?->warn("Factory {$slug} not found — run DemoFactoriesSeeder first.");

                continue;
            }

            $context->run($tenant, fn () => $this->seedFactory($tenant, $spec));
        }
    }

    public static function demoAllowed(): bool
    {
        if (! app()->isProduction()) {
            return true;
        }

        $password = (string) config('erp.demo.password', '');

        return (bool) config('erp.demo.seed', false)
            && strlen($password) >= 12 && $password !== self::LOCAL_DEFAULT_PASSWORD;
    }

    protected function seedFactory(Tenant $tenant, array $spec): void
    {
        // ---- Organization ---------------------------------------------------
        $units = [];
        foreach ($spec['units'] as [$code, $type, $ar, $en, $parent]) {
            $units[$code] = OrgUnit::query()->firstOrCreate(['code' => $code], [
                'type' => $type, 'name_ar' => $ar, 'name_en' => $en, 'parent_id' => $parent ? $units[$parent]->id : null,
            ]);
        }

        $titles = [];
        foreach ($spec['titles'] as [$code, $ar, $en]) {
            $titles[$code] = JobTitle::query()->firstOrCreate(['code' => $code], ['name_ar' => $ar, 'name_en' => $en]);
        }

        $positions = [];
        foreach ($spec['positions'] as [$code, $unit, $title, $reportsTo, $ar, $en, $resp]) {
            $positions[$code] = Position::query()->firstOrCreate(['code' => $code], [
                'org_unit_id' => $units[$unit]->id, 'job_title_id' => $titles[$title]->id,
                'reports_to_id' => $reportsTo ? $positions[$reportsTo]->id : null,
                'name_ar' => $ar, 'name_en' => $en, 'responsibilities' => $resp,
            ]);
        }

        $facilities = [];
        foreach ($spec['facilities'] as [$code, $type, $ar, $en, $parent, $capacity, $unit]) {
            $facilities[$code] = FacilityNode::query()->firstOrCreate(['code' => $code], [
                'type' => $type, 'name_ar' => $ar, 'name_en' => $en, 'parent_id' => $parent ? $facilities[$parent]->id : null,
                'capacity' => $capacity, 'capacity_unit' => $unit,
            ]);
        }

        // ---- Shifts & leave types --------------------------------------------
        $shifts = [];
        foreach ([
            ['MORN', 'الوردية الصباحية', 'Morning shift', 'morning', '07:00', '15:00', 30, '#0e7490'],
            ['EVE', 'الوردية المسائية', 'Evening shift', 'evening', '15:00', '23:00', 30, '#7c3aed'],
            ['NIGHT', 'الوردية الليلية', 'Night shift', 'night', '23:00', '07:00', 30, '#334155'],
            ['OFFICE', 'دوام إداري', 'Office hours', 'custom', '08:00', '16:00', 60, '#059669'],
        ] as [$code, $ar, $en, $kind, $start, $end, $break, $color]) {
            $shifts[$code] = Shift::query()->firstOrCreate(['code' => $code], [
                'name_ar' => $ar, 'name_en' => $en, 'kind' => $kind, 'start_time' => $start, 'end_time' => $end,
                'break_minutes' => $break, 'grace_minutes' => 10, 'work_days' => [6, 0, 1, 2, 3, 4], 'color' => $color,
            ]);
        }

        $leaveTypes = [];
        foreach ([
            ['ANNUAL', 'إجازة سنوية', 'Annual leave', 14, true, true, '#0e7490'],
            ['SICK', 'إجازة مرضية', 'Sick leave', 7, true, true, '#dc2626'],
            ['UNPAID', 'إجازة بلا راتب', 'Unpaid leave', 0, false, false, '#64748b'],
        ] as [$code, $ar, $en, $days, $paid, $balance, $color]) {
            $leaveTypes[$code] = LeaveType::query()->firstOrCreate(['code' => $code], [
                'name_ar' => $ar, 'name_en' => $en, 'annual_days' => $days, 'is_paid' => $paid, 'requires_balance' => $balance, 'color' => $color,
            ]);
        }

        // ---- Employees ---------------------------------------------------------
        $employees = [];
        foreach ($spec['employees'] as $row) {
            [$no, $ar, $en, $unit, $position, $title, $manager, $facility, $shift, $type, $hire] = $row;
            $employees[$no] = Employee::query()->firstOrCreate(['employee_no' => $no], [
                'name_ar' => $ar, 'name_en' => $en, 'org_unit_id' => $units[$unit]->id,
                'position_id' => $position ? $positions[$position]->id : null, 'job_title_id' => $titles[$title]->id,
                'manager_id' => $manager ? $employees[$manager]->id : null, 'facility_node_id' => $facility ? $facilities[$facility]->id : null,
                'shift_id' => $shifts[$shift]->id, 'employment_type' => $type, 'hire_date' => $hire, 'status' => 'active',
                'nationality' => $spec['nationality'], 'phone' => '+963 9'.substr($no, -2).' 000 '.substr($no, -3),
                'qualifications' => $spec['qualification'], 'skills' => $spec['skills'],
            ]);
        }

        // Unit managers & facility responsibles.
        foreach ($spec['unit_managers'] as $unit => $no) {
            if (! $units[$unit]->manager_employee_id) {
                $units[$unit]->update(['manager_employee_id' => $employees[$no]->id]);
            }
        }
        foreach ($spec['facility_responsible'] as $code => $no) {
            if (! $facilities[$code]->responsible_employee_id) {
                $facilities[$code]->update(['responsible_employee_id' => $employees[$no]->id]);
            }
        }

        // ---- Logins: link existing demo accounts; add HR & correspondence demo users ----
        $this->linkAccounts($tenant, $spec, $employees);

        // ---- Technical documents -------------------------------------------
        foreach ($spec['documents'] as [$code, $type, $title, $facility, $body]) {
            TechnicalDocument::query()->firstOrCreate(['code' => $code], [
                'doc_type' => $type, 'title' => $title, 'version' => '1.0', 'status' => 'active',
                'facility_node_id' => $facilities[$facility]->id, 'effective_date' => today()->subMonths(3),
                'review_date' => today()->addMonths(9), 'body' => $body,
            ]);
        }

        // ---- Contracts & salary basics ----------------------------------------
        $i = 0;
        foreach ($employees as $no => $employee) {
            $i++;
            $expiringSoon = $i % 4 === 0;
            EmploymentContract::query()->firstOrCreate(['contract_no' => 'DEMO-'.$no], [
                'employee_id' => $employee->id, 'contract_type' => $expiringSoon ? 'fixed_term' : 'permanent',
                'start_date' => $employee->hire_date, 'end_date' => $expiringSoon ? today()->addDays(10 + $i) : null,
                'status' => 'active', 'basic_salary' => $spec['salary_base'] + 50 * $i, 'currency' => $spec['currency'], 'weekly_hours' => 48,
            ]);
            if (! $employee->salaryComponents()->exists()) {
                $employee->salaryComponents()->create(['kind' => 'allowance', 'name' => $spec['allowance_name'], 'amount' => 25, 'currency' => $spec['currency'], 'is_recurring' => true, 'effective_from' => $employee->hire_date]);
            }
        }

        // ---- Attendance (last 5 working days, through the real calculator) ----------
        $attendance = app(AttendanceService::class);
        $patterns = [[0, 0], [12, 0], [0, 45], [0, -20], [25, 30]]; // minutes late, overtime(+)/early leave(-)
        foreach (array_slice($employees, 0, 6, true) as $employee) {
            $shift = $employee->shift()->first();
            for ($d = 1, $n = 0; $n < 5 && $d < 15; $d++) {
                $day = today()->subDays($d);
                if (! $shift->isWorkDay($day)) {
                    continue;
                }
                $n++;
                if (AttendanceRecord::query()->where('employee_id', $employee->id)->whereDate('work_date', $day->toDateString())->exists()) {
                    continue;
                }
                if ($n === 3 && $employee->id % 3 === 0) {
                    continue; // left for "mark absences"
                }
                [$late, $extra] = $patterns[($employee->id + $n) % count($patterns)];
                [$start, $end] = $shift->windowFor($day, $attendance->timezone());
                $attendance->record($employee, $day, $start->copy()->addMinutes($late)->utc(), $end->copy()->addMinutes($extra)->utc(), 'manual', null, 'Demo');
            }
        }

        // ---- Leaves ----------------------------------------------------------------
        $leaves = app(LeaveService::class);
        $approver = User::query()->where('email', $spec['owner_email'])->first();
        $plan = [
            [array_keys($employees)[1], 'ANNUAL', 20, 22, 'approve'],
            [array_keys($employees)[2], 'ANNUAL', 30, 31, null],
            [array_keys($employees)[3], 'SICK', -6, -5, 'approve'],
            [array_keys($employees)[4], 'UNPAID', 40, 44, 'reject'],
        ];
        foreach ($plan as [$no, $type, $from, $to, $decision]) {
            $employee = $employees[$no];
            $start = today()->addDays($from);
            if (LeaveRequest::query()->where('employee_id', $employee->id)->whereDate('start_date', $start->toDateString())->exists()) {
                continue;
            }
            $end = today()->addDays($to);
            if ($start->year !== $end->year) {
                continue;
            }
            $request = $leaves->request($employee, $leaveTypes[$type], $start, $end, $spec['leave_reason'], $employee->user ?? $approver);
            if ($decision === 'approve') {
                $leaves->approve($request, $approver, 'OK');
            } elseif ($decision === 'reject') {
                $leaves->reject($request, $approver, $spec['reject_reason']);
            }
        }

        // ---- Correspondence --------------------------------------------------------
        $this->seedCorrespondence($spec, $units, $employees, $approver);
    }

    protected function linkAccounts(Tenant $tenant, array $spec, array $employees): void
    {
        $password = config('erp.demo.password') ?: self::LOCAL_DEFAULT_PASSWORD;

        foreach ($spec['accounts'] as [$email, $no, $roleKey, $name]) {
            $user = User::query()->where('email', $email)->first();

            if (! $user && $roleKey) {
                // New Phase 02 demo account (never overwrites an existing one).
                $user = User::create(['name' => $name, 'email' => $email, 'password' => $password, 'locale' => $spec['locale']]);
                $user->forceFill(['email_verified_at' => now()])->save();
            }
            if (! $user) {
                continue;
            }

            $membership = Membership::query()->firstOrCreate(['user_id' => $user->id], ['status' => 'active', 'joined_at' => now()]);
            if ($roleKey && ! $membership->roles()->exists()) {
                $membership->syncRoles([Role::query()->where('key', $roleKey)->value('id')]);
            }

            $employee = $employees[$no];
            if (! $employee->user_id && ! Employee::query()->where('user_id', $user->id)->exists()) {
                $employee->forceFill(['user_id' => $user->id])->save();
            }
        }
    }

    protected function seedCorrespondence(array $spec, array $units, array $employees, User $by): void
    {
        $service = app(CorrespondenceService::class);

        foreach ($spec['correspondence'] as $key => $c) {
            if (Correspondence::query()->where('external_reference', 'DEMO-'.$key)->exists()) {
                continue;
            }

            $item = $service->create([
                'type' => $c['type'], 'title' => $c['title'], 'subject' => $c['subject'], 'body' => $c['body'],
                'sender_name' => $c['sender'], 'recipient_name' => $c['recipient'],
                'responsible_org_unit_id' => $units[$c['unit']]->id,
                'responsible_employee_id' => isset($c['employee']) ? $employees[$c['employee']]->id : null,
                'correspondence_date' => today()->subDays($c['days_ago']), 'received_date' => $c['type'] === 'incoming' ? today()->subDays($c['days_ago']) : null,
                'due_date' => isset($c['due_in']) ? today()->addDays($c['due_in']) : null,
                'priority' => $c['priority'], 'confidentiality' => $c['level'], 'keywords' => $c['keywords'],
                'external_reference' => 'DEMO-'.$key,
            ], $by, register: true);

            foreach ($c['flow'] ?? [] as $step) {
                match ($step[0]) {
                    'assign' => $service->assign($item, $units[$step[1]]->id ?? null, isset($step[2]) ? $employees[$step[2]]->id : null, $step[3] ?? null, $item->due_date?->toDateString(), $by),
                    'reply' => $service->reply($item, $step[1], $by),
                    'note' => $service->note($item, $step[1], $by),
                    default => $service->transition($item, $step[0], $by),
                };
                $item->refresh();
            }
        }
    }

    // ------------------------------------------------------------------------------
    // Factory-specific fictional data (no real persons or companies).
    // ------------------------------------------------------------------------------

    protected function aluminum(): array
    {
        return [
            'locale' => 'ar', 'currency' => 'USD', 'salary_base' => 300, 'nationality' => 'سوري',
            'qualification' => 'شهادة معهد تقني', 'skills' => 'تشغيل آلات البثق، السلامة المهنية', 'allowance_name' => 'بدل مواصلات',
            'leave_reason' => 'ظرف عائلي', 'reject_reason' => 'ذروة إنتاج في هذه الفترة',
            'owner_email' => 'owner@aluminum.test',
            'units' => [
                ['GM', 'directorate', 'الإدارة العامة', 'General Management', null],
                ['PROD', 'department', 'إدارة الإنتاج', 'Production Department', 'GM'],
                ['EXT', 'section', 'قسم البثق', 'Extrusion Section', 'PROD'],
                ['PAINT', 'section', 'قسم الدهان والأنودة', 'Painting & Anodizing Section', 'PROD'],
                ['QA', 'department', 'إدارة الجودة', 'Quality Department', 'GM'],
                ['HR', 'department', 'الموارد البشرية', 'Human Resources', 'GM'],
                ['ADM', 'unit', 'الديوان والمراسلات', 'Registry & Correspondence', 'GM'],
            ],
            'titles' => [['T-ENG', 'مهندس', 'Engineer'], ['T-OPR', 'مشغّل آلات', 'Machine operator'], ['T-MGR', 'مدير', 'Manager'], ['T-CLK', 'موظف إداري', 'Clerk'], ['T-INS', 'مراقب جودة', 'Quality inspector']],
            'positions' => [
                ['P-GM', 'GM', 'T-MGR', null, 'المدير العام', 'General manager', 'إدارة المصنع والتخطيط الاستراتيجي'],
                ['P-PM', 'PROD', 'T-MGR', 'P-GM', 'مدير الإنتاج', 'Production manager', 'تخطيط الإنتاج ومتابعة الخطوط'],
                ['P-EXS', 'EXT', 'T-ENG', 'P-PM', 'مشرف البثق', 'Extrusion supervisor', 'الإشراف على مكابس البثق'],
                ['P-OPR', 'EXT', 'T-OPR', 'P-EXS', 'مشغّل مكبس', 'Press operator', 'تشغيل المكبس وفق التعليمات'],
                ['P-QA', 'QA', 'T-INS', 'P-GM', 'مراقب جودة', 'Quality inspector', 'فحص المقاطع والدهان'],
                ['P-HR', 'HR', 'T-CLK', 'P-GM', 'أخصائي موارد بشرية', 'HR specialist', 'شؤون الموظفين والحضور'],
                ['P-REG', 'ADM', 'T-CLK', 'P-GM', 'مسؤول الديوان', 'Registry officer', 'تسجيل وإحالة المراسلات'],
            ],
            'facilities' => [
                ['B-IDL', 'branch', 'فرع إدلب', 'Idlib branch', null, null, null],
                ['S-IND', 'site', 'المنطقة الصناعية', 'Industrial zone site', 'B-IDL', null, null],
                ['BLD-A', 'building', 'المبنى A', 'Building A', 'S-IND', null, null],
                ['H-EXT', 'hall', 'صالة البثق', 'Extrusion hall', 'BLD-A', null, null],
                ['L-EXT1', 'production_line', 'خط البثق 1', 'Extrusion line 1', 'H-EXT', 2.5, 'طن/يوم'],
                ['WC-PRESS1', 'work_center', 'مكبس 1800 طن', '1800-ton press', 'L-EXT1', 120, 'قطعة/ساعة'],
                ['ST-CUT1', 'station', 'محطة القص', 'Cutting station', 'WC-PRESS1', null, null],
                ['H-PAINT', 'hall', 'صالة الدهان', 'Painting hall', 'BLD-A', null, null],
                ['L-PAINT1', 'production_line', 'خط الدهان البودرة', 'Powder coating line', 'H-PAINT', 1.8, 'طن/يوم'],
            ],
            'documents' => [
                ['SOP-EXT-001', 'sop', 'إجراء تشغيل مكبس البثق', 'WC-PRESS1', "1. فحص درجة حرارة القالب.\n2. تحميل البيليت.\n3. بدء البثق وفق السرعة المعتمدة.\n4. تسجيل القراءات."],
                ['SAF-001', 'safety', 'تعليمات السلامة في صالة البثق', 'H-EXT', "ارتداء معدات الوقاية الشخصية إلزامي.\nيمنع الاقتراب من المكبس أثناء التشغيل."],
            ],
            'employees' => [
                ['ALU-001', 'أحمد المالكي', 'Ahmad Al-Maliki', 'GM', 'P-GM', 'T-MGR', null, 'BLD-A', 'OFFICE', 'full_time', '2019-01-15'],
                ['ALU-002', 'خالد الحمصي', 'Khaled Homsi', 'PROD', 'P-PM', 'T-MGR', 'ALU-001', 'H-EXT', 'OFFICE', 'full_time', '2019-03-01'],
                ['ALU-003', 'محمود العلي', 'Mahmoud Al-Ali', 'EXT', 'P-EXS', 'T-ENG', 'ALU-002', 'L-EXT1', 'MORN', 'full_time', '2020-06-10'],
                ['ALU-004', 'سامر الأحمد', 'Samer Al-Ahmad', 'EXT', 'P-OPR', 'T-OPR', 'ALU-003', 'WC-PRESS1', 'MORN', 'full_time', '2021-02-01'],
                ['ALU-005', 'عمر الشامي', 'Omar Shami', 'EXT', 'P-OPR', 'T-OPR', 'ALU-003', 'WC-PRESS1', 'NIGHT', 'full_time', '2022-09-15'],
                ['ALU-006', 'ليلى المراقبة', 'Layla Qasem', 'QA', 'P-QA', 'T-INS', 'ALU-001', 'H-PAINT', 'MORN', 'full_time', '2021-05-20'],
                ['ALU-007', 'سارة الإدارية', 'Sara Idris', 'HR', 'P-HR', 'T-CLK', 'ALU-001', 'BLD-A', 'OFFICE', 'full_time', '2020-01-05'],
                ['ALU-008', 'يوسف الديواني', 'Yousef Diwani', 'ADM', 'P-REG', 'T-CLK', 'ALU-001', 'BLD-A', 'OFFICE', 'full_time', '2023-04-01'],
                ['ALU-009', 'رامي الدهان', 'Rami Dahhan', 'PAINT', null, 'T-OPR', 'ALU-002', 'L-PAINT1', 'EVE', 'contract', '2024-02-11'],
            ],
            'unit_managers' => ['GM' => 'ALU-001', 'PROD' => 'ALU-002', 'EXT' => 'ALU-003', 'QA' => 'ALU-006', 'HR' => 'ALU-007', 'ADM' => 'ALU-008'],
            'facility_responsible' => ['H-EXT' => 'ALU-002', 'WC-PRESS1' => 'ALU-003', 'L-PAINT1' => 'ALU-009'],
            'accounts' => [
                ['owner@aluminum.test', 'ALU-001', null, null],
                ['manager@aluminum.test', 'ALU-002', null, null],
                ['viewer@aluminum.test', 'ALU-006', null, null],
                ['admin@aluminum.test', 'ALU-007', null, null],
                ['hr@aluminum.test', 'ALU-004', 'hr_manager', 'مدير الموارد البشرية (تجريبي)'],
                ['corr@aluminum.test', 'ALU-008', 'correspondence_officer', 'مسؤول الديوان (تجريبي)'],
            ],
            'correspondence' => [
                'IN1' => ['type' => 'incoming', 'title' => 'طلب عرض سعر لمقاطع ألمنيوم', 'subject' => 'عرض سعر لمشروع سكني', 'body' => 'نرجو تزويدنا بعرض سعر لمقاطع نوافذ سحاب 5 سم.', 'sender' => 'شركة البناء الحديث (تجريبية)', 'recipient' => 'إدارة المصنع', 'unit' => 'PROD', 'employee' => 'ALU-002', 'days_ago' => 6, 'due_in' => 3, 'priority' => 'high', 'level' => 'normal', 'keywords' => 'عرض سعر, نوافذ',
                    'flow' => [['assign', 'PROD', 'ALU-002', 'إعداد عرض السعر'], ['receive'], ['start']]],
                'IN2' => ['type' => 'incoming', 'title' => 'إشعار من المورد بتأخر شحنة البيليت', 'subject' => 'تأخير توريد', 'body' => 'نعلمكم بتأخر الشحنة أسبوعاً.', 'sender' => 'مورد الألمنيوم الخام (تجريبي)', 'recipient' => 'إدارة الإنتاج', 'unit' => 'PROD', 'days_ago' => 12, 'due_in' => -2, 'priority' => 'urgent', 'level' => 'internal', 'keywords' => 'توريد, بيليت',
                    'flow' => [['assign', 'PROD', null, 'دراسة الأثر على الخطة']]],
                'OUT1' => ['type' => 'outgoing', 'title' => 'رد على استفسار العميل حول المواصفات', 'subject' => 'مواصفات الدهان', 'body' => 'نؤكد مطابقة الدهان للمواصفة المعتمدة.', 'sender' => 'إدارة الجودة', 'recipient' => 'عميل تجريبي', 'unit' => 'QA', 'days_ago' => 3, 'priority' => 'normal', 'level' => 'normal', 'keywords' => 'جودة, دهان',
                    'flow' => [['reply', 'تم الإرسال بالبريد.'], ['close']]],
                'INT1' => ['type' => 'memo', 'title' => 'مذكرة داخلية: جدول الصيانة الوقائية', 'subject' => 'إيقاف خط البثق للصيانة', 'body' => 'يتوقف خط البثق 1 يوم الخميس للصيانة.', 'sender' => 'إدارة الإنتاج', 'recipient' => 'جميع الأقسام', 'unit' => 'PROD', 'days_ago' => 1, 'priority' => 'normal', 'level' => 'internal', 'keywords' => 'صيانة',
                    'flow' => [['note', 'تم تعميم المذكرة على المشرفين.']]],
                'CIR1' => ['type' => 'circular', 'title' => 'تعميم: الالتزام بمعدات السلامة', 'subject' => 'السلامة المهنية', 'body' => 'يُلزم جميع العاملين بارتداء معدات الوقاية.', 'sender' => 'الإدارة العامة', 'recipient' => 'جميع العاملين', 'unit' => 'GM', 'days_ago' => 20, 'priority' => 'normal', 'level' => 'normal', 'keywords' => 'تعميم, سلامة',
                    'flow' => [['close'], ['archive']]],
                'CONF1' => ['type' => 'internal', 'title' => 'تقييم أداء مشرفي الإنتاج', 'subject' => 'تقييم سنوي', 'body' => 'نتائج تقييم الأداء السنوية لمشرفي الإنتاج.', 'sender' => 'الموارد البشرية', 'recipient' => 'المدير العام', 'unit' => 'HR', 'employee' => 'ALU-007', 'days_ago' => 4, 'due_in' => 10, 'priority' => 'high', 'level' => 'confidential', 'keywords' => 'تقييم',
                    'flow' => [['assign', 'HR', 'ALU-007', 'مراجعة التقييمات']]],
                'TS1' => ['type' => 'decision', 'title' => 'قرار مجلس الإدارة بشأن خطة التوسعة', 'subject' => 'توسعة خط الدهان', 'body' => 'قرار سري للغاية — للمعنيين فقط.', 'sender' => 'مجلس الإدارة', 'recipient' => 'المدير العام', 'unit' => 'GM', 'employee' => 'ALU-001', 'days_ago' => 2, 'priority' => 'urgent', 'level' => 'top_secret', 'keywords' => 'توسعة',
                    'flow' => []],
            ],
        ];
    }

    protected function foods(): array
    {
        return [
            'locale' => 'en', 'currency' => 'SYP', 'salary_base' => 2500000, 'nationality' => 'Syrian',
            'qualification' => 'Food technology diploma', 'skills' => 'HACCP, packaging line operation', 'allowance_name' => 'Meal allowance',
            'leave_reason' => 'Family matter', 'reject_reason' => 'Seasonal peak production',
            'owner_email' => 'owner@foods.test',
            'units' => [
                ['MGT', 'directorate', 'الإدارة العامة', 'Management', null],
                ['OPS', 'department', 'العمليات', 'Operations', 'MGT'],
                ['PKG', 'section', 'التعبئة والتغليف', 'Packaging', 'OPS'],
                ['QC', 'department', 'ضبط الجودة وسلامة الغذاء', 'Quality & Food Safety', 'MGT'],
                ['ADMIN', 'department', 'الشؤون الإدارية', 'Administration', 'MGT'],
            ],
            'titles' => [['F-MGR', 'مدير', 'Manager'], ['F-TEC', 'فني', 'Technician'], ['F-LAB', 'محلل مخبري', 'Lab analyst'], ['F-ADM', 'إداري', 'Administrator']],
            'positions' => [
                ['FP-GM', 'MGT', 'F-MGR', null, 'المدير العام', 'General manager', 'Overall management'],
                ['FP-OPS', 'OPS', 'F-MGR', 'FP-GM', 'مدير العمليات', 'Operations manager', 'Production & packaging'],
                ['FP-TEC', 'PKG', 'F-TEC', 'FP-OPS', 'فني تعبئة', 'Packaging technician', 'Run the filling line'],
                ['FP-LAB', 'QC', 'F-LAB', 'FP-GM', 'محلل مخبري', 'Lab analyst', 'Microbiology tests'],
                ['FP-ADM', 'ADMIN', 'F-ADM', 'FP-GM', 'مسؤول إداري', 'Admin officer', 'HR & registry'],
            ],
            'facilities' => [
                ['F-BR1', 'branch', 'فرع حلب', 'Aleppo branch', null, null, null],
                ['F-SITE', 'site', 'مجمع المصنع', 'Plant compound', 'F-BR1', null, null],
                ['F-BLD', 'building', 'مبنى الإنتاج', 'Production building', 'F-SITE', null, null],
                ['F-HALL', 'hall', 'صالة التعبئة', 'Filling hall', 'F-BLD', null, null],
                ['F-LINE1', 'production_line', 'خط تعبئة العصير', 'Juice filling line', 'F-HALL', 12000, 'bottles/hour'],
                ['F-WC1', 'work_center', 'آلة التعبئة', 'Filling machine', 'F-LINE1', null, null],
            ],
            'documents' => [
                ['F-SOP-01', 'sop', 'Cleaning-in-place (CIP) procedure', 'F-LINE1', "1. Rinse with water.\n2. Caustic wash 75°C.\n3. Acid wash.\n4. Final rinse and verification."],
                ['F-INS-01', 'instruction', 'Filling machine start-up checklist', 'F-WC1', 'Check nozzles, seals and sensor calibration before each shift.'],
            ],
            'employees' => [
                ['FD-001', 'عمر حداد', 'Omar Haddad', 'MGT', 'FP-GM', 'F-MGR', null, 'F-BLD', 'OFFICE', 'full_time', '2018-07-01'],
                ['FD-002', 'نادين خوري', 'Nadine Khoury', 'OPS', 'FP-OPS', 'F-MGR', 'FD-001', 'F-HALL', 'OFFICE', 'full_time', '2019-02-14'],
                ['FD-003', 'باسل نصر', 'Basel Nasr', 'PKG', 'FP-TEC', 'F-TEC', 'FD-002', 'F-WC1', 'MORN', 'full_time', '2021-08-01'],
                ['FD-004', 'هبة سليمان', 'Hiba Suleiman', 'PKG', 'FP-TEC', 'F-TEC', 'FD-002', 'F-WC1', 'EVE', 'part_time', '2022-03-10'],
                ['FD-005', 'رنا الإدارية', 'Rana Admin', 'ADMIN', 'FP-ADM', 'F-ADM', 'FD-001', 'F-BLD', 'OFFICE', 'full_time', '2020-11-01'],
                ['FD-006', 'يوسف المدقق', 'Yousef Viewer', 'QC', 'FP-LAB', 'F-LAB', 'FD-001', 'F-HALL', 'MORN', 'full_time', '2023-01-09'],
            ],
            'unit_managers' => ['MGT' => 'FD-001', 'OPS' => 'FD-002', 'ADMIN' => 'FD-005'],
            'facility_responsible' => ['F-LINE1' => 'FD-002', 'F-WC1' => 'FD-003'],
            'accounts' => [
                ['owner@foods.test', 'FD-001', null, null],
                ['admin@foods.test', 'FD-005', null, null],
                ['viewer@foods.test', 'FD-006', null, null],
                ['hr@foods.test', 'FD-002', 'hr_manager', 'HR Manager (demo)'],
            ],
            'correspondence' => [
                'F-IN1' => ['type' => 'incoming', 'title' => 'Ministry inspection notice', 'subject' => 'Scheduled food-safety inspection', 'body' => 'An inspection visit is scheduled next week.', 'sender' => 'Health directorate (demo)', 'recipient' => 'Plant management', 'unit' => 'QC', 'employee' => 'FD-006', 'days_ago' => 5, 'due_in' => 2, 'priority' => 'urgent', 'level' => 'normal', 'keywords' => 'inspection, HACCP',
                    'flow' => [['assign', 'QC', 'FD-006', 'Prepare HACCP records'], ['receive']]],
                'F-OUT1' => ['type' => 'outgoing', 'title' => 'Order confirmation to distributor', 'subject' => 'Juice order #DEMO', 'body' => 'We confirm delivery within 10 days.', 'sender' => 'Operations', 'recipient' => 'Distributor (demo)', 'unit' => 'OPS', 'days_ago' => 2, 'priority' => 'normal', 'level' => 'normal', 'keywords' => 'order',
                    'flow' => [['reply', 'Sent by email.'], ['close']]],
                'F-INT1' => ['type' => 'internal', 'title' => 'Shift change request — packaging', 'subject' => 'Evening shift staffing', 'body' => 'Request to move one technician to evening shift.', 'sender' => 'Packaging', 'recipient' => 'Administration', 'unit' => 'ADMIN', 'days_ago' => 15, 'due_in' => -5, 'priority' => 'high', 'level' => 'internal', 'keywords' => 'shift',
                    'flow' => [['assign', 'ADMIN', null, 'Review staffing']]],
                'F-CONF1' => ['type' => 'decision', 'title' => 'Salary adjustment decision', 'subject' => 'Annual adjustment', 'body' => 'Confidential decision on annual salary adjustments.', 'sender' => 'Management', 'recipient' => 'Administration', 'unit' => 'ADMIN', 'employee' => 'FD-005', 'days_ago' => 3, 'priority' => 'high', 'level' => 'confidential', 'keywords' => 'salary',
                    'flow' => []],
            ],
        ];
    }
}
