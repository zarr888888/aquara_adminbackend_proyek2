<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OperationsActivityResource\Pages\ListOperationsActivities;
use App\Filament\Support\OperationsAudit;
use App\Filament\Support\PanelAdminRole;
use App\Filament\Support\ReportPeriod;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Resources\Resource;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Spatie\Activitylog\Models\Activity;

class OperationsActivityResource extends Resource
{
    protected static ?string $model = Activity::class;
    protected static ?string $slug = 'riwayat-aktivitas-admin';
    protected static ?string $modelLabel = 'Riwayat Aktivitas Admin';
    protected static ?string $pluralModelLabel = 'Riwayat Aktivitas Admin';
    protected static ?string $navigationGroup = 'MONITORING & EVALUASI';
    protected static ?string $navigationIcon = 'heroicon-o-clock';
    protected static ?int $navigationSort = 2;

    public static function canViewAny(): bool
    {
        return PanelAdminRole::allows();
    }

    public static function getEloquentQuery(): Builder
    {
        abort_unless(static::canViewAny(), 403);

        return parent::getEloquentQuery()->with('causer')->whereIn('log_name', array_keys(self::modules()));
    }

    private static function modules(): array
    {
        $modules = [];
        foreach (OperationsAudit::MODULES as $key => $label) {
            $modules[OperationsAudit::PREFIX.$key] = $label;
        }

        return $modules;
    }

    public static function table(Table $table): Table
    {
        return $table->defaultSort('id', 'desc')->emptyStateHeading('Belum ada aktivitas yang sesuai')
            ->emptyStateDescription('Aktivitas mulai tercatat setelah fitur ini digunakan; riwayat lama tidak dibuat ulang.')
            ->columns([
                TextColumn::make('created_at')->label('Waktu (WIB)')->dateTime('d/m/Y H:i', ReportPeriod::TZ)->sortable(),
                TextColumn::make('causer.name')->label('Admin')->placeholder('Akun tidak tersedia')
                    ->searchable(query: fn (Builder $query, string $search) => $query->whereHasMorph('causer', [User::class], fn (Builder $users) => $users->whereLike('name', '%'.$search.'%'))),
                TextColumn::make('causer_id')->label('ID Admin')->searchable(query: fn (Builder $query, string $search) => ctype_digit($search) ? $query->where('causer_id', $search) : $query->whereRaw('1 = 0')),
                TextColumn::make('properties.admin_role')->label('Peran')->badge(),
                TextColumn::make('log_name')->label('Modul')->formatStateUsing(fn (string $state) => self::modules()[$state] ?? $state),
                TextColumn::make('description')->label('Tindakan')->searchable(),
                TextColumn::make('subject_id')->label('ID Data')->searchable(query: fn (Builder $query, string $search) => ctype_digit($search) ? $query->where('subject_id', $search) : $query->whereRaw('1 = 0')),
                TextColumn::make('properties.before_status')->label('Status sebelumnya')->placeholder('—'),
                TextColumn::make('properties.after_status')->label('Status sesudahnya')->placeholder('—'),
                TextColumn::make('properties.reason')->label('Alasan Penghapusan')->wrap()->placeholder('—'),
            ])->filters([
                Filter::make('date')->label('Tanggal (WIB)')->form([
                    DatePicker::make('from')->label('Dari tanggal'), DatePicker::make('until')->label('Sampai tanggal')->afterOrEqual('from'),
                ])->query(function (Builder $query, array $data): Builder {
                    foreach (['from' => '>=', 'until' => '<'] as $field => $operator) {
                        $value = $data[$field] ?? null;
                        if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)) {
                            $day = CarbonImmutable::parse($value, ReportPeriod::TZ)->startOfDay();
                            $query->where('created_at', $operator, ($field === 'until' ? $day->addDay() : $day)->setTimezone(config('app.timezone')));
                        }
                    }

                    return $query;
                }),
                SelectFilter::make('causer_id')->label('Admin')->searchable()->options(fn () => User::query()
                    ->whereIn('id', static::getEloquentQuery()->withoutEagerLoads()->select('causer_id'))->orderBy('name')->pluck('name', 'id')->all()),
                SelectFilter::make('log_name')->label('Modul')->options(self::modules()),
                SelectFilter::make('event')->label('Jenis aktivitas')->options(OperationsAudit::ACTIONS),
            ])->actions([])->bulkActions([]);
    }

    public static function getPages(): array
    {
        return ['index' => ListOperationsActivities::route('/')];
    }
}