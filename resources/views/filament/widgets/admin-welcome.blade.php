<x-filament-widgets::widget>
    <x-filament::section>
        <div class="samudera-welcome">
            <img src="{{ asset('images/samudera-admin-logo.png') }}" width="46" height="50" alt="">
            <div>
                <p class="samudera-eyebrow">SAMUDERA · Panel Administrasi</p>
                <h2>Selamat datang, {{ filament()->auth()->user()->name }}</h2>
                <p class="samudera-muted">{{ \App\Filament\Support\PanelAdminRole::label() }} · Dinas Perikanan dan Kelautan Kabupaten Indramayu</p>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>