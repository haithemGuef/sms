<?php

return [

    /*
    | Live fingerprint capture stays off until the school records legal
    | authorization, privacy safeguards, and consent.
    */
    'fingerprint_authorized' => (bool) env('SMS_FINGERPRINT_AUTHORIZED', false),

    /*
    | Sample coefficients, payroll figures, and retention periods stay
    | labeled as samples until the school loads its own tables.
    */
    'official_coefficients' => (bool) env('SMS_OFFICIAL_COEFFICIENTS', false),
    'official_payroll' => (bool) env('SMS_OFFICIAL_PAYROLL', false),
    'official_retention' => (bool) env('SMS_OFFICIAL_RETENTION', false),

    /*
    | OpenAI-compatible chat API. Manual quizzes still work while the
    | provider name or API key is empty. A failed call stores nothing.
    */
    'ai_provider' => env('SMS_AI_PROVIDER'),
    'ai_key' => env('SMS_AI_API_KEY'),
    'ai_model' => env('SMS_AI_MODEL', 'gpt-4o-mini'),
    'ai_url' => env('SMS_AI_URL', 'https://api.openai.com/v1/chat/completions'),

    /*
    | Late assignment answers stay accepted until the school sets this to
    | "reject". An empty value does not invent a school-wide rule.
    */
    'late_submission' => env('SMS_LATE_SUBMISSION'),

    'submission_mimes' => env('SMS_SUBMISSION_MIMES', 'pdf,jpg,jpeg,png,doc,docx,txt'),

    'availability_target' => '99.5% during school hours',
    'recovery_point' => '1 hour',
    'recovery_time' => '4 hours',

];
