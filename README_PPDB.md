# PPDB & BLUD SMK Bhina Karya Karanganyar — PHP + MySQL

## 1. Struktur yang sudah diperbaiki

- `login.php` → halaman login Administrator sebelum masuk dashboard.
- `admin/` → dashboard, kelola pendaftar, fasilitas, produk BLUD, dan manajemen akun.
- `ppdb.php` → formulir pendaftaran calon siswa baru (SPMB).
- `fasilitas.php` → halaman etalase sarana dan prasarana sekolah dinamis.
- `produk.php` → halaman katalog produk & form pemesanan BLUD dinamis.
- `config/database.php` → koneksi database PDO Native Prepared Statements.
- `uploads/` → penyimpanan dokumen pendaftar, foto fasilitas, dan foto produk.

## 2. Cara menjalankan

1. Aktifkan **Apache** dan **MySQL** di Laragon/XAMPP.
2. Buka `http://localhost/web_PPDB_sekolah/login`.
3. Login dengan akun administrator di bawah:

### Akun Administrator Pengelola
- Username: `admin`
- Password: `admin123`

*(Seluruh akun pengelola telah diseragamkan dengan hak akses penuh Administrator)*

## 3. Alur website

Login Administrator
→ Dashboard
→ Data Pendaftar / Fasilitas / Produk BLUD
→ Detail / Edit / Hapus

Sedangkan calon siswa:
Website
→ Form PPDB
→ Isi data
→ Upload dokumen
→ Data masuk tabel `pendaftar`
→ Administrator memproses status.

## 4. Analisis database

### Tabel `users`
Untuk autentikasi pengelola.

| Kolom | Fungsi |
|---|---|
| id_user | Primary key |
| username | Username login, unik |
| password | Password hash |
| nama | Nama pengguna |
| role | Hak akses (admin) |
| created_at | Waktu akun dibuat |

### Tabel `fasilitas`
Menyimpan data sarana & prasarana sekolah untuk etalase publik dan pengelolaan admin.

| Kolom | Fungsi |
|---|---|
| id | Primary key |
| nama | Nama fasilitas |
| kategori | Kategori fasilitas (Praktik Vokasi, Akademik, dll.) |
| deskripsi | Rincian deskripsi fasilitas |
| gambar | Path berkas unggahan atau URL gambar |
| ikon | Kode ikon FontAwesome |
| urutan | Urutan penayangan di website |
| status | Status tampilan (Aktif / Nonaktif) |

### Tabel `produk`
Menyimpan katalog produk dan jasa Teaching Factory (BLUD).

| Kolom | Fungsi |
|---|---|
| id | Primary key |
| nama | Nama produk / jasa |
| kategori | Jurusan / unit produksi (TP, TKR, PPLG, Desain, dll.) |
| deskripsi | Uraian spesifikasi produk |
| fitur | Poin keunggulan produk |
| harga_label | Label estimasi harga (contoh: Mulai Rp 50.000) |
| harga_numeric | Angka nominal untuk kalkulator pemesanan |
| ikon | Kode ikon visual FontAwesome |
| gambar | Foto produk |
| status | Status (Aktif / Nonaktif) |

### Tabel `bkk_lowongan`, `bkk_mitra`, & `bkk_pelamar`
Modul Bursa Kerja Khusus (BKK) SMK Bhina Karya Karanganyar:
- `bkk_lowongan`: Data lowongan kerja resmi, mitra industri, gaji, kualifikasi, batas waktu, dan status buka/tutup.
- `bkk_mitra`: Data kemitraan strategis DUDI (MoU rekrutmen, penempatan PKL/magang, logo perusahaan, bidang industri).
- `bkk_pelamar`: Berkas pendaftaran kerja masuk dari alumni & siswa, status seleksi (Berkas Masuk, Lolos Administrasi, Tes/Wawancara, Diterima Kerja), dan link CV.

### Tabel `pendaftar`
Menyimpan seluruh data calon siswa.

Kelompok datanya:
- Identitas: NISN, nama, tempat/tanggal lahir, jenis kelamin, agama.
- Kontak: email dan WhatsApp.
- Sekolah asal: nama dan alamat sekolah.
- Orang tua: nama, pekerjaan, nomor HP, penghasilan.
- Pilihan jurusan: pilihan 1 dan pilihan 2.
- Dokumen: KK, ijazah/SKL, akta.
- Proses seleksi: status dan catatan admin.
- Audit waktu: `created_at` dan `updated_at`.

### Tabel `pesanan_produk`
Menyimpan seluruh data formulir pemesanan produk dan layanan Teaching Factory (BLUD).

