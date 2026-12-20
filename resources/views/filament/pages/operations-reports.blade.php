<x-filament-panels::page>
    <div class="samudera-no-print">
        <x-filament::section heading="Filter laporan" description="Pilih jenis dan periode (WIB), lalu terapkan sebelum mengunduh atau mencetak.">
            <form wire:submit="applyFilters" class="samudera-filter-form">
                {{ $this->form }}
                <div class="samudera-actions">
                    <x-filament::button type="submit" icon="heroicon-m-funnel">Terapkan filter</x-filament::button>
                    <x-filament::button type="button" color="gray" icon="heroicon-m-arrow-down-tray" wire:click="download" wire:loading.attr="disabled">Unduh Excel</x-filament::button>
                    <x-filament::button type="button" color="gray" icon="heroicon-m-printer" x-on:click="window.print()" wire:loading.attr="disabled">Cetak ringkasan</x-filament::button>
                </div>
            </form>
        </x-filament::section>
    </div>

    @if ($report)
        <div class="samudera-report" aria-live="polite">
            <header class="samudera-report-heading">
                <img src="{{ asset('images/samudera-admin-logo.png') }}" alt="" width="35" height="38">
                <div><h2>SAMUDERA · Rekap Operasional</h2><p><strong>Periode:</strong> {{ $report['period'] }}</p><p>Dibuat {{ $report['generated'] }} WIB</p></div>
            </header>
            <div class="samudera-grid">
                @foreach ($report['groups'] as $group)
                    <x-filament::section :heading="$group['title']">
                        <p class="samudera-metric">{{ number_format($group['total'], 0, ',', '.') }} <small>{{ $group['unit'] }}</small></p>
                        <p class="samudera-muted">{{ $group['note'] }}</p>
                        @if ($group['total'] === 0)
                            <p class="samudera-empty"><x-heroicon-m-information-circle aria-hidden="true" />Tidak ada data pada periode ini.</p>
                        @elseif (count($group['rows']) > 1)
                        <table class="samudera-table">
                            <thead><tr><th scope="col">Rincian</th><th scope="col">Jumlah ({{ $group['unit'] }})</th></tr></thead>
                            <tbody>
                            @foreach ($group['rows'] as [$label, $value])
                                <tr><th scope="row">{{ $label }}
                                    @if ($value > 0)
                                        <meter aria-hidden="true" min="0" max="{{ $group['total'] }}" value="{{ $value }}"></meter>
                                    @endif
                                </th><td>{{ number_format($value, 0, ',', '.') }}</td></tr>
                            @endforeach
                            </tbody>
                        </table>
                        @endif
                    </x-filament::section>
                @endforeach
            </div>
        </div>
    @endif
</x-filament-panels::page>