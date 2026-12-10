<?php

return [

    /*
    | Resume uploads (thesis delimitation: text-based PDF and DOCX only, no OCR).
    */
    'resume' => [
        'disk' => env('JOBMATCH_RESUME_DISK', 'local'),
        'max_kb' => (int) env('JOBMATCH_RESUME_MAX_KB', 5120),
        'max_versions' => (int) env('JOBMATCH_RESUME_MAX_VERSIONS', 5),
    ],

    /*
    | PII masking. "presidio" calls Microsoft Presidio's analyzer/anonymizer REST
    | services (as described in the thesis). "regex" is the built-in fallback that
    | masks emails, phone numbers, URLs and the profile's own name/address.
    */
    'pii' => [
        'driver' => env('PII_DRIVER', 'regex'),
        'presidio_analyzer_url' => env('PRESIDIO_ANALYZER_URL', 'http://localhost:5002'),
        'presidio_anonymizer_url' => env('PRESIDIO_ANONYMIZER_URL', 'http://localhost:5001'),
        'timeout' => 15,
    ],

    /*
    | Embeddings (384 dimensions, same as all-MiniLM-L6-v2).
    | "local": deterministic feature-hashing vectors computed in PHP (no model download).
    | "http": POST {"inputs": text} to a sentence-transformers server such as
    |         Hugging Face Text-Embeddings-Inference running all-MiniLM-L6-v2.
    */
    'embedding' => [
        'driver' => env('EMBEDDING_DRIVER', 'local'),
        'dimensions' => 384,
        'url' => env('EMBEDDING_URL', 'http://localhost:8080/embed'),
        'model' => env('EMBEDDING_MODEL', 'sentence-transformers/all-MiniLM-L6-v2'),
        'timeout' => 20,
        // Cosine values are rescaled to 0..1 between these bounds before ranking.
        'cosine_floor' => (float) env('EMBEDDING_COSINE_FLOOR', 0.05),
        'cosine_ceiling' => (float) env('EMBEDDING_COSINE_CEILING', 0.60),
    ],

    /*
    | Ranking weights (points out of 100). Criteria a vacancy does not specify are
    | excluded and the score is the share of the specified weight that was earned,
    | exactly like the C# MatchingEngineService. "semantic" is new in the Laravel port.
    | To reproduce the C# formula: skills 50, program 25, certifications 15, experience 10, semantic 0.
    */
    'weights' => [
        'skills' => 40,
        'semantic' => 20,
        'program' => 20,
        'certifications' => 10,
        'experience' => 10,
    ],

    'model_version' => 'additive-xai-v1',
];
