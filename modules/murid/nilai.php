<?php
// modules/murid/nilai.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db      = getDB();
$muridId = $_SESSION['user_id'];

$kelasMurid = $db->prepare("SELECT kelas_id FROM murid_kelas WHERE murid_id=? AND aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasId = $kelasMurid->fetchColumn();

$mapelF = (int)($_GET['mapel_id'] ?? 0);
$semF   = sanitize($_GET['semester'] ?? '');

// Daftar mapel yang ada nilainya
$mapelList = $db->prepare("SELECT DISTINCT mp.id,mp.nama FROM nilai n JOIN mata_pelajaran mp ON mp.id=n.mapel_id WHERE n.murid_id=? ORDER BY mp.nama");
$mapelList->execute([$muridId]);
$mapelList = $mapelList->fetchAll();

// Rekap per mapel
$sqlRekap = "SELECT mp.id,mp.nama,mp.kkm,ROUND(AVG(n.nilai_angka),1) as rata,COUNT(n.id) as jml,MIN(n.nilai_angka) as min_v,MAX(n.nilai_angka) as max_v FROM nilai n JOIN mata_pelajaran mp ON mp.id=n.mapel_id WHERE n.murid_id=?";
$paramsR = [$muridId];
if ($semF) { $sqlRekap .= " AND n.semester=?"; $paramsR[] = $semF; }
$sqlRekap .= " GROUP BY mp.id ORDER BY mp.nama";
$rekapMapel = $db->prepare($sqlRekap);
$rekapMapel->execute($paramsR);
$rekapMapel = $rekapMapel->fetchAll();

// Detail nilai
$sql = "SELECT n.*,mp.nama as mapel,mp.kkm,u.nama as guru FROM nilai n JOIN mata_pelajaran mp ON mp.id=n.mapel_id JOIN users u ON u.id=n.guru_id WHERE n.murid_id=?";
$params = [$muridId];
if ($mapelF) { $sql .= " AND n.mapel_id=?"; $params[] = $mapelF; }
if ($semF)   { $sql .= " AND n.semester=?"; $params[] = $semF; }
$sql .= " ORDER BY n.tanggal DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$nilaiList = $stmt->fetchAll();

// Overall rata-rata
$overall = $db->prepare("SELECT ROUND(AVG(nilai_angka),1) as avg_all FROM nilai WHERE murid_id=?" . ($semF ? " AND semester=?" : ""));
$overall->execute($semF ? [$muridId,$semF] : [$muridId]);
$avgAll = (float)($overall->fetchColumn() ?: 0);

$pageTitle = 'Nilai Saya';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Nilai Saya</h4><p class="page-sub">Rekap nilai akademik per mata pelajaran</p></div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-end">
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Mata Pelajaran</label>
                <select name="mapel_id" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($mapelList as $m): ?>
                    <option value="<?=$m['id']?>" <?=$mapelF==$m['id']?'selected':''?>><?=e($m['nama'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Semester</label>
                <select name="semester" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <option value="Ganjil" <?=$semF==='Ganjil'?'selected':''?>>Ganjil</option>
                    <option value="Genap"  <?=$semF==='Genap'?'selected':''?>>Genap</option>
                </select>
            </div>
            <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<!-- Overall Average -->
<div class="card mb-4" style="background:linear-gradient(135deg,#1A3C6E,#2557A7);color:#fff;border:none;">
    <div class="card-body d-flex align-items-center justify-content-between">
        <div>
            <div style="font-size:13px;opacity:.8;">Rata-rata Keseluruhan</div>
            <div class="fw-800" style="font-size:32px;"><?=$avgAll?></div>
        </div>
        <i class="bi bi-award" style="font-size:48px;opacity:.3;"></i>
    </div>
</div>

<!-- Rekap Per Mapel -->
<div class="row g-3 mb-4">
    <?php foreach ($rekapMapel as $r):
        $rata = (float)$r['rata']; $kkm = (int)$r['kkm'];
        $tuntas = $rata >= $kkm;
        $warna = $rata>=90?'#22c55e':($rata>=$kkm?'#3b82f6':'#ef4444');
    ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 hover-lift">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start">
                    <div>
                        <div class="fw-700" style="color:var(--primary);font-size:14px;"><?=e($r['nama'])?></div>
                        <small class="text-muted"><?=$r['jml']?> nilai · KKM: <?=$kkm?></small>
                    </div>
                    <div class="nilai-circle" style="background:<?=$warna?>20;color:<?=$warna?>;width:50px;height:50px;font-size:16px;"><?=$rata?></div>
                </div>
                <div class="d-flex justify-content-between mt-2" style="font-size:12px;color:var(--text-muted);">
                    <span>Min: <?=$r['min_v']?></span><span>Max: <?=$r['max_v']?></span>
                </div>
                <span class="badge <?=$tuntas?'bg-success':'bg-danger'?> mt-2"><?=$tuntas?'Tuntas':'Belum Tuntas'?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>

<!-- Detail Nilai -->
<div class="card">
    <div class="card-header"><i class="bi bi-table me-2"></i>Detail Riwayat Nilai <span class="badge bg-primary ms-auto"><?=count($nilaiList)?> entri</span></div>
    <div class="card-body p-0">
        <?php if (empty($nilaiList)): ?>
        <div class="text-center py-5 text-muted"><i class="bi bi-journal-x" style="font-size:36px;"></i><p class="mt-2">Belum ada nilai tercatat.</p></div>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:12.5px;">
                <thead><tr><th>Tanggal</th><th>Mapel</th><th>Jenis</th><th>Nilai</th><th>Predikat</th><th>Keterangan</th><th>Guru</th></tr></thead>
                <tbody>
                <?php foreach ($nilaiList as $n):
                    $warna = (float)$n['nilai_angka']>=90?'#22c55e':((float)$n['nilai_angka']>=(int)$n['kkm']?'#3b82f6':'#ef4444');
                ?>
                <tr>
                    <td><small><?=formatTanggalID($n['tanggal'])?></small></td>
                    <td><?=e($n['mapel'])?></td>
                    <td><span class="badge bg-secondary"><?=e($n['jenis_nilai'])?></span></td>
                    <td><span class="fw-800" style="color:<?=$warna?>;font-size:14px;"><?=$n['nilai_angka']?></span></td>
                    <td><?=nilaiLabel((float)$n['nilai_angka'])?></td>
                    <td><small class="text-muted"><?=$n['keterangan']?e($n['keterangan']):'-'?></small></td>
                    <td><small><?=e($n['guru'])?></small></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
