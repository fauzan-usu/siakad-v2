<?php
// modules/murid/riwayat_absensi.php — Riwayat Lengkap Absensi Murid
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');

$db      = getDB();
$muridId = $_SESSION['user_id'];

// Filter
$bulan    = (int)($_GET['bulan'] ?? date('n'));
$tahun    = (int)($_GET['tahun'] ?? date('Y'));
$statusF  = sanitize($_GET['status'] ?? '');
$mapelF   = (int)($_GET['mapel_id'] ?? 0);

// Rekap total per status (filtered month)
$rekap = $db->prepare("
    SELECT
        COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
        COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
        COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
        COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
        COUNT(da.id) as total
    FROM detail_absensi da
    JOIN sesi_absensi sa ON sa.id = da.sesi_id
    WHERE da.murid_id = ?
      AND MONTH(sa.tanggal) = ? AND YEAR(sa.tanggal) = ?
");
$rekap->execute([$muridId, $bulan, $tahun]);
$rekap = $rekap->fetch();

// Riwayat (filtered)
$sql = "
    SELECT da.*, sa.tanggal, sa.jam_mulai, sa.jam_selesai,
           k.nama_kelas, mp.nama as mapel, mp.id as mapel_id,
           u.nama as guru
    FROM detail_absensi da
    JOIN sesi_absensi sa ON sa.id = da.sesi_id
    JOIN kelas k ON k.id = sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
    JOIN users u ON u.id = sa.guru_id
    WHERE da.murid_id = ?
      AND MONTH(sa.tanggal) = ? AND YEAR(sa.tanggal) = ?
";
$params = [$muridId, $bulan, $tahun];
if ($statusF) { $sql .= " AND da.status = ?"; $params[] = $statusF; }
if ($mapelF)  { $sql .= " AND mp.id = ?";     $params[] = $mapelF; }
$sql .= " ORDER BY sa.tanggal DESC, sa.jam_mulai DESC";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();

// Daftar mapel untuk filter
$mapelList = $db->prepare("
    SELECT DISTINCT mp.id, mp.nama
    FROM detail_absensi da
    JOIN sesi_absensi sa ON sa.id = da.sesi_id
    JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
    WHERE da.murid_id = ?
    ORDER BY mp.nama
");
$mapelList->execute([$muridId]);
$mapelList = $mapelList->fetchAll();

$namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$pct = $rekap['total'] > 0 ? round($rekap['hadir'] / $rekap['total'] * 100) : 0;

$pageTitle = 'Riwayat Absensi';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= APP_URL ?>/modules/murid/dashboard.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left"></i>
    </a>
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Riwayat Absensi Saya</h5>
</div>

<!-- Filter Bulan + Status -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                    <option value="<?= $i ?>" <?= $bulan === $i ? 'selected' : '' ?>><?= $namaBulan[$i] ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    <?php for ($y = date('Y'); $y >= date('Y') - 3; $y--): ?>
                    <option value="<?= $y ?>" <?= $tahun === $y ? 'selected' : '' ?>><?= $y ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach (['hadir'=>'Hadir','izin'=>'Izin','sakit'=>'Sakit','alpha'=>'Alpha'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $statusF === $v ? 'selected' : '' ?>><?= $l ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($mapelList as $m): ?>
                    <option value="<?= $m['id'] ?>" <?= $mapelF === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['nama']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
                <a href="?" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
            </div>
        </form>
    </div>
</div>

<!-- Rekap Bar -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['hadir', 'Hadir',   'success', 'check-circle'],
        ['izin',  'Izin',    'warning', 'file-earmark-text'],
        ['sakit', 'Sakit',   'info',    'heart-pulse'],
        ['alpha', 'Alpha',   'danger',  'x-circle'],
    ] as [$k, $l, $c, $ico]): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:var(--bs-<?= $c ?>-bg-subtle,#f0f9ff);color:var(--bs-<?= $c ?>);">
                <i class="bi bi-<?= $ico ?>"></i>
            </div>
            <div>
                <div class="stat-val" style="color:var(--bs-<?= $c ?>);"><?= $rekap[$k] ?></div>
                <div class="stat-label"><?= $l ?> — <?= $rekap['total'] > 0 ? round($rekap[$k]/$rekap['total']*100) : 0 ?>%</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Progress Kehadiran -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="fw-700">Persentase Kehadiran — <?= $namaBulan[$bulan] ?> <?= $tahun ?></span>
            <strong style="color:<?= $pct >= 75 ? '#15803d' : ($pct >= 50 ? '#b45309' : '#b91c1c') ?>;"><?= $pct ?>%</strong>
        </div>
        <div class="progress" style="height:12px;border-radius:8px;">
            <div class="progress-bar <?= $pct >= 75 ? 'bg-success' : ($pct >= 50 ? 'bg-warning' : 'bg-danger') ?>"
                 style="width:<?= $pct ?>%;border-radius:8px;"></div>
        </div>
        <small class="text-muted"><?= $rekap['hadir'] ?> hadir dari <?= $rekap['total'] ?> pertemuan</small>
        <?php if ($pct < 75): ?>
        <div class="alert alert-warning mt-2 mb-0 py-2" style="font-size:12.5px;">
            <i class="bi bi-exclamation-triangle me-1"></i>
            Kehadiran Anda di bawah 75%. Perhatikan ketentuan minimal kehadiran sekolah.
        </div>
        <?php endif; ?>
    </div>
</div>

<!-- Tabel Riwayat -->
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Detail Riwayat Absensi</span>
        <span class="badge bg-primary"><?= count($riwayat) ?> record</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($riwayat)): ?>
        <div class="text-center py-5 text-muted">
            <i class="bi bi-journal-x" style="font-size:40px;"></i>
            <p class="mt-2 mb-0">Tidak ada data absensi untuk periode yang dipilih.</p>
        </div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr>
                        <th width="40">#</th>
                        <th>Hari/Tanggal</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru</th>
                        <th>Waktu</th>
                        <th>Status</th>
                        <th>Metode</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($riwayat as $i => $r): ?>
                    <tr>
                        <td class="text-muted"><?= $i+1 ?></td>
                        <td>
                            <div class="fw-600" style="font-size:12.5px;"><?= hariID($r['tanggal']) ?></div>
                            <small class="text-muted"><?= formatTanggalID($r['tanggal']) ?></small>
                        </td>
                        <td>
                            <div style="font-size:13px;"><?= e($r['mapel']) ?></div>
                            <small class="text-muted"><?= e($r['nama_kelas']) ?></small>
                        </td>
                        <td><small><?= e($r['guru']) ?></small></td>
                        <td>
                            <small><?= substr($r['jam_mulai'],0,5) ?>–<?= substr($r['jam_selesai'],0,5) ?></small><br>
                            <?php if ($r['waktu_absen']): ?>
                            <small class="text-success">✓ <?= date('H:i', strtotime($r['waktu_absen'])) ?></small>
                            <?php endif; ?>
                        </td>
                        <td><?= statusBadge($r['status']) ?></td>
                        <td>
                            <?php
                            $ml = ['qr_scan'=>['QR','success'],'manual_sistem'=>['Sistem','info'],'guru_manual'=>['Guru','warning']];
                            if ($r['metode_absen'] && isset($ml[$r['metode_absen']])):
                                [$lbl,$cls] = $ml[$r['metode_absen']];
                            ?>
                            <span class="badge bg-<?= $cls ?> text-<?= $cls==='warning'?'dark':'white' ?>" style="font-size:10.5px;"><?= $lbl ?></span>
                            <?php else: echo '<span class="text-muted">—</span>'; endif; ?>
                        </td>
                        <td><small class="text-muted"><?= $r['keterangan'] ? e($r['keterangan']) : '—' ?></small></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
