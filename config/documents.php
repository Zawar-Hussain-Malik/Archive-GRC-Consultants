<?php

return [
    'disk' => env('DOCUMENT_DISK', 'local'),
    'max_upload_kb' => (int) env('DOCUMENT_MAX_UPLOAD_KB', 10240),
    'allowed_extensions' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'png', 'jpg', 'jpeg'],
    'allowed_mime_types' => [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/csv',
        'text/plain',
        'image/png',
        'image/jpeg',
    ],
    'preview_mime_types' => ['application/pdf', 'text/plain', 'text/csv', 'image/png', 'image/jpeg'],
    'scanner_path' => env('DOCUMENT_SCANNER_PATH'),
    'require_malware_scan' => (bool) env('DOCUMENT_REQUIRE_MALWARE_SCAN', env('APP_ENV') === 'production'),
];
