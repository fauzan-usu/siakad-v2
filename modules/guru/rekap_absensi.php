<?php
// modules/guru/rekap_absensi.php — Rekap Absensi per Kelas (Guru)
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');

$db     = getDB();
$guruId = $_SESSION['user_id'];
$bulan  = (int)($_GET['bulan'] ?? date('n'));
$tahun  = (int)($_GET['tahun'] ?? date('Y'));
$kelasF = (int)($_GET['kelas_id'] ?? 0);
$mapelF = (int)($_GET['mapel_id'] ?? 0);

$namaBulan=['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];

// Kelas yang diajar guru ini
$kelasList = $db->prepare("
    SELECT DISTINCT k.id, k.nama_kelas, k.tingkat
    FROM guru_mengajar gm JOIN kelas k ON k.id=gm.kelas_id
    WHERE gm.guru_id=? AND k.aktif=1 ORDER BY k.tingkat, k.nama_kelas
");
$kelasList->execute([$guruId]);
$kelasList = $kelasList->fetchAll();

// Mapel yang diajar
$mapelGuru = $db->prepare("
    SELECT DISTINCT mp.id, mp.nama
    FROM guru_mengajar gm JOIN mata_pelajaran mp ON mp.id=gm.mapel_id
    WHERE gm.guru_id=? ORDER BY mp.nama
");
$mapelGuru->execute([$guruId]);
$mapelGuru = $mapelGuru->fetchAll();

// Rekap per murid
$sqlRekap = "
    SELECT u.id, u.nama,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
           COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM users u
    JOIN murid_kelas mk ON mk.murid_id=u.id AND mk.aktif=1
    LEFT JOIN detail_absensi da ON da.murid_id=u.id
    LEFT JOIN sesi_absensi sa ON sa.id=da.sesi_id
        AND sa.guru_id=?
        AND MONTH(sa.tanggal)=? AND YEAR(sa.tanggal)=?
        AND (? = 0 OR sa.kelas_id=?)
        AND (? = 0 OR sa.mapel_id=?)
    WHERE u.role='murid' AND u.aktif=1
";
$paramsR = [$guruId, $bulan, $tahun, $kelasF, $kelasF ?: 0, $mapelF, $mapelF ?: 0];
if ($kelasF) { $sqlRekap .= " AND mk.kelas_id=?"; $paramsR[] = $kelasF; } else {
    // Hanya kelas yang diajar guru ini
    $sqlRekap .= " AND mk.kelas_id IN (SELECT DISTINCT kelas_id FROM guru_mengajar WHERE guru_id=?)";
    $paramsR[] = $guruId;
}
$sqlRekap .= " GROUP BY u.id ORDER BY u.nama";
$rekapStmt = $db->prepare($sqlRekap);
$rekapStmt->execute($paramsR);
$rekap = $rekapStmt->fetchAll();

$pageTitle = 'Rekap Absensi';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="row g-2 align-items-end">
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Bulan</label>
                <select name="bulan" class="form-select form-select-sm">
                    <?php for($i=1;$i<=12;$i++): ?>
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
                    <option value="">Semua</option>
                    <?php foreach($kelasList as $k): ?>
                    <option value="<?=$k['id']?>" <?=$kelasF==(int)$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label mb-1" style="font-size:12px;">Mapel</label>
                <select name="mapel_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach($mapelGuru as $m): ?>
                    <option value="<?=$m['id']?>" <?=$mapelF==(int)$m['id']?'selected':''?>><?=e($m['nama'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto">
                <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
                <a href="<?=APP_URL?>/api/export_absensi.php?bulan=<?=$bulan?>&tahun=<?=$tahun?>&kelas_id=<?=$kelasF?>&mapel_id=<?=$mapelF?>" class="btn btn-success btn-sm">
                    <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export Excel
                </a>
                <a href="?" class="btn btn-outline-secondary btn-sm ms-1">Reset</a>
            </div>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-table me-2"></i>Rekap Absensi — <?=$namaBulan[$bulan]?> <?=$tahun?></span>
        <span class="badge bg-primary"><?=count($rekap)?> murid</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>#</th><th>Nama Murid</th>
                        <th class="text-center">Hadir</th>
                        <th class="text-center">Izin</th>
                        <th class="text-center">Sakit</th>
                        <th class="text-center">Alpha</th>
                        <th class="text-center">Total</th>
                        <th>%</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if(empty($rekap)): ?>
                    <tr><td colspan="8" class="text-center py-4 text-muted">Tidak ada data.</td></tr>
                    <?php else: ?>
                    <?php foreach($rekap as $i=>$m):
                        $pct = $m['total']>0?round($m['hadir']/$m['total']*100):0;
                    ?>
                    <tr>
                        <td><?=$i+1?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-circle" style="width:28px;height:28px;font-size:10px;background:var(--primary);"><?=getInitials($m['nama'])?></div>
                                <?=e($m['nama'])?>
                            </div>
                        </td>
                        <td class="text-center"><span class="badge bg-success"><?=$m['hadir']?></span></td>
                        <td class="text-center"><span class="badge bg-warning text-dark"><?=$m['izin']?></span></td>
                        <td class="text-center"><span class="badge bg-info text-dark"><?=$m['sakit']?></span></td>
                        <td class="text-center"><span class="badge bg-danger"><?=$m['alpha']?></span></td>
                        <td class="text-center"><?=$m['total']?></td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <div class="progress" style="width:60px;height:7px;border-radius:5px;">
                                    <div class="progress-bar <?=$pct>=75?'bg-success':($pct>=50?'bg-warning':'bg-danger')?>"
                                         style="width:<?=$pct?>%"></div>
                                </div>
                                <small style="font-size:11px;min-width:28px;"><?=$pct?>%</small>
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>
