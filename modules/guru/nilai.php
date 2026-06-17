<?php
// modules/guru/nilai.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];

// Simpan nilai
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_nilai'])) {
    $murid   = (int)($_POST['murid_id']  ?? 0);
    $kelas   = (int)($_POST['kelas_id']  ?? 0);
    $mapel   = (int)($_POST['mapel_id']  ?? 0);
    $jenis   = sanitize($_POST['jenis_nilai'] ?? '');
    $angka   = (float)($_POST['nilai_angka'] ?? 0);
    $ket     = sanitize($_POST['keterangan'] ?? '');
    $tgl     = sanitize($_POST['tanggal'] ?? date('Y-m-d'));
    $sem     = sanitize($_POST['semester'] ?? 'Ganjil');
    $ta      = sanitize($_POST['tahun_ajaran'] ?? '2024/2025');

    if ($murid && $kelas && $mapel && $jenis && $angka >= 0 && $angka <= 100) {
        $db->prepare("INSERT INTO nilai (murid_id,kelas_id,mapel_id,guru_id,jenis_nilai,nilai_angka,keterangan,tanggal,tahun_ajaran,semester) VALUES (?,?,?,?,?,?,?,?,?,?)")
           ->execute([$murid,$kelas,$mapel,$guruId,$jenis,$angka,$ket?:null,$tgl,$ta,$sem]);
        setFlash('success', 'Nilai berhasil disimpan.');
        // Notifikasi ke murid
        addNotif($murid, 'Nilai Baru Masuk', "Nilai $jenis untuk mapel telah diinput.", 'info', APP_URL . '/modules/murid/nilai.php');
    } else {
        setFlash('error', 'Data nilai tidak valid. Pastikan nilai antara 0–100.');
    }
    header('Location: ' . APP_URL . '/modules/guru/nilai.php?kelas_id=' . $kelas . '&mapel_id=' . $mapel); exit;
}

// Hapus nilai
if ($_GET['action'] ?? '' === 'hapus') {
    $nid = (int)($_GET['id'] ?? 0);
    $db->prepare("DELETE FROM nilai WHERE id=? AND guru_id=?")->execute([$nid, $guruId]);
    setFlash('success', 'Nilai dihapus.');
    header('Location: ' . APP_URL . '/modules/guru/nilai.php'); exit;
}

// Filter
$kelasF  = (int)($_GET['kelas_id'] ?? 0);
$mapelF  = (int)($_GET['mapel_id'] ?? 0);
$jenisF  = sanitize($_GET['jenis'] ?? '');
$semF    = sanitize($_GET['semester'] ?? '');
$taF     = sanitize($_GET['tahun_ajaran'] ?? '2024/2025');

