<?php
// index.php — Halaman Login
require_once __DIR__ . '/includes/config.php';

// Jika sudah login, redirect ke dashboard sesuai role
if (isLoggedIn()) {
    $paths = [
        'superadmin' => '/modules/superadmin/dashboard.php',
        'guru'       => '/modules/guru/dashboard.php',
        'murid'      => '/modules/murid/dashboard.php',
    ];
    header('Location: ' . APP_URL . $paths[$_SESSION['role']]);
    exit;
}

$error   = '';
$msg     = $_GET['msg'] ?? '';

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($username) || empty($password)) {
        $error = 'Username dan password tidak boleh kosong.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare("SELECT * FROM users WHERE (username = ? OR email = ?) AND aktif = 1");
        $stmt->execute([$username, $username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['nama']    = $user['nama'];
            $_SESSION['role']    = $user['role'];
            $_SESSION['email']   = $user['email'];

            $rp = [
                'superadmin' => '/modules/superadmin/dashboard.php',
                'guru'       => '/modules/guru/dashboard.php',
                'murid'      => '/modules/murid/dashboard.php',
            ];
            header('Location: ' . APP_URL . $rp[$user['role']]);
            exit;
        } else {
            $error = 'Username atau password salah. Pastikan akun Anda aktif.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — <?= APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        :root {
            --primary: #1A3C6E;
            --accent:  #F59E0B;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            min-height: 100vh;
            background: linear-gradient(135deg, #0F2849 0%, #1A3C6E 50%, #2557A7 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-wrapper {
            display: grid;
            grid-template-columns: 1fr 1fr;
            max-width: 900px;
            width: 100%;
            background: white;
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 30px 80px rgba(0,0,0,.35);
        }
        .login-side {
            background: linear-gradient(160deg, #1A3C6E, #0F2849);
            padding: 48px 40px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            color: white;
        }
        .brand-logo {
            width: 56px; height: 56px;
            background: var(--accent);
            border-radius: 14px;
            display: flex; align-items: center; justify-content: center;
            font-size: 28px; font-weight: 800; color: white;
            margin-bottom: 24px;
        }
        .login-side h1 {
            font-size: 26px;
            font-weight: 800;
            line-height: 1.25;
            margin-bottom: 12px;
        }
        .login-side p {
            font-size: 14px;
            color: rgba(255,255,255,.7);
            line-height: 1.7;
        }
        .role-pills {
            display: flex;
            flex-direction: column;
            gap: 10px;
            margin-top: 40px;
        }
        .role-pill {
            display: flex;
            align-items: center;
            gap: 12px;
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.12);
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 13px;
        }
        .role-pill i { font-size: 18px; color: var(--accent); }
        .role-pill strong { color: white; }
        .role-pill small { color: rgba(255,255,255,.55); font-size: 11px; }

        .login-form {
            padding: 48px 40px;
        }
        .login-form h2 {
            font-size: 24px;
            font-weight: 800;
            color: var(--primary);
            margin-bottom: 6px;
        }
        .login-form p.sub {
            font-size: 13.5px;
            color: #64748b;
            margin-bottom: 32px;
        }
        .form-label { font-weight: 600; font-size: 13px; color: #374151; }
        .form-control {
            border-radius: 10px;
            border: 1.5px solid #d1d5db;
            padding: 11px 14px;
            font-size: 14px;
            font-family: inherit;
        }
        .form-control:focus {
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(26,60,110,.12);
        }
        .input-group-text {
            border-radius: 10px 0 0 10px;
            background: #f8fafc;
            border: 1.5px solid #d1d5db;
            border-right: none;
            color: #94a3b8;
        }
        .input-group .form-control {
            border-radius: 0 10px 10px 0;
            border-left: none;
        }
        .btn-login {
            background: var(--primary);
            border: none;
            border-radius: 10px;
            padding: 12px;
            font-weight: 700;
            font-size: 15px;
            color: white;
            width: 100%;
            transition: all .2s;
            font-family: inherit;
        }
        .btn-login:hover {
            background: #2557A7;
            transform: translateY(-1px);
            box-shadow: 0 8px 25px rgba(26,60,110,.3);
        }
        .footer-note {
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            margin-top: 24px;
        }
        @media (max-width: 768px) {
            .login-wrapper { grid-template-columns: 1fr; }
            .login-side { display: none; }
            .login-form { padding: 36px 28px; }
        }
    </style>
</head>
<body>

<div class="login-wrapper">

    <!-- SIDE PANEL -->
    <div class="login-side">
        <div>
            <div class="brand-logo">S</div>
            <h1><?= APP_NAME ?></h1>
            <p>Sistem Informasi Akademik dan Absensi digital untuk efisiensi pengelolaan data sekolah secara terpadu.</p>
        </div>
        <div class="role-pills">
            <div class="role-pill">
                <i class="bi bi-shield-check"></i>
                <div>
                    <strong>Super Admin</strong><br>
                    <small>Kelola guru, kelas & murid</small>
                </div>
            </div>
            <div class="role-pill">
                <i class="bi bi-person-badge"></i>
                <div>
                    <strong>Guru</strong><br>
                    <small>Buat sesi & QR absensi</small>
                </div>
            </div>
            <div class="role-pill">
                <i class="bi bi-mortarboard"></i>
                <div>
                    <strong>Murid</strong><br>
                    <small>Scan QR atau absen manual</small>
                </div>
            </div>
        </div>
    </div>

    <!-- FORM LOGIN -->
    <div class="login-form">
        <h2>Selamat Datang</h2>
        <p class="sub">Silakan masuk ke akun Anda untuk melanjutkan.</p>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i><?= e($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($msg === 'unauthorized'): ?>
        <div class="alert alert-warning">
            <i class="bi bi-lock-fill me-2"></i>Anda perlu login untuk mengakses halaman tersebut.
        </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label">Username / Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" name="username" class="form-control"
                           placeholder="Masukkan username atau email"
                           value="<?= e($_POST['username'] ?? '') ?>" required autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" name="password" id="password" class="form-control"
                           placeholder="Masukkan password" required>
                    <button type="button" class="btn btn-outline-secondary border-start-0"
                            onclick="togglePwd()" style="border-radius:0 10px 10px 0;border:1.5px solid #d1d5db;border-left:none;">
                        <i class="bi bi-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login">
                <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
            </button>
        </form>

        <div class="footer-note mt-4">
            <div class="alert alert-light border" style="font-size:12px;text-align:left;">
                <strong>Akun Demo:</strong><br>
                Admin: <code>superadmin</code> / <code>password</code><br>
                Guru: <code>ahmad_guru</code> / <code>password</code><br>
                Murid: <code>budi_siswa</code> / <code>password</code>
            </div>
            <p class="mt-2">© <?= date('Y') ?> <?= APP_NAME ?> — v<?= APP_VERSION ?></p>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
function togglePwd() {
    const pwd = document.getElementById('password');
    const ico = document.getElementById('eyeIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        ico.className = 'bi bi-eye-slash';
    } else {
        pwd.type = 'password';
        ico.className = 'bi bi-eye';
    }
}
</script>
</body>
</html>
