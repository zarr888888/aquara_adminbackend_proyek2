<?php

namespace App\Filament\Support;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Validator;

final class ReportPeriod
{
    public const TZ = 'Asia/Jakarta';

    public function __construct(public readonly CarbonImmutable $start, public readonly CarbonImmutable $end) {}

    public static function fromFilters(array $data): self
    {
        $data = Validator::make($data, [
            'mode' => ['required', 'in:range,month,year'],
            'from' => ['exclude_unless:mode,range', 'required', 'date_format:Y-m-d'],
            'until' => ['exclude_unless:mode,range', 'required', 'date_format:Y-m-d', 'after_or_equal:from'],
            'month' => ['exclude_unless:mode,month', 'required', 'date_format:Y-m'],
            'year' => ['exclude_unless:mode,year', 'required', 'integer', 'between:1900,9998'],
        ])->validate();

        $date = fn (string $value): CarbonImmutable => CarbonImmutable::parse($value, self::TZ)->startOfDay();

        return match ($data['mode']) {
            'range' => new self($date($data['from']), $date($data['until'])->addDay()),
            'month' => new self($start = $date($data['month'].'-01'), $start->addMonth()),
            'year' => new self($start = $date($data['year'].'-01-01'), $start->addYear()),
        };
    }

    public function label(): string
    {
        return $this->start->format('d/m/Y').' – '.$this->end->subDay()->format('d/m/Y').' WIB';
    }

    public function apply(Builder $query): Builder
    {
        return $query->where('created_at', '>=', $this->start->setTimezone(config('app.timezone')))
            ->where('created_at', '<', $this->end->setTimezone(config('app.timezone')));
    }
}