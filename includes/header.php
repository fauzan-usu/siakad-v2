<?php
// includes/header.php v2
$flash       = getFlash();
$userName    = $_SESSION['nama']  ?? 'Pengguna';
$userRole    = $_SESSION['role']  ?? '';
$userInitials = getInitials($userName);
$notifCount  = countNotif();
$profSekolah = profilSekolah();
$namaSekolah = $profSekolah['nama_sekolah'] ?? APP_NAME;

$roleLabels  = ['superadmin'=>'Super Admin','guru'=>'Guru','murid'=>'Murid'];
$roleLabel   = $roleLabels[$userRole] ?? ucfirst($userRole);
$roleColors  = ['superadmin'=>'#F59E0B','guru'=>'#3B82F6','murid'=>'#10B981'];
$roleColor   = $roleColors[$userRole] ?? '#6B7280';

$base = APP_URL;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($pageTitle ?? '') ?> — <?= e($namaSekolah) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">
<style>
:root{
    --primary:#1A3C6E; --primary-light:#2557A7; --primary-dark:#0F2849;
    --accent:#F59E0B;  --accent-soft:#FEF3C7;
    --surface:#F1F5F9; --white:#ffffff;
    --sidebar-w:265px; --topbar-h:62px;
    --radius:12px; --radius-sm:8px;
    --shadow:0 2px 10px rgba(0,0,0,.08);
    --shadow-md:0 4px 24px rgba(0,0,0,.12);
    --tr:.18s ease;
    --text-main:#1e293b; --text-muted:#64748b;
    --border:#e2e8f0;
}
*,*::before,*::after{box-sizing:border-box;}
body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--surface);color:var(--text-main);font-size:14px;line-height:1.6;margin:0;}

/* ─── SIDEBAR ─── */
#sidebar{
    position:fixed;top:0;left:0;width:var(--sidebar-w);height:100vh;
    background:var(--primary-dark);overflow-y:auto;z-index:1040;
    display:flex;flex-direction:column;transition:transform var(--tr);
    scrollbar-width:thin;scrollbar-color:rgba(255,255,255,.15) transparent;
}
#sidebar::-webkit-scrollbar{width:4px;}
#sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,.2);border-radius:4px;}

