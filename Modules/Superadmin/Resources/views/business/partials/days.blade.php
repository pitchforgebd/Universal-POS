@php
    if ($days === null) { $daysText = ''; }
    elseif ($days < -1) { $daysText = __('superadmin::saas.ended_days', ['days' => abs($days)]); }
    elseif ($days == -1) { $daysText = __('superadmin::saas.ended_yesterday'); }
    elseif ($days == 0) { $daysText = __('superadmin::saas.ends_today'); }
    elseif ($days == 1) { $daysText = __('superadmin::saas.day_left'); }
    else { $daysText = __('superadmin::saas.days_left', ['days' => $days]); }
@endphp
{{ $daysText }}
