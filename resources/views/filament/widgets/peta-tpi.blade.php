<x-filament-widgets::widget>
    <x-filament::section heading="Daftar TPI" icon="heroicon-o-map-pin" :description="\App\Support\ExternalInfo::NOTICE">
        <div class="samudera-info-grid">
            @forelse ($items as $item)
                <article class="samudera-info-card">
                    <h3>{{ $item['nama'] }}</h3>
                    <p class="samudera-info-accent">{{ $item['alamat'] }}</p>
                    <x-filament::badge :color="$item['status_color']">{{ $item['status'] }}</x-filament::badge>
                    <div class="samudera-info-actions">
                        @if ($item['official_url'])
                            <x-filament::button tag="a" :href="$item['official_url']" target="_blank" rel="noopener noreferrer" outlined size="sm" icon="heroicon-m-arrow-top-right-on-square">Buka Situs Resmi</x-filament::button>
                            <x-filament::button tag="a" :href="$item['map_url']" target="_blank" rel="noopener noreferrer" outlined size="sm" icon="heroicon-m-map-pin">Lihat Lokasi</x-filament::button>
                        @else
                            <p class="samudera-muted">Tautan koordinat resmi tidak tersedia.</p>
                        @endif
                    </div>
                </article>
            @empty
                <p class="samudera-muted">Belum ada fasilitas TPI.</p>
            @endforelse
        </div>
    </x-filament::section>
</x-filament-widgets::widget>