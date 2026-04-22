# 🗳️ BPS Voting System
### Sistem Pemilihan Pegawai Terbaik — BPS Kabupaten Kediri

Web application untuk pemilihan pegawai terbaik internal BPS Kabupaten Kediri. Dibangun selama program magang **Sep 2024 – Jan 2025**.

---

## Tech Stack

| Layer | Teknologi |
|---|---|
| Frontend | HTML5 · CSS3 · JavaScript (ES6+) |
| Backend | PHP 8.0+ |
| Database | MySQL (MariaDB) |
| Framework | Bootstrap 4 |
| Server | Apache (XAMPP) |
| AI Dev Tools | Claude AI · ChatGPT (prompt engineering) |

---

## Fitur Utama

- **Autentikasi** — Login & registrasi pegawai dengan verifikasi admin
- **Sistem Voting** — Pemilihan kandidat dengan pencegahan duplikasi suara
- **Form Penilaian** — Survey multi-kriteria berbasis bobot skor
- **Admin Dashboard** — Manajemen user, jadwal voting, export data, dan penetapan pemenang
- **Hall of Fame** — Rekap pegawai terbaik per bulan
- **Responsive Design** — Tampil optimal di desktop, tablet, dan mobile
- **AI-Assisted Development** — Dibangun dengan prompt engineering menggunakan Claude AI & ChatGPT

---

## Cara Run Lokal

### Prasyarat
- XAMPP (PHP 8.0+, MySQL, Apache)
- Browser modern

### Langkah Instalasi

1. **Clone repository**
   ```bash
   git clone https://github.com/USERNAME/bps-voting-system.git
   cd bps-voting-system
   ```

2. **Taruh di htdocs**
   ```
   C:\xampp\htdocs\bps-voting-system\
   ```

3. **Setup database**
   - Buka `http://localhost/phpmyadmin`
   - Buat database baru bernama `voting_bps`
   - Import file `database_schema.sql`

4. **Setup koneksi database**
   ```bash
   cp koneksi_example.php koneksi.php
   # Edit koneksi.php sesuaikan password database lo
   ```

5. **Jalankan aplikasi**
   ```
   http://localhost/bps-voting-system/
   ```

---

## Struktur Folder

```
bps-voting-system/
├── css/                    # Stylesheet
│   └── polling.css
├── js/                     # JavaScript
│   └── script1.js
├── uploads/                # Foto profil (gitignored)
├── database_schema.sql     # Schema database (aman diupload)
├── koneksi_example.php     # Template konfigurasi DB
├── index.php               # Halaman login
├── polling_page.php        # Halaman voting utama
├── admin_page.php          # Admin dashboard
├── survey_page.php         # Form penilaian kandidat
├── best_employee.php       # Hall of Fame
└── README.md
```

---

## Screenshot

> *Tambahkan screenshot halaman utama di sini setelah project running*

---

## Catatan

- File `koneksi.php` tidak diupload ke GitHub (berisi credential database)
- Foto profil user tidak diupload (data pribadi)
- File SQL dengan data asli tidak diupload (privasi pegawai)
- Gunakan `database_schema.sql` untuk setup database lokal

---

*Dibuat oleh [Stefanus Rico Yanuar](https://linkedin.com/in/stefanus-rico-yanuar) · Magang BPS Kabupaten Kediri 2024*
