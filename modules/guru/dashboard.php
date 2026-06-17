<?php
// modules/guru/dashboard.php v2
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];

// Kelas yang diajar
$kelasDiajar = $db->prepare("
    SELECT DISTINCT k.id, k.nama_kelas, k.tingkat,
                    COUNT(DISTINCT mk.murid_id) as total_murid
    FROM guru_mengajar gm
    JOIN kelas k ON k.id=gm.kelas_id
    LEFT JOIN murid_kelas mk ON mk.kelas_id=k.id AND mk.aktif=1
    WHERE gm.guru_id=? AND k.aktif=1
    GROUP BY k.id ORDER BY k.tingkat, k.nama_kelas
");
$kelasDiajar->execute([$guruId]);
$kelasDiajar = $kelasDiajar->fetchAll();

// Sesi absensi aktif
$sesiAktif = $db->prepare("
    SELECT sa.*, k.nama_kelas, mp.nama as mapel,
           COUNT(DISTINCT da.murid_id) as sudah_absen,
           (SELECT COUNT(*) FROM murid_kelas WHERE kelas_id=sa.kelas_id AND aktif=1) as total_murid
    FROM sesi_absensi sa
    JOIN kelas k ON k.id=sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id=sa.mapel_id
    LEFT JOIN detail_absensi da ON da.sesi_id=sa.id AND da.status='hadir'
    WHERE sa.guru_id=? AND sa.status='aktif' AND sa.batas_waktu_absen >= NOW()
    GROUP BY sa.id ORDER BY sa.tanggal DESC, sa.jam_mulai DESC
");
$sesiAktif->execute([$guruId]);
$sesiAktif = $sesiAktif->fetchAll();

// Statistik
$statSesi = $db->prepare("SELECT COUNT(*) FROM sesi_absensi WHERE guru_id=? AND DATE(tanggal)=CURDATE()")->execute([$guruId]) ? $db->prepare("SELECT COUNT(*) FROM sesi_absensi WHERE guru_id=? AND DATE(tanggal)=CURDATE()") : null;
$statSesiHariIni = 0;
$s = $db->prepare("SELECT COUNT(*) FROM sesi_absensi WHERE guru_id=? AND DATE(tanggal)=CURDATE()");
$s->execute([$guruId]); $statSesiHariIni = (int)$s->fetchColumn();

// Izin pending
$izinPending = $db->prepare("
    SELECT COUNT(*) FROM pengajuan_izin pi
    JOIN murid_kelas mk ON mk.murid_id=pi.murid_id AND mk.aktif=1
    WHERE mk.kelas_id IN (SELECT DISTINCT kelas_id FROM guru_mengajar WHERE guru_id=?)
    AND pi.status_izin='pending'
");
$izinPending->execute([$guruId]);
$izinPending = (int)$izinPending->fetchColumn();

// Tugas yang belum dinilai
$tugasBelumDinilai = $db->prepare("
    SELECT COUNT(*) FROM pengumpulan_tugas pt
    JOIN tugas t ON t.id=pt.tugas_id
    WHERE t.guru_id=? AND pt.nilai IS NULL
");
$tugasBelumDinilai->execute([$guruId]);
$tugasBelumDinilai = (int)$tugasBelumDinilai->fetchColumn();

// Riwayat sesi terbaru
$riwayatSesi = $db->prepare("
    SELECT sa.*, k.nama_kelas, mp.nama as mapel,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM sesi_absensi sa
    JOIN kelas k ON k.id=sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id=sa.mapel_id
    LEFT JOIN detail_absensi da ON da.sesi_id=sa.id
    WHERE sa.guru_id=?
    GROUP BY sa.id ORDER BY sa.created_at DESC LIMIT 7
");
$riwayatSesi->execute([$guruId]);
$riwayatSesi = $riwayatSesi->fetchAll();

// Jadwal hari ini
$hariIni = hariID(date('Y-m-d'));
$jadwalHariIni = $db->prepare("
    SELECT j.*, k.nama_kelas, mp.nama as mapel, mp.kode
    FROM jadwal j JOIN kelas k ON k.id=j.kelas_id
    JOIN mata_pelajaran mp ON mp.id=j.mapel_id
    WHERE j.guru_id=? AND j.hari=? AND j.aktif=1
    ORDER BY j.jam_mulai
");
$jadwalHariIni->execute([$guruId, $hariIni]);
$jadwalHariIni = $jadwalHariIni->fetchAll();

// Pengumuman terbaru
$pengumuman = $db->query("
    SELECT p.judul, p.created_at FROM pengumuman p
    WHERE p.aktif=1 AND p.target IN ('semua','guru')
    ORDER BY p.created_at DESC LIMIT 3
")->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Greeting Banner -->
<div class="rounded-3 p-4 mb-4 text-white" style="background:linear-gradient(135deg,#1A3C6E 0%,#2557A7 100%);">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h5 class="fw-800 mb-1">Selamat datang, <?=e(explode(',', $_SESSION['nama'])[0])?>! 👋</h5>
            <p class="mb-0 opacity-75" style="font-size:13.5px;">
                <?=hariID(date('Y-m-d'))?>, <?=formatTanggalID(date('Y-m-d'))?>
                · Mengajar <strong><?=count($kelasDiajar)?> kelas</strong>
                · Jadwal hari ini: <strong><?=count($jadwalHariIni)?> sesi</strong>
            </p>
        </div>
        <a href="<?=APP_URL?>/modules/guru/buat_sesi.php" class="btn btn-warning fw-700">
            <i class="bi bi-plus-circle me-1"></i>Buat Sesi Absen
        </a>
    </div>
</div>

<!-- Alert Badges -->
<?php if ($izinPending > 0 || $tugasBelumDinilai > 0): ?>
<div class="d-flex flex-wrap gap-2 mb-3">
    <?php if ($izinPending > 0): ?>
    <a href="<?=APP_URL?>/modules/guru/izin_murid.php" class="alert alert-warning py-2 px-3 mb-0 d-flex align-items-center gap-2 text-decoration-none" style="font-size:13px;">
        <i class="bi bi-envelope-exclamation-fill"></i>
        <strong><?=$izinPending?> pengajuan izin/sakit</strong> menunggu persetujuan Anda
    </a>
    <?php endif; ?>
    <?php if ($tugasBelumDinilai > 0): ?>
    <a href="<?=APP_URL?>/modules/guru/tugas.php" class="alert alert-info py-2 px-3 mb-0 d-flex align-items-center gap-2 text-decoration-none" style="font-size:13px;">
        <i class="bi bi-file-earmark-check-fill"></i>
        <strong><?=$tugasBelumDinilai?> tugas</strong> menunggu penilaian Anda
    </a>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Stat Mini -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-card hover-lift">
            <div class="stat-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="bi bi-building"></i></div>
            <div><div class="stat-val"><?=count($kelasDiajar)?></div><div class="stat-label">Kelas Diajar</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card hover-lift">
            <div class="stat-icon" style="background:#dcfce7;color:#15803d;"><i class="bi bi-qr-code"></i></div>
            <div><div class="stat-val"><?=count($sesiAktif)?></div><div class="stat-label">Sesi Aktif</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card hover-lift">
            <div class="stat-icon" style="background:#fef3c7;color:#b45309;"><i class="bi bi-calendar-check"></i></div>
            <div><div class="stat-val"><?=$statSesiHariIni?></div><div class="stat-label">Sesi Hari Ini</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-card hover-lift">
            <div class="stat-icon" style="background:#fce7f3;color:#be185d;"><i class="bi bi-envelope-check"></i></div>
            <div><div class="stat-val"><?=$izinPending?></div><div class="stat-label">Izin Pending</div></div>
        </div>
    </div>
</div>

<div class="row g-3">
    <!-- Kiri: Sesi Aktif + Jadwal Hari Ini -->
    <div class="col-12 col-xl-8">
        <!-- Sesi Aktif -->
        <?php if (!empty($sesiAktif)): ?>
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-qr-code text-success me-2"></i>Sesi Absensi Aktif
                <span class="badge bg-success ms-auto"><?=count($sesiAktif)?> sesi</span>
            </div>
            <div class="card-body p-0">
                <?php foreach ($sesiAktif as $s):
                    $pct = $s['total_murid'] > 0 ? round($s['sudah_absen'] / $s['total_murid'] * 100) : 0;
                ?>
                <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                    <div class="flex-grow-1">
                        <div class="fw-700" style="color:var(--primary);"><?=e($s['nama_kelas'])?> — <?=e($s['mapel'])?></div>
                        <div class="text-muted" style="font-size:12px;">
                            <i class="bi bi-clock me-1"></i><?=substr($s['jam_mulai'],0,5)?>–<?=substr($s['jam_selesai'],0,5)?>
                            <span class="mx-1">·</span>Batas: <?=date('H:i', strtotime($s['batas_waktu_absen']))?>
                        </div>
                        <div class="d-flex align-items-center gap-2 mt-1">
                            <div class="progress flex-grow-1" style="height:6px;max-width:200px;border-radius:4px;">
                                <div class="progress-bar bg-success" style="width:<?=$pct?>%"></div>
                            </div>
                            <small><?=$s['sudah_absen']?>/<?=$s['total_murid']?> hadir (<?=$pct?>%)</small>
                        </div>
                    </div>
                    <a href="<?=APP_URL?>/modules/guru/sesi_absensi.php?id=<?=$s['id']?>"
                       class="btn btn-outline-primary btn-sm flex-shrink-0">
                        <i class="bi bi-qr-code me-1"></i>Lihat QR
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Jadwal Hari Ini -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-calendar-week me-2 text-warning"></i>Jadwal Hari Ini (<?=$hariIni?>)
                <a href="<?=APP_URL?>/modules/guru/jadwal_saya.php" class="btn btn-sm btn-outline-secondary ms-auto">Jadwal Lengkap</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($jadwalHariIni)): ?>
                <div class="text-center py-4 text-muted"><i class="bi bi-calendar-x" style="font-size:30px;"></i><p class="mb-0 mt-2">Tidak ada jadwal hari ini.</p></div>
                <?php else: ?>
                <?php foreach ($jadwalHariIni as $j): ?>
                <div class="d-flex align-items-center gap-3 px-4 py-3 border-bottom">
                    <div style="width:60px;text-align:center;flex-shrink:0;">
                        <div class="fw-800" style="font-size:15px;color:var(--primary);"><?=substr($j['jam_mulai'],0,5)?></div>
                        <div style="font-size:10.5px;color:var(--text-muted);">–<?=substr($j['jam_selesai'],0,5)?></div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-700"><?=e($j['mapel'])?> <span class="badge bg-secondary ms-1" style="font-size:10px;"><?=e($j['kode'])?></span></div>
                        <div class="text-muted" style="font-size:12px;"><?=e($j['nama_kelas'])?> <?=$j['ruangan']?'· '.e($j['ruangan']):''?></div>
                    </div>
                    <a href="<?=APP_URL?>/modules/guru/buat_sesi.php" class="btn btn-success btn-sm">
                        <i class="bi bi-plus me-1"></i>Buat Sesi
                    </a>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- Riwayat Sesi -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history me-2"></i>Riwayat Sesi Absensi
                <a href="<?=APP_URL?>/modules/guru/sesi_absensi.php" class="btn btn-sm btn-outline-primary ms-auto">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:12.5px;">
                        <thead><tr><th>Kelas / Mapel</th><th>Tanggal</th><th>H</th><th>A</th><th>Total</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (empty($riwayatSesi)): ?>
                            <tr><td colspan="6" class="text-center py-3 text-muted">Belum ada sesi.</td></tr>
                            <?php else: ?>
                            <?php foreach ($riwayatSesi as $r):
                                $sb=['aktif'=>'success','selesai'=>'secondary','dibatalkan'=>'danger'];
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-600"><?=e($r['nama_kelas'])?></div>
                                    <small class="text-muted"><?=e($r['mapel'])?></small>
                                </td>
                                <td><?=formatTanggalID($r['tanggal'])?></td>
                                <td><span class="badge bg-success"><?=$r['hadir']?></span></td>
                                <td><span class="badge bg-danger"><?=$r['alpha']?></span></td>
                                <td><?=$r['total']?></td>
                                <td><span class="badge bg-<?=$sb[$r['status']]?>" style="font-size:10px;"><?=ucfirst($r['status'])?></span></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Kanan -->
    <div class="col-12 col-xl-4">
        <!-- Kelas yang Diajar -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-building me-2 text-primary"></i>Kelas Saya</div>
            <div class="card-body p-0">
                <?php if (empty($kelasDiajar)): ?>
                <div class="text-center py-3 text-muted"><small>Belum ada kelas.</small></div>
                <?php else: foreach ($kelasDiajar as $k): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div class="avatar-c" style="width:36px;height:36px;font-size:13px;background:var(--primary);"><?=e(mb_substr($k['nama_kelas'],0,2))?></div>
                    <div class="flex-grow-1">
                        <div class="fw-700" style="font-size:13px;"><?=e($k['nama_kelas'])?></div>
                        <small class="text-muted"><?=$k['total_murid']?> murid</small>
                    </div>
                    <a href="<?=APP_URL?>/modules/guru/rekap_absensi.php?kelas_id=<?=$k['id']?>" class="btn btn-outline-primary btn-sm" title="Rekap">
                        <i class="bi bi-table"></i>
                    </a>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Pengumuman -->
        <div class="card">
            <div class="card-header"><i class="bi bi-megaphone me-2"></i>Pengumuman</div>
            <div class="card-body p-0">
                <?php if (empty($pengumuman)): ?>
                <div class="text-center py-3 text-muted"><small>Tidak ada pengumuman.</small></div>
                <?php else: foreach ($pengumuman as $p): ?>
                <div class="px-3 py-2 border-bottom">
                    <div class="fw-600" style="font-size:12.5px;"><?=e($p['judul'])?></div>
                    <small class="text-muted"><?=formatTanggalID($p['created_at'])?></small>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
