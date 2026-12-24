<?php

// Pages that already failed before the upgrade work began, because they are only opened with
// extra parameters. Never add to this list just to get a green run.
return [
    'get-document-note-page (ajax)',
    'hrm/get-allowance-deduction-row (ajax)',
    'password/confirm', 'password/confirm (ajax)',
    'reports/get-stock-by-sell-price', 'reports/get-stock-by-sell-price (ajax)',
    'reports/sales-representative-total-commission (ajax)',
    'modules/add-selected-modifiers', 'modules/add-selected-modifiers (ajax)',
    'modules/print-line-order', 'modules/print-line-order (ajax)',
];
