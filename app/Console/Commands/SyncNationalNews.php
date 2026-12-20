<?php

namespace App\Console\Commands;

use App\Support\NationalNewsFeed;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class SyncNationalNews extends Command
{
    protected $signature = 'news:sync {--probe : Check configured sources from PHP without writing data}';

    protected $description = 'Refresh the Kementerian & Umum news snapshot';

    public function handle(NationalNewsFeed $feed): int
    {
        if ($this->option('probe')) {
            return $this->fetch($feed)['items'] === [] ? self::FAILURE : self::SUCCESS;
        }

        $lock = Cache::lock('national-news:sync', 300);
        if (! $lock->get()) {
            $this->warn('Sinkronisasi berita sedang berjalan.');

            return self::SUCCESS;
        }

        try {
            $result = $this->fetch($feed);
            if ($result['items'] === []) {
                DB::table('national_news_snapshots')->where('id', 1)->update(['last_attempt_failed' => true]);

                return self::FAILURE;
            }

            DB::table('national_news_snapshots')->upsert([[
                'id' => 1,
                'items' => json_encode($result['items'], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                'last_synced_at' => now('UTC'),
                'last_attempt_failed' => false,
            ]], ['id'], ['items', 'last_synced_at', 'last_attempt_failed']);

            return self::SUCCESS;
        } finally {
            $lock->release();
        }
    }

    private function fetch(NationalNewsFeed $feed): array
    {
        $result = $feed->fetch();
        foreach ($result['diagnostics'] as $source => $reason) {
            $this->warn("$source: $reason");
        }
        if ($result['items'] === []) {
            $this->error('Tidak ada berita valid dari sumber yang dikonfigurasi.');
        } else {
            $count = count($result['items']);
            $images = count(array_filter(array_column($result['items'], 'image_url')));
            $this->info("{$result['source']}: $count berita, $images foto tervalidasi.");
        }

        return $result;
    }
}
