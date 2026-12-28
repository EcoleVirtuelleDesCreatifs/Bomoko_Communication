<?php

// Version anglaise (Google Traduction) : la page traduite est servie par un domaine de Google.
// Seule cette origine peut envoyer les trois formulaires publics ; aucun cookie n'est accepté.
$host = str_replace(['-', '.'], ['--', '-'], (string) parse_url((string) env('APP_URL'), PHP_URL_HOST));

return [
    'paths' => ['contact', 'rendez-vous', 'newsletter'],
    'allowed_methods' => ['POST'],
    'allowed_origins' => ["https://{$host}.translate.goog"],
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Content-Type', 'X-Requested-With'],
    'exposed_headers' => [],
    'max_age' => 3600,
    'supports_credentials' => false,
];
