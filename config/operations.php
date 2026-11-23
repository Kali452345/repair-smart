<?php

return [
    // Seconds. Match these to pilot alert ownership before production.
    'heartbeat_max_age' => (int) env('OPS_HEARTBEAT_MAX_AGE', 180),
    'queue_max_age' => (int) env('OPS_QUEUE_MAX_AGE', 300),
    'sms_max_age' => (int) env('OPS_SMS_MAX_AGE', 600),
    'backup_max_age' => (int) env('OPS_BACKUP_MAX_AGE', 93600),
    'minimum_free_bytes' => (int) env('OPS_MINIMUM_FREE_BYTES', 536870912),
    // Written atomically by the backup operator only AFTER off-host verification.
    // JSON: {"completed_at": "2026-11-14T12:00:00Z"}. No credentials or payloads.
    'backup_receipt' => env('OPS_BACKUP_RECEIPT', storage_path('app/private/operations/backup.json')),
];
