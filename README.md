# My Daily Jurnal

Aplikasi web jurnal harian pribadi berbasis **PHP Native**, **MySQL/MariaDB**, dan **Bootstrap 5.3** dengan integrasi **AI (Gemini REST API)** di panel admin untuk **moderasi kelayakan gambar** dan **auto-tagging**.

- **Nama:** In Sola Scriptura
- **NIM:** A11.2025.16563
- **Mata Kuliah:** Pemrograman Berbasis Web

## Fitur Utama

### Halaman Publik (`index.php`)

- Halaman profil, kartu jurnal, jadwal kuliah & kegiatan, serta galeri statis berbasis PHP dengan mode gelap/terang, jam real-time, dan tombol _back to top_.

### Panel Admin (`admin.php`)

- **Autentikasi aman:** Login/logout berbasis session PHP dengan `password_hash()` / `password_verify()` dan `session_regenerate_id(true)`.
- **CRUD Article & Gallery:** Tambah, edit, hapus, pencarian AJAX (`article_search.php`, `gallery_search.php`), serta filter status moderasi pada galeri.
- **Moderasi Gambar & Auto-Tagging AI (`ai/ai_helper.php`):** Setiap gambar yang diunggah otomatis dikirim lewat cURL ke Gemini untuk diklasifikasikan (`aman`, `konten_dewasa`, `kekerasan`, `benda_berbahaya`), diberi skor keyakinan, keputusan (`terbit`, `review_manual`, `tolak`), catatan singkat, dan saran tag otomatis.
- **Ketahanan & Fallback Manual:** Bila AI dimatikan, _timeout_, terkena error HTTP (mis. `503`/`429`), atau membalas JSON tidak valid, unggahan tetap tersimpan dengan status **`review_manual`**. Admin dapat mengedit status, catatan, maupun tag secara manual tanpa memanggil ulang AI.
- **Cek Ulang AI:** Tombol pemeriksaan ulang per item melalui endpoint JSON (`ai/recheck_article.php` dan `ai/recheck_gallery.php`).
- **Log AI (`ai_logs.php`):** Mencatat riwayat panggilan AI (sukses maupun gagal, kode HTTP, dan pesan error) lengkap dengan ringkasan dan filter.

## Stack Teknologi

- PHP 8.2.12 (ekstensi `mysqli`, `curl`)
- MariaDB 10.4.32 / MySQL
- Bootstrap 5.3.8 & Bootstrap Icons 1.13.2
- jQuery 3.7.1 (AJAX admin)
- Gemini REST API — model `gemini-3.1-flash-lite`

## Struktur Singkat Folder

```text
├── ai/
│   ├── ai_helper.php          # Fungsi cURL Gemini, validasi JSON, & ai_log()
│   ├── recheck_article.php    # Endpoint AJAX cek ulang AI artikel
│   └── recheck_gallery.php    # Endpoint AJAX cek ulang AI galeri
├── assets/
│   └── img/                   # Gambar aset & hasil upload (+ .htaccess)
├── config/
│   ├── koneksi.php            # Koneksi database mysqli
│   ├── ai_config.example.php  # Template konfigurasi AI (aman di-commit)
│   └── ai_config.php          # API key lokal (di-ignore Git)
├── helpers/
│   └── upload_foto.php        # Validasi ekstensi, ukuran, MIME, & nama unik
├── pages/
│   ├── ai_logs.php            # Halaman pemantau log panggilan AI
│   ├── article.php            # CRUD Artikel
│   ├── article_search.php     # Endpoint AJAX pencarian artikel
│   ├── gallery.php            # CRUD Galeri
│   └── gallery_search.php     # Endpoint AJAX pencarian & filter galeri
├── admin.php                  # Routing panel admin
├── index.php                  # Halaman publik
├── login.php / logout.php     # Autentikasi admin
├── database.sql               # Skema & data awal database webdailyjournal
├── .gitignore
└── README.md
```

## Keamanan Dasar

- API key hanya disimpan di `config/ai_config.php` (masuk `.gitignore`) dan dikirim lewat header HTTP `x-goog-api-key` dari sisi server (PHP), bukan browser.
- Query database menggunakan _prepared statement_ dan output HTML di-escape dengan `htmlspecialchars()`.
- Endpoint pencarian AJAX, `ai_logs.php`, dan `ai/recheck_*.php` memverifikasi sesi login.
- Upload gambar divalidasi ekstensi, batas ukuran (sesuai `upload_foto.php`, mis. 500 KB), isi MIME asli (`getimagesize()`), nama file acak, dan dilindungi `assets/img/.htaccess`.

## Keterbatasan AI

- **Human-in-the-loop:** AI berperan sebagai alat bantu klasifikasi, bukan penentu tunggal.
- **Potensi salah tebak tag:** Pada uji coba foto pemandangan gunung, model sempat menyarankan tag lokasi spesifik (`gunung bromo`) yang belum tentu sesuai lokasi asli foto, sehingga koreksi tag manual tetap disediakan.
- **False positive / false negative:** Gambar aman bisa saja tertahan di `review_manual`, dan konten bermasalah tetap berpotensi lolos sehingga membutuhkan peninjauan admin.
- **Ketergantungan jaringan & kuota API:** Lonjakan trafik (`503`) atau batas kuota _free tier_ (`429`) akan dialihkan otomatis ke `review_manual` dan tercatat di `ai_logs`.

## Akun Demo & Instalasi

- Panduan pemasangan lokal lengkap tersedia di [`INSTALL.md`](INSTALL.md).
- Kredensial demo untuk pengujian _live_ tidak dipublikasikan di repositori terbuka demi keamanan dan perlindungan kuota API; kredensial dilampirkan pada catatan pengumpulan tugas.

## Alur Demo Singkat

1. Buka `index.php`, lalu klik **Login** dan masuk ke dashboard admin.
2. Tambah artikel atau foto galeri baru dengan gambar (kosongkan tag manual) untuk melihat hasil moderasi dan _auto-tagging_ AI.
3. Ubah status atau koreksi tag secara manual melalui modal **Edit**, lalu uji tombol **Cek Ulang AI**.
4. Buka menu **Log AI** untuk menunjukkan catatan panggilan sukses maupun kegagalan/mode nonaktif (`fallback` ke `review_manual`).
