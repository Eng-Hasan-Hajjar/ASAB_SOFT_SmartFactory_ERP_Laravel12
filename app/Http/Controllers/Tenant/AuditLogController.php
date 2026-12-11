<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\EmploymentContract;
use App\Models\SalaryComponent;
use App\Tenancy\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request, TenantContext $context): View
    {
        Gate::authorize('audit.view');

        $event = trim((string) $request->query('event'));
        $from = $request->date('from');
        $to = $request->date('to');

        $logs = AuditLog::forTenant($context->id())
            ->with('user')
            ->when($event !== '', fn ($q) => $q->where('event', 'like', $event.'%'))
            ->when($from, fn ($q) => $q->where('created_at', '>=', $from->startOfDay()))
            ->when($to, fn ($q) => $q->where('created_at', '<=', $to->endOfDay()))
            ->latest('id')
            ->paginate(30)->withQueryString();

        // Salary figures in the trail stay hidden from users without salary.view.
        $sensitive = [];
        if (! Gate::allows('salary.view')) {
            foreach ([EmploymentContract::class, SalaryComponent::class] as $class) {
                $sensitive[(new $class)->getMorphClass()] = (new $class)->auditSensitive;
            }
        }

        return view('tenant.audit', compact('logs', 'event', 'sensitive'));
    }
}
