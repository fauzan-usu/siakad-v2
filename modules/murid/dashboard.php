<?php
// modules/murid/dashboard.php v2
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db      = getDB();
$muridId = $_SESSION['user_id'];

// Kelas murid
$kelasMurid = $db->prepare("SELECT k.*,mk.nomor_absen FROM murid_kelas mk JOIN kelas k ON k.id=mk.kelas_id WHERE mk.murid_id=? AND mk.aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasMurid = $kelasMurid->fetch();

// Rekap absensi bulan ini
$rekap = $db->prepare("SELECT COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir, COUNT(CASE WHEN da.status='izin' THEN 1 END) as izin, COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit, COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha, COUNT(da.id) as total FROM detail_absensi da JOIN sesi_absensi sa ON sa.id=da.sesi_id WHERE da.murid_id=? AND MONTH(sa.tanggal)=MONTH(CURDATE()) AND YEAR(sa.tanggal)=YEAR(CURDATE())");
$rekap->execute([$muridId]);
$rekap = $rekap->fetch();
$pct = $rekap['total'] > 0 ? round($rekap['hadir'] / $rekap['total'] * 100) : 0;

// Sesi absensi aktif
$sesiAktif = null;
if ($kelasMurid) {
    $s = $db->prepare("SELECT sa.*,mp.nama as mapel,u.nama as guru FROM sesi_absensi sa JOIN mata_pelajaran mp ON mp.id=sa.mapel_id JOIN users u ON u.id=sa.guru_id WHERE sa.kelas_id=? AND sa.status='aktif' AND sa.batas_waktu_absen>=NOW() ORDER BY sa.created_at DESC LIMIT 1");
    $s->execute([$kelasMurid['id']]);
    $sesiAktif = $s->fetch();
    if ($sesiAktif) {
        $c = $db->prepare("SELECT * FROM detail_absensi WHERE sesi_id=? AND murid_id=?");
        $c->execute([$sesiAktif['id'], $muridId]);
        $sesiAktif['absen_saya'] = $c->fetch();
    }
}

// Tugas yang belum dikumpulkan
$tugasBelum = $db->prepare("
    SELECT t.*,mp.nama as mapel FROM tugas t JOIN mata_pelajaran mp ON mp.id=t.mapel_id
    WHERE t.kelas_id=? AND t.aktif=1 AND t.deadline>NOW()
      AND t.id NOT IN (SELECT tugas_id FROM pengumpulan_tugas WHERE murid_id=?)
    ORDER BY t.deadline
");
$tugasBelum->execute([$kelasMurid['id'] ?? 0, $muridId]);
$tugasBelum = $kelasMurid ? $tugasBelum->fetchAll() : [];

// Nilai terbaru
$nilaiTerbaru = $db->prepare("SELECT n.*,mp.nama as mapel,mp.kkm FROM nilai n JOIN mata_pelajaran mp ON mp.id=n.mapel_id WHERE n.murid_id=? ORDER BY n.created_at DESC LIMIT 5");
$nilaiTerbaru->execute([$muridId]);
$nilaiTerbaru = $nilaiTerbaru->fetchAll();

// Jadwal hari ini
$hariIni     = hariID(date('Y-m-d'));
$jadwalHariIni = null;
if ($kelasMurid) {
    $s = $db->prepare("SELECT j.*,mp.nama as mapel,u.nama as guru FROM jadwal j JOIN mata_pelajaran mp ON mp.id=j.mapel_id JOIN users u ON u.id=j.guru_id WHERE j.kelas_id=? AND j.hari=? AND j.aktif=1 ORDER BY j.jam_mulai");
    $s->execute([$kelasMurid['id'], $hariIni]);
    $jadwalHariIni = $s->fetchAll();
}

// Riwayat absensi terbaru
$riwayat = $db->prepare("SELECT da.*,sa.tanggal,sa.jam_mulai,mp.nama as mapel FROM detail_absensi da JOIN sesi_absensi sa ON sa.id=da.sesi_id JOIN mata_pelajaran mp ON mp.id=sa.mapel_id WHERE da.murid_id=? ORDER BY sa.tanggal DESC, sa.jam_mulai DESC LIMIT 6");
$riwayat->execute([$muridId]);
$riwayat = $riwayat->fetchAll();

// Pengumuman
$pengumuman = $db->query("SELECT p.judul,p.isi,p.created_at,u.nama as penulis,p.prioritas FROM pengumuman p JOIN users u ON u.id=p.penulis_id WHERE p.aktif=1 AND p.target IN ('semua','murid') ORDER BY p.created_at DESC LIMIT 3")->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Greeting -->
<div class="rounded-3 p-4 mb-4 text-white" style="background:linear-gradient(135deg,#059669 0%,#10b981 100%);">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
        <div>
            <h5 class="fw-800 mb-1">Halo, <?=e(explode(' ',$_SESSION['nama'])[0])?>! 👋</h5>
            <p class="mb-0 opacity-75" style="font-size:13.5px;">
                <?=hariID(date('Y-m-d'))?>, <?=formatTanggalID(date('Y-m-d'))?>
                <?php if ($kelasMurid): ?> · Kelas <strong><?=e($kelasMurid['nama_kelas'])?></strong> · No. Absen <strong><?=$kelasMurid['nomor_absen']??'—'?></strong><?php endif; ?>
            </p>
        </div>
        <?php if ($sesiAktif && !($sesiAktif['absen_saya']['status'] ?? null === 'hadir')): ?>
        <a href="<?=APP_URL?>/modules/murid/absen_qr.php?token=<?=urlencode($sesiAktif['token_qr'])?>" class="btn btn-warning fw-700 animate-pulse">
            <i class="bi bi-qr-code-scan me-1"></i>Absen Sekarang!
        </a>
        <?php endif; ?>
    </div>
</div>

<!-- Notif Sesi Aktif -->
<?php if ($sesiAktif): ?>
<div class="alert alert-<?=($sesiAktif['absen_saya']['status']??'')=='hadir'?'success':'warning'?> d-flex gap-3 align-items-center mb-3">
    <i class="bi bi-<?=($sesiAktif['absen_saya']['status']??'')=='hadir'?'check-circle-fill':'bell-fill'?>" style="font-size:22px;flex-shrink:0;"></i>
    <div class="flex-grow-1">
        <strong><?=($sesiAktif['absen_saya']['status']??'')=='hadir'?'Anda sudah absen!':'⚠️ Ada sesi absensi aktif!'?></strong><br>
        <small><?=e($sesiAktif['mapel'])?> — <?=e($sesiAktif['guru'])?> · Batas: <?=date('H:i',strtotime($sesiAktif['batas_waktu_absen']))?></small>
    </div>
    <?php if (($sesiAktif['absen_saya']['status']??'') !== 'hadir'): ?>
    <div class="flex-shrink-0 d-flex gap-2">
        <a href="<?=APP_URL?>/modules/murid/absen_qr.php?token=<?=urlencode($sesiAktif['token_qr'])?>" class="btn btn-warning btn-sm fw-700"><i class="bi bi-qr-code-scan me-1"></i>Scan QR</a>
        <a href="<?=APP_URL?>/modules/murid/absen_manual.php" class="btn btn-outline-warning btn-sm">Manual</a>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<!-- Alert Tugas -->
<?php if (!empty($tugasBelum)): ?>
<div class="alert alert-info d-flex gap-3 align-items-center mb-3">
    <i class="bi bi-file-earmark-check-fill" style="font-size:22px;flex-shrink:0;"></i>
    <div class="flex-grow-1">
        <strong><?=count($tugasBelum)?> tugas</strong> menunggu dikumpulkan.
        <?php foreach (array_slice($tugasBelum,0,2) as $t): ?>
        <br><small>· <?=e($t['judul'])?> (deadline: <?=date('d/m H:i',strtotime($t['deadline']))?>) </small>
        <?php endforeach; ?>
    </div>
    <a href="<?=APP_URL?>/modules/murid/tugas.php" class="btn btn-info btn-sm text-white flex-shrink-0">Lihat Tugas</a>
</div>
<?php endif; ?>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['hadir','Hadir Bulan Ini','check-circle','#dcfce7','#15803d'],
        ['izin','Izin','file-earmark-text','#fef3c7','#b45309'],
        ['sakit','Sakit','heart-pulse','#e0f2fe','#0369a1'],
        ['alpha','Alpha','x-circle','#fee2e2','#b91c1c'],
    ] as [$k,$l,$ico,$bg,$col]): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card hover-lift">
            <div class="stat-icon" style="background:<?=$bg?>;color:<?=$col?>;"><i class="bi bi-<?=$ico?>"></i></div>
            <div>
                <div class="stat-val" style="color:<?=$col?>;"><?=$rekap[$k]?></div>
                <div class="stat-label"><?=$l?></div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<div class="row g-3">
    <!-- Riwayat + Jadwal Hari Ini -->
    <div class="col-12 col-xl-7">
        <!-- Jadwal Hari Ini -->
        <?php if ($jadwalHariIni): ?>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-calendar-day me-2 text-warning"></i>Jadwal Hari Ini (<?=$hariIni?>)</div>
            <div class="card-body p-0">
                <?php foreach ($jadwalHariIni as $j): ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div style="width:56px;text-align:center;flex-shrink:0;">
                        <div class="fw-800" style="font-size:13px;color:var(--primary);"><?=substr($j['jam_mulai'],0,5)?></div>
                        <small class="text-muted">–<?=substr($j['jam_selesai'],0,5)?></small>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-600" style="font-size:13px;"><?=e($j['mapel'])?></div>
                        <small class="text-muted"><?=e($j['guru'])?><?=$j['ruangan']?' · '.e($j['ruangan']):''?></small>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Riwayat Absensi -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history me-2"></i>Riwayat Absensi Terbaru
                <a href="<?=APP_URL?>/modules/murid/riwayat_absensi.php" class="btn btn-sm btn-outline-primary ms-auto">Lihat Semua</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($riwayat)): ?>
                <div class="text-center py-4 text-muted"><p class="mb-0">Belum ada riwayat absensi.</p></div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:12.5px;">
                        <thead><tr><th>Tanggal</th><th>Mapel</th><th>Status</th><th>Jam</th></tr></thead>
                        <tbody>
                            <?php foreach ($riwayat as $r): ?>
                            <tr>
                                <td><small><?=hariID($r['tanggal'])?>, <?=formatTanggalID($r['tanggal'])?></small></td>
                                <td><?=e($r['mapel'])?></td>
                                <td><?=statusBadge($r['status'])?></td>
                                <td><small><?=substr($r['jam_mulai'],0,5)?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Kanan -->
    <div class="col-12 col-xl-5">
        <!-- Kehadiran Bulan Ini -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-pie-chart me-2"></i>Kehadiran Bulan Ini</div>
            <div class="card-body text-center">
                <div style="position:relative;display:inline-block;width:110px;height:110px;">
                    <svg viewBox="0 0 120 120" width="110" height="110">
                        <circle cx="60" cy="60" r="50" fill="none" stroke="#e2e8f0" stroke-width="13"/>
                        <circle cx="60" cy="60" r="50" fill="none"
                                stroke="<?=$pct>=75?'#22c55e':($pct>=50?'#f59e0b':'#ef4444')?>"
                                stroke-width="13"
                                stroke-dasharray="<?=round($pct*3.14)?> 314"
                                stroke-dashoffset="78.5"
                                transform="rotate(-90 60 60)"/>
                    </svg>
                    <div style="position:absolute;top:50%;left:50%;transform:translate(-50%,-50%);font-weight:800;font-size:20px;color:var(--primary);"><?=$pct?>%</div>
                </div>
                <p class="text-muted mb-0 mt-2" style="font-size:13px;"><?=$rekap['hadir']?> dari <?=$rekap['total']?> pertemuan</p>
                <?php if ($pct < 75): ?>
                <div class="alert alert-warning py-1 px-2 mt-2 mb-0" style="font-size:12px;">⚠️ Kehadiran di bawah 75%</div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Nilai Terbaru -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-bar-chart me-2"></i>Nilai Terbaru
                <a href="<?=APP_URL?>/modules/murid/nilai.php" class="btn btn-sm btn-outline-primary ms-auto">Semua Nilai</a>
            </div>
            <div class="card-body p-0">
                <?php if (empty($nilaiTerbaru)): ?>
                <div class="text-center py-3 text-muted"><small>Belum ada nilai.</small></div>
                <?php else: foreach ($nilaiTerbaru as $n):
                    $warna = (float)$n['nilai_angka'] >= 90?'#22c55e':((float)$n['nilai_angka'] >= (int)$n['kkm']?'#3b82f6':'#ef4444');
                ?>
                <div class="d-flex align-items-center gap-3 px-3 py-2 border-bottom">
                    <div style="width:40px;height:40px;border-radius:10px;background:<?=$warna?>20;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:14px;color:<?=$warna?>;flex-shrink:0;"><?=$n['nilai_angka']?></div>
                    <div class="flex-grow-1">
                        <div style="font-size:12.5px;font-weight:600;"><?=e($n['mapel'])?></div>
                        <small class="text-muted"><?=e($n['jenis_nilai'])?> · <?=formatTanggalID($n['tanggal'])?></small>
                    </div>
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
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <?php if ($p['prioritas']==='urgent'): ?><span class="badge bg-danger" style="font-size:9px;">URGENT</span><?php elseif ($p['prioritas']==='penting'): ?><span class="badge bg-warning text-dark" style="font-size:9px;">PENTING</span><?php endif; ?>
                        <div class="fw-600" style="font-size:12.5px;"><?=e($p['judul'])?></div>
                    </div>
                    <small class="text-muted"><?=e($p['penulis'])?> · <?=formatTanggalID($p['created_at'])?></small>
                </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
