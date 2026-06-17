<?php
// modules/superadmin/absensi.php — Rekap Absensi Global
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db = getDB();

// Filter
$bulan    = (int)($_GET['bulan']    ?? date('n'));
$tahun    = (int)($_GET['tahun']    ?? date('Y'));
$kelasF   = (int)($_GET['kelas_id'] ?? 0);
$mapelF   = (int)($_GET['mapel_id'] ?? 0);

$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni',
              'Juli','Agustus','September','Oktober','November','Desember'];

// ── STATISTIK GLOBAL ─────────────────────────────────────────
$sqlStat = "
    SELECT
        COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
        COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
        COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
        COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
        COUNT(da.id) as total
    FROM detail_absensi da
    JOIN sesi_absensi sa ON sa.id = da.sesi_id
    WHERE MONTH(sa.tanggal)=? AND YEAR(sa.tanggal)=?
";
$paramStat = [$bulan, $tahun];
if ($kelasF) { $sqlStat .= " AND sa.kelas_id=?"; $paramStat[] = $kelasF; }
if ($mapelF) { $sqlStat .= " AND sa.mapel_id=?"; $paramStat[] = $mapelF; }
$stat = $db->prepare($sqlStat);
$stat->execute($paramStat);
$stat = $stat->fetch();

// ── REKAP PER MURID ──────────────────────────────────────────
$sqlRekap = "
    SELECT u.id, u.nama, k.nama_kelas,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
           COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM users u
    JOIN murid_kelas mk ON mk.murid_id = u.id AND mk.aktif=1
    JOIN kelas k ON k.id = mk.kelas_id
    LEFT JOIN detail_absensi da ON da.murid_id = u.id
    LEFT JOIN sesi_absensi sa ON sa.id = da.sesi_id
        AND MONTH(sa.tanggal)=? AND YEAR(sa.tanggal)=?
        AND (? = 0 OR sa.kelas_id=?)
        AND (? = 0 OR sa.mapel_id=?)
    WHERE u.role='murid' AND u.aktif=1
";
$paramRekap = [$bulan, $tahun, $kelasF, $kelasF ?: 0, $mapelF, $mapelF ?: 0];
if ($kelasF) { $sqlRekap .= " AND mk.kelas_id=?"; $paramRekap[] = $kelasF; }
$sqlRekap .= " GROUP BY u.id, k.id ORDER BY k.nama_kelas, u.nama";

$rekapMurid = $db->prepare($sqlRekap);
$rekapMurid->execute($paramRekap);
$rekapMurid = $rekapMurid->fetchAll();

// Untuk filter dropdown
$kelasList = $db->query("SELECT id, nama_kelas FROM kelas WHERE aktif=1 ORDER BY tingkat, nama_kelas")->fetchAll();
$mapelList = $db->query("SELECT id, nama FROM mata_pelajaran WHERE aktif=1 ORDER BY nama")->fetchAll();

// ── REKAP PER SESI ───────────────────────────────────────────
$sqlSesi = "
    SELECT sa.id, sa.tanggal, sa.jam_mulai, sa.jam_selesai, sa.status,
           k.nama_kelas, mp.nama as mapel, u.nama as guru,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM sesi_absensi sa
    JOIN kelas k ON k.id = sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
    JOIN users u ON u.id = sa.guru_id
    LEFT JOIN detail_absensi da ON da.sesi_id = sa.id
    WHERE MONTH(sa.tanggal)=? AND YEAR(sa.tanggal)=?
";
$paramSesi = [$bulan, $tahun];
if ($kelasF) { $sqlSesi .= " AND sa.kelas_id=?"; $paramSesi[] = $kelasF; }
if ($mapelF) { $sqlSesi .= " AND sa.mapel_id=?"; $paramSesi[] = $mapelF; }
$sqlSesi .= " GROUP BY sa.id ORDER BY sa.tanggal DESC, sa.jam_mulai DESC LIMIT 50";

$rekapSesi = $db->prepare($sqlSesi);
$rekapSesi->execute($paramSesi);
$rekapSesi = $rekapSesi->fetchAll();

$pct = $stat['total'] > 0 ? round($stat['hadir'] / $stat['total'] * 100) : 0;

