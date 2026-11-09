<div align="center">

<img src="docs/banner.svg" alt="SAKA (Saya Akan Kerja) - Jobtracker Website" width="100%" />

<h1>Jobtracker Website</h1>

<p><b>Memantau, merapikan, dan memudahkan proses lamaran kerjamu.</b></p>

</div>

## Tentang

**SAKA (Saya Akan Kerja)** adalah asisten pengelola lamaran kerja yang bikin proses melamar jadi lebih rapi dan gampang dipantau. Cukup **upload poster atau screenshot loker**, lalu SAKA otomatis membaca dan menyimpan informasinya ke papan Kanban pribadimu, jadi kamu gak perlu input satu-satu lagi. **Biar SAKA yang rapikan, kamu tinggal fokus melamar.**

## UI/UX Design

| Info | Detail |
| --- | --- |
| **Tools desain** | Claude Design |
| **Total halaman** | 8 (Login, Daftar, Lupa Password, Reset Password, Dashboard, Kanban, Data Master, Profil) |
| **Perangkat** | Desktop, iPad, Mobile |
| **Bahasa** | Indonesia dan English |
| **Tema** | Terang dan gelap |

Preview

<img src="docs/preview-dashboard.png" alt="Dashboard SAKA" width="100%" />

| Kanban | Data Master |
| --- | --- |
| <img src="docs/preview-kanban.png" alt="Kanban SAKA" width="100%" /> | <img src="docs/preview-master.png" alt="Data Master SAKA" width="100%" /> |
| **Login** | **Daftar** |
| <img src="docs/preview-login.png" alt="Login SAKA" width="100%" /> | <img src="docs/preview-register.png" alt="Daftar SAKA" width="100%" /> |
| **Lupa Password** | **Reset Password** |
| <img src="docs/preview-forgot-password.png" alt="Lupa Password SAKA" width="100%" /> | <img src="docs/preview-reset-password.png" alt="Reset Password SAKA" width="100%" /> |

### Alur Pengguna

```mermaid
flowchart LR
    A[Upload foto loker] --> B[Informasi terbaca otomatis]
    B --> C[Tersimpan di Data Master]
    C --> D[Tampil di Kanban]
    C --> E[Jadi statistik di Dashboard]
```

### Design System

<img src="docs/design-system.png" alt="Design System SAKA" width="100%" />

- **Tipografi**: Poppins untuk semua teks antarmuka, Instrument Serif (italic) untuk kata penekanan di judul, dan Caveat untuk catatan bergaya tulisan tangan.
- **Gaya**: kartu bersudut membulat dengan bayangan lembut, serta animasi masuk blur ke jernih yang seragam di setiap halaman.
- **Komponen**: sidebar yang bisa diciutkan, kartu metrik dengan sparkline, grafik (tren, donat, matriks segmentasi, peta lokasi, heatmap), papan Kanban, tabel Data Master, popup filter, dan popup alert.

Color Palette

| Fungsi | Terang | Gelap |
| --- | --- | --- |
| Aksen utama | ![](https://placehold.co/16x16/E8559A/E8559A) `#E8559A` | ![](https://placehold.co/16x16/FF8AC0/FF8AC0) `#FF8AC0` |
| Tombol | ![](https://placehold.co/16x16/F7A6CB/F7A6CB) `#F7A6CB` | ![](https://placehold.co/16x16/F7A6CB/F7A6CB) `#F7A6CB` |
| Link dan menu aktif | ![](https://placehold.co/16x16/6D3FD6/6D3FD6) `#6D3FD6` | ![](https://placehold.co/16x16/B592FF/B592FF) `#B592FF` |
| Teks utama | ![](https://placehold.co/16x16/2A1450/2A1450) `#2A1450` | ![](https://placehold.co/16x16/F3ECFB/F3ECFB) `#F3ECFB` |
| Teks redup | ![](https://placehold.co/16x16/6E6585/6E6585) `#6E6585` | ![](https://placehold.co/16x16/B4A9CB/B4A9CB) `#B4A9CB` |
| Latar elemen | ![](https://placehold.co/16x16/F1EAF8/F1EAF8) `#F1EAF8` | ![](https://placehold.co/16x16/16101F/16101F) `#16101F` |
| Sukses | ![](https://placehold.co/16x16/167A52/167A52) `#167A52` | ![](https://placehold.co/16x16/8FE3B8/8FE3B8) `#8FE3B8` |
| Error | ![](https://placehold.co/16x16/B3203F/B3203F) `#B3203F` | ![](https://placehold.co/16x16/FFB0BF/FFB0BF) `#FFB0BF` |

Responsif

| Perangkat | Perilaku |
| --- | --- |
| **Desktop** | Sidebar penuh yang bisa diciutkan jadi bar ikon. |
| **iPad** (sampai 1024px) | Sidebar berubah jadi bar ikon di atas halaman. |
| **Mobile** (sampai 640px) | Tata letak jadi satu kolom, toolbar dibuat ringkas. |

Aksesibilitas

| Aspek | Detail |
| --- | --- |
| **Dua bahasa** | Indonesia dan English, pilihannya tersimpan di browser. |
| **Mode tampilan** | Terang dan gelap, juga tersimpan di browser. |
| **Fokus keyboard** | Terlihat jelas saat navigasi dengan keyboard. |
| **Reduce motion** | Animasi otomatis dikurangi untuk pengguna yang mengaktifkan pengaturan "reduce motion". |