| Kolom | Fungsi |
|---|---|
| id | Primary key |
| kode_pesanan | Kode unik tiket pesanan (contoh: `BKKA-ORD-...`) |
| nama_pemesan | Nama lengkap atau instansi pemesan |
| whatsapp | Nomor WhatsApp aktif untuk konfirmasi |
| email | Alamat email (opsional) |
| produk | Nama produk / jasa yang dipesan |
| jumlah | Kuantitas / unit pesanan |
| tipe_layanan | Metode layanan (Ambil di Sekolah, Ekspedisi, On-site, Digital) |
| alamat | Alamat pengiriman atau lokasi pengerjaan |
| deadline | Target tanggal kebutuhan |
| catatan | Spesifikasi teknis khusus dari pemesan |
| estimasi_harga | Estimasi total biaya pesanan |
| status | Menunggu Konfirmasi / Sedang Diproses / Selesai / Dibatalkan |
| created_at | Waktu pesanan masuk |

### Relasi
Database ini menggunakan tabel independen:
- `users` → akun pengelola sistem (Administrator).
- `fasilitas` → data fasilitas & sarana sekolah.
- `produk` → katalog produk & jasa Teaching Factory (BLUD).
- `pendaftar` → data calon siswa PPDB.
- `pesanan_produk` → data pemesanan produk BLUD sekolah.

## 5. Perbaikan penting dari versi sebelumnya

Versi sebelumnya tidak konsisten:
- PHP menggunakan tabel `pendaftar`, tetapi SQL menyediakan tabel `siswa`.
- Login PHP mencari tabel `admin`, tetapi SQL menyediakan tabel `users`.
- Kode admin mencari `id` dan `password_hash`, sedangkan tabel lama memiliki `id_user` dan `password`.
- `config/database.php` menunjuk database `db_ppdb_bkka`, sementara SQL menggunakan `web_ppdb_sekolah`.
- Beberapa file admin mencari `config/database.php` di dalam folder `admin`, padahal file koneksi berada di folder root.
- `ppdb.php` berada di folder admin tetapi navigasi website mengarah ke `ppdb.php` di root.

Semua bagian tersebut sudah diselaraskan pada paket ini.

## 5. Fitur Tambahan Terbaru

1. **Cek Status Pendaftaran Siswa Mandiri (`cek_status.php`)**:
   - Calon siswa atau orang tua dapat mengecek status verifikasi dan kelulusan secara mandiri menggunakan **Nomor Registrasi** (`BKKA-2026-XXXX`) atau **NISN 10 Digit**.
   - Terintegrasi langsung dengan database sekolah secara realtime.
   - Dilengkapi tombol konfirmasi cepat ke WhatsApp Panitia (`0812-8075-9980`).

2. **Cetak Kartu Tanda Bukti Pendaftaran (`cetak_bukti.php`)**:
   - Format cetak A4 resmi berkop surat sekolah (NSS, NPSN, Akreditasi A).
   - Menampilkan biodata lengkap, pilihan jurusan, checklist berkas fisik verifikasi, dan kolom tanda tangan siswa & panitia.
   - Dilengkapi fungsi cetak otomatis dan simpan sebagai file PDF.

3. **Export Data ke Excel / CSV di Panel Admin**:
   - `admin/export_pendaftar.php`: Mengunduh rekapitulasi data seluruh calon siswa ke format `.csv` dengan UTF-8 BOM untuk Microsoft Excel.
   - `admin/export_pesanan.php`: Mengunduh rekapitulasi pesanan produk dan jasa Teaching Factory.
   - Mendukung filter pencarian nama, NISN, dan status seleksi.

4. **Informasi Rekening Pembayaran Resmi BLUD & Pilihan Metode Bayar**:
   - Rekening Bank Jateng (`1-002-348910-1`) dan Bank BRI (`0148-01-002345-53-4`) a.n. SMK Bhina Karya Karanganyar dengan tombol 1-klik salin.
   - Pilihan metode bayar tersimpan di database dan terkirim otomatis ke pesan WhatsApp Admin (`0812-8075-9980`).

5. **Tombol Melayang WhatsApp Otomatis (Floating Button)**:
   - Terpasang secara otomatis di seluruh halaman website dengan efek animasi denyut (pulse), langsung mengarah ke nomor WhatsApp panitia (`0812-8075-9980`).

