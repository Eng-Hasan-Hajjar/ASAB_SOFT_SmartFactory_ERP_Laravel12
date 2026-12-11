<?php

namespace App\Http\Controllers\Tenant\Attendance;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\Employee;
use App\Models\OrgUnit;
use App\Services\AttendanceService;
use App\Support\TenantRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AttendanceController extends Controller
{
    public function __construct(protected AttendanceService $attendance) {}

    /** Daily log. */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', AttendanceRecord::class);
        $date = Carbon::parse($request->query('date', today()->toDateString()));

        $records = AttendanceRecord::query()->with(['employee.orgUnit', 'shift'])->whereDate('work_date', $date->toDateString())
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status')))
            ->when($request->filled('org_unit_id'), fn ($q) => $q->whereHas('employee', fn ($e) => $e->where('org_unit_id', $request->integer('org_unit_id'))))
            ->orderBy('employee_id')->paginate(50)->withQueryString();

        $summary = AttendanceRecord::query()->whereDate('work_date', $date->toDateString())
            ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status');

        return view('tenant.attendance.index', [
            'records' => $records, 'date' => $date, 'summary' => $summary, 'tz' => $this->attendance->timezone(),
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
            'employees' => Employee::query()->where('status', 'active')->orderBy('name_ar')->get(['id', 'name_ar', 'name_en', 'employee_no']),
        ]);
    }

    /** Manual entry by an authorized user. */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', AttendanceRecord::class);

        $data = $request->validate([
            'employee_id' => ['required', 'integer', TenantRule::exists('employees')],
            'work_date' => ['required', 'date', 'before_or_equal:today'],
            'check_in_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'check_out_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:check_in_at'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $employee = Employee::query()->findOrFail($data['employee_id']);
        $this->attendance->record(
            $employee, Carbon::parse($data['work_date']),
            $this->attendance->localToUtc($data['check_in_at'] ?? null), $this->attendance->localToUtc($data['check_out_at'] ?? null),
            'manual', $request->user(), $data['notes'] ?? null,
        );

        return redirect()->route('tenant.attendance.index', ['date' => $data['work_date']])->with('status', __('Attendance recorded.'));
    }

    public function markAbsences(Request $request): RedirectResponse
    {
        Gate::authorize('create', AttendanceRecord::class);
        $data = $request->validate(['date' => ['required', 'date', 'before_or_equal:today']]);
        $count = $this->attendance->markAbsences(Carbon::parse($data['date']), $request->user());

        return back()->with('status', __(':count absence record(s) created.', ['count' => $count]));
    }

    public function correctForm(AttendanceRecord $attendanceRecord): View
    {
        Gate::authorize('correct', $attendanceRecord);

        return view('tenant.attendance.correct', [
            'record' => $attendanceRecord->load(['employee', 'shift', 'corrections.corrector']),
            'tz' => $this->attendance->timezone(),
        ]);
    }

    public function correct(Request $request, AttendanceRecord $attendanceRecord): RedirectResponse
    {
        Gate::authorize('correct', $attendanceRecord);

        $data = $request->validate([
            'check_in_at' => ['nullable', 'date_format:Y-m-d\TH:i'],
            'check_out_at' => ['nullable', 'date_format:Y-m-d\TH:i', 'after:check_in_at'],
            'notes' => ['nullable', 'string', 'max:500'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $this->attendance->correct($attendanceRecord, [
            'check_in_at' => $this->attendance->localToUtc($data['check_in_at'] ?? null),
            'check_out_at' => $this->attendance->localToUtc($data['check_out_at'] ?? null),
            'notes' => $data['notes'] ?? null,
        ], $data['reason'], $request->user());

        return redirect()->route('tenant.attendance.index', ['date' => $attendanceRecord->work_date->toDateString()])->with('status', __('Attendance corrected.'));
    }

    /** Monthly summary per employee. */
    public function report(Request $request): View
    {
        Gate::authorize('viewAny', AttendanceRecord::class);
        [$from, $to] = $this->month($request);

        return view('tenant.attendance.report', [
            'rows' => $this->summary($from, $to, $request->integer('org_unit_id') ?: null),
            'from' => $from, 'to' => $to,
            'units' => OrgUnit::query()->orderBy('name_ar')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', AttendanceRecord::class);
        [$from, $to] = $this->month($request);
        $rows = $this->summary($from, $to, $request->integer('org_unit_id') ?: null);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel (Arabic names)
            fputcsv($out, [__('Employee no.'), __('Employee'), __('Present'), __('Late'), __('Absent'), __('On leave'), __('Worked hours'), __('Late minutes'), __('Overtime hours')]);
            foreach ($rows as $r) {
                fputcsv($out, [$r['employee']->employee_no, $r['employee']->displayName(), $r['present'], $r['late'], $r['absent'], $r['on_leave'],
                    round($r['worked'] / 60, 2), $r['late_minutes'], round($r['overtime'] / 60, 2)]);
            }
            fclose($out);
        }, 'attendance-'.$from->format('Y-m').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    protected function month(Request $request): array
    {
        $month = $request->query('month', today()->format('Y-m'));
        $from = preg_match('/^\d{4}-\d{2}$/', (string) $month) ? Carbon::parse($month.'-01') : today()->startOfMonth();

        return [$from->copy()->startOfMonth(), $from->copy()->endOfMonth()];
    }

    protected function summary(Carbon $from, Carbon $to, ?int $unitId)
    {
        $employees = Employee::query()->when($unitId, fn ($q) => $q->where('org_unit_id', $unitId))->orderBy('employee_no')->get();
        $records = AttendanceRecord::query()->whereIn('employee_id', $employees->pluck('id'))
            ->whereBetween('work_date', [$from->toDateString(), $to->toDateString()])->get()->groupBy('employee_id');

        return $employees->map(function (Employee $e) use ($records) {
            $r = $records[$e->id] ?? collect();

            return [
                'employee' => $e,
                'present' => $r->whereIn('status', ['present', 'late'])->count(),
                'late' => $r->where('status', 'late')->count(),
                'absent' => $r->where('status', 'absent')->count(),
                'on_leave' => $r->where('status', 'on_leave')->count(),
                'worked' => (int) $r->sum('worked_minutes'),
                'late_minutes' => (int) $r->sum('late_minutes'),
                'overtime' => (int) $r->sum('overtime_minutes'),
            ];
        });
    }
}
