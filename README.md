<div align="center">

<img src="public/assets/icons/icon-192.png" alt="Logo Brukt" width="110" />

# Brukt

**Marketplace Hibah & Tukar Barang Lokal Berbasis Progressive Web App (PWA)**

*Perpanjang usia barang layak pakai, kurangi limbah, dan saling membantu di sekitar Anda.*

<p>
  <img src="https://img.shields.io/badge/PHP-8.x-777BB4?style=for-the-badge&logo=php&logoColor=white" alt="PHP 8.x" />
  <img src="https://img.shields.io/badge/CodeIgniter-4-EF4223?style=for-the-badge&logo=codeigniter&logoColor=white" alt="CodeIgniter 4" />
  <img src="https://img.shields.io/badge/Bootstrap-5.3-7952B3?style=for-the-badge&logo=bootstrap&logoColor=white" alt="Bootstrap 5.3" />
  <img src="https://img.shields.io/badge/PWA-Installable-198754?style=for-the-badge&logo=pwa&logoColor=white" alt="PWA Ready" />
  <img src="https://img.shields.io/badge/Database-MySQL%20%7C%20SQLite-4479A1?style=for-the-badge&logo=mysql&logoColor=white" alt="Database" />
</p>

<p>
  <a href="#tentang-proyek">Tentang</a> •
  <a href="#fitur-utama">Fitur</a> •
  <a href="#tangkapan-layar">Tangkapan Layar</a> •
  <a href="#tech-stack">Tech Stack</a> •
  <a href="#keamanan--arsitektur-pwa">Keamanan & PWA</a> •
  <a href="#panduan-instalasi-lokal">Instalasi</a> •
  <a href="#tantangan-teknis--solusi">Pembelajaran</a>
</p>

<!-- Ganti tautan di bawah saat aplikasi sudah di-deploy ke domain publik -->
<!-- <p><a href="https://demo-brukt.domainanda.com"><strong>🌐 Live Demo</strong></a> • <a href="#tangkapan-layar"><strong>📸 Lihat Preview</strong></a></p> -->

</div>

---

## Tentang Proyek

**Brukt** adalah aplikasi web marketplace untuk **hibah dan tukar barang layak pakai** di tingkat lokal. Proyek ini dibangun untuk menghadirkan alur interaksi yang utuh—mulai dari penemuan barang, obrolan langsung antar pengguna, penyelesaian transaksi, sistem rating, hingga panel administrasi untuk menjaga kualitas dan keamanan komunitas.

Selain berjalan mulus di desktop, Brukt dioptimalkan sebagai **Progressive Web App (PWA)** sehingga dapat dipasang langsung ke layar utama perangkat Android maupun desktop serta menerima **Web Push Notification** secara real-time.

---

## Fitur Utama

### Pengalaman Pengguna
- **Katalog Barang** — Jelajahi daftar barang hibah dan tukar barang layak pakai di sekitar Anda.
- **Alur Transaksi** — Proses pengajuan dan pelacakan aktivitas transaksi yang terstruktur.
- **Obrolan Langsung (Chat)** — Komunikasi langsung antar pengguna untuk koordinasi serah terima barang.
- **Sistem Rating** — Penilaian pascatransaksi guna membangun kepercayaan antar anggota komunitas.
- **Pengalaman Mobile-First & PWA** — Tampilan responsif berbasis Bootstrap 5.3, mode *standalone*, serta dukungan notifikasi *push* via Service Worker.

### Panel Admin & Moderasi
- **Dashboard Admin** — Ringkasan aktivitas utama platform dalam satu panel terpusat.
- **Manajemen Laporan** — Tinjau dan tindak lanjuti laporan pelanggaran dari pengguna.
- **Moderasi Barang** — Pengawasan dan pengelolaan listing barang yang tampil di katalog.
- **Manajemen Pengguna** — Pengaturan peran (*role*) dan status aktif/nonaktif akun (`is_active`).
- **Pemantauan Transaksi** — Tinjauan riwayat dan status transaksi yang berjalan di sistem.

---

## Tangkapan Layar

> *Ganti path gambar di bawah dengan tangkapan layar asli proyek Anda (misalnya disimpan di folder `docs/screenshots/`).*