6. **Pusat Bantuan & FAQ Interaktif**:
7. **Portal / Dashboard Mandiri Calon Siswa (`login_siswa.php` & `backend/dashboard_siswa.php`)**:
   - Calon siswa dapat login secara mandiri menggunakan **NISN (10 Digit)** atau **Nomor Registrasi** + **Password**.
   - Menampilkan status kelulusan secara realtime (Menunggu, Diverifikasi, Diterima, Tidak Diterima).
   - Fitur **Unggah Ulang Berkas Dokumen (Re-upload)**: Memungkinkan siswa memperbaiki atau mengganti berkas KK, Ijazah, atau Akta yang buram/salah tanpa perlu mendaftar ulang dari awal.
   - Fitur **Edit Biodata Mandiri**: Memperbaiki kontak WhatsApp, data orang tua, dan alamat.
   - Fitur **Ganti Password Akun Siswa**.
   - Unduh & cetak langsung Kartu Bukti Pendaftaran.

8. **Visualisasi Grafik Statistik di Admin Dashboard (Chart.js)**:
   - Terintegrasi Chart.js modern di `admin/admin_dashboard.php`:
     1. *Grafik Peminat Jurusan (Doughnut)*: Rasio pilihan Program Keahlian TP, TKR, dan PPLG.
     2. *Progress Bar Kuota Keterisian*: Pemantauan real-time persentase kursi yang telah terisi vs daya tampung maksimal.
     3. *Grafik Tren Pendaftaran 7 Hari Terakhir (Curved Line)*: Evaluasi dinamika laju calon siswa masuk setiap hari.
     4. *Top 5 SMP / MTs Asal Pendaftar (Horizontal Bar)*: Sekolah penyuplai calon siswa terbanyak untuk acuan sosialisasi.
     5. *Komposisi Gender (Pie)*: Rasio pendaftar Laki-laki vs Perempuan.

9. **Manajemen Akun Administrator & Profil Pengelola (`admin/users.php` & `admin/profil.php`)**:
   - Level operator telah dihapus dan seluruh pengelola memiliki hak akses Administrator penuh.
   - Tambah akun Administrator baru langsung dari antarmuka web.
   - Edit nama dan reset kata sandi pengelola.
   - Hapus akun dengan proteksi keamanan (tidak bisa menghapus akun yang sedang aktif atau admin tunggal).
   - Pengaturan mandiri profil akun dan ganti password administrator (`admin/profil.php`).

10. **Pengaturan Kuota & Periode PPDB (`admin/pengaturan.php`)**:
    - Konfigurasi nama gelombang aktif, status buka/tutup pendaftaran, batas tanggal akhir (deadline).
    - Konfigurasi daya tampung kuota per jurusan (TP, TKR, PPLG) yang tersimpan secara aman di `config/settings.json`.

11. **Cetak Berita Acara Rekapitulasi Resmi (`admin/cetak_rekap.php`)**:
    - Lembar rekapitulasi data pendaftar format resmi A4 berkop surat SMK Bhina Karya Karanganyar (NSS, NPSN, Akreditasi A).
    - Dilengkapi ringkasan kuantitatif, tabel berurutan, dan kolom tanda tangan Kepala Sekolah & Ketua Panitia PPDB untuk arsip dan pelaporan ke Dinas Pendidikan.

12. **Generator Pesan WhatsApp Panitia Multi-Template (`admin/detail_pendaftar.php`)**:
    - Template 1-klik siap kirim: *Status Seleksi*, *Undangan Wawancara & Tes Minat Bakat*, *Peringatan Berkas Belum Lengkap*, dan *Panduan Daftar Ulang*.
    - Kolom pratinjau teks yang dapat diedit langsung sebelum dikirimkan ke nomor WhatsApp siswa/wali.

13. **CRUD Fasilitas Sekolah (`admin/fasilitas.php` & `frontend/fasilitas.php`)**:
    - Manajemen sarana dan prasarana sekolah secara visual: Nama, Kategori, Deskripsi, Ikon FontAwesome, Urutan, dan Upload Gambar/URL.
    - Status Aktif/Nonaktif untuk mengontrol penayangan publik.
    - Halaman publik dinamis dengan tab filter kategori interaktif.

14. **CRUD Produk & Layanan BLUD TEFA (`admin/produk.php` & `frontend/produk.php`)**:
    - Manajemen katalog produk & jasa Teaching Factory: Nama, Jurusan/Kategori, Deskripsi, Poin Fitur, Estimasi Harga, dan Gambar/Ikon.
    - Otomatis tersinkronisasi dengan formulir pemesanan online, kalkulator estimasi biaya, dan generator tiket WhatsApp pelanggan.

## 6. Catatan Keamanan

- Login menggunakan `password_verify()`.
- Session ID diganti setelah login (`session_regenerate_id`).
- Query database menggunakan prepared statement PDO (terhindar dari SQL Injection).
- Password calon siswa & admin di-hash dengan aman (`PASSWORD_DEFAULT`).
- Upload berkas dibatasi JPG/JPEG/PNG/PDF dengan ukuran maksimal 2 MB dan penamaan acak unik.

