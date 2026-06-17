<?php
// modules/guru/tugas.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

// Hapus tugas
if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE tugas SET aktif=0 WHERE id=? AND guru_id=?")->execute([$id, $guruId]);
    setFlash('success', 'Tugas dihapus.'); header('Location: ' . APP_URL . '/modules/guru/tugas.php'); exit;
}

// Buat tugas baru
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_tugas'])) {
    $judul   = sanitize($_POST['judul'] ?? '');
    $deskr   = sanitize($_POST['deskripsi'] ?? '');
    $kelas   = (int)($_POST['kelas_id'] ?? 0);
    $mapel   = (int)($_POST['mapel_id'] ?? 0);
    $deadline = sanitize($_POST['deadline'] ?? '');
    $poin    = (int)($_POST['poin_maksimal'] ?? 100);
    $ta      = sanitize($_POST['tahun_ajaran'] ?? '2024/2025');

    if ($judul && $kelas && $mapel && $deadline) {
        $db->prepare("INSERT INTO tugas (judul,deskripsi,guru_id,kelas_id,mapel_id,deadline,poin_maksimal,tahun_ajaran) VALUES (?,?,?,?,?,?,?,?)")
           ->execute([$judul,$deskr?:null,$guruId,$kelas,$mapel,$deadline,$poin,$ta]);
        $tugasId = $db->lastInsertId();
        // Notifikasi ke semua murid di kelas
        $muridKelas = $db->prepare("SELECT murid_id FROM murid_kelas WHERE kelas_id=? AND aktif=1");
        $muridKelas->execute([$kelas]);
        foreach ($muridKelas->fetchAll() as $mk) {
            addNotif($mk['murid_id'], 'Tugas Baru', "Tugas: $judul. Deadline: " . date('d/m/Y H:i', strtotime($deadline)), 'warning', APP_URL . '/modules/murid/tugas.php');
        }
        setFlash('success', 'Tugas berhasil dibuat dan murid diberitahu.');
    } else { setFlash('error', 'Judul, kelas, mapel, dan deadline wajib diisi.'); }
    header('Location: ' . APP_URL . '/modules/guru/tugas.php'); exit;
}

// Nilai pengumpulan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_nilai_tugas'])) {
    $ptId  = (int)($_POST['pt_id'] ?? 0);
    $nilai = (float)($_POST['nilai'] ?? 0);
    $cat   = sanitize($_POST['catatan'] ?? '');
    if ($ptId && $nilai >= 0) {
        $db->prepare("UPDATE pengumpulan_tugas SET nilai=?,catatan_guru=?,dinilai_at=NOW() WHERE id=?")
           ->execute([$nilai, $cat?:null, $ptId]);
        // Cari murid_id untuk notifikasi
        $pt = $db->prepare("SELECT murid_id, tugas_id FROM pengumpulan_tugas WHERE id=?");
        $pt->execute([$ptId]);
        $ptRow = $pt->fetch();
        if ($ptRow) addNotif($ptRow['murid_id'], 'Tugas Dinilai', "Tugas Anda telah dinilai: $nilai poin.", 'success', APP_URL . '/modules/murid/tugas.php');
        setFlash('success', 'Nilai tugas disimpan.');
    }
    header('Location: ' . APP_URL . '/modules/guru/tugas.php?action=pengumpulan&id=' . $_POST['tugas_id']); exit;
}

// Data kelas & mapel guru
$kelasList = $db->prepare("SELECT DISTINCT k.id,k.nama_kelas FROM guru_mengajar gm JOIN kelas k ON k.id=gm.kelas_id WHERE gm.guru_id=? AND k.aktif=1 ORDER BY k.nama_kelas");
$kelasList->execute([$guruId]); $kelasList = $kelasList->fetchAll();
$mapelByKelas = [];
$q = $db->prepare("SELECT gm.kelas_id, mp.id, mp.nama FROM guru_mengajar gm JOIN mata_pelajaran mp ON mp.id=gm.mapel_id WHERE gm.guru_id=?");
$q->execute([$guruId]);
foreach ($q->fetchAll() as $r) $mapelByKelas[$r['kelas_id']][] = $r;

