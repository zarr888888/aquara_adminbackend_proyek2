<footer class="site-footer">
    <div class="shell">
        <div class="footer-grid">
            <div>
                <p class="footer-brand">
                    <img class="footer-samudera" src="{{ asset('images/portal/samudera.png') }}" width="36" height="36" alt="">
                    <img src="{{ asset('images/portal/diskanla.png') }}" width="48" height="29" alt="Logo Diskanla">
                    <span>SAMUDERA</span>
                </p>
                <p>Portal Admin Dinas Perikanan dan Kelautan Kabupaten Indramayu.</p>
            </div>
            <nav aria-label="Navigasi footer"><p class="footer-title">Navigasi</p><a href="#gombyang">Gombyang</a><a href="#peran">Akses admin</a><a href="#unduh">Unduh aplikasi</a><a href="{{ $loginUrl }}">Masuk ke panel admin ↗</a></nav>
            <div>
                <p class="footer-title">Kontak</p>
                <p>Konsultasi Diskanla</p>
                <address class="footer-contacts">
                    <a class="footer-contact" href="https://wa.me/6289520435270" rel="noreferrer">@include('portal.contact-icon', ['icon' => 'whatsapp'])<span>WhatsApp · +62 895-2043-5270 <span aria-hidden="true">↗</span></span></a>
                    <a class="footer-contact" href="mailto:indramayuperikanan@yahoo.com">@include('portal.contact-icon', ['icon' => 'email'])<span>indramayuperikanan@yahoo.com</span></a>
                    <p class="footer-contact">@include('portal.contact-icon', ['icon' => 'location'])<span>Jl. Raya Pabean Udik No.1, Pabeanudik, Kec. Indramayu, Kabupaten Indramayu, Jawa Barat 45219 Indonesia</span></p>
                    <a class="footer-contact" href="https://diskanla.indramayukab.go.id/" rel="noreferrer">
                        @include('portal.contact-icon', ['icon' => 'website'])
                        <span>Website Diskanla <span aria-hidden="true">↗</span></span>
                    </a>
                </address>
            </div>
            <div>
                <p class="footer-title">Ikuti kami</p>
                <a class="footer-contact" href="https://instagram.com/diskanla.indramayu" rel="noreferrer">@include('portal.contact-icon', ['icon' => 'instagram'])<span>Instagram · @diskanla.indramayu <span aria-hidden="true">↗</span></span></a>
            </div>
        </div>
        <p class="footer-credit">© {{ now()->year }} SAMUDERA · Diskanla Kabupaten Indramayu</p>
    </div>
</footer>
