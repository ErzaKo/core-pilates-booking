<?php

return [

    /*
    | Secret for the nightly backup download (GitHub Actions → /backup).
    | Long random string, set as BACKUP_TOKEN in Railway and in GitHub secrets.
    | When empty, the backup URL does not exist (404).
    */
    'token' => env('BACKUP_TOKEN'),

    /*
    | Framework tables that hold nothing worth restoring.
    */
    'skip_tables' => [
        'migrations', 'sessions', 'cache', 'cache_locks',
        'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    ],

];
