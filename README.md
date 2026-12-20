# SAMUDERA Admin, Backend & Portal

**Pusat operasional dan layanan API untuk SAMUDERA, layanan publik perikanan dan kelautan di Indramayu.**

Laravel 12 · Filament 3 · Sanctum · PostgreSQL di produksi

[Portal SAMUDERA](https://samudera-diskanla.aquara.app/) · [Repositori Mobile](https://github.com/zarr888888/aquara_mobile_proyek2) · [Rilis Android 1.1.3](https://github.com/zarr888888/samudera-downloads/releases/tag/v1.1.3)

## Tiga bagian, tiga kebutuhan

| Bagian | Pengguna dan fungsi |
| --- | --- |
| **Portal publik** | Memperkenalkan SAMUDERA, menyediakan unduhan Android, dan menyediakan pintu masuk ke panel admin. Portal bukan aplikasi web warga. |
| **Panel administrasi** | Admin Dinas dan Super Admin menggunakan panel Filament untuk mengelola layanan sesuai peran dan hak akses masing-masing. |
| **REST API** | Melayani aplikasi Flutter, termasuk autentikasi akun, informasi publik, pasar, komunitas, notifikasi, dan pelaporan. |

Backend juga menjalankan pemrosesan Dr. Fisho melalui worker antrean terpisah. Di produksi, Turnstile melindungi alur autentikasi yang dikonfigurasi dan Fonnte menangani pengiriman OTP WhatsApp.

## Struktur kode

| Lokasi | Isi |
| --- | --- |
| `app/Filament/` | Resource, halaman, dan widget panel administrasi. |
| `app/Http/` | Controller, middleware, dan lapisan HTTP. |
| `app/Models/`, `app/Policies/` | Model data dan kebijakan otorisasi. |
| `routes/`, `config/` | Definisi rute dan konfigurasi aplikasi. |
| `database/` | Migrasi dan perangkat pengembangan basis data. |
| `resources/`, `public/` | Template dan aset yang ditampilkan melalui web. |
| `tests/` | Pengujian backend. |

## Pengembangan lokal

Siapkan PHP yang memenuhi batas versi di `composer.json`, Composer, dan basis data **khusus pengembangan**. Di root repositori backend, salin `.env.example` menjadi `.env` jika belum ada dan arahkan koneksi database hanya ke basis data pengembangan. Jangan menimpa `.env` yang sudah ada.

```sh
composer install
php artisan key:generate
php artisan config:clear
```

Setelah koneksi diverifikasi, jalankan migrasi dan server lokal:

```sh
php artisan migrate
php artisan serve
```

Jalankan `php artisan test` dengan lingkungan uji yang terisolasi dari produksi. Integrasi seperti OTP, Turnstile, dan Fisho perlu konfigurasi tersendiri untuk pengujian end-to-end; langkah lokal di atas tidak otomatis mengaktifkan layanan produksi.

## Rilis dan operasi

- Branch [`release/production-android-1.1.3`](https://github.com/zarr888888/aquara_adminbackend_proyek2/tree/release/production-android-1.1.3) menyimpan checkpoint sumber backend produksi yang mendampingi Android 1.1.3.
- Deployment produksi menggunakan Heroku dan PostgreSQL. Tautan unduhan Android di portal diatur melalui konfigurasi lingkungan, bukan nilai yang ditanam langsung di template.
- Jangan masukkan `.env`, dump database, token, kredensial integrasi, atau data warga ke repo publik. Gunakan jalur komunikasi privat yang disepakati tim untuk laporan keamanan atau data sensitif.
- Untuk integrasi klien, lihat [dokumentasi API di repositori Mobile](https://github.com/zarr888888/aquara_mobile_proyek2/blob/release/production-android-1.1.3/docs/API_DOCUMENTATION.md).