$pageTitle = 'Rekap Absensi Global';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php for ($i=1;$i<=12;$i++): ?>
                    <option value="<?=$i?>" <?=$bulan===$i?'selected':''?>><?=$namaBulan[$i]?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Tahun</label>
                <select name="tahun" class="form-select form-select-sm">
                    <?php for($y=date('Y');$y>=date('Y')-3;$y--): ?>
                    <option value="<?=$y?>" <?=$tahun===$y?'selected':''?>><?=$y?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Kelas</label>
                <select name="kelas_id" class="form-select form-select-sm">
                    <option value="">Semua Kelas</option>
                    <?php foreach($kelasList as $k): ?>
                    <option value="<?=$k['id']?>" <?=$kelasF==(int)$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select form-select-sm">
                    <option value="">Semua Mapel</option>
                    <?php foreach($mapelList as $m): ?>
                    <option value="<?=$m['id']?>" <?=$mapelF==(int)$m['id']?'selected':''?>><?=e($m['nama'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-filter me-1"></i>Filter</button>
                <a href="<?=APP_URL?>/api/export_absensi.php?bulan=<?=$bulan?>&tahun=<?=$tahun?>&kelas_id=<?=$kelasF?>&mapel_id=<?=$mapelF?>" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Excel
                </a>
                <a href="?" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
            </div>
        </form>
    </div>
</div>

<h6 class="section-heading mb-3">Rekap <?= $namaBulan[$bulan] ?> <?= $tahun ?></h6>

<!-- Stat Cards -->
<div class="row g-3 mb-4">
    <?php foreach ([
        ['hadir','Hadir','success','check-circle'],
        ['izin','Izin','warning','file-earmark-text'],
        ['sakit','Sakit','info','heart-pulse'],
        ['alpha','Alpha','danger','x-circle'],
    ] as [$k,$l,$c,$ico]): ?>
    <div class="col-6 col-md-3">
        <div class="stat-card">
            <div class="stat-icon" style="background:var(--bs-<?=$c?>-bg-subtle,#f0f9ff);">
                <i class="bi bi-<?=$ico?>" style="color:var(--bs-<?=$c?>);"></i>
            </div>
            <div>
                <div class="stat-val"><?=$stat[$k]?></div>
                <div class="stat-label"><?=$l?> (<?=$stat['total']>0?round($stat[$k]/$stat['total']*100):0?>%)</div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Progress Global -->
<div class="card mb-4">
    <div class="card-body">
        <div class="d-flex justify-content-between mb-2">
            <span class="fw-700">Tingkat Kehadiran Global</span>
            <strong style="color:<?=$pct>=75?'#15803d':($pct>=50?'#b45309':'#b91c1c')?>"><?=$pct?>%</strong>
        </div>
        <div class="progress" style="height:14px;border-radius:8px;">
            <div class="progress-bar <?=$pct>=75?'bg-success':($pct>=50?'bg-warning':'bg-danger')?>"
                 style="width:<?=$pct?>%;border-radius:8px;"></div>
        </div>
        <small class="text-muted"><?=$stat['hadir']?> hadir dari total <?=$stat['total']?> catatan absensi</small>
    </div>
</div>

<div class="row g-3">
    <!-- Rekap Per Murid -->
    <div class="col-12 col-xl-8">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-2"></i>Rekap Per Murid</span>
                <span class="badge bg-primary"><?=count($rekapMurid)?> murid</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:13px;">
                        <thead>
                            <tr><th>#</th><th>Nama Murid</th><th>Kelas</th><th>H</th><th>I</th><th>S</th><th>A</th><th>Total</th><th>%</th></tr>
                        </thead>
                        <tbody>
                            <?php if(empty($rekapMurid)): ?>
                            <tr><td colspan="9" class="text-center py-4 text-muted">Tidak ada data.</td></tr>
                            <?php else: ?>
                            <?php foreach($rekapMurid as $i=>$m):
                                $pctM = $m['total']>0?round($m['hadir']/$m['total']*100):0;
                            ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle" style="width:28px;height:28px;font-size:10px;background:var(--primary);"><?=getInitials($m['nama'])?></div>
                                        <?=e($m['nama'])?>
                                    </div>
                                </td>
                                <td><span class="badge bg-light text-dark border"><?=e($m['nama_kelas'])?></span></td>
                                <td><span class="badge bg-success"><?=$m['hadir']?></span></td>
                                <td><span class="badge bg-warning text-dark"><?=$m['izin']?></span></td>
                                <td><span class="badge bg-info text-dark"><?=$m['sakit']?></span></td>
                                <td><span class="badge bg-danger"><?=$m['alpha']?></span></td>
                                <td><?=$m['total']?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="progress flex-grow-1" style="height:6px;width:50px;border-radius:4px;">
                                            <div class="progress-bar <?=$pctM>=75?'bg-success':($pctM>=50?'bg-warning':'bg-danger')?>"
                                                 style="width:<?=$pctM?>%"></div>
                                        </div>
                                        <small style="font-size:11px;"><?=$pctM?>%</small>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Rekap Per Sesi -->
    <div class="col-12 col-xl-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-calendar3 me-2"></i>Sesi Absensi (<?=count($rekapSesi)?>)</div>
            <div class="card-body p-0">
                <?php if(empty($rekapSesi)): ?>
                <div class="text-center py-4 text-muted"><small>Tidak ada sesi absensi.</small></div>
                <?php else: ?>
                <div style="max-height:450px;overflow-y:auto;">
                    <?php foreach($rekapSesi as $s):
                        $sbadge=['aktif'=>'success','selesai'=>'secondary','dibatalkan'=>'danger'];
                    ?>
                    <div class="border-bottom px-3 py-2">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <div class="fw-600" style="font-size:12.5px;color:var(--primary);">
                                    <?=e($s['nama_kelas'])?> — <?=e($s['mapel'])?>
                                </div>
                                <div class="text-muted" style="font-size:11.5px;">
                                    <?=formatTanggalID($s['tanggal'])?> · <?=substr($s['jam_mulai'],0,5)?>–<?=substr($s['jam_selesai'],0,5)?>
                                </div>
                            </div>
                            <span class="badge bg-<?=$sbadge[$s['status']]?>" style="font-size:10px;"><?=$s['status']?></span>
                        </div>
                        <div class="d-flex gap-2 mt-1">
                            <span class="badge bg-success" style="font-size:10.5px;">H: <?=$s['hadir']?></span>
                            <span class="badge bg-danger" style="font-size:10.5px;">A: <?=$s['alpha']?></span>
                            <small class="text-muted"><?=$s['total']?> total</small>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
