-- ============================================================
-- SIAKAD SEKOLAH v2.0 — Sistem Informasi Akademik & Absensi
-- Database Schema Lengkap
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
DROP DATABASE IF EXISTS siakad_sekolah;
CREATE DATABASE siakad_sekolah CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE siakad_sekolah;

-- ── Profil Sekolah ──────────────────────────────────────────
CREATE TABLE profil_sekolah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_sekolah VARCHAR(200) NOT NULL DEFAULT 'SMP/SMA ...',
    npsn VARCHAR(20) DEFAULT NULL,
    alamat TEXT DEFAULT NULL,
    telepon VARCHAR(30) DEFAULT NULL,
    email VARCHAR(100) DEFAULT NULL,
    website VARCHAR(200) DEFAULT NULL,
    logo_path VARCHAR(255) DEFAULT NULL,
    kepala_sekolah VARCHAR(150) DEFAULT NULL,
    tahun_ajaran_aktif VARCHAR(20) NOT NULL DEFAULT '2024/2025',
    semester ENUM('Ganjil','Genap') DEFAULT 'Ganjil',
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Users ────────────────────────────────────────────────────
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('superadmin','guru','murid') NOT NULL,
    nis VARCHAR(20) DEFAULT NULL COMMENT 'Nomor Induk Siswa (untuk murid)',
    nip VARCHAR(30) DEFAULT NULL COMMENT 'Nomor Induk Pegawai (untuk guru)',
    tempat_lahir VARCHAR(100) DEFAULT NULL,
    tgl_lahir DATE DEFAULT NULL,
    jenis_kelamin ENUM('L','P') DEFAULT NULL,
    alamat TEXT DEFAULT NULL,
    telepon VARCHAR(20) DEFAULT NULL,
    avatar VARCHAR(255) DEFAULT NULL,
    aktif TINYINT(1) DEFAULT 1,
    last_login DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- ── Kelas ────────────────────────────────────────────────────
