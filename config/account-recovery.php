<?php

return [
    'enabled' => filter_var(env('ACCOUNT_RECOVERY_ENABLED', false), FILTER_VALIDATE_BOOLEAN),
    'approved_environment' => env('ACCOUNT_RECOVERY_APPROVED_ENVIRONMENT'),
    'approved_database' => env('ACCOUNT_RECOVERY_APPROVED_DATABASE'),
];
