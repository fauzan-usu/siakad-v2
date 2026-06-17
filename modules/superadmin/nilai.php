<?php
// modules/superadmin/nilai.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

$kelasF = (int)($_GET['kelas_id'] ?? 0);
$mapelF = (int)($_GET['mapel_id'] ?? 0);
$semF   = sanitize($_GET['semester'] ?? '');
$taF    = sanitize($_GET['tahun_ajaran'] ?? '2024/2025');

$kelasList = $db->query("SELECT id,nama_kelas FROM kelas WHERE aktif=1 ORDER BY tingkat,nama_kelas")->fetchAll();
$mapelList = $db->query("SELECT id,nama,kode,kkm FROM mata_pelajaran WHERE aktif=1 ORDER BY nama")->fetchAll();

// Rekap rata-rata per murid per mapel
$sql = "
    SELECT u.id, u.nama, u.nis, k.nama_kelas, mp.nama as mapel, mp.kkm,
           COUNT(n.id) as jumlah_nilai,
           ROUND(AVG(n.nilai_angka),1) as rata_rata,
           MIN(n.nilai_angka) as nilai_min,
           MAX(n.nilai_angka) as nilai_max,
           COUNT(CASE WHEN n.jenis_nilai='UTS' THEN 1 END) as ada_uts,
           COUNT(CASE WHEN n.jenis_nilai='UAS' THEN 1 END) as ada_uas
    FROM users u
    JOIN murid_kelas mk ON mk.murid_id=u.id AND mk.aktif=1
    JOIN kelas k ON k.id=mk.kelas_id
    LEFT JOIN nilai n ON n.murid_id=u.id AND n.tahun_ajaran=? AND (''=? OR n.semester=?)
    LEFT JOIN mata_pelajaran mp ON mp.id=n.mapel_id
    WHERE u.role='murid' AND u.aktif=1
";
$params = [$taF, $semF, $semF];
if ($kelasF) { $sql .= " AND mk.kelas_id=?"; $params[] = $kelasF; }
if ($mapelF) { $sql .= " AND n.mapel_id=?"; $params[] = $mapelF; }
$sql .= " GROUP BY u.id, n.mapel_id ORDER BY k.nama_kelas, u.nama, mp.nama";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$rekapNilai = $stmt->fetchAll();

$pageTitle = 'Rekap Nilai Murid';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Rekap Nilai Murid</h4><p class="page-sub">Ringkasan nilai per murid dan mata pelajaran</p></div>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Tahun Ajaran</label>
                <input type="text" name="tahun_ajaran" class="form-control form-control-sm" value="<?=e($taF)?>" style="width:110px;">
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Semester</label>
                <select name="semester" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="Ganjil" <?=$semF==='Ganjil'?'selected':''?>>Ganjil</option>
                    <option value="Genap" <?=$semF==='Genap'?'selected':''?>>Genap</option>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Kelas</label>
                <select name="kelas_id" class="form-select form-select-sm">
                    <option value="">Semua Kelas</option>
                    <?php foreach ($kelasList as $k): ?>
                    <option value="<?=$k['id']?>" <?=$kelasF==$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($mapelList as $m): ?>
                    <option value="<?=$m['id']?>" <?=$mapelF==$m['id']?'selected':''?>><?=e($m['nama'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <i class="bi bi-bar-chart-line me-2 text-primary"></i>Rekap Nilai
        <span class="badge bg-primary ms-auto"><?=count($rekapNilai)?> data</span>
    </div>
    <div class="card-body p-0">
        <?php if (empty($rekapNilai)): ?>
        <div class="text-center py-5 text-muted"><i class="bi bi-table" style="font-size:36px;"></i><p class="mt-2">Tidak ada data nilai.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:12.5px;">
                <thead><tr><th>#</th><th>Murid</th><th>Kelas</th><th>Mata Pelajaran</th><th>Jml Nilai</th><th>Min</th><th>Max</th><th>Rata-rata</th><th>KKM</th><th>Predikat</th></tr></thead>
                <tbody>
                    <?php foreach ($rekapNilai as $i => $r): if (!$r['mapel']) continue;
                        $rata  = (float)$r['rata_rata'];
                        $kkm   = (int)$r['kkm'];
                        $tuntas = $rata >= $kkm;
                        $warna  = $rata >= 90 ? '#22c55e' : ($rata >= 75 ? '#3b82f6' : ($rata >= 60 ? '#f59e0b' : '#ef4444'));
                    ?>
                    <tr>
                        <td><?=$i+1?></td>
                        <td>
                            <div class="fw-600"><?=e($r['nama'])?></div>
                            <small class="text-muted">NIS: <?=e($r['nis']??'-')?></small>
                        </td>
                        <td><span class="badge bg-info text-dark"><?=e($r['nama_kelas'])?></span></td>
                        <td><?=e($r['mapel'])?></td>
                        <td class="text-center"><?=$r['jumlah_nilai']?></td>
                        <td class="text-center"><?=$r['nilai_min']?></td>
                        <td class="text-center"><?=$r['nilai_max']?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="nilai-circle" style="width:38px;height:38px;background:<?=$warna?>20;color:<?=$warna?>;font-size:13px;">
                                    <?=$rata?>
                                </div>
                            </div>
                        </td>
                        <td><?=$kkm?></td>
                        <td>
                            <?php if ($tuntas): ?>
                            <span class="badge bg-success">Tuntas</span>
                            <?php else: ?>
                            <span class="badge bg-danger">Remedial</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
