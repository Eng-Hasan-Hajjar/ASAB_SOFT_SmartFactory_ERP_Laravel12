@props(['status', 'group' => 'status'])
@php
$colors = [
    'active' => 'green', 'trial' => 'brand', 'suspended' => 'red', 'expired' => 'amber', 'inactive' => 'slate',
    'present' => 'green', 'late' => 'amber', 'absent' => 'red', 'on_leave' => 'brand', 'incomplete' => 'amber',
    'pending' => 'amber', 'approved' => 'green', 'rejected' => 'red', 'cancelled' => 'slate',
    'draft' => 'slate', 'registered' => 'brand', 'assigned' => 'brand', 'received' => 'brand', 'in_progress' => 'amber',
    'awaiting_reply' => 'amber', 'replied' => 'green', 'closed' => 'slate', 'archived' => 'slate',
    'renewed' => 'brand', 'terminated' => 'red', 'obsolete' => 'slate', 'on_leave_emp' => 'brand',
    'normal' => 'slate', 'internal' => 'brand', 'confidential' => 'amber', 'top_secret' => 'red',
    'low' => 'slate', 'high' => 'amber', 'urgent' => 'red',
];
@endphp
<x-badge :color="$colors[$status] ?? 'slate'" {{ $attributes }}>{{ __($group.'.'.$status) }}</x-badge>
