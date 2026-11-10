<h1 align="center">Jobtracker Website</h1>

<p align="center">
  <i>Memantau, merapikan, dan memudahkan proses lamaran kerjamu.</i>
</p>

## Tentang

**SAKA (Saya Akan Kerja)** adalah asisten pengelola lamaran kerja yang bikin proses melamar jadi lebih rapi dan gampang dipantau. Cukup upload poster atau screenshot loker, lalu SAKA otomatis membaca dan menyimpan informasinya ke papan Kanban pribadimu, jadi kamu gak perlu input satu-satu lagi. Biar SAKA yang rapikan, kamu tinggal fokus melamar.

## UI/UX & Design System

- Rancangan tampilan aplikasi didokumentasikan di folder [`mockup`](https://github.com/Sparklight15/jobtracker/blob/main/docs/mockup).
- Design tools: Claude Design

### Rancangan Halaman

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

### Color Palette

<img src="docs/color-palette.svg" alt="Color Palette SAKA" width="100%">

### Design System

<img src="docs/design-system.png" alt="Design System SAKA" width="100%">

### UI Kit

<img src="docs/ui-kit.png" alt="UI Kit SAKA" width="100%">

## Frontend Architecture

### Tech Stack

| No | Nama | Versi | Fungsi |
| :-: | :-- | :-: | :-- |
| 1 | React | 18.3 | Library utama untuk membangun antarmuka |
| 2 | Vite | 5.4 | Build tool dan development server |
| 3 | Tailwind CSS | 3.4 | Styling berbasis utility class |
| 4 | React Router | 6.26 | Navigasi antar halaman |
| 5 | Axios | 1.7 | Komunikasi dengan API backend |
| 6 | Zustand | 4.5 | Manajemen state global |
| 7 | dnd-kit | 6.1 | Drag and drop pada papan Kanban |
