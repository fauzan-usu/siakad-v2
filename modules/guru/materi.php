<?php
// modules/guru/materi.php — Upload Materi Pembelajaran
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');

$db     = getDB();
$guruId = $_SESSION['user_id'];
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);

if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE materi SET aktif=0 WHERE id=? AND guru_id=?")->execute([$id, $guruId]);
    setFlash('success', 'Materi dihapus.');
    header('Location: ' . APP_URL . '/modules/guru/materi.php'); exit;
}

// Kelas & mapel yang diajar
$kelasList = $db->prepare("
    SELECT DISTINCT k.id, k.nama_kelas FROM guru_mengajar gm
    JOIN kelas k ON k.id=gm.kelas_id WHERE gm.guru_id=? AND k.aktif=1 ORDER BY k.nama_kelas
");
$kelasList->execute([$guruId]);
$kelasList = $kelasList->fetchAll();

$mapelByKelas = [];
$qm = $db->prepare("SELECT gm.kelas_id, mp.id as mapel_id, mp.nama FROM guru_mengajar gm JOIN mata_pelajaran mp ON mp.id=gm.mapel_id WHERE gm.guru_id=?");
$qm->execute([$guruId]);
foreach ($qm->fetchAll() as $row) $mapelByKelas[$row['kelas_id']][] = $row;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul  = sanitize($_POST['judul'] ?? '');
    $deskr  = sanitize($_POST['deskripsi'] ?? '');
    $tipe   = sanitize($_POST['tipe'] ?? 'teks');
    $konten = sanitize($_POST['konten'] ?? '');
    $kelas  = (int)($_POST['kelas_id'] ?? 0);
    $mapel  = (int)($_POST['mapel_id'] ?? 0);
    $tgl    = sanitize($_POST['tanggal_publish'] ?? date('Y-m-d'));

    if ($judul && $kelas && $mapel) {
        $db->prepare("
            INSERT INTO materi (judul,deskripsi,tipe,konten,guru_id,kelas_id,mapel_id,tanggal_publish)
            VALUES (?,?,?,?,?,?,?,?)
        ")->execute([$judul, $deskr ?: null, $tipe, $konten ?: null, $guruId, $kelas, $mapel, $tgl]);
        setFlash('success', 'Materi berhasil diunggah.');
        header('Location: ' . APP_URL . '/modules/guru/materi.php'); exit;
    }
}

$materiList = $db->prepare("
    SELECT m.*, k.nama_kelas, mp.nama as mapel
    FROM materi m JOIN kelas k ON k.id=m.kelas_id
    JOIN mata_pelajaran mp ON mp.id=m.mapel_id
    WHERE m.guru_id=? AND m.aktif=1 ORDER BY m.created_at DESC
");
$materiList->execute([$guruId]);
$materiList = $materiList->fetchAll();

$pageTitle = 'Upload Materi';
$mapelJson = json_encode($mapelByKelas);
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Materi Pembelajaran</h5>
    <a href="?action=tambah" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i>Upload Materi</a>
</div>

<?php if ($action === 'tambah'): ?>
<div class="card mb-4">
    <div class="card-header"><i class="bi bi-file-earmark-plus me-2"></i>Upload Materi Baru</div>
    <div class="card-body">
        <form method="POST">
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Judul Materi <span class="text-danger">*</span></label>
                    <input type="text" name="judul" class="form-control" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Kelas <span class="text-danger">*</span></label>
                    <select name="kelas_id" id="selectKelasM" class="form-select" required>
                        <option value="">— Pilih Kelas —</option>
                        <?php foreach($kelasList as $k): ?>
                        <option value="<?=$k['id']?>"><?=e($k['nama_kelas'])?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                    <select name="mapel_id" id="selectMapelM" class="form-select" required>
                        <option value="">— Pilih Kelas dulu —</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Deskripsi Singkat</label>
                    <input type="text" name="deskripsi" class="form-control" placeholder="Opsional">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tipe Konten</label>
                    <select name="tipe" id="selectTipe" class="form-select">
                        <option value="teks">Teks / Catatan</option>
                        <option value="link">Link (URL)</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tanggal Publish</label>
                    <input type="date" name="tanggal_publish" class="form-control" value="<?=date('Y-m-d')?>">
                </div>
                <div class="col-12" id="wrapperKonten">
                    <label class="form-label" id="labelKonten">Isi / Konten Materi</label>
                    <textarea name="konten" id="inputKonten" class="form-control" rows="6"
                              placeholder="Tuliskan materi atau catatan di sini..."></textarea>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload Materi</button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php if(empty($materiList)): ?>
    <div class="col-12">
        <div class="card"><div class="card-body text-center py-5 text-muted">
            <i class="bi bi-folder-x" style="font-size:40px;"></i>
            <p class="mt-2 mb-0">Belum ada materi yang diunggah.</p>
        </div></div>
    </div>
    <?php else: ?>
    <?php foreach($materiList as $m): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start gap-2 mb-2">
                    <div style="width:36px;height:36px;background:<?=$m['tipe']==='link'?'#dbeafe':'#dcfce7'?>;border-radius:8px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-<?=$m['tipe']==='link'?'link-45deg':'file-earmark-text'?>" style="color:<?=$m['tipe']==='link'?'#1d4ed8':'#15803d'?>"></i>
                    </div>
                    <div>
                        <div class="fw-700" style="font-size:13.5px;color:var(--primary);"><?=e($m['judul'])?></div>
                        <small class="text-muted"><?=e($m['nama_kelas'])?> · <?=e($m['mapel'])?></small>
                    </div>
                </div>
                <?php if($m['deskripsi']): ?>
                <p style="font-size:12.5px;color:#4b5563;"><?=e(mb_substr($m['deskripsi'],0,100))?></p>
                <?php endif; ?>
                <?php if($m['tipe']==='link' && $m['konten']): ?>
                <a href="<?=e($m['konten'])?>" target="_blank" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Buka Link
                </a>
                <?php endif; ?>
                <div class="text-muted mt-2" style="font-size:11.5px;">
                    <i class="bi bi-calendar3 me-1"></i><?=formatTanggalID($m['tanggal_publish']?:$m['created_at'])?>
                </div>
            </div>
            <div class="card-footer bg-white border-top-0 pt-0 px-3 pb-3">
                <a href="?action=hapus&id=<?=$m['id']?>" class="btn btn-danger btn-sm"
                   onclick="return confirm('Hapus materi ini?')"><i class="bi bi-trash me-1"></i>Hapus</a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php
$extraJS = <<<JS
<script>
const md = $mapelJson;
const sk = document.getElementById('selectKelasM');
const sm = document.getElementById('selectMapelM');
if (sk) {
    sk.addEventListener('change', function() {
        const kid = this.value;
        sm.innerHTML = '';
        if (!kid || !md[kid]) { sm.innerHTML = '<option value="">— Pilih Kelas dulu —</option>'; return; }
        sm.innerHTML = '<option value="">— Pilih Mapel —</option>';
        md[kid].forEach(mp => {
            const o = document.createElement('option');
            o.value = mp.mapel_id; o.textContent = mp.nama;
            sm.appendChild(o);
        });
    });
}
const tipe = document.getElementById('selectTipe');
const lbl  = document.getElementById('labelKonten');
const inp  = document.getElementById('inputKonten');
if (tipe) {
    tipe.addEventListener('change', function() {
        if (this.value === 'link') {
            lbl.textContent = 'URL / Link Materi';
            inp.rows = 2;
            inp.placeholder = 'https://...';
        } else {
            lbl.textContent = 'Isi / Konten Materi';
            inp.rows = 6;
            inp.placeholder = 'Tuliskan materi atau catatan di sini...';
        }
    });
}
</script>
JS;
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
