<x-filament-widgets::widget>
    <x-filament::section heading="Info Cuaca Maritim" icon="heroicon-o-cloud"
        description="Prakiraan tiap pelabuhan, bukan pengamatan langsung atau panduan keselamatan pelayaran.">
        <div class="samudera-info-grid samudera-weather-grid">
            @foreach ($ports as ['name' => $name, 'code' => $code, 'data' => $data, 'slot' => $slot])
                @php
                    $value = fn ($key, $unit = '') => isset($slot[$key]) ? $slot[$key].$unit : 'Tidak tersedia';
                    $wib = fn ($date) => \Carbon\CarbonImmutable::parse($date)->setTimezone('Asia/Jakarta')->translatedFormat('d M Y, H:i').' WIB';
                @endphp
                <article class="samudera-info-card">
                    <h3>{{ $name }} <span class="samudera-muted">({{ $code }})</span></h3>
                    @if ($slot === null)
                        <x-filament::badge color="warning">Prakiraan tidak tersedia</x-filament::badge>
                        <p class="samudera-muted">Tidak ada data prakiraan yang valid untuk ditampilkan saat ini.</p>
                    @else
                        <x-filament::badge :color="$data['status'] === 'upcoming' ? 'warning' : 'primary'">{{ $data['source'] }}{{ $data['status'] === 'upcoming' ? ' · Belum berlaku' : '' }}</x-filament::badge>
                        @if ($data['source'] === 'Open-Meteo')
                            <p class="samudera-muted">Estimasi model di sekitar pelabuhan.</p>
                        @endif
                        <dl class="samudera-weather-metrics">
                            <dt>Kondisi cuaca</dt><dd>{{ $value('kondisi') }}</dd>
                            <dt>Suhu</dt><dd>{{ $value('suhu_c', ' °C') }}</dd>
                            <dt>Tinggi gelombang</dt><dd>{{ $value('tinggi_gelombang_m', ' m') }}{{ isset($slot['kategori_gelombang']) ? ' · '.$slot['kategori_gelombang'] : '' }}</dd>
                            <dt>Angin dari</dt><dd>{{ $value('angin_dari') }}</dd>
                            <dt>Kecepatan angin</dt><dd>{{ $value('kecepatan_angin_knot', ' knot') }}{{ isset($slot['kecepatan_angin_kmh']) ? ' · '.$slot['kecepatan_angin_kmh'].' km/jam' : '' }}</dd>
                            <dt>Hembusan angin</dt><dd>{{ $value('hembusan_angin_knot', ' knot') }}</dd>
                            <dt>Pasang surut (tinggi muka air)</dt><dd>{{ $value('pasang_surut_m', ' m') }}</dd>
                        </dl>
                        <p class="samudera-info-accent">Prakiraan: {{ $wib($slot['valid_at']) }}</p>
                        <p class="samudera-muted">Masa berlaku: {{ $wib($data['valid_from']) }} – {{ $wib($data['valid_to']) }}</p>
                    @endif
                </article>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>