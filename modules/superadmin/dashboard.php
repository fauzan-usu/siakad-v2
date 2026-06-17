<?php
// modules/superadmin/dashboard.php v2
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

$stats = [
    'guru'   => $db->query("SELECT COUNT(*) FROM users WHERE role='guru' AND aktif=1")->fetchColumn(),
    'murid'  => $db->query("SELECT COUNT(*) FROM users WHERE role='murid' AND aktif=1")->fetchColumn(),
    'kelas'  => $db->query("SELECT COUNT(*) FROM kelas WHERE aktif=1")->fetchColumn(),
    'sesi_hari_ini' => $db->query("SELECT COUNT(*) FROM sesi_absensi WHERE DATE(tanggal)=CURDATE()")->fetchColumn(),
];

// Rekap absensi 7 hari terakhir untuk grafik
$grafikData = $db->query("
    SELECT DATE(sa.tanggal) as tgl,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha
    FROM sesi_absensi sa
    LEFT JOIN detail_absensi da ON da.sesi_id=sa.id
    WHERE sa.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 DAY)
    GROUP BY DATE(sa.tanggal) ORDER BY tgl
")->fetchAll();

// Sesi hari ini
$sesiHariIni = $db->query("
    SELECT sa.*, k.nama_kelas, mp.nama as mapel, u.nama as guru,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(da.id) as total
    FROM sesi_absensi sa
    JOIN kelas k ON k.id=sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id=sa.mapel_id
    JOIN users u ON u.id=sa.guru_id
    LEFT JOIN detail_absensi da ON da.sesi_id=sa.id
    WHERE DATE(sa.tanggal)=CURDATE()
    GROUP BY sa.id ORDER BY sa.jam_mulai
")->fetchAll();

// Izin pending
$izinPending = $db->query("
    SELECT COUNT(*) FROM pengajuan_izin WHERE status_izin='pending'
")->fetchColumn();

// Tugas belum dinilai
$tugasPending = $db->query("
    SELECT COUNT(*) FROM pengumpulan_tugas WHERE nilai IS NULL
")->fetchColumn();

// Murid terbaru
$muridBaru = $db->query("
    SELECT u.*, k.nama_kelas FROM users u
    LEFT JOIN murid_kelas mk ON mk.murid_id=u.id AND mk.aktif=1
    LEFT JOIN kelas k ON k.id=mk.kelas_id
    WHERE u.role='murid' ORDER BY u.created_at DESC LIMIT 5
")->fetchAll();

$pageTitle = 'Dashboard';
include __DIR__ . '/../../includes/header.php';

// Prepare chart data
$chartLabels = $chartHadir = $chartAlpha = [];
foreach ($grafikData as $g) {
    $chartLabels[] = hariID($g['tgl']) . ' ' . date('d/m', strtotime($g['tgl']));
    $chartHadir[]  = (int)$g['hadir'];
    $chartAlpha[]  = (int)$g['alpha'];
}
?>

<!-- STAT CARDS -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['guru','Total Guru','person-badge','#dbeafe','#1d4ed8','/modules/superadmin/guru.php'],
        ['murid','Total Murid','people','#dcfce7','#15803d','/modules/superadmin/murid.php'],
        ['kelas','Total Kelas','building','#fef3c7','#b45309','/modules/superadmin/kelas.php'],
        ['sesi_hari_ini','Sesi Absensi Hari Ini','clipboard-check','#fce7f3','#be185d','#'],
    ] as [$k,$l,$ico,$bg,$col,$link]): ?>
    <div class="col-6 col-xl-3">
        <a href="<?=$link?>" style="text-decoration:none;">
            <div class="stat-card hover-lift">
                <div class="stat-icon" style="background:<?=$bg?>;color:<?=$col?>;"><i class="bi bi-<?=$ico?>"></i></div>
                <div>
                    <div class="stat-val"><?=$stats[$k]?></div>
                    <div class="stat-label"><?=$l?></div>
                </div>
            </div>
        </a>
    </div>
    <?php endforeach; ?>
</div>

<!-- ALERT BADGES -->
<?php if ($izinPending > 0 || $tugasPending > 0): ?>
<div class="row g-2 mb-3">
    <?php if ($izinPending > 0): ?>
    <div class="col-auto">
        <div class="alert alert-warning py-2 px-3 mb-0 d-flex align-items-center gap-2" style="font-size:13px;">
            <i class="bi bi-envelope-exclamation-fill"></i>
            <strong><?=$izinPending?> pengajuan izin</strong> menunggu persetujuan guru.
        </div>
    </div>
    <?php endif; ?>
    <?php if ($tugasPending > 0): ?>
    <div class="col-auto">
        <div class="alert alert-info py-2 px-3 mb-0 d-flex align-items-center gap-2" style="font-size:13px;">
            <i class="bi bi-file-earmark-check-fill"></i>
            <strong><?=$tugasPending?> tugas</strong> belum dinilai guru.
        </div>
    </div>
    <?php endif; ?>
</div>
<?php endif; ?>

<div class="row g-3">
    <!-- Grafik Kehadiran -->
    <div class="col-12 col-xl-8">
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-bar-chart-line me-2 text-primary"></i>Tren Kehadiran 7 Hari Terakhir
            </div>
            <div class="card-body">
                <canvas id="chartKehadiran" height="120"></canvas>
            </div>
        </div>

        <!-- Sesi Hari Ini -->
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clipboard-check me-2 text-success"></i>Sesi Absensi Hari Ini
                <span class="badge bg-success ms-auto"><?=formatTanggalID(date('Y-m-d'))?></span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($sesiHariIni)): ?>
                <div class="text-center py-4 text-muted"><i class="bi bi-calendar-x" style="font-size:32px;"></i><p class="mt-2 mb-0">Belum ada sesi absensi hari ini.</p></div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>Kelas</th><th>Mapel</th><th>Guru</th><th>Waktu</th><th>Hadir/Total</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php foreach ($sesiHariIni as $s):
                                $sbadge=['aktif'=>'success','selesai'=>'secondary','dibatalkan'=>'danger'];
                                $pct = $s['total']>0?round($s['hadir']/$s['total']*100):0;
                            ?>
                            <tr>
                                <td><strong><?=e($s['nama_kelas'])?></strong></td>
                                <td><?=e($s['mapel'])?></td>
                                <td><?=e($s['guru'])?></td>
                                <td><small><?=substr($s['jam_mulai'],0,5)?>–<?=substr($s['jam_selesai'],0,5)?></small></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="progress flex-grow-1" style="height:6px;width:60px;border-radius:4px;">
                                            <div class="progress-bar bg-success" style="width:<?=$pct?>%"></div>
                                        </div>
                                        <small><?=$s['hadir']?>/<?=$s['total']?></small>
                                    </div>
                                </td>
                                <td><span class="badge bg-<?=$sbadge[$s['status']]?>"><?=ucfirst($s['status'])?></span></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Panel Kanan -->
    <div class="col-12 col-xl-4">
        <!-- Quick Actions -->
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-lightning me-2 text-warning"></i>Aksi Cepat</div>
            <div class="card-body d-grid gap-2">
                <a href="<?=APP_URL?>/modules/superadmin/guru.php?action=tambah" class="btn btn-outline-primary btn-sm"><i class="bi bi-person-plus me-2"></i>Tambah Guru</a>
                <a href="<?=APP_URL?>/modules/superadmin/murid.php?action=tambah" class="btn btn-outline-success btn-sm"><i class="bi bi-person-plus me-2"></i>Tambah Murid</a>
                <a href="<?=APP_URL?>/modules/superadmin/kelas.php?action=tambah" class="btn btn-outline-warning btn-sm"><i class="bi bi-plus-circle me-2"></i>Buat Kelas</a>
                <a href="<?=APP_URL?>/modules/superadmin/pengumuman.php?action=tambah" class="btn btn-outline-info btn-sm"><i class="bi bi-megaphone me-2"></i>Buat Pengumuman</a>
                <a href="<?=APP_URL?>/modules/superadmin/absensi.php" class="btn btn-outline-danger btn-sm"><i class="bi bi-table me-2"></i>Rekap Absensi</a>
            </div>
        </div>

        <!-- Murid Terbaru -->
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-2 text-success"></i>Murid Terbaru</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <?php foreach ($muridBaru as $m): ?>
                    <li class="list-group-item d-flex align-items-center gap-3 px-3 py-2">
                        <div class="avatar-c" style="width:32px;height:32px;font-size:11px;background:#10B981;"><?=getInitials($m['nama'])?></div>
                        <div class="flex-grow-1" style="min-width:0;">
                            <div class="fw-600 text-truncate" style="font-size:13px;"><?=e($m['nama'])?></div>
                            <small class="text-muted"><?=$m['nama_kelas']?e($m['nama_kelas']):'Belum ada kelas'?> · <?=e($m['nis']??'-')?></small>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>

<?php
$labelsJson = json_encode($chartLabels);
$hadirJson  = json_encode($chartHadir);
$alphaJson  = json_encode($chartAlpha);
$extraJS = <<<JS
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
const ctx = document.getElementById('chartKehadiran');
if (ctx) {
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: $labelsJson,
            datasets: [
                { label: 'Hadir', data: $hadirJson, backgroundColor: '#22c55e', borderRadius: 6 },
                { label: 'Alpha', data: $alphaJson, backgroundColor: '#ef4444', borderRadius: 6 },
            ]
        },
        options: {
            responsive: true, plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
        }
    });
}
</script>
JS;
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
