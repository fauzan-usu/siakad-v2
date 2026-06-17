<?php
// modules/superadmin/jadwal.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

if ($_GET['action'] ?? '' === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id) { $db->prepare("DELETE FROM jadwal WHERE id=?")->execute([$id]); setFlash('success','Jadwal dihapus.'); }
    header('Location: ' . APP_URL . '/modules/superadmin/jadwal.php'); exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kelas   = (int)($_POST['kelas_id'] ?? 0);
    $mapel   = (int)($_POST['mapel_id'] ?? 0);
    $guru    = (int)($_POST['guru_id'] ?? 0);
    $hari    = sanitize($_POST['hari'] ?? '');
    $jamKe   = (int)($_POST['jam_ke'] ?? 0);
    $mulai   = sanitize($_POST['jam_mulai'] ?? '');
    $selesai = sanitize($_POST['jam_selesai'] ?? '');
    $ruangan = sanitize($_POST['ruangan'] ?? '');
    $ta      = sanitize($_POST['tahun_ajaran'] ?? '2024/2025');

    if ($kelas && $mapel && $guru && $hari && $mulai && $selesai) {
        $db->prepare("INSERT INTO jadwal (kelas_id,mapel_id,guru_id,hari,jam_ke,jam_mulai,jam_selesai,ruangan,tahun_ajaran) VALUES (?,?,?,?,?,?,?,?,?)")
           ->execute([$kelas,$mapel,$guru,$hari,$jamKe,$mulai,$selesai,$ruangan?:null,$ta]);
        setFlash('success','Jadwal berhasil ditambahkan.');
    } else { setFlash('error','Semua field wajib harus diisi.'); }
    header('Location: ' . APP_URL . '/modules/superadmin/jadwal.php'); exit;
}

$guruList  = $db->query("SELECT id,nama FROM users WHERE role='guru' AND aktif=1 ORDER BY nama")->fetchAll();
$kelasList = $db->query("SELECT id,nama_kelas,tingkat FROM kelas WHERE aktif=1 ORDER BY tingkat,nama_kelas")->fetchAll();
$mapelList = $db->query("SELECT id,nama,kode FROM mata_pelajaran WHERE aktif=1 ORDER BY nama")->fetchAll();

$filterKelas = (int)($_GET['kelas_id'] ?? 0);
$jadwalList  = $db->prepare("
    SELECT j.*, k.nama_kelas, mp.nama as mapel, mp.kode, u.nama as guru
    FROM jadwal j JOIN kelas k ON k.id=j.kelas_id
    JOIN mata_pelajaran mp ON mp.id=j.mapel_id JOIN users u ON u.id=j.guru_id
    WHERE j.aktif=1 " . ($filterKelas ? " AND j.kelas_id=?" : "") . "
    ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_ke
");
$jadwalList->execute($filterKelas ? [$filterKelas] : []);
$jadwalList = $jadwalList->fetchAll();

// Group by kelas+hari untuk tampilan tabel
$jadwalGrouped = [];
foreach ($jadwalList as $j) {
    $jadwalGrouped[$j['nama_kelas']][$j['hari']][] = $j;
}

$hariList = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$pageTitle = 'Jadwal Pelajaran';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Jadwal Pelajaran</h4><p class="page-sub">Kelola jadwal per kelas</p></div>
</div>

<div class="row g-3">
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-plus-circle me-2 text-primary"></i>Tambah Jadwal</div>
            <div class="card-body">
                <form method="POST">
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select name="kelas_id" class="form-select form-select-sm" required>
                                <option value="">— Pilih —</option>
                                <?php foreach ($kelasList as $k): ?>
                                <option value="<?=$k['id']?>"><?=e($k['nama_kelas'])?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="mapel_id" class="form-select form-select-sm" required>
                                <option value="">— Pilih —</option>
                                <?php foreach ($mapelList as $m): ?>
                                <option value="<?=$m['id']?>"><?=e($m['nama'])?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Guru <span class="text-danger">*</span></label>
                            <select name="guru_id" class="form-select form-select-sm" required>
                                <option value="">— Pilih —</option>
                                <?php foreach ($guruList as $g): ?>
                                <option value="<?=$g['id']?>"><?=e($g['nama'])?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Hari</label>
                            <select name="hari" class="form-select form-select-sm" required>
                                <?php foreach ($hariList as $h): ?>
                                <option value="<?=$h?>"><?=$h?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Ke-</label>
                            <input type="number" name="jam_ke" class="form-control form-control-sm" min="1" max="12" value="1">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Mulai</label>
                            <input type="time" name="jam_mulai" class="form-control form-control-sm" value="07:00" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Selesai</label>
                            <input type="time" name="jam_selesai" class="form-control form-control-sm" value="07:45" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Ruangan</label>
                            <input type="text" name="ruangan" class="form-control form-control-sm" placeholder="R-101">
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tahun Ajaran</label>
                            <input type="text" name="tahun_ajaran" class="form-control form-control-sm" value="2024/2025">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary btn-sm w-100 mt-3">
                        <i class="bi bi-plus-lg me-1"></i>Tambah
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <!-- Filter -->
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="d-flex gap-2">
                    <select name="kelas_id" class="form-select form-select-sm" style="max-width:160px;">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $k): ?>
                        <option value="<?=$k['id']?>" <?=$filterKelas==$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm"><i class="bi bi-filter"></i></button>
                    <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
                </form>
            </div>
        </div>

        <?php if (empty($jadwalGrouped)): ?>
        <div class="card"><div class="card-body text-center py-5 text-muted">Belum ada jadwal. Tambahkan jadwal di sebelah kiri.</div></div>
        <?php else: ?>
        <?php foreach ($jadwalGrouped as $namaKelas => $hariData): ?>
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-calendar3-week me-2 text-primary"></i>Kelas <?=e($namaKelas)?></div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0" style="font-size:12.5px;">
                        <thead><tr><th>Hari</th><th>Jam</th><th>Waktu</th><th>Mata Pelajaran</th><th>Guru</th><th>Ruang</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($hariList as $hari): if (!isset($hariData[$hari])) continue;
                            foreach ($hariData[$hari] as $idx => $j): ?>
                            <tr>
                                <?php if ($idx === 0): ?>
                                <td rowspan="<?=count($hariData[$hari])?>" class="fw-700 text-primary" style="background:#f8fafc;">
                                    <?=$hari?>
                                </td>
                                <?php endif; ?>
                                <td><?=$j['jam_ke']?></td>
                                <td><?=substr($j['jam_mulai'],0,5)?>–<?=substr($j['jam_selesai'],0,5)?></td>
                                <td>
                                    <span class="badge bg-secondary me-1" style="font-size:10px;"><?=e($j['kode'])?></span>
                                    <?=e($j['mapel'])?>
                                </td>
                                <td><?=e($j['guru'])?></td>
                                <td><?=$j['ruangan']?e($j['ruangan']):'-'?></td>
                                <td>
                                    <a href="?action=hapus&id=<?=$j['id']?>" class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus jadwal ini?')"><i class="bi bi-trash"></i></a>
                                </td>
                            </tr>
                            <?php endforeach; endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
