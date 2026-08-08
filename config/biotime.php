<?php

return [
    'queue' => env('BIOTIME_SYNC_QUEUE', true),

    'access_reconcile_minutes' => (int) env('BIOTIME_ACCESS_RECONCILE_MINUTES', 60),

    'employee_limit_default' => (int) env('BIOTIME_EMPLOYEE_LIMIT', 500),

    'employee_limit_alert_percent' => (int) env('BIOTIME_EMPLOYEE_LIMIT_ALERT_PERCENT', 90),
];
