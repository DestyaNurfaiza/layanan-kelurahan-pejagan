<?php

return [
    // Nilai ini berasal dari konfigurasi server/platform, bukan header permintaan.
    'trusted_hosts' => array_filter(array_merge(
        explode(',', (string) env('APP_TRUSTED_HOSTS', '')),
        [env('VERCEL_URL'), env('VERCEL_BRANCH_URL'), env('VERCEL_PROJECT_PRODUCTION_URL')],
    )),
    'environment' => env('VERCEL_ENV'),
];