.sb-brand{padding:18px 16px 14px;display:flex;align-items:center;gap:11px;border-bottom:1px solid rgba(255,255,255,.08);}
.sb-brand .logo{width:38px;height:38px;background:var(--accent);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;font-weight:800;color:#fff;flex-shrink:0;letter-spacing:-1px;}
.sb-brand .brand-txt .name{font-weight:800;font-size:13.5px;color:#fff;line-height:1.2;display:block;}
.sb-brand .brand-txt .sub{font-size:10.5px;color:rgba(255,255,255,.45);font-weight:400;}

.sb-section{padding:14px 16px 4px;font-size:9.5px;font-weight:700;text-transform:uppercase;letter-spacing:1.4px;color:rgba(255,255,255,.3);}
.sb-nav{flex:1;padding:4px 0;}
.sb-nav a{
    display:flex;align-items:center;gap:11px;padding:9px 14px;margin:1px 8px;
    border-radius:9px;color:rgba(255,255,255,.65);font-weight:500;font-size:13px;
    text-decoration:none;transition:all var(--tr);position:relative;
}
.sb-nav a i{font-size:16px;width:20px;text-align:center;flex-shrink:0;}
.sb-nav a:hover{background:rgba(255,255,255,.08);color:#fff;}
.sb-nav a.active{background:var(--primary-light);color:#fff;box-shadow:0 2px 8px rgba(37,87,167,.4);}
.sb-nav a .badge-sb{margin-left:auto;font-size:10px;padding:2px 6px;border-radius:10px;}

.sb-footer{padding:12px;border-top:1px solid rgba(255,255,255,.08);}
.sb-user{display:flex;align-items:center;gap:10px;padding:8px 10px;border-radius:10px;background:rgba(255,255,255,.07);cursor:pointer;text-decoration:none;}
.sb-user:hover{background:rgba(255,255,255,.12);}
.avatar-c{width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-weight:700;font-size:12px;color:#fff;flex-shrink:0;}
.sb-user .uname{font-size:12.5px;font-weight:600;color:#fff;line-height:1.2;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:130px;}
.sb-user .urole{font-size:10.5px;color:rgba(255,255,255,.5);}

/* ─── TOPBAR ─── */
#topbar{
    position:fixed;top:0;left:var(--sidebar-w);right:0;height:var(--topbar-h);
    background:#fff;border-bottom:1px solid var(--border);
    display:flex;align-items:center;padding:0 22px;z-index:1039;gap:14px;
    box-shadow:0 1px 4px rgba(0,0,0,.05);
}
.tb-title{font-size:17px;font-weight:800;color:var(--primary);flex:1;}
.tb-btn{
    width:36px;height:36px;border:1px solid var(--border);background:#fff;
    border-radius:9px;display:flex;align-items:center;justify-content:center;
    color:var(--text-muted);cursor:pointer;transition:all var(--tr);
    text-decoration:none;position:relative;font-size:15px;
}
.tb-btn:hover{background:var(--surface);color:var(--primary);border-color:var(--primary);}
.notif-dot{
    position:absolute;top:4px;right:4px;width:8px;height:8px;
    background:#ef4444;border-radius:50%;border:1.5px solid #fff;
}
#sidebarToggle{display:none;background:none;border:1px solid var(--border);border-radius:9px;padding:5px 10px;cursor:pointer;}

/* ─── MAIN ─── */
#main{margin-left:var(--sidebar-w);margin-top:var(--topbar-h);padding:24px 24px 60px;min-height:calc(100vh - var(--topbar-h));}

/* ─── CARDS ─── */
.card{border:1px solid var(--border);border-radius:var(--radius);box-shadow:var(--shadow);}
.card-header{background:#fff;border-bottom:1px solid #f1f5f9;padding:14px 18px;font-weight:700;font-size:13.5px;display:flex;align-items:center;gap:8px;}
.card-body{padding:18px;}

/* ─── STAT CARDS ─── */
.stat-card{background:#fff;border-radius:var(--radius);padding:18px;border:1px solid var(--border);box-shadow:var(--shadow);display:flex;align-items:center;gap:14px;transition:all var(--tr);}
.stat-card:hover{box-shadow:var(--shadow-md);transform:translateY(-2px);}
.stat-icon{width:50px;height:50px;border-radius:13px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0;}
.stat-val{font-size:26px;font-weight:800;line-height:1;color:var(--primary);}
.stat-label{font-size:12px;color:var(--text-muted);font-weight:500;margin-top:2px;}

/* ─── TABLE ─── */
.table{font-size:13px;}
.table th{background:#f8fafc;font-weight:700;font-size:11px;text-transform:uppercase;letter-spacing:.5px;color:var(--text-muted);border-bottom:1px solid var(--border);padding:10px 12px;}
.table td{vertical-align:middle;border-bottom:1px solid #f1f5f9;padding:9px 12px;}
.table-hover tbody tr:hover{background:#fafbff;}

/* ─── FORM ─── */
.form-label{font-weight:600;font-size:12.5px;color:#374151;margin-bottom:5px;}
.form-control,.form-select{border-radius:var(--radius-sm);border-color:#d1d5db;font-size:13.5px;padding:8px 12px;}
.form-control:focus,.form-select:focus{border-color:var(--primary-light);box-shadow:0 0 0 3px rgba(37,87,167,.1);}
.form-text{font-size:11.5px;}

/* ─── BUTTON ─── */
.btn{font-weight:600;font-size:13px;border-radius:var(--radius-sm);}
.btn-primary{background:var(--primary-light);border-color:var(--primary-light);}
.btn-primary:hover{background:var(--primary);border-color:var(--primary);}
.btn-warning{background:var(--accent);border-color:var(--accent);color:#fff;}
.btn-warning:hover{background:#d97706;border-color:#d97706;color:#fff;}

/* ─── BADGE ─── */
.badge{font-size:11px;font-weight:600;padding:3px 8px;border-radius:6px;}

/* ─── ALERT ─── */
.alert{border-radius:var(--radius);font-size:13.5px;}

/* ─── PAGE HEADER ─── */
.page-header{display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;flex-wrap:wrap;gap:10px;}
.page-header .page-title{font-size:20px;font-weight:800;color:var(--primary);margin:0;}
.page-header .page-sub{font-size:12.5px;color:var(--text-muted);margin:2px 0 0;}

/* ─── QR ─── */
.qr-box{background:#fff;border:2px dashed #cbd5e1;border-radius:14px;padding:24px;text-align:center;}
.qr-box img{max-width:210px;border-radius:8px;}

/* ─── NILAI ─── */
.nilai-circle{
    width:48px;height:48px;border-radius:50%;display:flex;align-items:center;justify-content:center;
    font-weight:800;font-size:15px;flex-shrink:0;
}

/* ─── MOBILE ─── */
@media(max-width:991px){
    #sidebar{transform:translateX(-100%);}
    #sidebar.show{transform:translateX(0);}
    #topbar,#main{left:0;margin-left:0;}
    #sidebarToggle{display:block;}
    .stat-val{font-size:20px;}
}
#sb-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.4);z-index:1039;}
#sb-overlay.show{display:block;}

/* ─── UTILITIES ─── */
.fw-800{font-weight:800!important;}
.text-primary-custom{color:var(--primary)!important;}
.bg-primary-custom{background:var(--primary)!important;}
.border-start-accent{border-left:3px solid var(--accent)!important;}
.hover-lift{transition:all var(--tr);}
.hover-lift:hover{transform:translateY(-2px);box-shadow:var(--shadow-md);}
.tag-pill{display:inline-block;padding:2px 10px;border-radius:20px;font-size:11.5px;font-weight:600;}
.section-title{font-size:15px;font-weight:800;color:var(--primary);border-bottom:2px solid var(--accent);padding-bottom:6px;display:inline-block;margin-bottom:16px;}
</style>
</head>
<body>

<div id="sb-overlay" onclick="toggleSB()"></div>

<!-- ═══ SIDEBAR ═══ -->
<nav id="sidebar">
    <div class="sb-brand">
        <div class="logo"><?= mb_strtoupper(mb_substr($namaSekolah, 0, 1)) ?></div>
        <div class="brand-txt">
            <span class="name"><?= e(mb_strtoupper($namaSekolah)) ?></span>
            <span class="sub">Sistem Informasi Akademik</span>
        </div>
    </div>

    <div class="sb-nav">
    <?php if ($userRole === 'superadmin'): ?>
        <div class="sb-section">Utama</div>
        <a href="<?=$base?>/modules/superadmin/dashboard.php" class="<?=isActive('dashboard')?>"><i class="bi bi-speedometer2"></i> Dashboard</a>

        <div class="sb-section">Manajemen Data</div>
        <a href="<?=$base?>/modules/superadmin/guru.php" class="<?=isActive('guru')?>"><i class="bi bi-person-badge"></i> Data Guru</a>
        <a href="<?=$base?>/modules/superadmin/murid.php" class="<?=isActive('murid')?>"><i class="bi bi-people"></i> Data Murid</a>
        <a href="<?=$base?>/modules/superadmin/kelas.php" class="<?=isActive('kelas')?>"><i class="bi bi-building"></i> Kelas</a>
        <a href="<?=$base?>/modules/superadmin/mapel.php" class="<?=isActive('mapel')?>"><i class="bi bi-journal-bookmark"></i> Mata Pelajaran</a>
        <a href="<?=$base?>/modules/superadmin/jadwal.php" class="<?=isActive('jadwal')?>"><i class="bi bi-calendar3-week"></i> Jadwal Pelajaran</a>
        <a href="<?=$base?>/modules/superadmin/penugasan_guru.php" class="<?=isActive('penugasan_guru')?>"><i class="bi bi-diagram-3"></i> Penugasan Guru</a>

        <div class="sb-section">Akademik</div>
        <a href="<?=$base?>/modules/superadmin/absensi.php" class="<?=isActive('absensi')?>"><i class="bi bi-clipboard-check"></i> Rekap Absensi</a>
        <a href="<?=$base?>/modules/superadmin/nilai.php" class="<?=isActive('nilai')?>"><i class="bi bi-bar-chart-line"></i> Rekap Nilai</a>
        <a href="<?=$base?>/modules/superadmin/pengumuman.php" class="<?=isActive('pengumuman')?>"><i class="bi bi-megaphone"></i> Pengumuman</a>

        <div class="sb-section">Sistem</div>
        <a href="<?=$base?>/modules/superadmin/profil_sekolah.php" class="<?=isActive('profil_sekolah')?>"><i class="bi bi-building-gear"></i> Profil Sekolah</a>
        <a href="<?=$base?>/modules/superadmin/log.php" class="<?=isActive('log')?>"><i class="bi bi-journal-text"></i> Log Aktivitas</a>

    <?php elseif ($userRole === 'guru'): ?>
        <div class="sb-section">Utama</div>
        <a href="<?=$base?>/modules/guru/dashboard.php" class="<?=isActive('dashboard')?>"><i class="bi bi-speedometer2"></i> Dashboard</a>

        <div class="sb-section">Absensi</div>
        <a href="<?=$base?>/modules/guru/buat_sesi.php" class="<?=isActive('buat_sesi')?>"><i class="bi bi-plus-circle"></i> Buat Sesi Absen</a>
        <a href="<?=$base?>/modules/guru/sesi_absensi.php" class="<?=isActive('sesi_absensi')?>"><i class="bi bi-qr-code"></i> Kelola Sesi & QR</a>
        <a href="<?=$base?>/modules/guru/rekap_absensi.php" class="<?=isActive('rekap_absensi')?>"><i class="bi bi-table"></i> Rekap Absensi</a>
        <a href="<?=$base?>/modules/guru/izin_murid.php" class="<?=isActive('izin_murid')?>">
            <i class="bi bi-envelope-check"></i> Persetujuan Izin
            <?php
            try {
                $p = getDB()->prepare("SELECT COUNT(*) FROM pengajuan_izin pi JOIN murid_kelas mk ON mk.murid_id=pi.murid_id WHERE mk.aktif=1 AND mk.kelas_id IN (SELECT DISTINCT kelas_id FROM guru_mengajar WHERE guru_id=?) AND pi.status_izin='pending'");
                $p->execute([$_SESSION['user_id']]);
                $pc = (int)$p->fetchColumn();
                if ($pc > 0) echo '<span class="badge bg-danger badge-sb">' . $pc . '</span>';
            } catch(Exception $e) {}
            ?>
        </a>

        <div class="sb-section">Akademik</div>
        <a href="<?=$base?>/modules/guru/nilai.php" class="<?=isActive('nilai')?>"><i class="bi bi-pencil-square"></i> Input Nilai</a>
        <a href="<?=$base?>/modules/guru/tugas.php" class="<?=isActive('tugas')?>"><i class="bi bi-file-earmark-check"></i> Tugas</a>
        <a href="<?=$base?>/modules/guru/materi.php" class="<?=isActive('materi')?>"><i class="bi bi-file-earmark-text"></i> Materi</a>
        <a href="<?=$base?>/modules/guru/jadwal_saya.php" class="<?=isActive('jadwal_saya')?>"><i class="bi bi-calendar-week"></i> Jadwal Saya</a>

    <?php elseif ($userRole === 'murid'): ?>
        <div class="sb-section">Utama</div>
        <a href="<?=$base?>/modules/murid/dashboard.php" class="<?=isActive('dashboard')?>"><i class="bi bi-speedometer2"></i> Dashboard</a>

        <div class="sb-section">Absensi</div>
        <a href="<?=$base?>/modules/murid/absen_qr.php" class="<?=isActive('absen_qr')?>"><i class="bi bi-qr-code-scan"></i> Scan QR Absen</a>
        <a href="<?=$base?>/modules/murid/absen_manual.php" class="<?=isActive('absen_manual')?>"><i class="bi bi-pencil-square"></i> Absen Manual</a>
        <a href="<?=$base?>/modules/murid/riwayat_absensi.php" class="<?=isActive('riwayat_absensi')?>"><i class="bi bi-clock-history"></i> Riwayat Absensi</a>
        <a href="<?=$base?>/modules/murid/pengajuan_izin.php" class="<?=isActive('pengajuan_izin')?>"><i class="bi bi-envelope-paper"></i> Ajukan Izin/Sakit</a>

        <div class="sb-section">Akademik</div>
        <a href="<?=$base?>/modules/murid/nilai.php" class="<?=isActive('nilai')?>"><i class="bi bi-bar-chart-line"></i> Nilai Saya</a>
        <a href="<?=$base?>/modules/murid/tugas.php" class="<?=isActive('tugas')?>">
            <i class="bi bi-file-earmark-check"></i> Tugas
            <?php
            try {
                $km = getDB()->prepare("SELECT kelas_id FROM murid_kelas WHERE murid_id=? AND aktif=1 LIMIT 1");
                $km->execute([$_SESSION['user_id']]);
                $kid = $km->fetchColumn();
                if ($kid) {
                    $tc = getDB()->prepare("SELECT COUNT(*) FROM tugas t WHERE t.kelas_id=? AND t.aktif=1 AND t.deadline > NOW() AND t.id NOT IN (SELECT tugas_id FROM pengumpulan_tugas WHERE murid_id=?)");
                    $tc->execute([$kid, $_SESSION['user_id']]);
                    $tcc = (int)$tc->fetchColumn();
                    if ($tcc > 0) echo '<span class="badge bg-warning text-dark badge-sb">' . $tcc . '</span>';
                }
            } catch(Exception $e) {}
            ?>
        </a>
        <a href="<?=$base?>/modules/murid/materi.php" class="<?=isActive('materi')?>"><i class="bi bi-book"></i> Materi Pelajaran</a>
        <a href="<?=$base?>/modules/murid/jadwal.php" class="<?=isActive('jadwal')?>"><i class="bi bi-calendar-week"></i> Jadwal Kelas</a>
    <?php endif; ?>

        <div class="sb-section">Akun</div>
        <a href="<?=$base?>/modules/<?=$userRole?>/profil.php" class="<?=isActive('profil')?>"><i class="bi bi-person-circle"></i> Profil Saya</a>
        <a href="<?=$base?>/logout.php" style="color:rgba(255,100,100,.8)!important;"><i class="bi bi-box-arrow-left"></i> Keluar</a>
    </div>

    <div class="sb-footer">
        <a href="<?=$base?>/modules/<?=$userRole?>/profil.php" class="sb-user" style="text-decoration:none;">
            <div class="avatar-c" style="background:<?=$roleColor?>"><?= e($userInitials) ?></div>
            <div style="overflow:hidden;">
                <div class="uname"><?= e($userName) ?></div>
                <div class="urole"><?= e($roleLabel) ?></div>
            </div>
        </a>
    </div>
</nav>

<!-- ═══ TOPBAR ═══ -->
<header id="topbar">
    <button id="sidebarToggle" onclick="toggleSB()"><i class="bi bi-list" style="font-size:18px;"></i></button>
    <div class="tb-title"><?= e($pageTitle ?? 'Dashboard') ?></div>

    <?php
    $tahunAktif = $profSekolah['tahun_ajaran_aktif'] ?? '2024/2025';
    $semester   = $profSekolah['semester'] ?? 'Ganjil';
    ?>
    <span class="badge" style="background:#f0f4ff;color:var(--primary);font-size:11.5px;padding:5px 10px;">
        <?= e($tahunAktif) ?> · Sem. <?= e($semester) ?>
    </span>

    <!-- Notifikasi -->
    <div class="dropdown">
        <a href="#" class="tb-btn" data-bs-toggle="dropdown">
            <i class="bi bi-bell"></i>
            <?php if ($notifCount > 0): ?>
            <span class="notif-dot"></span>
            <?php endif; ?>
        </a>
        <div class="dropdown-menu dropdown-menu-end shadow" style="width:320px;border-radius:12px;padding:8px;">
            <div class="px-3 py-2 fw-700" style="font-size:13px;color:var(--primary);">
                Notifikasi <?php if ($notifCount > 0): ?><span class="badge bg-danger"><?=$notifCount?></span><?php endif; ?>
            </div>
            <hr class="my-1">
            <?php
            $notifs = [];
            try {
                $nn = getDB()->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT 6");
                $nn->execute([$_SESSION['user_id']]);
                $notifs = $nn->fetchAll();
            } catch (Exception $e) { $notifs = []; }
            if (empty($notifs)):
            ?>
            <div class="text-center py-3 text-muted" style="font-size:13px;">Tidak ada notifikasi</div>
            <?php else: foreach ($notifs as $n): ?>
            <a href="<?= APP_URL ?>/api/baca_notif.php?id=<?=$n['id']?>&r=<?=urlencode($n['link']??'')?>"
               class="dropdown-item d-flex gap-2 align-items-start py-2 <?= $n['dibaca'] ? '' : 'fw-600' ?>"
               style="border-radius:8px;font-size:12.5px;white-space:normal;">
                <i class="bi bi-circle-fill" style="font-size:7px;color:<?=$n['dibaca']?'#cbd5e1':'#3B82F6'?>;margin-top:5px;flex-shrink:0;"></i>
                <div>
                    <div><?= e($n['judul']) ?></div>
                    <small class="text-muted"><?= e(mb_substr($n['pesan'],0,60)) ?></small>
                </div>
            </a>
            <?php endforeach; endif; ?>
            <hr class="my-1">
            <a href="<?=$base?>/modules/<?=$userRole?>/notifikasi.php" class="dropdown-item text-center text-primary" style="font-size:12px;border-radius:8px;">
                Lihat Semua Notifikasi
            </a>
        </div>
    </div>

    <a href="<?=$base?>/modules/<?=$userRole?>/profil.php" class="tb-btn" title="Profil Saya">
        <div class="avatar-c" style="width:28px;height:28px;font-size:11px;background:<?=$roleColor?>;"><?= e($userInitials) ?></div>
    </a>
</header>

<!-- ═══ MAIN CONTENT ═══ -->
<main id="main">

<?php if ($flash): ?>
<div class="alert alert-<?= $flash['type']==='success'?'success':($flash['type']==='error'?'danger':$flash['type']) ?> alert-dismissible fade show mb-3" role="alert">
    <i class="bi bi-<?= $flash['type']==='success'?'check-circle-fill':'exclamation-triangle-fill' ?> me-2"></i>
    <?= e($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>