| Beranda / Katalog (Desktop) | Tampilan Mobile / PWA Terinstal |
| :---: | :---: |
| <img src="docs/screenshots/beranda-desktop.png" alt="Beranda Desktop Brukt" width="100%" /> | <img src="docs/screenshots/mobile-pwa.png" alt="Tampilan Mobile PWA Brukt" width="55%" /> |

| Obrolan & Transaksi | Panel Admin Dashboard |
| :---: | :---: |
| <img src="docs/screenshots/chat-transaksi.png" alt="Obrolan dan Transaksi" width="100%" /> | <img src="docs/screenshots/admin-dashboard.png" alt="Dashboard Admin Brukt" width="100%" /> |

---

## Tech Stack

| Layer | Teknologi | Peran |
| :--- | :--- | :--- |
| **Bahasa** | PHP 8.x | Logika sisi server |
| **Framework Backend** | CodeIgniter 4 | Arsitektur MVC, routing, filter, dan keamanan |
| **Frontend & UI** | Bootstrap 5.3, HTML5, CSS3, JavaScript | Antarmuka responsif dan interaksi klien |
| **Database** | SQLite / MySQL | Penyimpanan data pengguna, barang, transaksi, obrolan, laporan, dan rating |
| **Kapabilitas PWA** | Web App Manifest, Service Worker, Web Push API | Instalasi aplikasi (WebAPK / Desktop) dan notifikasi latar belakang |
| **Pengujian HTTPS Lokal** | Cloudflare Tunnel (`cloudflared`) | Akses HTTPS sementara untuk uji instalasi PWA & push notification di perangkat mobile |

---

## Keamanan & Arsitektur PWA

### Kontrol Akses & Keamanan Akun
- **Proteksi Rute Admin (`AdminFilter`)** — Memisahkan hak akses area moderasi agar hanya dapat diakses oleh akun berhak.
- **Validasi Status Akun (`AuthController`)** — Akun yang dinonaktifkan oleh admin (`is_active = 0`) otomatis ditolak saat mencoba masuk, disertai sinkronisasi peran (*role*) pada sesi pengguna.
- **Moderasi Terintegrasi (`AdminController`)** — Pengelolaan laporan, barang, dan akun berada dalam kendali satu modul admin yang terproteksi.

### Standar PWA & Web Push Notification
- **Kompatibilitas Instalasi Android (WebAPK)** — Menggunakan ikon raster PNG asli berdimensi `192×192`, `512×512`, dan `512×512` (*maskable*) secara terpisah di `manifest.json`, disertai ikon SVG dan konfigurasi `display: standalone`.
- **Service Worker (`sw.js`)** — Mengatur siklus hidup (`install` dengan `skipWaiting()`, `activate` dengan `clients.claim()`), penanganan event `push` dengan ikon PNG yang ramah Android, serta `notificationclick` yang memfokuskan atau membuka halaman `/aktivitas` secara otomatis.
- **Tema & Identitas Konsisten** — Konfigurasi `theme_color` (`#198754`), `background_color` (`#f8fafc`), serta dukungan ikon layar utama iOS (`apple-touch-icon`).

---

## Struktur Direktori Ringkas

```text
brukt/
├── app/
│   ├── Controllers/
│   │   ├── AdminController.php     # Logika panel admin & moderasi
│   │   └── AuthController.php      # Autentikasi, sinkronisasi role & cek is_active
│   ├── Filters/
│   │   └── AdminFilter.php         # Proteksi akses halaman admin
│   └── Views/
│       └── layouts/
│           └── main.php            # Layout utama & referensi PWA/ikon
├── public/
│   ├── assets/
│   │   └── icons/
│   │       ├── brukt-icon.svg      # Ikon vektor sumber
│   │       ├── icon-192.png        # Ikon PWA 192×192 (any)
│   │       ├── icon-512.png        # Ikon PWA 512×512 (any)
│   │       └── icon-512-maskable.png # Ikon PWA 512×512 (maskable)
│   ├── manifest.json               # Konfigurasi Web App Manifest
│   └── sw.js                       # Service Worker & handler Web Push
└── .env                            # Konfigurasi app.baseURL & database (lokal)
```

---

## Panduan Instalasi Lokal

