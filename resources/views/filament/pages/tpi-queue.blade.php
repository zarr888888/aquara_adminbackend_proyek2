<div class="space-y-4">
    <x-filament-panels::header :heading="$this->getHeading()" :actions="$this->getCachedHeaderActions()" />
    <x-filament::section heading="Antrean fasilitas belum diverifikasi" description="Hanya fasilitas yang belum memiliki keputusan. Pin yang sudah dicabut tidak masuk antrean ini.">
        @forelse ($waiting as $facility)
            <p class="samudera-queue-item">{{ $facility }}</p>
        @empty
            <p>Tidak ada fasilitas yang menunggu keputusan pertama.</p>
        @endforelse
        <x-filament::link :href="\App\Filament\Resources\TpiVerificationResource::getUrl()">Kembali ke tampilan biasa</x-filament::link>
    </x-filament::section>
</div>