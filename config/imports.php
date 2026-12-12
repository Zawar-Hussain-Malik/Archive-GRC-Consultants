<?php

return [
    'max_upload_kb' => 20480, 'max_files' => 10, 'max_members' => 100,
    'max_expanded_bytes' => 50 * 1024 * 1024, 'max_member_bytes' => 10 * 1024 * 1024,
    'max_ratio' => 100, 'max_text_bytes' => 1024 * 1024, 'max_pages' => 100,
    'max_units' => 10000, 'max_batch_text_bytes' => 2 * 1024 * 1024,
    'max_candidates' => 400, 'budget_seconds' => 45,
    'pdftotext' => env('IMPORT_PDFTOTEXT_PATH') ?: (PHP_OS_FAMILY === 'Windows' ? 'C:/Program Files/Git/mingw64/bin/pdftotext.exe' : '/usr/bin/pdftotext'),
    'tesseract' => env('IMPORT_TESSERACT_PATH'),
];
