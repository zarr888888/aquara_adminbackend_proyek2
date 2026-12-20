<?php

namespace App\Filament\Pages;

use App\Filament\Support\OperationsReport;
use App\Filament\Support\PanelAdminRole;
use App\Filament\Support\ReportPeriod;
use App\Filament\Support\ReportWorkbook;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Pages\Page;
use Livewire\Attributes\Locked;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationsReports extends Page
{
    protected static string $view = 'filament.pages.operations-reports';
    protected static ?string $slug = 'laporan-statistik';
    protected static ?string $title = 'Laporan & Statistik';
    protected static ?string $navigationGroup = 'MONITORING & EVALUASI';
    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static ?int $navigationSort = 1;

    public array $filters = [];

    #[Locked]
    public array $report = [];

    public static function canAccess(): bool
    {
        return PanelAdminRole::allows();
    }

    public function mount(): void
    {
        $now = now(ReportPeriod::TZ);
        $this->form->fill([
            'type' => 'all', 'mode' => 'month', 'month' => $now->format('Y-m'), 'year' => $now->year,
            'from' => $now->copy()->startOfMonth()->toDateString(), 'until' => $now->toDateString(),
        ]);
        $this->applyFilters();
    }

    public function form(Form $form): Form
    {
        return $form->statePath('filters')->columns(['md' => 2, 'xl' => 4])->schema([
            Select::make('type')->label('Jenis laporan')->options(['all' => 'Semua laporan', ...OperationsReport::TYPES])->required(),
            Select::make('mode')->label('Periode')->options(['range' => 'Rentang tanggal', 'month' => 'Bulan', 'year' => 'Tahun'])->live()->required(),
            DatePicker::make('from')->label('Tanggal mulai')->visible(fn (Get $get) => $get('mode') === 'range')->required(),
            DatePicker::make('until')->label('Tanggal akhir')->visible(fn (Get $get) => $get('mode') === 'range')->required()->afterOrEqual('from'),
            TextInput::make('month')->label('Bulan')->type('month')->rule('date_format:Y-m')->visible(fn (Get $get) => $get('mode') === 'month')->required(),
            TextInput::make('year')->label('Tahun')->numeric()->integer()->minValue(1900)->maxValue(9998)->visible(fn (Get $get) => $get('mode') === 'year')->required(),
        ]);
    }

    public function applyFilters(): void
    {
        abort_unless(static::canAccess(), 403);
        $data = $this->form->getState();
        abort_unless(array_key_exists($data['type'], ['all' => true, ...OperationsReport::TYPES]), 422);
        $this->report = OperationsReport::build(ReportPeriod::fromFilters($data), $data['type']);
    }

    public function download(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);
        // Only export the previously applied, server-produced snapshot, not unapplied inputs.
        abort_if($this->report === [], 422);
        $file = ReportWorkbook::create($this->report);

        return response()->streamDownload(static function () use ($file): void {
            try {
                readfile($file);
            } finally {
                unlink($file);
            }
        }, 'SAMUDERA-Laporan.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}