// Detail pengumpulan
$tugasDetail = null;
$pengumpulan = [];
if ($action === 'pengumpulan' && $id) {
    $s = $db->prepare("SELECT t.*,k.nama_kelas,mp.nama as mapel FROM tugas t JOIN kelas k ON k.id=t.kelas_id JOIN mata_pelajaran mp ON mp.id=t.mapel_id WHERE t.id=? AND t.guru_id=?");
    $s->execute([$id, $guruId]);
    $tugasDetail = $s->fetch();
    if ($tugasDetail) {
        // Semua murid di kelas + status pengumpulan
        $pengumpulan = $db->prepare("
            SELECT u.id as murid_id, u.nama, u.nis, mk.nomor_absen,
                   pt.id as pt_id, pt.jawaban, pt.file_nama, pt.nilai, pt.catatan_guru, pt.terlambat, pt.created_at as kumpul_at
            FROM murid_kelas mk JOIN users u ON u.id=mk.murid_id
            LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id=? AND pt.murid_id=u.id
            WHERE mk.kelas_id=? AND mk.aktif=1 ORDER BY mk.nomor_absen, u.nama
        ");
        $pengumpulan->execute([$id, $tugasDetail['kelas_id']]);
        $pengumpulan = $pengumpulan->fetchAll();
    }
}

// List tugas
$tugasList = $db->prepare("
    SELECT t.*,k.nama_kelas,mp.nama as mapel,
           COUNT(DISTINCT pt.id) as total_kumpul,
           COUNT(DISTINCT CASE WHEN pt.nilai IS NOT NULL THEN pt.id END) as sudah_dinilai,
           (SELECT COUNT(*) FROM murid_kelas WHERE kelas_id=t.kelas_id AND aktif=1) as total_murid
    FROM tugas t JOIN kelas k ON k.id=t.kelas_id JOIN mata_pelajaran mp ON mp.id=t.mapel_id
    LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id=t.id
    WHERE t.guru_id=? AND t.aktif=1 GROUP BY t.id ORDER BY t.created_at DESC
");
$tugasList->execute([$guruId]);
$tugasList = $tugasList->fetchAll();

$pageTitle = $action === 'pengumpulan' ? 'Pengumpulan Tugas' : 'Kelola Tugas';
$mapelJson = json_encode($mapelByKelas);
include __DIR__ . '/../../includes/header.php';
?>

<?php if ($action === 'pengumpulan' && $tugasDetail): ?>
<!-- Detail Pengumpulan -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h4 class="page-title mb-0"><?=e($tugasDetail['judul'])?></h4>
        <p class="page-sub mb-0"><?=e($tugasDetail['nama_kelas'])?> · <?=e($tugasDetail['mapel'])?> · Deadline: <?=date('d/m/Y H:i', strtotime($tugasDetail['deadline']))?></p>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <i class="bi bi-people me-2"></i>Daftar Pengumpulan
        <span class="badge bg-primary ms-auto"><?=count($pengumpulan)?> murid</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:12.5px;">
                <thead><tr><th>#</th><th>Murid</th><th>Status</th><th>Kumpul Pada</th><th>Jawaban/File</th><th>Nilai</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($pengumpulan as $i => $p): ?>
                <tr>
                    <td><?=$p['nomor_absen']??$i+1?></td>
                    <td>
                        <div class="fw-600"><?=e($p['nama'])?></div>
                        <small class="text-muted">NIS: <?=e($p['nis']??'-')?></small>
                    </td>
                    <td>
                        <?php if ($p['pt_id']): ?>
                        <span class="badge bg-success">Sudah Kumpul</span>
                        <?php if ($p['terlambat']): ?><span class="badge bg-warning text-dark ms-1">Terlambat</span><?php endif; ?>
                        <?php else: ?>
                        <span class="badge bg-secondary">Belum Kumpul</span>
                        <?php endif; ?>
                    </td>
                    <td><small><?=$p['kumpul_at']?date('d/m/Y H:i',strtotime($p['kumpul_at'])):'-'?></small></td>
                    <td>
                        <?php if ($p['pt_id']): ?>
                            <?php if ($p['file_nama']): ?>
                            <a href="<?=APP_URL?>/uploads/tugas/<?=e($p['file_nama'])?>" target="_blank" class="btn btn-outline-primary btn-sm" style="font-size:11px;"><i class="bi bi-file-earmark me-1"></i><?=e(mb_substr($p['file_nama'],0,20))?></a>
                            <?php elseif ($p['jawaban']): ?>
                            <span style="font-size:12px;"><?=e(mb_substr($p['jawaban'],0,60))?><?=mb_strlen($p['jawaban']??'')>60?'…':''?></span>
                            <?php endif; ?>
                        <?php else: echo '-'; endif; ?>
                    </td>
                    <td>
                        <?php if ($p['pt_id']): ?>
                        <?php if ($p['nilai'] !== null): ?>
                        <span class="fw-800" style="color:<?=(float)$p['nilai']>=$tugasDetail['poin_maksimal']*0.75?'#22c55e':'#ef4444'?>;"><?=$p['nilai']?></span>
                        <span class="text-muted" style="font-size:11px;">/<?=$tugasDetail['poin_maksimal']?></span>
                        <?php else: ?>
                        <span class="text-muted">Belum dinilai</span>
                        <?php endif; ?>
                        <?php else: echo '-'; endif; ?>
                    </td>
                    <td>
                        <?php if ($p['pt_id']): ?>
                        <button class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#modalNilai"
                                data-pt-id="<?=$p['pt_id']?>"
                                data-tugas-id="<?=$id?>"
                                data-nama="<?=e($p['nama'])?>"
                                data-nilai="<?=$p['nilai']??''?>"
                                data-catatan="<?=e($p['catatan_guru']??'')?>">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal Nilai -->
<div class="modal fade" id="modalNilai" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Beri Nilai Tugas</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <input type="hidden" name="save_nilai_tugas" value="1">
                <input type="hidden" name="pt_id" id="mPtId">
                <input type="hidden" name="tugas_id" value="<?=$id?>">
                <div class="modal-body">
                    <p id="mNama" class="fw-700"></p>
                    <div class="mb-3">
                        <label class="form-label">Nilai (0–<?=$tugasDetail['poin_maksimal']?>)</label>
                        <input type="number" name="nilai" id="mNilai" class="form-control" min="0" max="<?=$tugasDetail['poin_maksimal']?>" step="0.5" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Catatan Guru</label>
                        <textarea name="catatan" id="mCatatan" class="form-control" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Nilai</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php else: ?>
<!-- List Tugas -->
<div class="page-header">
    <div><h4 class="page-title">Tugas Saya</h4><p class="page-sub">Buat dan kelola tugas untuk murid</p></div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuatTugas">
        <i class="bi bi-plus-lg me-1"></i>Buat Tugas Baru
    </button>
</div>

<div class="row g-3">
    <?php if (empty($tugasList)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted">
        <i class="bi bi-file-earmark-x" style="font-size:40px;"></i>
        <p class="mt-2 mb-3">Belum ada tugas. Buat tugas baru untuk murid Anda.</p>
        <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#modalBuatTugas"><i class="bi bi-plus-lg me-1"></i>Buat Tugas</button>
    </div></div></div>
    <?php else: foreach ($tugasList as $t):
        $isLewat = strtotime($t['deadline']) < time();
        $pct = $t['total_murid'] > 0 ? round($t['total_kumpul'] / $t['total_murid'] * 100) : 0;
    ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 hover-lift" style="<?=$isLewat?'border-color:#fca5a5;':''?>">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <h6 class="fw-800 mb-0" style="color:var(--primary);font-size:14px;"><?=e($t['judul'])?></h6>
                    <?php if ($isLewat): ?>
                    <span class="badge bg-secondary flex-shrink-0">Berakhir</span>
                    <?php else: ?>
                    <span class="badge bg-success flex-shrink-0">Aktif</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted mb-2" style="font-size:12px;"><?=e($t['nama_kelas'])?> · <?=e($t['mapel'])?></p>
                <?php if ($t['deskripsi']): ?><p style="font-size:12.5px;"><?=e(mb_substr($t['deskripsi'],0,80))?></p><?php endif; ?>
                <div class="d-flex justify-content-between align-items-center text-muted mb-2" style="font-size:12px;">
                    <span><i class="bi bi-clock me-1"></i>Deadline: <?=date('d/m/Y H:i', strtotime($t['deadline']))?></span>
                    <span><?=$t['poin_maksimal']?> poin</span>
                </div>
                <!-- Progress pengumpulan -->
                <div class="mb-1" style="font-size:12px;">Pengumpulan: <?=$t['total_kumpul']?>/<?=$t['total_murid']?> (<?=$pct?>%)</div>
                <div class="progress mb-1" style="height:6px;border-radius:4px;">
                    <div class="progress-bar bg-success" style="width:<?=$pct?>%"></div>
                </div>
                <?php if ($t['total_kumpul'] > $t['sudah_dinilai']): ?>
                <small class="text-warning"><i class="bi bi-exclamation-triangle me-1"></i><?=($t['total_kumpul']-$t['sudah_dinilai'])?> belum dinilai</small>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white border-top-0 d-flex gap-2 pb-3 px-3">
                <a href="?action=pengumpulan&id=<?=$t['id']?>" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-people me-1"></i>Lihat Pengumpulan
                </a>
                <a href="?action=hapus&id=<?=$t['id']?>" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tugas ini?')">
                    <i class="bi bi-trash"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<!-- Modal Buat Tugas -->
<div class="modal fade" id="modalBuatTugas" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Buat Tugas Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <form method="POST">
                <input type="hidden" name="save_tugas" value="1">
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Judul Tugas <span class="text-danger">*</span></label>
                            <input type="text" name="judul" class="form-control" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select name="kelas_id" id="mKelas" class="form-select" required>
                                <option value="">— Pilih Kelas —</option>
                                <?php foreach ($kelasList as $k): ?>
                                <option value="<?=$k['id']?>"><?=e($k['nama_kelas'])?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="mapel_id" id="mMapel" class="form-select" required>
                                <option value="">— Pilih Kelas dulu —</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Deskripsi / Instruksi Tugas</label>
                            <textarea name="deskripsi" class="form-control" rows="4" placeholder="Jelaskan tugas secara detail..."></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Deadline <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="deadline" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Poin Maksimal</label>
                            <input type="number" name="poin_maksimal" class="form-control" value="100" min="1" max="1000">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Tahun Ajaran</label>
                            <input type="text" name="tahun_ajaran" class="form-control" value="2024/2025">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1"></i>Buat & Kirim ke Murid</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php
$extraJS = <<<JS
<script>
const md = $mapelJson;
const mk = document.getElementById('mKelas');
const mm = document.getElementById('mMapel');
if (mk) {
    mk.addEventListener('change', function() {
        const kid = this.value;
        mm.innerHTML = '<option value="">— Pilih Mapel —</option>';
        if (kid && md[kid]) {
            md[kid].forEach(m => { mm.innerHTML += `<option value="\${m.id}">\${m.nama}</option>`; });
        }
    });
}
const modalNilai = document.getElementById('modalNilai');
if (modalNilai) {
    modalNilai.addEventListener('show.bs.modal', function(e) {
        const btn = e.relatedTarget;
        document.getElementById('mPtId').value    = btn.dataset.ptId;
        document.getElementById('mNama').textContent = btn.dataset.nama;
        document.getElementById('mNilai').value   = btn.dataset.nilai;
        document.getElementById('mCatatan').value = btn.dataset.catatan;
    });
}
</script>
JS;
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
