<?php
// modules/murid/tugas.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db      = getDB();
$muridId = $_SESSION['user_id'];

$kelasMurid = $db->prepare("SELECT kelas_id FROM murid_kelas WHERE murid_id=? AND aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasId = $kelasMurid->fetchColumn();

// Submit tugas
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_tugas'])) {
    $tugasId  = (int)($_POST['tugas_id'] ?? 0);
    $jawaban  = sanitize($_POST['jawaban'] ?? '');

    $tugas = $db->prepare("SELECT * FROM tugas WHERE id=? AND kelas_id=?");
    $tugas->execute([$tugasId, $kelasId]);
    $tugas = $tugas->fetch();

    if (!$tugas) {
        setFlash('error', 'Tugas tidak ditemukan.');
    } else {
        $terlambat = strtotime($tugas['deadline']) < time() ? 1 : 0;
        $filePath = null; $fileNama = null;
        if (isset($_FILES['file_tugas']) && $_FILES['file_tugas']['error'] === 0) {
            $up = uploadFile($_FILES['file_tugas'], 'tugas', ['pdf','doc','docx','jpg','jpeg','png','zip','xlsx','pptx']);
            if ($up['ok']) { $filePath = $up['path']; $fileNama = basename($up['path']); }
            else { setFlash('error', $up['error']); header('Location: ' . APP_URL . '/modules/murid/tugas.php'); exit; }
        }

        if (!$jawaban && !$filePath) {
            setFlash('error', 'Isi jawaban teks atau unggah file terlebih dahulu.');
        } else {
            $cek = $db->prepare("SELECT id FROM pengumpulan_tugas WHERE tugas_id=? AND murid_id=?");
            $cek->execute([$tugasId, $muridId]);
            if ($cek->fetch()) {
                $db->prepare("UPDATE pengumpulan_tugas SET jawaban=?,file_path=?,file_nama=?,terlambat=?,updated_at=NOW() WHERE tugas_id=? AND murid_id=?")
                   ->execute([$jawaban?:null, $filePath, $fileNama, $terlambat, $tugasId, $muridId]);
            } else {
                $db->prepare("INSERT INTO pengumpulan_tugas (tugas_id,murid_id,jawaban,file_path,file_nama,terlambat) VALUES (?,?,?,?,?,?)")
                   ->execute([$tugasId, $muridId, $jawaban?:null, $filePath, $fileNama, $terlambat]);
            }
            setFlash('success', 'Tugas berhasil dikumpulkan!' . ($terlambat ? ' (Terlambat)' : ''));
        }
    }
    header('Location: ' . APP_URL . '/modules/murid/tugas.php'); exit;
}

