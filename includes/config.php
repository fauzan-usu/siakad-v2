<?php
// ============================================================
// SIAKAD SEKOLAH v2.0 — includes/config.php
// ============================================================

define('DB_HOST',    'localhost');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_NAME',    'siakad_sekolah');
define('DB_CHARSET', 'utf8mb4');

define('APP_NAME',    'SIAKAD Sekolah');
define('APP_VERSION', '2.0.0');
define('APP_URL',     'http://localhost/siakad_v2');
define('APP_PATH',    dirname(__DIR__) . '/');
define('UPLOAD_PATH', APP_PATH . 'uploads/');

date_default_timezone_set('Asia/Jakarta');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ── Koneksi Database ─────────────────────────────────────────
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('<div style="font-family:sans-serif;padding:30px;max-width:600px;margin:40px auto;background:#fff3cd;border:2px solid #ffc107;border-radius:10px;">
                <h3 style="color:#856404;">⚠️ Koneksi Database Gagal</h3>
                <p>Pastikan XAMPP MySQL sudah berjalan dan database <strong>siakad_sekolah</strong> sudah diimport dari file <code>database.sql</code>.</p>
                <pre style="background:#f8f9fa;padding:10px;border-radius:5px;font-size:13px;">' . htmlspecialchars($e->getMessage()) . '</pre>
                <p>Akses <a href="http://localhost/phpmyadmin">phpMyAdmin</a> untuk import database.</p>
            </div>');
        }
    }
    return $pdo;
}

// ── Session / Auth ───────────────────────────────────────────
function isLoggedIn(): bool {
    return isset($_SESSION['user_id'], $_SESSION['role']);
}

function requireLogin(string $role = ''): void {
    if (!isLoggedIn()) {
        header('Location: ' . APP_URL . '/index.php?msg=unauthorized');
        exit;
    }
    if ($role && $_SESSION['role'] !== $role) {
        $rp = ['superadmin' => '/modules/superadmin/dashboard.php',
                'guru'       => '/modules/guru/dashboard.php',
                'murid'      => '/modules/murid/dashboard.php'];
        header('Location: ' . APP_URL . ($rp[$_SESSION['role']] ?? '/index.php'));
        exit;
    }
}

function currentUser(): array {
    if (!isLoggedIn()) return [];
    static $user = null;
    if ($user === null) {
        $s = getDB()->prepare("SELECT * FROM users WHERE id=?");
        $s->execute([$_SESSION['user_id']]);
        $user = $s->fetch() ?: [];
    }
    return $user;
}

function profilSekolah(): array {
    static $p = null;
    if ($p === null) {
        $p = getDB()->query("SELECT * FROM profil_sekolah LIMIT 1")->fetch() ?: [];
    }
    return $p;
}

// ── Flash / Notifikasi ───────────────────────────────────────
function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'message' => $msg];
}

function getFlash(): ?array {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function countNotif(): int {
    if (!isLoggedIn()) return 0;
    try {
        $s = getDB()->prepare("SELECT COUNT(*) FROM notifikasi WHERE user_id=? AND dibaca=0");
        $s->execute([$_SESSION['user_id']]);
        return (int)$s->fetchColumn();
    } catch (Exception $e) { return 0; }
}

function addNotif(int $userId, string $judul, string $pesan, string $tipe = 'info', string $link = ''): void {
    try {
        getDB()->prepare("INSERT INTO notifikasi (user_id,judul,pesan,tipe,link) VALUES (?,?,?,?,?)")
               ->execute([$userId, $judul, $pesan, $tipe, $link ?: null]);
    } catch (Exception $e) {}
}

function logAktivitas(string $aksi, string $keterangan = ''): void {
    try {
        $uid = $_SESSION['user_id'] ?? null;
        $ip  = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        getDB()->prepare("INSERT INTO log_aktivitas (user_id,aksi,keterangan,ip_address) VALUES (?,?,?,?)")
               ->execute([$uid, $aksi, $keterangan ?: null, $ip]);
    } catch (Exception $e) {}
}

// ── Output / Format ──────────────────────────────────────────
function e(string $str): string {
    return htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
}

function sanitize(mixed $input): string {
    return trim(strip_tags((string)$input));
}

function formatTanggalID(string $date): string {
    if (empty($date) || $date === '0000-00-00') return '-';
    $bln = ['','Januari','Februari','Maret','April','Mei','Juni',
             'Juli','Agustus','September','Oktober','November','Desember'];
    $ts = strtotime($date);
    return date('d', $ts) . ' ' . $bln[(int)date('n', $ts)] . ' ' . date('Y', $ts);
}

function hariID(string $date): string {
    $h = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
    return $h[(int)date('w', strtotime($date))];
}

function getInitials(string $name): string {
    $w = explode(' ', trim($name));
    $i = '';
    foreach (array_slice($w, 0, 2) as $word) {
        $i .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $i;
}

function statusBadge(string $status): string {
    $map = [
        'hadir' => ['success', '✓ Hadir'],
        'izin'  => ['warning', '📝 Izin'],
        'sakit' => ['info',    '🤒 Sakit'],
        'alpha' => ['danger',  '✗ Alpha'],
    ];
    $s = $map[$status] ?? ['secondary', ucfirst($status)];
    return '<span class="badge bg-' . $s[0] . '">' . $s[1] . '</span>';
}

function nilaiLabel(float $nilai): string {
    if ($nilai >= 90) return '<span class="badge bg-success">A</span>';
    if ($nilai >= 80) return '<span class="badge bg-primary">B</span>';
    if ($nilai >= 70) return '<span class="badge bg-warning text-dark">C</span>';
    if ($nilai >= 60) return '<span class="badge bg-orange text-dark">D</span>';
    return '<span class="badge bg-danger">E</span>';
}

function generateQRToken(): string {
    return bin2hex(random_bytes(20)) . '_' . time();
}

// ── File Upload ──────────────────────────────────────────────
function uploadFile(array $file, string $subdir, array $allowedExt = []): array {
    $dir = UPLOAD_PATH . $subdir . '/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $originalName = $file['name'];
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

    if ($allowedExt && !in_array($ext, $allowedExt)) {
        return ['ok' => false, 'error' => 'Format file tidak diizinkan. Diizinkan: ' . implode(', ', $allowedExt)];
    }
    if ($file['size'] > 10 * 1024 * 1024) {
        return ['ok' => false, 'error' => 'Ukuran file maksimal 10MB.'];
    }

    $safeName = uniqid() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName);
    $dest = $dir . $safeName;

    if (move_uploaded_file($file['tmp_name'], $dest)) {
        return ['ok' => true, 'path' => 'uploads/' . $subdir . '/' . $safeName, 'nama' => $originalName];
    }
    return ['ok' => false, 'error' => 'Gagal menyimpan file.'];
}

// ── Active Link ──────────────────────────────────────────────
function isActive(string $page): string {
    $current = basename($_SERVER['PHP_SELF'], '.php');
    return $current === $page ? 'active' : '';
}
