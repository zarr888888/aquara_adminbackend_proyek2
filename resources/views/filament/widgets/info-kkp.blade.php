<x-filament-widgets::widget>
    <x-filament::section heading="Info KKP" icon="heroicon-o-information-circle" :description="\App\Support\ExternalInfo::NOTICE">
        <div class="samudera-info-grid">
            @forelse ($items as $item)
                @php($url = \App\Filament\Support\DashboardOfficialLink::url($item['source_url'] ?? null))
                <article class="samudera-info-card">
                    <h3>{{ $item['judul'] }}</h3>
                    <p>{{ $item['ringkasan'] }}</p>
                    <p class="samudera-muted">Sumber: {{ $item['penerbit'] ?? 'Tidak tercatat' }}</p>
                    <div class="samudera-info-actions">
                        @if ($url)
                            <x-filament::button tag="a" :href="$url" target="_blank" rel="noopener noreferrer" outlined size="sm" icon="heroicon-m-arrow-top-right-on-square">Buka Situs Resmi</x-filament::button>
                        @else
                            <p class="samudera-muted">Tautan resmi tidak tersedia.</p>
                        @endif
                    </div>
                </article>
            @empty
                <p class="samudera-muted">Belum ada informasi resmi.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>