// Daftar tugas + status pengumpulan
$tugasList = [];
if ($kelasId) {
    $s = $db->prepare("
        SELECT t.*,mp.nama as mapel,u.nama as guru,
               pt.id as pt_id, pt.jawaban, pt.file_nama, pt.nilai, pt.catatan_guru, pt.terlambat, pt.created_at as kumpul_at
        FROM tugas t
        JOIN mata_pelajaran mp ON mp.id=t.mapel_id
        JOIN users u ON u.id=t.guru_id
        LEFT JOIN pengumpulan_tugas pt ON pt.tugas_id=t.id AND pt.murid_id=?
        WHERE t.kelas_id=? AND t.aktif=1
        ORDER BY t.deadline DESC
    ");
    $s->execute([$muridId, $kelasId]);
    $tugasList = $s->fetchAll();
}

$pageTitle = 'Tugas Saya';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Tugas Saya</h4><p class="page-sub">Daftar tugas dan status pengumpulan</p></div>
</div>

<?php if (empty($tugasList)): ?>
<div class="card"><div class="card-body text-center py-5 text-muted">
    <i class="bi bi-file-earmark-x" style="font-size:40px;"></i><p class="mt-2">Belum ada tugas untuk kelas Anda.</p>
</div></div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($tugasList as $t):
        $isLewat   = strtotime($t['deadline']) < time();
        $sudahKumpul = !empty($t['pt_id']);
        $sudahDinilai = $t['nilai'] !== null;
    ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 <?=$sudahKumpul?'border-success':($isLewat?'border-danger':'border-warning')?>">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                    <h6 class="fw-800 mb-0" style="color:var(--primary);font-size:14px;"><?=e($t['judul'])?></h6>
                    <?php if ($sudahDinilai): ?>
                    <span class="badge bg-success flex-shrink-0">Dinilai</span>
                    <?php elseif ($sudahKumpul): ?>
                    <span class="badge bg-primary flex-shrink-0">Terkumpul</span>
                    <?php elseif ($isLewat): ?>
                    <span class="badge bg-danger flex-shrink-0">Lewat Deadline</span>
                    <?php else: ?>
                    <span class="badge bg-warning text-dark flex-shrink-0">Belum Dikumpul</span>
                    <?php endif; ?>
                </div>
                <p class="text-muted mb-2" style="font-size:12px;"><?=e($t['mapel'])?> · <?=e($t['guru'])?></p>
                <?php if ($t['deskripsi']): ?>
                <div class="p-2 rounded mb-2" style="background:#f8fafc;font-size:12.5px;max-height:80px;overflow-y:auto;"><?=e($t['deskripsi'])?></div>
                <?php endif; ?>
                <div class="d-flex justify-content-between text-muted mb-2" style="font-size:12px;">
                    <span><i class="bi bi-clock me-1"></i><?=date('d/m/Y H:i',strtotime($t['deadline']))?></span>
                    <span><?=$t['poin_maksimal']?> poin</span>
                </div>

                <?php if ($sudahDinilai): ?>
                <div class="p-2 rounded" style="background:#dcfce7;">
                    <div class="fw-800" style="font-size:20px;color:#15803d;"><?=$t['nilai']?>/<?=$t['poin_maksimal']?></div>
                    <?php if ($t['catatan_guru']): ?><small style="font-size:11.5px;">Catatan: <?=e($t['catatan_guru'])?></small><?php endif; ?>
                </div>
                <?php elseif ($sudahKumpul): ?>
                <div class="p-2 rounded" style="background:#dbeafe;font-size:12px;">
                    ✓ Dikumpulkan: <?=date('d/m/Y H:i',strtotime($t['kumpul_at']))?>
                    <?php if ($t['terlambat']): ?><br><span class="text-danger">⚠️ Terlambat</span><?php endif; ?>
                    <?php if ($t['file_nama']): ?><br><a href="<?=APP_URL?>/uploads/tugas/<?=e($t['file_nama'])?>" target="_blank"><i class="bi bi-paperclip me-1"></i><?=e(mb_substr($t['file_nama'],0,25))?></a><?php endif; ?>
                </div>
                <button class="btn btn-outline-primary btn-sm w-100 mt-2" data-bs-toggle="modal" data-bs-target="#modalKumpul<?=$t['id']?>">
                    <i class="bi bi-pencil me-1"></i>Edit Pengumpulan
                </button>
                <?php else: ?>
                <button class="btn btn-primary btn-sm w-100" data-bs-toggle="modal" data-bs-target="#modalKumpul<?=$t['id']?>">
                    <i class="bi bi-upload me-1"></i>Kumpulkan Tugas
                </button>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Modal Kumpul -->
    <div class="modal fade" id="modalKumpul<?=$t['id']?>" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">Kumpulkan: <?=e($t['judul'])?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="submit_tugas" value="1">
                    <input type="hidden" name="tugas_id" value="<?=$t['id']?>">
                    <div class="modal-body">
                        <?php if ($isLewat && !$sudahKumpul): ?>
                        <div class="alert alert-danger py-2"><i class="bi bi-exclamation-triangle me-1"></i>Deadline telah lewat. Pengumpulan akan ditandai terlambat.</div>
                        <?php endif; ?>
                        <div class="mb-3">
                            <label class="form-label">Jawaban (Teks)</label>
                            <textarea name="jawaban" class="form-control" rows="5"><?=e($t['jawaban']??'')?></textarea>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Atau Unggah File</label>
                            <input type="file" name="file_tugas" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.zip,.xlsx,.pptx">
                            <div class="form-text">Maksimal 10MB. Format: PDF, DOC, DOCX, JPG, PNG, ZIP, XLSX, PPTX</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Kumpulkan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