### Prasyarat
- **PHP 8.x** (dengan ekstensi standar CodeIgniter 4 seperti `intl`, `mbstring`, `json`, dan driver database `pdo_mysql`/`sqlite3`)
- **Composer**
- **SQLite** atau **MySQL**
- *(Opsional)* **Cloudflare Tunnel (`cloudflared`)** untuk uji instalasi PWA di perangkat HP

### Langkah Menjalankan Aplikasi

1. **Clone repositori**
   ```bash
   git clone [https://github.com/](https://github.com/)<username>/brukt.git
   cd brukt
   ```

2. **Install dependensi PHP**
   ```bash
   composer install
   ```

3. **Siapkan file environment (`.env`)**
   Salin file `env` menjadi `.env`, lalu sesuaikan konfigurasi URL dan koneksi database:
   ```env
   app.baseURL = 'http://localhost:8080/'

   # Sesuaikan driver & kredensial database lokal Anda (MySQL atau SQLite)
   ```

4. **Siapkan database**
   Buat database lokal lalu jalankan migrasi (atau impor skema database proyek sesuai konfigurasi repositori Anda):
   ```bash
   php spark migrate
   ```

5. **Jalankan server pengembangan**
   ```bash
   php spark serve
   ```
   Buka `http://localhost:8080/` di browser.

### Menguji Instalasi PWA & Push Notification di HP (via HTTPS Tunnel)

Browser mobile mewajibkan **HTTPS** untuk instalasi PWA dan Web Push Notification. Untuk pengujian cepat dari lokal:

1. Di terminal pertama, jalankan Cloudflare Tunnel:
   ```bash
   cloudflared tunnel --url http://localhost:8080
   ```
2. Salin URL publik `https://...trycloudflare.com` yang muncul, lalu perbarui `.env`:
   ```env
   app.baseURL = '[https://nama-tunnel-anda.trycloudflare.com/](https://nama-tunnel-anda.trycloudflare.com/)'
   ```
3. Jalankan `php spark serve` di terminal kedua, lalu buka URL `https://...trycloudflare.com` tersebut langsung di browser HP dan pilih **Instal aplikasi / Tambahkan ke layar utama**.

> **Catatan:** Kembalikan `app.baseURL` ke `'http://localhost:8080/'` setelah selesai pengujian tunnel.

---

## Tantangan Teknis & Solusi

Beberapa kendala nyata selama pengembangan yang berhasil diselesaikan:

- **Instalasi PWA lolos di Desktop namun gagal di Android (*"This app cannot be installed"*)**
  - *Akar masalah:* `manifest.json` awalnya hanya menyediakan ikon berformat SVG (`any maskable`), sementara generator WebAPK pada Chrome Android mewajibkan ikon raster PNG dengan dimensi spesifik.
  - *Solusi:* Mengonversi aset vektor menjadi `icon-192.png`, `icon-512.png`, dan `icon-512-maskable.png`, memisahkan deklarasi `"purpose"` menjadi `"any"` dan `"maskable"`, serta memperbarui path ikon/badge pada `sw.js` agar notifikasi tampil konsisten di Android.
- **Konflik *origin* `manifest` & Service Worker saat pengujian HTTPS tunnel**
  - *Akar masalah:* Ketidaksesuaian antara `app.baseURL` di `.env` dan alamat browser menyebabkan browser memblokir pendaftaran Service Worker dan menonaktifkan opsi instalasi.
  - *Solusi:* Menyelaraskan `app.baseURL` dengan URL tunnel sebelum menjalankan server serta memastikan aset PWA (`manifest.json`, `sw.js`, dan ikon) dapat diakses langsung (`200 OK`) tanpa redirect autentikasi.

---

## Rencana Pengembangan Selanjutnya

- [ ] Deployment ke server produksi dengan domain & sertifikat SSL permanen.
- [ ] Pemfilteran katalog berdasarkan lokasi atau jarak pengguna.
- [ ] Strategi *caching* aset statis di Service Worker untuk pengalaman *offline* yang lebih baik.

---

## Lisensi

Proyek ini dibuat untuk keperluan pembelajaran dan portofolio. *(Tambahkan lisensi pilihan Anda, misalnya MIT License, di file `LICENSE`.)*

## Kontak

Dibuat oleh **Nama Anda**

- GitHub: [@username](https://github.com/username)
- LinkedIn: [Profil LinkedIn Anda](https://linkedin.com/in/username)
- Email: emailanda@contoh.com