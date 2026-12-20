<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\PasarResource;
use App\Models\Pasar;
use App\Traits\AuthorizesExternalInfoWidget;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LatestPasars extends BaseWidget
{
    use AuthorizesExternalInfoWidget;

    protected static ?int $sort = 4;

    protected static string $view = 'filament.widgets.latest-records';

    protected int|string|array $columnSpan = ['default' => 'full', '2xl' => 1];

    protected function getViewData(): array
    {
        return [
            'allUrl' => PasarResource::canViewAny() ? PasarResource::getUrl('index') : null,
            'allLabel' => 'Lihat Semua Penawaran Pasar',
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Pasar::query()->select(['id', 'nama_ikan', 'kategori', 'tipe_penjualan', 'harga', 'satuan_jual', 'created_at'])
                    ->latest()->orderByDesc('id')->limit(5)
            )
            ->heading('Penawaran Pasar terbaru')
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->emptyStateHeading('Belum ada penawaran aktif')
            ->columns([
                Tables\Columns\TextColumn::make('nama_ikan')
                    ->label('Nama Produk')->wrapHeader()
                    ->wrap()->lineClamp(2)
                    ->description(fn (Pasar $record): string => Pasar::KATEGORI_OPTIONS[$record->kategori] ?? 'Kategori tidak tercatat'),

                Tables\Columns\TextColumn::make('tipe_penjualan')
                    ->label('Jenis Penjualan')->wrapHeader()
                    ->width('19%')
                    ->state(fn (Pasar $record): string => Pasar::TIPE_PENJUALAN_OPTIONS[$record->tipe_penjualan] ?? 'Tidak tercatat')
                    ->badge()->color(fn (string $state): string => match ($state) {
                        'Eceran' => 'primary', 'Grosir' => 'warning', default => 'gray',
                    }),

                Tables\Columns\TextColumn::make('harga')
                    ->label('Harga')
                    ->width('23%')->wrap()
                    ->formatStateUsing(fn ($state): string => 'Rp '.number_format((int) $state, 0, ',', '.'))
                    ->placeholder('Harga tidak tercatat')
                    ->description(fn (Pasar $record): string => $record->tipe_penjualan === 'eceran'
                        && in_array($record->satuan_jual, ['kg', 'ekor', 'kemasan'], true)
                            ? 'per '.$record->satuan_jual
                            : 'Satuan tidak tercatat'),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu Posting (WIB)')->wrapHeader()
                    ->width('24%')->wrap()
                    ->dateTime('d M Y, H:i', 'Asia/Jakarta'),
            ])
            ->defaultKeySort(false)
            ->paginated(false);
    }
}