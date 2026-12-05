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
    | Empty until an AI provider contract is connected. A failed or missing
    | provider never blocks manual quiz creation.
    */
    'ai_provider' => env('SMS_AI_PROVIDER'),

    'availability_target' => '99.5% during school hours',
    'recovery_point' => '1 hour',
    'recovery_time' => '4 hours',

];
