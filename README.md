<h1 align="center">Jobtracker Website</h1>

<p align="center">
  <i>Memantau, merapikan, dan memudahkan proses lamaran kerjamu.</i>
</p>

<p align="center">
  <img src="docs/image/poster-saka.gif" alt="Poster animasi SAKA" width="100%">
</p>

## 1. Tentang

**SAKA (Saya Akan Kerja)** adalah asisten pengelola lamaran kerja yang bikin proses melamar jadi lebih rapi dan gampang dipantau. Cukup upload poster atau screenshot loker, lalu SAKA otomatis membaca dan menyimpan informasinya ke papan Kanban pribadimu, jadi kamu gak perlu input satu-satu lagi. Biar SAKA yang rapikan, kamu tinggal fokus melamar.

## 2. UI/UX & Design System

- Rancangan tampilan aplikasi didokumentasikan di folder [`docs/mockup`](https://github.com/Sparklight15/jobtracker/blob/main/docs/mockup).
- Design tools: Claude Design

### 2.1 Rancangan Halaman

| No | Nama Halaman | Deskripsi |
| :-: | :-- | :-- |
| 1 | Login | Halaman masuk bagi pengguna untuk mengakses akun SAKA dengan autentikasi email dan password serta fitur lihat password. |
| 2 | Register | Halaman pendaftaran akun baru bagi pencari kerja menggunakan email, password, dan konfirmasi password. |
| 3 | Reset Password | Halaman untuk mengatur ulang password baru dengan memasukkan token dan konfirmasi password baru. |
| 4 | Forgot Password | Halaman permintaan tautan pemulihan sandi yang dikirimkan via email jika pengguna lupa password. |
| 5 | Beranda | Halaman utama / dashboard ringkasan statistik lamaran, grafik tren, response rate, dan deadline terdekat. |
| 6 | Data Master | Halaman pengelolaan lowongan yang terbagi menjadi tiga tab: **Data** (tabel lengkap seluruh lowongan dengan pencarian, filter lanjutan, dan pagination gaya spreadsheet), **Opsi** (mengelola daftar pilihan seperti industri, sistem kerja, tipe kontrak, lokasi, status, dan prioritas), serta **Kanban** (papan interaktif untuk memantau tahapan lamaran dari belum dilamar hingga diterima/ditolak). |
| 7 | Profile | Halaman pengaturan akun pengguna untuk mengubah foto profil, username, email, serta preferensi bahasa dan tema. |
| 8 | Sidebar | Komponen navigasi samping permanen (makro dan mikro) untuk akses cepat ke Dashboard dan Data Master, kartu aksi cepat, dan tombol keluar. |

### 2.2 Color Palette

<img src="docs/image/Color%20Pallete.png" alt="Color Palette SAKA" width="100%">

### 2.3 Typography

<img src="docs/image/Typography.png" alt="Typography SAKA" width="100%">

### 2.4 UI Kit

<img src="docs/image/UI%20Kit.png" alt="UI Kit SAKA" width="100%">

## 3. Frontend Architecture

### 3.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | Tailwind CSS | v4.3.4 | Kerangka kerja CSS utility-first untuk styling antarmuka responsif |
| 2 | JavaScript (ES6+) | - | Logika interaktif frontend, chart dinamis, manipulasi DOM, dan sistem PJAX |
| 3 | Vite | v8.3.5 | Build tool dan asset bundler modern untuk kompilasi CSS & JS |
| 4 | Google Fonts | - | Penyedia font kustom (*Poppins, Caveat, Instrument Serif*) untuk desain UI/UX |

## 4. Server-Side & Logic

### 4.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | PHP | (isi versi) | Bahasa pemrograman sisi server |
| 2 | Laravel | (isi versi) | Framework backend dengan pola MVC dan Service/Action |
| 3 | Blade | - | Template engine untuk halaman yang dirender di server |
| 4 | Laravel Breeze | (isi versi) | Autentikasi berbasis session (login, daftar, dan reset password) |
| 5 | Laravel Queue | - | Antrean tugas latar belakang untuk pengiriman email dan pemrosesan ML |

## 5. Database & Data Modeling

### 5.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | MySQL | 8.0.30 | Sistem basis data relasional untuk menyimpan data pengguna dan lamaran |
| 2 | Eloquent ORM | - | Pemetaan tabel ke model dan pengelolaan relasi data |
| 3 | Laragon & HeidiSQL | - | Lingkungan pengembangan lokal dan pengelola database |

### 5.2 Entitas

| No | Entitas | Deskripsi |
| :-: | :-- | :-- |
| 1 | Pengguna | Akun pencari kerja beserta preferensi bahasa dan tema |
| 2 | Lowongan | Catatan lowongan yang dilamar atau dipantau |
| 3 | Status | Tahapan proses lamaran yang bisa disesuaikan tiap pengguna |
| 4 | Opsi | Daftar pilihan (industri, sumber, lokasi, dll.) yang bisa dikelola sendiri |
| 5 | Riwayat Status | Jejak perubahan status tiap lowongan untuk menghitung statistik |

### 5.3 Prinsip Pemodelan Data

- Data setiap pengguna terpisah dan hanya bisa diakses oleh pemiliknya.
- Status dan opsi bersifat dinamis, sehingga dashboard otomatis mengikuti pilihan pengguna.
- Perubahan status direkam sebagai riwayat untuk menghasilkan metrik seperti response rate dan interview rate.
- Data yang sudah dipakai tidak dihapus permanen, melainkan diarsipkan agar statistik lama tetap utuh.

## 6. Machine Learning Integration

### 6.1 Alur Kerja

| No | Tahap | Deskripsi |
| :-: | :-- | :-- |
| | | |

### 6.2 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| | | | |

## 7. Penutup

Jobtracker dibuat untuk membantu pencari kerja mengelola lamaran dengan lebih tenang dan terarah. Masukan dan saran sangat diterima untuk pengembangan SAKA ke depannya.