CREATE TABLE kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kelas VARCHAR(100) NOT NULL,
    tingkat VARCHAR(20) NOT NULL,
    jurusan VARCHAR(100) DEFAULT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    wali_kelas_id INT DEFAULT NULL,
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (wali_kelas_id) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Mata Pelajaran ───────────────────────────────────────────
CREATE TABLE mata_pelajaran (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    kode VARCHAR(20) NOT NULL UNIQUE,
    deskripsi TEXT DEFAULT NULL,
    kkm TINYINT UNSIGNED DEFAULT 75 COMMENT 'Nilai KKM',
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- ── Murid ↔ Kelas ────────────────────────────────────────────
CREATE TABLE murid_kelas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    murid_id INT NOT NULL,
    kelas_id INT NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    nomor_absen INT DEFAULT NULL,
    tgl_masuk DATE DEFAULT NULL,
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (murid_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_murid_kelas (murid_id, kelas_id, tahun_ajaran)
);

-- ── Penugasan Guru Mengajar ──────────────────────────────────
CREATE TABLE guru_mengajar (
    id INT AUTO_INCREMENT PRIMARY KEY,
    guru_id INT NOT NULL,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_guru_kelas_mapel (guru_id, kelas_id, mapel_id, tahun_ajaran)
);

-- ── Jadwal Pelajaran ─────────────────────────────────────────
CREATE TABLE jadwal (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    guru_id INT NOT NULL,
    hari ENUM('Senin','Selasa','Rabu','Kamis','Jumat','Sabtu') NOT NULL,
    jam_ke TINYINT UNSIGNED NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    ruangan VARCHAR(50) DEFAULT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    aktif TINYINT(1) DEFAULT 1,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Sesi Absensi ─────────────────────────────────────────────
CREATE TABLE sesi_absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    kelas_id INT NOT NULL,
    guru_id INT NOT NULL,
    mapel_id INT NOT NULL,
    tanggal DATE NOT NULL,
    jam_mulai TIME NOT NULL,
    jam_selesai TIME NOT NULL,
    token_qr VARCHAR(100) NOT NULL UNIQUE,
    batas_waktu_absen DATETIME NOT NULL,
    keterangan TEXT DEFAULT NULL,
    status ENUM('aktif','selesai','dibatalkan') DEFAULT 'aktif',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE
);

-- ── Detail Absensi Per Murid ─────────────────────────────────
CREATE TABLE detail_absensi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sesi_id INT NOT NULL,
    murid_id INT NOT NULL,
    status ENUM('hadir','izin','sakit','alpha') NOT NULL DEFAULT 'alpha',
    metode_absen ENUM('qr_scan','manual_sistem','guru_manual') DEFAULT NULL,
    waktu_absen DATETIME DEFAULT NULL,
    keterangan TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (sesi_id) REFERENCES sesi_absensi(id) ON DELETE CASCADE,
    FOREIGN KEY (murid_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_sesi_murid (sesi_id, murid_id)
);

-- ── Pengajuan Izin / Sakit Murid ────────────────────────────
CREATE TABLE pengajuan_izin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    murid_id INT NOT NULL,
    kelas_id INT NOT NULL,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    jenis ENUM('izin','sakit') NOT NULL DEFAULT 'izin',
    alasan TEXT NOT NULL,
    file_bukti VARCHAR(255) DEFAULT NULL COMMENT 'Surat dokter, dll',
    status_izin ENUM('pending','disetujui','ditolak') DEFAULT 'pending',
    diproses_oleh INT DEFAULT NULL,
    catatan_guru TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (murid_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (diproses_oleh) REFERENCES users(id) ON DELETE SET NULL
);

-- ── Nilai Murid ──────────────────────────────────────────────
CREATE TABLE nilai (
    id INT AUTO_INCREMENT PRIMARY KEY,
    murid_id INT NOT NULL,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    guru_id INT NOT NULL,
    jenis_nilai ENUM('Harian','UTS','UAS','Tugas','Praktik') NOT NULL,
    nilai_angka DECIMAL(5,2) NOT NULL,
    keterangan VARCHAR(255) DEFAULT NULL,
    tanggal DATE NOT NULL,
    tahun_ajaran VARCHAR(20) NOT NULL,
    semester ENUM('Ganjil','Genap') NOT NULL DEFAULT 'Ganjil',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (murid_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Materi Pelajaran ─────────────────────────────────────────
CREATE TABLE materi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    deskripsi TEXT DEFAULT NULL,
    tipe ENUM('teks','link','file') DEFAULT 'teks',
    konten LONGTEXT DEFAULT NULL,
    file_path VARCHAR(500) DEFAULT NULL,
    file_nama VARCHAR(255) DEFAULT NULL,
    guru_id INT NOT NULL,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    tanggal_publish DATE DEFAULT NULL,
    views INT DEFAULT 0,
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE
);

-- ── Tugas ────────────────────────────────────────────────────
CREATE TABLE tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    deskripsi TEXT NOT NULL,
    file_path VARCHAR(500) DEFAULT NULL,
    file_nama VARCHAR(255) DEFAULT NULL,
    guru_id INT NOT NULL,
    kelas_id INT NOT NULL,
    mapel_id INT NOT NULL,
    deadline DATETIME NOT NULL,
    poin_maksimal INT DEFAULT 100,
    tahun_ajaran VARCHAR(20) NOT NULL,
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (guru_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE CASCADE,
    FOREIGN KEY (mapel_id) REFERENCES mata_pelajaran(id) ON DELETE CASCADE
);

-- ── Pengumpulan Tugas ────────────────────────────────────────
CREATE TABLE pengumpulan_tugas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tugas_id INT NOT NULL,
    murid_id INT NOT NULL,
    jawaban TEXT DEFAULT NULL,
    file_path VARCHAR(500) DEFAULT NULL,
    file_nama VARCHAR(255) DEFAULT NULL,
    nilai DECIMAL(5,2) DEFAULT NULL,
    catatan_guru TEXT DEFAULT NULL,
    terlambat TINYINT(1) DEFAULT 0,
    dinilai_at DATETIME DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (tugas_id) REFERENCES tugas(id) ON DELETE CASCADE,
    FOREIGN KEY (murid_id) REFERENCES users(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_tugas_murid (tugas_id, murid_id)
);

-- ── Pengumuman ───────────────────────────────────────────────
CREATE TABLE pengumuman (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(255) NOT NULL,
    isi TEXT NOT NULL,
    penulis_id INT NOT NULL,
    target ENUM('semua','guru','murid') DEFAULT 'semua',
    kelas_id INT DEFAULT NULL COMMENT 'NULL = semua kelas',
    prioritas ENUM('normal','penting','urgent') DEFAULT 'normal',
    aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (penulis_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (kelas_id) REFERENCES kelas(id) ON DELETE SET NULL
);

-- ── Notifikasi ───────────────────────────────────────────────
CREATE TABLE notifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    judul VARCHAR(255) NOT NULL,
    pesan TEXT NOT NULL,
    tipe ENUM('info','success','warning','danger') DEFAULT 'info',
    link VARCHAR(500) DEFAULT NULL,
    dibaca TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

-- ── Log Aktivitas ────────────────────────────────────────────
CREATE TABLE log_aktivitas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT DEFAULT NULL,
    aksi VARCHAR(100) NOT NULL,
    keterangan TEXT DEFAULT NULL,
    ip_address VARCHAR(45) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
-- DATA AWAL (SEED)
-- ============================================================

INSERT INTO profil_sekolah (nama_sekolah, npsn, alamat, telepon, kepala_sekolah, tahun_ajaran_aktif, semester) VALUES
('SMP Negeri 1 Contoh', '12345678', 'Jl. Pendidikan No. 1, Medan, Sumatera Utara', '061-1234567', 'Dr. Bambang Susanto, M.Pd', '2024/2025', 'Ganjil');

-- Password semua: password
INSERT INTO users (nama, email, username, password, role, nip) VALUES
('Super Administrator', 'superadmin@sekolah.sch.id', 'superadmin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'superadmin', NULL);

INSERT INTO users (nama, email, username, password, role, nip, jenis_kelamin) VALUES
('Ahmad Budiman, S.Pd', 'ahmad@sekolah.sch.id', 'ahmad_guru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', '197501012006041001', 'L'),
('Sari Dewi, S.Kom', 'sari@sekolah.sch.id', 'sari_guru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', '198203152010012002', 'P'),
('Rizky Pratama, S.Pd', 'rizky@sekolah.sch.id', 'rizky_guru', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'guru', '199005202015011003', 'L');

INSERT INTO users (nama, email, username, password, role, nis, jenis_kelamin, tgl_lahir) VALUES
('Budi Santoso', 'budi@siswa.sch.id', 'budi_siswa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'murid', '2024001', 'L', '2010-05-12'),
('Ani Rahayu', 'ani@siswa.sch.id', 'ani_siswa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'murid', '2024002', 'P', '2010-08-23'),
('Candra Wijaya', 'candra@siswa.sch.id', 'candra_siswa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'murid', '2024003', 'L', '2010-03-17'),
('Dewi Lestari', 'dewi@siswa.sch.id', 'dewi_siswa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'murid', '2024004', 'P', '2010-11-30'),
('Eko Prasetyo', 'eko@siswa.sch.id', 'eko_siswa', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'murid', '2024005', 'L', '2010-07-09');

INSERT INTO mata_pelajaran (nama, kode, deskripsi, kkm) VALUES
('Matematika', 'MTK', 'Pelajaran Matematika', 75),
('Bahasa Indonesia', 'B.IND', 'Pelajaran Bahasa Indonesia', 75),
('Ilmu Pengetahuan Alam', 'IPA', 'Pelajaran IPA Terpadu', 75),
('Teknologi Informasi & Komunikasi', 'TIK', 'Pelajaran TIK', 75),
('Bahasa Inggris', 'B.ING', 'Pelajaran Bahasa Inggris', 70),
('Pendidikan Agama Islam', 'PAI', 'Pendidikan Agama Islam dan Budi Pekerti', 75),
('Pendidikan Pancasila', 'PP', 'Pendidikan Pancasila dan Kewarganegaraan', 75),
('Seni Budaya', 'SB', 'Seni Budaya', 75);

INSERT INTO kelas (nama_kelas, tingkat, jurusan, tahun_ajaran, wali_kelas_id) VALUES
('VII A', 'VII', NULL, '2024/2025', 2),
('VII B', 'VII', NULL, '2024/2025', 3),
('VIII A', 'VIII', NULL, '2024/2025', 4),
('VIII B', 'VIII', NULL, '2024/2025', 2);

INSERT INTO murid_kelas (murid_id, kelas_id, tahun_ajaran, nomor_absen, tgl_masuk) VALUES
(5, 1, '2024/2025', 1, '2024-07-15'),
(6, 1, '2024/2025', 2, '2024-07-15'),
(7, 2, '2024/2025', 1, '2024-07-15'),
(8, 2, '2024/2025', 2, '2024-07-15'),
(9, 3, '2024/2025', 1, '2024-07-15');

INSERT INTO guru_mengajar (guru_id, kelas_id, mapel_id, tahun_ajaran) VALUES
(2, 1, 1, '2024/2025'), (2, 1, 3, '2024/2025'),
(2, 2, 1, '2024/2025'), (2, 3, 1, '2024/2025'),
(3, 1, 4, '2024/2025'), (3, 2, 4, '2024/2025'),
(3, 1, 5, '2024/2025'),
(4, 1, 2, '2024/2025'), (4, 2, 2, '2024/2025'),
(4, 3, 2, '2024/2025'), (4, 1, 6, '2024/2025');

INSERT INTO jadwal (kelas_id, mapel_id, guru_id, hari, jam_ke, jam_mulai, jam_selesai, ruangan, tahun_ajaran) VALUES
(1, 1, 2, 'Senin', 1, '07:00', '07:45', 'R-101', '2024/2025'),
(1, 1, 2, 'Senin', 2, '07:45', '08:30', 'R-101', '2024/2025'),
(1, 2, 4, 'Senin', 3, '08:30', '09:15', 'R-101', '2024/2025'),
(1, 4, 3, 'Selasa', 1, '07:00', '07:45', 'Lab Komputer', '2024/2025'),
(1, 4, 3, 'Selasa', 2, '07:45', '08:30', 'Lab Komputer', '2024/2025'),
(1, 3, 2, 'Rabu', 1, '07:00', '07:45', 'R-101', '2024/2025'),
(1, 3, 2, 'Rabu', 2, '07:45', '08:30', 'R-101', '2024/2025'),
(1, 5, 3, 'Kamis', 3, '08:30', '09:15', 'R-101', '2024/2025'),
(2, 1, 2, 'Selasa', 1, '07:00', '07:45', 'R-102', '2024/2025'),
(2, 4, 3, 'Rabu', 3, '08:30', '09:15', 'Lab Komputer', '2024/2025');

INSERT INTO pengumuman (judul, isi, penulis_id, target, prioritas) VALUES
('Selamat Datang di SIAKAD Sekolah', 'Sistem Informasi Akademik dan Absensi digital telah resmi diaktifkan. Silakan gunakan akun yang telah diberikan. Hubungi admin jika ada kendala.', 1, 'semua', 'normal'),
('Peraturan Penggunaan Sistem', 'Diharapkan seluruh siswa dan guru menggunakan sistem ini dengan bijak dan bertanggung jawab. Absensi QR Code hanya berlaku selama sesi aktif.', 1, 'semua', 'penting');

INSERT INTO nilai (murid_id, kelas_id, mapel_id, guru_id, jenis_nilai, nilai_angka, keterangan, tanggal, tahun_ajaran, semester) VALUES
(5, 1, 1, 2, 'Harian', 85.00, 'Ulangan Harian Bab 1', '2024-08-20', '2024/2025', 'Ganjil'),
(5, 1, 1, 2, 'Tugas', 90.00, 'Tugas PR Bab 1', '2024-08-25', '2024/2025', 'Ganjil'),
(6, 1, 1, 2, 'Harian', 78.00, 'Ulangan Harian Bab 1', '2024-08-20', '2024/2025', 'Ganjil'),
(5, 1, 4, 3, 'Harian', 92.00, 'Ulangan TIK Bab 1', '2024-08-22', '2024/2025', 'Ganjil');
