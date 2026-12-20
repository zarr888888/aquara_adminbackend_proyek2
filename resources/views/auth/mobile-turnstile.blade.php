<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Verifikasi keamanan</title>
    <style nonce="{{ $nonce }}">
        :root { color-scheme: light dark; font: 1rem system-ui, sans-serif; }
        body { margin: 12px; }
    </style>
</head>
<body>
    <div id="challenge" data-key="{{ $siteKey }}" data-action="{{ $action }}"></div>
    <p id="status" role="status">Memuat verifikasi keamanan…</p>
    <script nonce="{{ $nonce }}">
        const nonce = document.currentScript.nonce;
        const status = document.getElementById('status');
        const challenge = document.getElementById('challenge');
        let token = null;
        const clear = (message) => { token = null; status.textContent = message; };
        const failed = () => clear('Verifikasi tidak dapat dimuat. Pilih Coba lagi di aplikasi.');
        const expiry = () => clear('Verifikasi kedaluwarsa. Pilih Coba lagi di aplikasi.');
        window.samuderaCaptchaReady = () => typeof token === 'string' && token.length > 0;
        window.samuderaTakeCaptcha = () => {
            if (!token) return '';
            const value = token;
            clear('Verifikasi selesai.');
            return value;
        };
        const script = document.createElement('script');
        script.nonce = nonce;
        script.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
        const timeout = setTimeout(failed, 15000);
        script.onerror = failed;
        script.onload = () => {
            clearTimeout(timeout);
            try {
                window.turnstile.render(challenge, {
                    sitekey: challenge.dataset.key, action: challenge.dataset.action,
                    size: 'flexible', language: 'id', retry: 'never', 'refresh-expired': 'never',
                    'response-field': false, 'error-callback': failed, 'unsupported-callback': failed,
                    'expired-callback': expiry, 'timeout-callback': expiry,
                    callback: (value) => { token = value; status.textContent = 'Verifikasi selesai. Pilih Lanjutkan di aplikasi.'; },
                });
                status.textContent = 'Selesaikan pemeriksaan keamanan.';
            } catch (_) { failed(); }
        };
        document.head.append(script);
    </script>
</body>
</html>