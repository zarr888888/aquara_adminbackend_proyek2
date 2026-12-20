(() => {
    'use strict';

    const panel = document.querySelector('#gombyang');
    if (!panel) return;

    const text = panel.querySelector('#dialog-text');
    const count = panel.querySelector('#dialog-count');
    const next = panel.querySelector('#next-dialog');
    const voice = panel.querySelector('#voice');
    const volume = panel.querySelector('#voice-volume');
    const status = panel.querySelector('#voice-status');
    const motion = panel.querySelector('#motion');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const audio = panel.querySelector('#gombyang-audio');
    const clips = [audio.dataset.first, audio.dataset.second, audio.dataset.third];
    const lines = [
        text.textContent.trim(),
        'SAMUDERA membantu masyarakat menemukan layanan perikanan dan kelautan: dari pasar produk dan informasi cuaca sampai analisis usaha, Dr. Fisho AI, dan SOS Bahari.',
        'Admin Dinas menangani layanan dan laporan. Super Admin mengelola akses dan sistem. Pilih Masuk ke Admin SAMUDERA, lalu gunakan akun admin Anda.',
    ];
    let index = 0;
    let playback = 0;
    let requested = false;

    function stopVoice(message = '') {
        ++playback;
        requested = false;
        audio.pause();
        if (audio.readyState > 0) audio.currentTime = 0;
        voice.textContent = 'Dengarkan suara';
        status.textContent = message;
        panel.classList.remove('is-speaking');
    }

    function updateVolume() {
        audio.volume = Number(volume.value) / 100;
        audio.muted = audio.volume === 0;
        if (panel.classList.contains('is-speaking')) {
            status.textContent = audio.muted ? 'Volume suara Gombyang sedang nol.' : 'Suara Gombyang sedang diputar.';
        }
    }

    const voiceError = 'Suara tidak dapat diputar. Klik Dengarkan suara untuk mencoba lagi.';
    volume.addEventListener('input', updateVolume);

    next.addEventListener('click', () => {
        stopVoice();
        index = (index + 1) % lines.length;
        text.textContent = lines[index];
        count.textContent = `0${index + 1} / 0${lines.length}`;
        next.textContent = index === lines.length - 1 ? 'Ulangi ↻' : 'Lanjut →';
    });

    voice.addEventListener('click', async () => {
        if (requested) {
            stopVoice();
            return;
        }

        const attempt = ++playback;
        requested = true;
        status.textContent = 'Memuat suara Gombyang…';
        voice.textContent = 'Batalkan suara';
        if (audio.error || audio.src !== clips[index]) audio.src = clips[index];
        updateVolume();
        try {
            await audio.play();
            if (attempt !== playback) return;
            voice.textContent = 'Hentikan suara';
            panel.classList.add('is-speaking');
            updateVolume();
        } catch {
            if (attempt !== playback) return;
            stopVoice(voiceError);
        }
    });
    audio.addEventListener('error', () => { if (requested && audio.error) stopVoice(voiceError); });
    audio.addEventListener('ended', () => { if (audio.ended) stopVoice(); });
    window.addEventListener('pagehide', () => stopVoice());

    motion.hidden = reduced.matches;
    reduced.addEventListener('change', event => { motion.hidden = event.matches; });
    motion.addEventListener('click', () => {
        const paused = panel.classList.toggle('is-paused');
        motion.setAttribute('aria-pressed', String(paused));
        motion.textContent = paused ? 'Lanjutkan animasi' : 'Jeda animasi';
    });
    panel.classList.add('motion-ready');
    count.hidden = false;
    panel.querySelector('#dialog-controls').hidden = false;
})();