<?php

return [
    // Laravel's TrustProxies middleware reads this list after config loads.
    'proxies' => array_values(array_filter(
        array_map(trim(...), explode(',', (string) env('TRUSTED_PROXIES', ''))),
        static fn (string $proxy): bool => ! in_array($proxy, ['', '*', '**', 'REMOTE_ADDR'], true),
    )),
];