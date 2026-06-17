# SIAKAD SEKOLAH v2.0 — Sistem Informasi Akademik & Absensi Digital

Aplikasi eLearning berbasis web untuk manajemen sekolah dengan absensi QR Code, manajemen nilai, tugas online, jadwal pelajaran, dan pengajuan izin/sakit. Dibangun dengan PHP 8 MVC murni, MySQL/MariaDB, dan Bootstrap 5.3 — siap jalan di XAMPP tanpa Composer atau dependency tambahan apa pun.

Versi ini adalah pembaruan menyeluruh dari versi sebelumnya: seluruh modul diaudit ulang, lima bug fatal tersembunyi diperbaiki, QR Code diubah dari bergantung API eksternal menjadi sepenuhnya offline, dan delapan belas halaman baru ditambahkan untuk melengkapi siklus akademik (nilai, tugas, jadwal, izin, profil, notifikasi).

---

## DAFTAR FITUR LENGKAP

### Super Admin
Dashboard dengan grafik tren kehadiran 7 hari (Chart.js) dan badge peringatan otomatis untuk izin pending serta tugas yang belum dinilai. CRUD penuh untuk Guru dan Murid dengan soft-delete. Manajemen Kelas termasuk penugasan wali kelas dan pemindahan murid antar kelas. Manajemen Mata Pelajaran dengan KKM per mapel. **Penugasan Guru Mengajar** — modul baru untuk menghubungkan guru ke kombinasi kelas dan mata pelajaran secara terpisah dari pembuatan data guru itu sendiri. **Jadwal Pelajaran** — modul baru untuk menyusun jadwal mingguan per kelas yang otomatis muncul di dashboard guru dan murid. Rekap Absensi Global dan Rekap Nilai Global dengan filter bulan, tahun, kelas, mapel, dan semester, lengkap dengan **export ke Excel/CSV**. Pengumuman dengan target dan prioritas. **Profil Sekolah** — modul baru untuk mengatur nama, logo, NPSN, kepala sekolah, dan yang terpenting tahun ajaran serta semester aktif yang dipakai di seluruh sistem. **Log Aktivitas** — modul baru untuk audit trail seluruh tindakan penting di sistem.

### Guru
Dashboard dengan ringkasan kelas, sesi aktif, jadwal hari ini, dan badge notifikasi untuk izin pending serta tugas belum dinilai. Buat Sesi Absensi dengan QR Code yang ter-generate otomatis dan **benar-benar offline** (tidak butuh internet sama sekali). **Tampilan QR Layar Penuh** — modul baru untuk menampilkan QR besar di proyektor kelas, lengkap tombol cetak. Kelola Sesi & edit status absensi murid secara manual. Rekap Absensi per kelas dengan export Excel. **Input & Kelola Nilai** — modul baru dengan rekap rata-rata otomatis dan indikator tuntas/remedial berdasarkan KKM. **Kelola Tugas** — modul baru untuk membuat tugas yang otomatis mengirim notifikasi ke seluruh murid kelas, melihat status pengumpulan per murid, dan memberi nilai. **Persetujuan Izin Murid** — modul baru dengan badge counter di sidebar; saat disetujui, sistem otomatis mengubah status di seluruh sesi absensi yang berada dalam rentang tanggal izin tersebut. **Jadwal Saya** — modul baru menampilkan jadwal mengajar mingguan dengan highlight hari ini. Upload Materi Pembelajaran.

### Murid
Dashboard dengan progress ring kehadiran, alert sesi aktif, alert tugas belum dikumpulkan, nilai terbaru, dan jadwal hari ini. **Scan QR via kamera browser** (html5-qrcode) atau input token/link manual. Absen Manual dari daftar sesi aktif kelasnya. Riwayat Absensi lengkap dengan filter dan grafik persentase. **Ajukan Izin/Sakit** — modul baru dengan upload bukti (surat dokter), status real-time, dan notifikasi saat diproses guru. **Nilai Saya** — modul baru dengan rekap rata-rata per mapel dan predikat A/B/C/D/E. **Tugas** — modul baru untuk melihat semua tugas, mengumpulkan jawaban teks atau file, dan melihat nilai beserta catatan guru. **Jadwal Kelas** — modul baru menampilkan jadwal mingguan kelasnya. Materi Pelajaran.

