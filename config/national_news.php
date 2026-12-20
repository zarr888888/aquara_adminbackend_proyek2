<?php

$hostList = static fn (?string $value) => array_values(array_filter(array_map(
    static fn (string $host) => strtolower(trim($host)), explode(',', $value ?? '')
)));

return [
    // Enable a publisher only after verifying its feed and usage terms.
    'publisher_rss' => env('NATIONAL_NEWS_PUBLISHER_RSS'),
    'publisher_name' => env('NATIONAL_NEWS_PUBLISHER_NAME'),
    'article_hosts' => $hostList(env('NATIONAL_NEWS_ARTICLE_HOSTS')),
    'image_hosts' => $hostList(env('NATIONAL_NEWS_IMAGE_HOSTS')),
    'google_rss' => env('NATIONAL_NEWS_GOOGLE_RSS', 'https://news.google.com/rss/search?q=perikanan+OR+budidaya+ikan+OR+kelautan&hl=id&gl=ID&ceid=ID:id'),
    // Temporary opt-in only. Use a URL verified to return usable data.
    'rss2json_url' => env('NATIONAL_NEWS_RSS2JSON_URL'),
    'stale_after_minutes' => 90,
];
