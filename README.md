<h1 align="center">Jobtracker Website</h1>

<p align="center">
  <i>Memantau, merapikan, dan memudahkan proses lamaran kerjamu.</i>
</p>

## 1. Tentang

**SAKA (Saya Akan Kerja)** adalah asisten pengelola lamaran kerja yang bikin proses melamar jadi lebih rapi dan gampang dipantau. Cukup upload poster atau screenshot loker, lalu SAKA otomatis membaca dan menyimpan informasinya ke papan Kanban pribadimu, jadi kamu gak perlu input satu-satu lagi. Biar SAKA yang rapikan, kamu tinggal fokus melamar.

## 2. UI/UX & Design System

- Rancangan tampilan aplikasi didokumentasikan di folder [`mockup`](https://github.com/Sparklight15/jobtracker/blob/main/docs/mockup).
- Design tools: Claude Design

### 2.1 Rancangan Halaman

| No | Nama Halaman | Deskripsi |
| :-: | :-- | :-- |
| 1 | Login | Masuk ke akun dengan email dan password |
| 2 | Register | Membuat akun baru |
| 3 | Forgot Password | Meminta tautan untuk mengatur ulang password |
| 4 | Reset Password | Membuat password baru |
| 5 | Beranda | Ringkasan statistik dan aktivitas lamaran |
| 6 | Data Master | Mengelola data perusahaan dan posisi |
| 7 | Kanban | Papan lamaran berdasarkan status |
| 8 | Profile | Mengelola data akun dan preferensi |

### 2.2 Color Palette

<img src="docs/color-palette.svg" alt="Color Palette SAKA" width="100%">

### 2.3 Design System

<img src="docs/design-system.png" alt="Design System SAKA" width="100%">

### 2.4 UI Kit

<img src="docs/ui-kit.png" alt="UI Kit SAKA" width="100%">

## 3. Frontend Architecture

### 3.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | React | 18.3 | Library utama untuk membangun antarmuka |
| 2 | Vite | 5.4 | Build tool dan development server |
| 3 | Tailwind CSS | 3.4 | Styling berbasis utility class |
| 4 | React Router | 6.26 | Navigasi antar halaman |
| 5 | Axios | 1.7 | Komunikasi dengan API backend |
| 6 | Zustand | 4.5 | Manajemen state global |
| 7 | dnd-kit | 6.1 | Drag and drop pada papan Kanban |

## 4. Server-Side & Logic

### 4.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | Node.js | 20 | Runtime server |
| 2 | Express | 4.19 | Framework REST API |
| 3 | JSON Web Token | 9.0 | Autentikasi dan otorisasi pengguna |
| 4 | bcrypt | 5.1 | Enkripsi password |
| 5 | Multer | 1.4 | Penanganan upload poster dan screenshot loker |
| 6 | Zod | 3.23 | Validasi data request |

## 5. Database & Data Modeling

### 5.1 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | PostgreSQL | 16 | Database utama |
| 2 | Prisma | 5.18 | ORM dan manajemen skema |

### 5.2 Entitas

| No | Tabel | Deskripsi |
| :-: | :-- | :-- |
| 1 | users | Data akun pengguna |
| 2 | companies | Data perusahaan |
| 3 | positions | Data posisi yang dilamar |
| 4 | applications | Data lamaran beserta status Kanban |
| 5 | uploads | Riwayat poster dan screenshot loker |

## 6. Machine Learning Integration

### 6.1 Alur Kerja

| No | Tahap | Deskripsi |
| :-: | :-- | :-- |
| 1 | Upload | Pengguna mengunggah poster atau screenshot loker |
| 2 | Ekstraksi Teks | Teks pada gambar dibaca dengan OCR |
| 3 | Pengambilan Informasi | Posisi, perusahaan, lokasi, dan deadline diambil dari teks |
| 4 | Penyimpanan | Hasil disimpan sebagai kartu baru di papan Kanban |

### 6.2 Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | Tesseract OCR | 5.3 | Membaca teks dari gambar |
| 2 | Claude API | - | Mengekstrak informasi terstruktur dari teks loker |

## 7. Penutup

Jobtracker dibuat untuk membantu pencari kerja mengelola lamaran dengan lebih tenang dan terarah. Masukan dan saran sangat diterima untuk pengembangan SAKA ke depannya.
