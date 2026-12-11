<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" dir="{{ \App\Support\Ui::dir() }}">
<head>
    <meta charset="utf-8"><title>{{ $item->reference_no }}</title>
    <style>
        body { font-family: 'IBM Plex Sans Arabic', Tahoma, Arial, sans-serif; color: #0f172a; margin: 2rem; font-size: 13px; line-height: 1.7; }
        h1 { font-size: 18px; margin: .25rem 0 1rem; } table { width: 100%; border-collapse: collapse; margin-bottom: 1rem; }
        td, th { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: start; vertical-align: top; } th { background: #f1f5f9; width: 22%; }
        .meta { display: flex; justify-content: space-between; border-bottom: 2px solid #0e7490; padding-bottom: .5rem; margin-bottom: 1rem; }
        .body { white-space: pre-line; border: 1px solid #e2e8f0; padding: 1rem; border-radius: 6px; }
        .conf { color: #b91c1c; font-weight: bold; } @media print { .noprint { display: none; } body { margin: 0; } }
    </style>
</head>
<body>
    <div class="meta">
        <div><strong>{{ $currentTenant->displayName() }}</strong><br>{{ __('corr_type.'.$item->type) }}</div>
        <div style="text-align: end"><strong dir="ltr">{{ $item->reference_no }}</strong><br>{{ $item->correspondence_date->format('Y-m-d') }}</div>
    </div>
    @if ($item->isRestricted())<p class="conf">{{ __('confidentiality.'.$item->confidentiality) }} — {{ __('Do not distribute.') }}</p>@endif
    <h1>{{ $item->title }}</h1>
    <table>
        <tr><th>{{ __('Subject') }}</th><td>{{ $item->subject ?? '—' }}</td></tr>
        <tr><th>{{ __('Sender') }}</th><td>{{ $item->sender_name ?? '—' }}</td></tr>
        <tr><th>{{ __('Recipient') }}</th><td>{{ $item->recipient_name ?? '—' }}</td></tr>
        <tr><th>{{ __('Responsible department') }}</th><td>{{ $item->responsibleUnit?->displayName() ?? '—' }}</td></tr>
        <tr><th>{{ __('Status') }}</th><td>{{ __('corr_status.'.$item->status) }} · {{ __('priority.'.$item->priority) }}</td></tr>
        <tr><th>{{ __('Reply due date') }}</th><td>{{ $item->due_date?->format('Y-m-d') ?? '—' }}</td></tr>
    </table>
    <div class="body">{{ $item->body }}</div>
    <h2 style="font-size:14px; margin-top:1.5rem">{{ __('Timeline') }}</h2>
    <table>
        @foreach ($item->actions as $a)
            <tr><td style="width:22%">{{ $a->created_at->format('Y-m-d H:i') }}</td><td>{{ __('corr_action.'.$a->action) }} — {{ $a->user?->name }}@if($a->body)<br>{{ $a->body }}@endif</td></tr>
        @endforeach
    </table>
    <p style="font-size:11px; color:#64748b">{{ __('Printed by :name on :date', ['name' => auth()->user()->name, 'date' => now()->format('Y-m-d H:i')]) }}</p>
    <button class="noprint" onclick="window.print()">{{ __('Print') }}</button>
</body>
</html>