### Lintas Peran (Semua Role)
**Profil Saya** — modul baru untuk setiap role, mencakup edit data pribadi, upload foto profil, dan ganti password dengan verifikasi password lama. **Notifikasi** — sistem notifikasi terintegrasi dengan dropdown bell-icon di topbar (live unread-count) dan halaman riwayat penuh; notifikasi otomatis terkirim saat ada tugas baru, nilai baru, izin diproses, dan lainnya.

---

## PERUBAHAN PENTING DARI VERSI SEBELUMNYA

QR Code sebelumnya bergantung pada `api.qrserver.com`, yang berarti sistem absensi berhenti total tanpa internet — ini sudah diganti dengan library `phpqrcode` yang digenerate sepenuhnya secara lokal di server XAMPP. Lima bug fatal yang tidak terdeteksi oleh `php -l` (syntax check biasa) namun menyebabkan crash saat runtime sudah ditemukan dan diperbaiki melalui pengujian end-to-end sungguhan menggunakan PHP built-in server dan MariaDB: try-block tanpa catch di dropdown notifikasi header, percampuran tag PHP dengan PHP heredoc di dua file pembuatan sesi, ternary string yang tidak ditutup dengan benar di dua file terkait tanggal izin, dan yang paling halus — template literal JavaScript `${variabel}` yang tertelan oleh parser variable-interpolation PHP heredoc karena keduanya memakai sintaks kurung kurawal yang sama.

Seluruh 46 file PHP telah diuji end-to-end nyata: login tiga role, render seluruh 36 halaman dengan HTTP 200 dan zero error log, alur scan QR sampai status `hadir` tersimpan di database disertai uji idempotensi (scan dua kali tidak duplikat) dan uji rejection (murid kelas lain ditolak), input nilai sampai tampil di sisi murid, pembuatan tugas sampai notifikasi terkirim dan pengumpulan tersimpan, pengajuan izin sampai disetujui guru dan status di seluruh sesi absensi dalam rentang tanggal tersebut otomatis ter-update.

---

## PERSYARATAN SERVER — PENTING

Selain XAMPP standar, fitur QR Code offline membutuhkan **ekstensi PHP GD** aktif. Pada banyak instalasi XAMPP default, GD sebenarnya sudah tersedia namun terkadang non-aktif. Sistem ini sengaja dilengkapi pengecekan otomatis: jika GD belum aktif, halaman akan menampilkan instruksi perbaikan yang jelas alih-alih crash kosong. Cara mengaktifkan jika diperlukan:

Buka `C:\xampp\php\php.ini`, cari baris `;extension=gd`, hapus tanda titik-koma di depannya menjadi `extension=gd`, simpan, lalu restart Apache melalui XAMPP Control Panel.

---

## CARA INSTALASI

### Langkah 1 — Persiapan XAMPP
Pastikan layanan **Apache** dan **MySQL** dalam kondisi **Running** di XAMPP Control Panel.

### Langkah 2 — Letakkan File Proyek
Salin seluruh folder `siakad_v2` ke `C:\xampp\htdocs\siakad_v2\`.

### Langkah 3 — Import Database
Buka `http://localhost/phpmyadmin`, buat database baru bernama `siakad_sekolah` (atau langsung import — file `database.sql` sudah menyertakan `CREATE DATABASE` dan akan otomatis membuat ulang jika sudah ada), lalu klik tab **Import**, pilih file `database.sql`, klik **Go**.

### Langkah 4 — Pastikan Ekstensi GD Aktif
Lihat bagian "Persyaratan Server" di atas. Tanpa GD, QR Code tidak akan tergenerate.

### Langkah 5 — Sesuaikan Konfigurasi (Jika Perlu)
Buka `includes/config.php`, sesuaikan `APP_URL` jika nama folder berbeda dari `siakad_v2`.

### Langkah 6 — Akses Aplikasi
```
http://localhost/siakad_v2
```

---

## AKUN DEMO

