<?php

namespace App\Support;

class GombyangGuide
{
    // Public app guidance only. Confirm both the Flutter path and its actual
    // behaviour before adding an entry; never copy capabilities from a roadmap.
    private const ENTRIES = [
        'features' => ['topic' => 'Daftar fitur SAMUDERA atau menu yang tersedia secara umum', 'answer' => 'Di Beranda, buka Semua Layanan untuk melihat menu SAMUDERA. Beberapa fitur yang bisa Anda gunakan: Cuaca Maritim, Daftar TPI, Konsultasi, Info Dinas, Berita, Pasar Produk, Analisa Usaha, dan SOS Bahari. Sebagian menu memerlukan login.'],
        'help' => ['topic' => 'Kemampuan Gombyang atau jenis pertanyaan yang bisa dijawab', 'answer' => 'Saya bisa memandu Anda menemukan dan memakai menu SAMUDERA, misalnya cek prakiraan cuaca, mencari TPI, atau membuka WhatsApp Penyuluh. Saya juga bisa memandu penggunaan SOS Bahari, tetapi chat ini tidak mengirim laporan atau menghubungi petugas.'],
        'weather' => ['topic' => 'Cuaca Maritim, prakiraan BMKG, termasuk pertanyaan tinggi ombak saat ini atau cara melihat gelombang di Karangsong/Eretan', 'answer' => 'Buka Beranda > Semua Layanan > Cuaca untuk masuk ke Cuaca Maritim. Pilih Karangsong atau Eretan, lalu lihat Gelombang dan waktu prakiraan BMKG jika datanya tersedia. Ini prakiraan, bukan pengukuran langsung; chat tidak memberikan angka ombak saat ini.'],
        'tpi' => ['topic' => 'Daftar atau peta Tempat Pelelangan Ikan (TPI), lokasi TPI', 'answer' => 'Buka Beranda > Semua Layanan > Daftar TPI. Lihat nama dan lokasi di Daftar, atau pilih Peta untuk melihat titik yang terverifikasi. TPI tanpa titik terverifikasi hanya tampil di daftar.'],
        'consultation' => ['topic' => 'Konsultasi perikanan dengan orang Dinas, menghubungi penyuluh, chat Dinas, atau membuka WhatsApp Penyuluh', 'answer' => 'Buka Beranda > Semua Layanan > Konsultasi, lalu ketuk WhatsApp Penyuluh. Jika WhatsApp terbuka, periksa dan kirim sendiri pesannya. Gombyang tidak meneruskan chat ke Dinas atau menjamin waktu balasan.'],
        'department' => ['topic' => 'Halaman Info Dinas, informasi dan situs Dinas Perikanan Indramayu; bukan cara menghubungi penyuluh', 'answer' => 'Buka Beranda > Semua Layanan > Info Dinas. Pilih informasi yang ingin dibaca atau gunakan Akses Cepat Website untuk membuka situs Dinas. Situs dibuka di luar aplikasi; halaman ini bukan kanal chat Dinas.'],
        'news' => ['topic' => 'Menu Berita, artikel, Info Diskanla atau tab Kementerian & Umum', 'answer' => 'Buka Beranda > Semua Layanan > Berita. Pilih Info Diskanla atau Kementerian & Umum, lalu ketuk judul yang ingin dibaca. Tautan berita dari luar aplikasi dibuka di situs sumber.'],
        'market' => ['topic' => 'Pasar Produk, melihat daftar produk perikanan atau mencari produk yang dijual', 'answer' => 'Buka Beranda > Semua Layanan > Pasar Produk, lalu pilih produk untuk melihat harga, stok, dan informasi penjual yang tercantum. Harga atau stok dapat berubah; chat ini tidak membuat pesanan.'],
        'analysis' => ['topic' => 'Kalkulator Analisa Usaha budidaya, estimasi modal, panen atau keuntungan', 'answer' => 'Buka Beranda > Semua Layanan > Analisa Usaha. Pilih jenis ikan, isi luas kolam, jumlah dan harga bibit, serta biaya lain jika ada, lalu ketuk HITUNG ANALISA. Hasilnya estimasi berdasarkan isian dan parameter jenis ikan, bukan jaminan keuntungan.'],
        'sos' => ['topic' => 'Cara melapor kejadian darurat bahari atau memakai SOS Bahari, termasuk permintaan bantuan darurat lewat chat', 'answer' => 'Saya bisa memandu, tetapi chat tidak mengirim laporan atau menghubungi petugas. Untuk membuat laporan, buka SOS Bahari / Lapor Darurat di Beranda, isi detail kejadian, lokasi dan foto sesuai petunjuk, lalu ketuk Kirim laporan. Jika perlu pertolongan segera, hubungi layanan darurat yang berwenang; jangan menunggu balasan chat.'],
    ];

    private const OUTCOMES = [
        'ambiguous' => 'Bisa jelaskan fitur atau langkah yang Anda maksud? Misalnya cara cek ombak, mencari TPI, atau menghubungi penyuluh.',
        'out_of_scope' => 'Saya hanya bisa memandu penggunaan fitur SAMUDERA. Sebutkan menu aplikasi yang ingin Anda gunakan.',
        'not_covered' => 'Saya belum punya panduan terverifikasi untuk fitur atau permintaan itu. Untuk melihat menu yang tersedia, buka Beranda > Semua Layanan.',
    ];

    public static function topics(): string
    {
        $lines = [];
        foreach (self::ENTRIES as $id => $entry) {
            $lines[] = "$id: {$entry['topic']}";
        }

        return implode("\n", $lines);
    }

    public static function answer(string $id): ?string
    {
        return self::ENTRIES[$id]['answer'] ?? self::OUTCOMES[$id] ?? null;
    }
}
