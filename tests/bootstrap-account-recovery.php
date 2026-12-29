<?php

$projectRoot = dirname(__DIR__);
$autoload = $projectRoot . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
$required = [
    'DB_CONNECTION' => 'mysql',
    'DB_DATABASE' => 'university_system_targeted_test',
];

if (! is_file($autoload)) {
    fwrite(STDERR, "Account recovery test bootstrap requires vendor/autoload.php.\n");
    exit(1);
}

foreach ($required as $key => $expected) {
    $values = [
        getenv($key),
        $_ENV[$key] ?? null,
        $_SERVER[$key] ?? null,
    ];

    foreach ($values as $value) {
        // Absent and empty values mean no explicit target; only non-empty conflicts abort.
        if ($value !== false && $value !== null && $value !== '' && $value !== $expected) {
            fwrite(STDERR, "Account recovery test environment has a conflicting {$key}.\n");
            exit(1);
        }
    }
}

foreach ($required as $key => $expected) {
    putenv("{$key}={$expected}");
    $_ENV[$key] = $expected;
    $_SERVER[$key] = $expected;
}

require_once $autoload;
