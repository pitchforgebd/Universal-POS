@php
    // short names used in these views => file in resources/icons
    $scIcons = [
        'plus' => 'plus',
        'user-plus' => 'user-plus',
        'cash' => 'hand-coins',
        'refresh' => 'arrows-clockwise',
        'whatsapp' => 'whatsapp-logo',
        'bell' => 'bell',
        'login' => 'sign-in',
        'edit' => 'pencil-simple',
        'copy' => 'copy',
        'trash' => 'trash',
        'lock' => 'lock-key',
        'print' => 'printer',
        'alert' => 'warning',
        'phone' => 'phone',
        'eye' => 'eye',
        'download' => 'download-simple',
    ];
@endphp
{!! bk_icon($scIcons[$name] ?? '', '') !!}
