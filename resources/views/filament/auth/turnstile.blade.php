<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    @if (app()->environment('local') && in_array(request()->getHost(), ['localhost', '127.0.0.1', '::1'], true) && config('services.turnstile.admin_hostname') && request()->getHost() !== config('services.turnstile.admin_hostname'))
        <p class="text-sm" role="status">Verifikasi tidak tersedia pada alamat preview ini. Buka login melalui host HTTPS uji yang dikonfigurasi ({{ config('services.turnstile.admin_hostname') }}).</p>
    @else
    <div wire:ignore
         data-state-path="{{ $getStatePath() }}"
         data-site-key="{{ config('services.turnstile.site_key') }}"
         data-action="{{ $captchaAction }}"
         x-data="{
            widget: null, attempt: 0, status: 'Memuat verifikasi keamanan…',
            clear() { this.$wire.$set(this.$el.dataset.statePath, null, false); },
            async render() {
                const attempt = ++this.attempt;
                this.clear();
                this.status = 'Memuat verifikasi keamanan…';
                const fail = (message) => {
                    if (attempt !== this.attempt) return;
                    this.clear(); this.status = message;
                };
                const failed = (code) => fail(String(code) === '110200'
                    ? 'Domain ini belum diizinkan untuk verifikasi. Hubungi pengelola portal.'
                    : 'Verifikasi gagal dimuat. Pilih Coba lagi.');
                const expired = () => fail('Verifikasi kedaluwarsa. Pilih Coba lagi.');
                try {
                    if (!window.turnstile) {
                        window.samuderaTurnstileLoading ??= new Promise((resolve, reject) => {
                            const script = document.createElement('script');
                            script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                            const timeout = setTimeout(() => { script.remove(); reject(); }, 15000);
                            script.onload = () => { clearTimeout(timeout); resolve(); };
                            script.onerror = () => { clearTimeout(timeout); script.remove(); reject(); };
                            document.head.append(script);
                        }).finally(() => { window.samuderaTurnstileLoading = null; });
                        await window.samuderaTurnstileLoading;
                    }
                    if (attempt !== this.attempt || !this.$el.isConnected) return;
                    if (this.widget !== null) window.turnstile.remove(this.widget);
                    this.widget = window.turnstile.render(this.$refs.widget, {
                        sitekey: this.$el.dataset.siteKey, action: this.$el.dataset.action,
                        size: 'flexible', language: 'id', retry: 'never', 'refresh-expired': 'never',
                        'response-field': false, 'error-callback': failed, 'unsupported-callback': failed,
                        'expired-callback': expired, 'timeout-callback': expired,
                        callback: (value) => {
                            if (attempt !== this.attempt) return;
                            this.$wire.$set(this.$el.dataset.statePath, value, false);
                            this.status = 'Verifikasi selesai. Silakan kirim formulir.';
                        },
                    });
                    this.status = 'Selesaikan pemeriksaan keamanan.';
                } catch (_) { failed(); }
            },
            invalidate() {
                ++this.attempt;
                this.clear();
                if (this.widget !== null) window.turnstile.remove(this.widget);
                this.widget = null;
                this.status = 'Pilih Coba lagi untuk memperoleh verifikasi baru.';
            },
        }"
        x-init="render(); $wire.$on('samudera-reset-turnstile', () => invalidate())">
        <div x-ref="widget"></div>
        <p class="text-sm" role="status" x-text="status"></p>
        <button type="button" class="text-sm underline" x-on:click="render()">Coba lagi</button>
    </div>
    @endif
</x-dynamic-component>