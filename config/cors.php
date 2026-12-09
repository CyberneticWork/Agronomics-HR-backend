<?php

$configured = array_values(array_filter(array_map(
    static fn ($origin) => rtrim(trim((string) $origin), '/'),
    explode(',', (string) env('FRONTEND_ORIGINS', ''))
)));

$defaultOrigins = [
    'https://spmhr.cyberneticde.site',
    'https://apispmhr.cyberneticde.site',
    'https://apispmhr.insourceit.cc',
    'http://localhost:5173',
    'http://localhost:3000',
    'http://127.0.0.1:5173',
    'http://127.0.0.1:8000',
];

$patterns = [];
$patternEnv = trim((string) env('CORS_ALLOWED_ORIGIN_PATTERNS', ''));
if ($patternEnv !== '') {
    foreach (explode(',', $patternEnv) as $pattern) {
        $pattern = trim($pattern);
        if ($pattern !== '') {
            $patterns[] = $pattern;
        }
    }
} else {
    $patterns = [
        '#^https://spmhr\.cyberneticde\.site$#i',
        '#^https://apispmhr\.cyberneticde\.site$#i',
        '#^https://apispmhr\.insourceit\.cc$#i',
        '#^http://localhost(:\d+)?$#',
        '#^http://127\.0\.0\.1(:\d+)?$#',
    ];
}

return [
    'paths' => ['*', 'api/*', 'index.php/*', 'index.php', 'sanctum/csrf-cookie'],

    'allowed_methods' => ['*'],

    'allowed_origins' => $configured !== [] ? $configured : $defaultOrigins,

    'allowed_origins_patterns' => $patterns,

    'allowed_headers' => ['*'],

    'exposed_headers' => [],

    'max_age' => 86400,

    'supports_credentials' => false,
];