// Kelas & mapel guru
$kelasList = $db->prepare("
    SELECT DISTINCT k.id, k.nama_kelas FROM guru_mengajar gm
    JOIN kelas k ON k.id=gm.kelas_id WHERE gm.guru_id=? AND k.aktif=1
    ORDER BY k.tingkat, k.nama_kelas
");
$kelasList->execute([$guruId]);
$kelasList = $kelasList->fetchAll();

$mapelByKelas = [];
$q = $db->prepare("SELECT gm.kelas_id, mp.id, mp.nama, mp.kode, mp.kkm FROM guru_mengajar gm JOIN mata_pelajaran mp ON mp.id=gm.mapel_id WHERE gm.guru_id=?");
$q->execute([$guruId]);
foreach ($q->fetchAll() as $r) $mapelByKelas[$r['kelas_id']][] = $r;

// Murid di kelas yang dipilih
$muridList = [];
if ($kelasF) {
    $s = $db->prepare("SELECT u.id, u.nama, mk.nomor_absen FROM murid_kelas mk JOIN users u ON u.id=mk.murid_id WHERE mk.kelas_id=? AND mk.aktif=1 ORDER BY mk.nomor_absen, u.nama");
    $s->execute([$kelasF]);
    $muridList = $s->fetchAll();
}

// Daftar nilai
$nilaiList = [];
if ($kelasF && $mapelF) {
    $sql = "SELECT n.*, u.nama as murid_nama, u.nis FROM nilai n JOIN users u ON u.id=n.murid_id WHERE n.guru_id=? AND n.kelas_id=? AND n.mapel_id=? AND n.tahun_ajaran=?";
    $params = [$guruId, $kelasF, $mapelF, $taF];
    if ($jenisF) { $sql .= " AND n.jenis_nilai=?"; $params[] = $jenisF; }
    if ($semF)   { $sql .= " AND n.semester=?"; $params[] = $semF; }
    $sql .= " ORDER BY n.tanggal DESC, u.nama";
    $s = $db->prepare($sql);
    $s->execute($params);
    $nilaiList = $s->fetchAll();
}

// Rekap rata-rata per murid
$rekapRata = [];
if ($kelasF && $mapelF) {
    $s = $db->prepare("SELECT n.murid_id, u.nama, u.nis, ROUND(AVG(n.nilai_angka),1) as rata, COUNT(*) as jml, MIN(n.nilai_angka) as min_val, MAX(n.nilai_angka) as max_val FROM nilai n JOIN users u ON u.id=n.murid_id WHERE n.guru_id=? AND n.kelas_id=? AND n.mapel_id=? AND n.tahun_ajaran=? GROUP BY n.murid_id ORDER BY u.nama");
    $s->execute([$guruId, $kelasF, $mapelF, $taF]);
    $rekapRata = $s->fetchAll();
}

$kkm = 0;
if ($kelasF && $mapelF) {
    $k = $db->prepare("SELECT kkm FROM mata_pelajaran WHERE id=?");
    $k->execute([$mapelF]);
    $kkm = (int)$k->fetchColumn();
}

$pageTitle   = 'Input Nilai';
$mapelJson   = json_encode($mapelByKelas);
$jenisNilai  = ['Harian','UTS','UAS','Tugas','Praktik'];
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Input & Kelola Nilai</h4><p class="page-sub">Masukkan nilai murid per mata pelajaran</p></div>
</div>

<!-- Filter -->
<div class="card mb-4">
    <div class="card-body py-2">
        <form method="GET" class="d-flex flex-wrap gap-2 align-items-end">
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Kelas</label>
                <select name="kelas_id" id="filterKelas" class="form-select form-select-sm" style="width:130px;">
                    <option value="">— Pilih Kelas —</option>
                    <?php foreach ($kelasList as $k): ?>
                    <option value="<?=$k['id']?>" <?=$kelasF==$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Mapel</label>
                <select name="mapel_id" id="filterMapel" class="form-select form-select-sm" style="width:160px;">
                    <option value="">— Pilih Mapel —</option>
                    <?php if ($kelasF && isset($mapelByKelas[$kelasF])): foreach ($mapelByKelas[$kelasF] as $m): ?>
                    <option value="<?=$m['id']?>" <?=$mapelF==$m['id']?'selected':''?>><?=e($m['nama'])?></option>
                    <?php endforeach; endif; ?>
                </select>
            </div>
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Jenis</label>
                <select name="jenis" class="form-select form-select-sm">
                    <option value="">Semua</option>
                    <?php foreach ($jenisNilai as $j): ?>
                    <option value="<?=$j?>" <?=$jenisF===$j?'selected':''?>><?=$j?></option>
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
            <div>
                <label class="form-label mb-1" style="font-size:11.5px;">Tahun Ajaran</label>
                <input type="text" name="tahun_ajaran" class="form-control form-control-sm" value="<?=e($taF)?>" style="width:100px;">
            </div>
            <button class="btn btn-primary btn-sm"><i class="bi bi-search me-1"></i>Tampilkan</button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<?php if ($kelasF && $mapelF): ?>
<div class="row g-3">
    <!-- Form Input Nilai -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-pencil-square me-2 text-primary"></i>Input Nilai Baru</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="save_nilai" value="1">
                    <input type="hidden" name="kelas_id" value="<?=$kelasF?>">
                    <input type="hidden" name="mapel_id" value="<?=$mapelF?>">
                    <div class="mb-3">
                        <label class="form-label">Murid <span class="text-danger">*</span></label>
                        <select name="murid_id" class="form-select form-select-sm" required>
                            <option value="">— Pilih Murid —</option>
                            <?php foreach ($muridList as $m): ?>
                            <option value="<?=$m['id']?>"><?=$m['nomor_absen']?? '?'?>. <?=e($m['nama'])?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Jenis Nilai <span class="text-danger">*</span></label>
                        <select name="jenis_nilai" class="form-select form-select-sm" required>
                            <?php foreach ($jenisNilai as $j): ?>
                            <option value="<?=$j?>"><?=$j?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nilai (0–100) <span class="text-danger">*</span></label>
                        <input type="number" name="nilai_angka" class="form-control form-control-sm" min="0" max="100" step="0.5" required>
                        <?php if ($kkm): ?><div class="form-text">KKM: <strong><?=$kkm?></strong></div><?php endif; ?>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col">
                            <label class="form-label">Tanggal</label>
                            <input type="date" name="tanggal" class="form-control form-control-sm" value="<?=date('Y-m-d')?>">
                        </div>
                        <div class="col">
                            <label class="form-label">Semester</label>
                            <select name="semester" class="form-select form-select-sm">
                                <option value="Ganjil">Ganjil</option>
                                <option value="Genap">Genap</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control form-control-sm" placeholder="Contoh: Ulangan Harian Bab 2">
                    </div>
                    <input type="hidden" name="tahun_ajaran" value="<?=e($taF)?>">
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-save me-1"></i>Simpan Nilai
                    </button>
                </form>
            </div>
        </div>

        <!-- Rekap Rata-rata -->
        <?php if (!empty($rekapRata)): ?>
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-bar-chart me-2"></i>Rata-rata Kelas</div>
            <div class="card-body p-0">
                <?php foreach ($rekapRata as $r):
                    $warna = $r['rata'] >= 90?'#22c55e':($r['rata'] >= $kkm?'#3b82f6':($r['rata'] >= 60?'#f59e0b':'#ef4444'));
                ?>
                <div class="d-flex align-items-center gap-2 px-3 py-2 border-bottom">
                    <div style="width:36px;height:36px;border-radius:50%;background:<?=$warna?>20;display:flex;align-items:center;justify-content:center;font-weight:800;font-size:12px;color:<?=$warna?>;flex-shrink:0;"><?=$r['rata']?></div>
                    <div class="flex-grow-1" style="min-width:0;">
                        <div class="fw-600 text-truncate" style="font-size:12.5px;"><?=e($r['nama'])?></div>
                        <small class="text-muted"><?=$r['jml']?> nilai · Min:<?=$r['min_val']?> Max:<?=$r['max_val']?></small>
                    </div>
                    <?php if ($kkm && $r['rata'] < $kkm): ?>
                    <span class="badge bg-danger" style="font-size:9px;">Remedial</span>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- Daftar Nilai -->
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-table me-2"></i>Daftar Nilai
                <span class="badge bg-primary ms-auto"><?=count($nilaiList)?> entri</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($nilaiList)): ?>
                <div class="text-center py-5 text-muted"><i class="bi bi-journal-x" style="font-size:36px;"></i><p class="mt-2">Belum ada nilai. Tambahkan di form kiri.</p></div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:12.5px;">
                        <thead><tr><th>#</th><th>Murid</th><th>Jenis</th><th>Nilai</th><th>Ket.</th><th>Tanggal</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php foreach ($nilaiList as $i => $n):
                                $warna = (float)$n['nilai_angka'] >= 90?'#22c55e':((float)$n['nilai_angka'] >= $kkm?'#3b82f6':((float)$n['nilai_angka'] >= 60?'#f59e0b':'#ef4444'));
                            ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td>
                                    <div class="fw-600"><?=e($n['murid_nama'])?></div>
                                    <small class="text-muted">NIS: <?=e($n['nis']??'-')?></small>
                                </td>
                                <td><span class="badge bg-secondary"><?=e($n['jenis_nilai'])?></span></td>
                                <td>
                                    <span class="fw-800" style="font-size:15px;color:<?=$warna?>;"><?=$n['nilai_angka']?></span>
                                    <?php if ($kkm && (float)$n['nilai_angka'] < $kkm): ?>
                                    <span class="badge bg-danger ms-1" style="font-size:9px;">BT</span>
                                    <?php else: ?>
                                    <span class="badge bg-success ms-1" style="font-size:9px;">T</span>
                                    <?php endif; ?>
                                </td>
                                <td><small><?=e($n['keterangan']??'-')?></small></td>
                                <td><small><?=formatTanggalID($n['tanggal'])?></small></td>
                                <td>
                                    <a href="?action=hapus&id=<?=$n['id']?>&kelas_id=<?=$kelasF?>&mapel_id=<?=$mapelF?>"
                                       class="btn btn-danger btn-sm" onclick="return confirm('Hapus nilai ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?php else: ?>
<div class="card"><div class="card-body text-center py-5 text-muted">
    <i class="bi bi-filter-circle" style="font-size:40px;"></i>
    <p class="mt-3 mb-0">Pilih <strong>kelas</strong> dan <strong>mata pelajaran</strong> di atas untuk melihat dan menginput nilai.</p>
</div></div>
<?php endif; ?>

<?php
$extraJS = <<<JS
<script>
const md = $mapelJson;
const fk = document.getElementById('filterKelas');
const fm = document.getElementById('filterMapel');
if (fk) {
    fk.addEventListener('change', function() {
        const kid = this.value;
        fm.innerHTML = '<option value="">— Pilih Mapel —</option>';
        if (kid && md[kid]) {
            md[kid].forEach(m => {
                fm.innerHTML += '<option value="' + m.id + '">' + m.nama + '</option>';
            });
        }
    });
}
</script>
JS;
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
