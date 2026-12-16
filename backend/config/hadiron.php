<?php

return [
    'retention' => [
        'rejected_evidence_days' => (int) env('REJECTED_EVIDENCE_RETENTION_DAYS', 30),
    ],
];