| Role | Username | Password | Keterangan |
|---|---|---|---|
| SuperAdmin | superadmin | password | Akses penuh sistem |
| Guru | ahmad_guru | password | Wali Kelas VII A, mengajar Matematika, IPA, B.Inggris |
| Guru | sari_guru | password | Wali Kelas VII B, mengajar Matematika |
| Guru | rizky_guru | password | Mengajar TIK, PAI |
| Murid | budi_siswa | password | NIS 2024001, Kelas VII A |
| Murid | ani_siswa | password | NIS 2024002, Kelas VII A |
| Murid | candra_siswa | password | NIS 2024003, Kelas VII B |
| Murid | dewi_siswa | password | NIS 2024004, Kelas VII B |
| Murid | eko_siswa | password | NIS 2024005, Kelas VIII A |

Ganti seluruh password default setelah instalasi melalui menu Profil Saya di masing-masing akun.

---

## STRUKTUR FILE LENGKAP

```
siakad_v2/
├── index.php                          Halaman Login
├── logout.php
├── database.sql                       Schema lengkap 17 tabel + seed data
├── api/
│   ├── baca_notif.php                 Handler klik notifikasi
│   └── export_absensi.php             Export rekap absensi ke CSV/Excel
├── includes/
│   ├── config.php                     Koneksi DB + 19 fungsi helper
│   ├── header.php                     Sidebar + topbar + notifikasi dropdown
│   ├── footer.php
│   ├── qr_helper.php                  Generator QR offline + cek ekstensi GD
│   └── qrlib/phpqrcode.php            Library QR Code (vendored, tanpa Composer)
├── uploads/
│   ├── avatar/   materi/   tugas/   izin/   qr/
└── modules/
    ├── superadmin/   (14 halaman: dashboard, guru, murid, kelas, mapel,
    │                  jadwal, penugasan_guru, absensi, nilai, pengumuman,
    │                  profil_sekolah, log, profil, notifikasi)
    ├── guru/         (11 halaman: dashboard, buat_sesi, sesi_absensi,
    │                  cetak_qr, rekap_absensi, izin_murid, nilai, tugas,
    │                  materi, jadwal_saya, profil, notifikasi)
    └── murid/        (11 halaman: dashboard, absen_qr, absen_manual,
                       riwayat_absensi, pengajuan_izin, nilai, tugas,
                       materi, jadwal, profil, notifikasi)
```

---

## ALUR KERJA UTAMA

**Setup awal oleh SuperAdmin:** buat data Guru dan Murid → buat Kelas dan tetapkan wali kelas → masukkan murid ke kelas → buat Mata Pelajaran → hubungkan Guru ke Kelas+Mapel via Penugasan Guru → susun Jadwal Pelajaran mingguan → atur Profil Sekolah (tahun ajaran aktif).

**Siklus harian Guru:** lihat jadwal hari ini di dashboard → buat Sesi Absensi untuk jam pelajaran tersebut → QR Code otomatis tergenerate → tampilkan via Cetak QR di proyektor atau bagikan link → murid scan → guru pantau rekap real-time → guru input nilai dan buat tugas sesuai kebutuhan → guru proses pengajuan izin yang masuk.

**Siklus harian Murid:** cek dashboard untuk sesi aktif dan tugas mendatang → scan QR atau absen manual → kerjakan dan kumpulkan tugas → ajukan izin/sakit jika berhalangan → pantau nilai dan riwayat kehadiran.

---

## KEAMANAN

Password di-hash dengan `password_hash()` bcrypt. Setiap halaman dilindungi `requireLogin()` berbasis role. Seluruh input disanitasi dan di-escape. Query database 100% menggunakan PDO Prepared Statements. Token QR unik 40-karakter random per sesi. Upload file dibatasi tipe dan ukuran (maksimal 10MB) dengan nama file di-randomize untuk mencegah collision dan path traversal. Soft-delete dipakai di seluruh modul data master agar riwayat tidak hilang permanen.

---

## TEKNOLOGI

PHP 8.x dengan PDO. MySQL/MariaDB via XAMPP. Bootstrap 5.3.3 dan Bootstrap Icons 1.11.3. Font Plus Jakarta Sans dari Google Fonts. Chart.js 4.4.2 untuk grafik dashboard. phpqrcode (vendored, tanpa Composer) untuk QR Code 100% offline, membutuhkan ekstensi PHP GD. html5-qrcode 2.3.8 untuk pemindaian kamera di sisi murid.

---

Versi 2.0.0 — diaudit, diperbaiki, dan diuji end-to-end secara menyeluruh.
