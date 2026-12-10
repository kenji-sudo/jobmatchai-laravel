<?php

return [
    /*
    | Resume uploads: text-based PDF and DOCX only. Scanned (image-only) documents are not supported; there is no OCR.
    */
    'resume' => [
        'max_kb' => (int) env('JOBMATCH_RESUME_MAX_KB', 5120),
    ],

    /*
    | PII masking of resume text shown to employers. "regex" is built in; "presidio" calls Microsoft Presidio's
    | analyzer/anonymizer REST services when they are deployed.
    */
    'pii' => [
        'driver' => env('PII_DRIVER', 'regex'),
        'presidio_analyzer_url' => env('PRESIDIO_ANALYZER_URL', 'http://localhost:5002'),
        'presidio_anonymizer_url' => env('PRESIDIO_ANONYMIZER_URL', 'http://localhost:5001'),
        'timeout' => 15,
    ],

    /*
    | Jay-Jay assistant (Google Gemini). The key stays on the server and is never sent to browsers.
    */
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'timeout' => 35,
    ],

    // Remote listings from Remotive's public API. Set JOBMATCH_EXTERNAL_JOBS=false to turn them off.
    'external_jobs' => (bool) env('JOBMATCH_EXTERNAL_JOBS', true),

    // Shows the "Defense preview · Fictional sample records" banner. Never enable for real users.
    'demo_banner' => (bool) env('JOBMATCH_DEMO_BANNER', false),

    // The staff "Sample data" page (C# SampleDataController). Off in production, like the C# Azure mode.
    'sample_data_page' => (bool) env('JOBMATCH_SAMPLE_DATA_PAGE', false),

    // Lets the "log" mailer count as configured outside local/testing (for a private demo only).
    'allow_log_mail' => (bool) env('JOBMATCH_ALLOW_LOG_MAIL', false),
];
