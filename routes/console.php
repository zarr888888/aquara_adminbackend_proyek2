<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
Schedule::command('backup:run --only-db')->daily()->withoutOverlapping();
Schedule::command('backup:clean')->dailyAt('03:30')->withoutOverlapping();
Schedule::command('news:sync')->hourly()->onOneServer()->withoutOverlapping(10);

Artisan::command('fisho:expire', function () {
    \App\Models\AiAnalysisSubmission::query()->whereIn('status', ['queued', 'processing'])
        ->where('created_at', '<', now()->subHours(24))
        ->update(['status' => 'failed', 'image_payload' => null]);
})->purpose('Clear photos from expired Fisho submissions without reprocessing them');

Schedule::command('fisho:expire')->hourly()->withoutOverlapping();
