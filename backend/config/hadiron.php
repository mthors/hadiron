<?php

return [
    'demo_mode' => (bool) env('HADIRON_DEMO_MODE', false),
    'retention' => [
        'rejected_evidence_days' => (int) env('REJECTED_EVIDENCE_RETENTION_DAYS', 30),
    ],
];
