<?php

namespace App\Filament\Support;

use App\Models\TpiVerification;
use Illuminate\Support\Collection;

final class TpiWork
{
    public const STATUS = ['published' => 'Pin terbit', 'withdrawn' => 'Pin dicabut', 'waiting' => 'Belum diverifikasi'];

    public static function latest(): Collection
    {
        return TpiVerification::query()->whereIn('id', TpiVerification::query()->selectRaw('MAX(id)')
            ->whereIn('facility', array_keys(TpiVerification::FACILITIES))->groupBy('facility'))
            ->get(['id', 'facility', 'published'])->keyBy('facility');
    }

    public static function status(?TpiVerification $record): string
    {
        return $record === null ? 'waiting' : ($record->published ? 'published' : 'withdrawn');
    }

    public static function waiting(): array
    {
        return array_diff_key(TpiVerification::FACILITIES, self::latest()->all());
    }
}