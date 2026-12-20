<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Portal resmi Admin Dinas dan Super Admin SAMUDERA Kabupaten Indramayu.">
    <title>Portal Admin | SAMUDERA</title>
    <link rel="icon" href="{{ asset('images/portal/samudera.png') }}">
    <link rel="stylesheet" href="{{ asset('css/admin-portal.css') }}?v=2">
    <script src="{{ asset('js/admin-portal.js') }}?v=2" defer></script>
</head>
<body>
    <a class="skip" href="#utama">Lewati ke konten</a>
    <header class="site-head">
        <div class="shell bar">
            <a class="brand" href="{{ route('admin.portal') }}">
                <img src="{{ asset('images/portal/samudera.png') }}" width="42" height="42" alt="">
                <span>SAMUDERA<small>PORTAL ADMIN · INDRAMAYU REANG</small></span>
            </a>
            <nav aria-label="Navigasi portal"><a href="#gombyang">Gombyang</a><a href="#peran">Akses admin</a><a href="#unduh">Unduh aplikasi</a></nav>
            <a class="button header-login" href="{{ $loginUrl }}">Masuk Admin <span aria-hidden="true">↗</span></a>
        </div>
    </header>

    <main id="utama">
        <section class="hero" aria-labelledby="judul">
            <div class="shell intro">
                <p class="agency"><img src="{{ asset('images/portal/diskanla.png') }}" width="40" height="24" alt="Logo Diskanla"><span>Diskanla Kabupaten Indramayu</span></p>
                <h1 id="judul">Portal Admin<br>SAMUDERA<span class="accent">.</span></h1>
            </div>
            <div class="shell showcase mascot-panel" id="gombyang">
                <div class="hero-copy">
                    <p class="lead">Pintu masuk untuk Admin Dinas dan Super Admin yang mengelola layanan perikanan dan kelautan Kabupaten Indramayu.</p>
                    <a class="button primary" href="{{ $loginUrl }}">Masuk ke Admin SAMUDERA <span aria-hidden="true">↗</span></a>
                    <a class="text-link" href="#unduh">Cari aplikasi mobile? <span aria-hidden="true">↓</span></a>
                </div>
                <figure class="device-stage" id="aplikasi">
                    <div class="mascot-stage" aria-hidden="true">
                        <div class="mascot">
                            <img src="{{ asset('images/portal/gombyang.png') }}" width="360" height="360" alt="">
                            <img class="fin" src="{{ asset('images/portal/gombyang.png') }}" width="360" height="360" alt="">
                            <span class="blink blink-left"></span><span class="blink blink-right"></span><span class="mouth"></span>
                        </div>
                    </div>
                    <div class="phone"><img src="{{ asset('images/portal/beranda-android.png') }}" width="1080" height="2400" alt="Tangkapan layar asli beranda SAMUDERA di Android dalam mode pengunjung, dengan menu layanan dan tombol Tanya Gombyang."></div>
                    <figcaption>Tangkapan layar Android</figcaption>
                </figure>
                <div class="dialog">
                    <p class="dialog-name">Kenalan dengan Gombyang <span id="dialog-count" hidden>01 / 03</span></p>
                    <p id="dialog-text" aria-live="polite" aria-atomic="true">Halo, saya Gombyang! Selamat datang, Admin Dinas dan Super Admin. Saya akan memperkenalkan SAMUDERA kepada Anda.</p>
                    <div class="dialog-controls" id="dialog-controls" hidden>
                        <button type="button" id="next-dialog">Lanjut <span aria-hidden="true">→</span></button>
                        <button type="button" id="voice">Dengarkan suara</button>
                        <button type="button" id="motion" aria-pressed="false">Jeda animasi</button>
                        <label class="voice-volume" for="voice-volume"><span>Volume suara</span><input type="range" id="voice-volume" min="0" max="100" value="100"></label>
                    </div>
                    <p id="voice-status" class="voice-status" role="status"></p>
                    <audio id="gombyang-audio" preload="none" data-first="{{ asset('audio/gombyang/1.wav') }}?v=2" data-second="{{ asset('audio/gombyang/2.wav') }}?v=2" data-third="{{ asset('audio/gombyang/3.wav') }}?v=2"></audio>
                </div>
            </div>
        </section>

        <section class="shell roles" id="peran" aria-labelledby="judul-peran">
            <div class="section-intro">
                <p class="eyebrow">AKSES PORTAL</p>
                <h2 id="judul-peran">Satu pintu masuk, dua peran<span class="accent">.</span></h2>
                <p>Masuk dengan akun admin Anda. Akses menu mengikuti peran yang diberikan.</p>
            </div>
            <div class="role-layout">
                <article><span class="role-label">01 / OPERASIONAL</span><h3>Admin Dinas</h3><p>Memantau layanan dan laporan, menindaklanjuti SOS Bahari, serta memoderasi konten sesuai kewenangan.</p></article>
                <article><span class="role-label">02 / PENGELOLAAN SISTEM</span><h3>Super Admin</h3><p>Mengelola akses dan peran, memantau log sistem, serta menangani pencadangan sesuai kewenangan.</p></article>
            </div>
        </section>

        <section class="download-section" id="unduh" aria-labelledby="judul-mobile">
            <div class="shell section-intro">
                <p class="eyebrow">SAMUDERA MOBILE</p>
                <h2 id="judul-mobile">SAMUDERA di ponsel Anda.</h2>
                <p>Analisa Usaha, Dr. Fisho AI, pasar produk, cuaca, dan SOS Bahari. Aplikasi untuk masyarakat ini terpisah dari panel admin.</p>
                <div class="downloads" aria-label="Unduhan SAMUDERA Mobile">
                    @foreach ($downloads as $platform => $url)
                        @if ($url)
                            <a class="download" href="{{ $url }}" rel="noreferrer">@include('portal.platform-icon')<span><strong>{{ $platform }}</strong><small>Unduh aplikasi ↗</small></span></a>
                        @else
                            <div class="download unavailable">@include('portal.platform-icon')<span><strong>{{ $platform }}</strong><small>Belum tersedia</small></span></div>
                        @endif
                    @endforeach
                </div>
            </div>
        </section>
    </main>

    @include('portal.footer', ['loginUrl' => $loginUrl])
</body>
</html>