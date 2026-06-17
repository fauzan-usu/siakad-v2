<?php
// modules/murid/pengajuan_izin.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db      = getDB();
$muridId = $_SESSION['user_id'];

$kelasMurid = $db->prepare("SELECT kelas_id FROM murid_kelas WHERE murid_id=? AND aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasId = $kelasMurid->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis    = sanitize($_POST['jenis'] ?? '');
    $tglMulai = sanitize($_POST['tanggal_mulai'] ?? '');
    $tglAkhir = sanitize($_POST['tanggal_selesai'] ?? '');
    $alasan   = sanitize($_POST['alasan'] ?? '');

    if (!$kelasId) {
        setFlash('error', 'Anda belum terdaftar di kelas manapun.');
    } elseif (!$jenis || !$tglMulai || !$tglAkhir || !$alasan) {
        setFlash('error', 'Semua field wajib diisi.');
    } elseif (strtotime($tglAkhir) < strtotime($tglMulai)) {
        setFlash('error', 'Tanggal selesai tidak boleh sebelum tanggal mulai.');
    } else {
        $filePath = null;
        if (isset($_FILES['file_bukti']) && $_FILES['file_bukti']['error'] === 0) {
            $up = uploadFile($_FILES['file_bukti'], 'izin', ['jpg','jpeg','png','pdf']);
            if ($up['ok']) $filePath = $up['path'];
            else { setFlash('error', $up['error']); header('Location: ' . APP_URL . '/modules/murid/pengajuan_izin.php'); exit; }
        }

        $db->prepare("INSERT INTO pengajuan_izin (murid_id,kelas_id,tanggal_mulai,tanggal_selesai,jenis,alasan,file_bukti) VALUES (?,?,?,?,?,?,?)")
           ->execute([$muridId, $kelasId, $tglMulai, $tglAkhir, $jenis, $alasan, $filePath]);

        // Notif ke guru yang mengajar kelas ini
        $guruKelas = $db->prepare("SELECT DISTINCT guru_id FROM guru_mengajar WHERE kelas_id=?");
        $guruKelas->execute([$kelasId]);
        foreach ($guruKelas->fetchAll() as $g) {
            addNotif($g['guru_id'], 'Pengajuan Izin Baru', $_SESSION['nama'] . " mengajukan $jenis pada " . formatTanggalID($tglMulai), 'warning', APP_URL . '/modules/guru/izin_murid.php');
        }

        setFlash('success', 'Pengajuan izin berhasil dikirim. Menunggu persetujuan guru.');
        header('Location: ' . APP_URL . '/modules/murid/pengajuan_izin.php'); exit;
    }
}

$riwayatIzin = $db->prepare("SELECT pi.*,proc.nama as diproses_nama FROM pengajuan_izin pi LEFT JOIN users proc ON proc.id=pi.diproses_oleh WHERE pi.murid_id=? ORDER BY pi.created_at DESC");
$riwayatIzin->execute([$muridId]);
$riwayatIzin = $riwayatIzin->fetchAll();

$pageTitle = 'Ajukan Izin/Sakit';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Ajukan Izin / Sakit</h4><p class="page-sub">Kirim pengajuan untuk diproses guru</p></div>
</div>

<div class="row g-3">
    <!-- Form -->
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-envelope-paper me-2 text-primary"></i>Formulir Pengajuan</div>
            <div class="card-body">
                <?php if (!$kelasId): ?>
                <div class="alert alert-warning">Anda belum terdaftar di kelas manapun. Hubungi administrator.</div>
                <?php else: ?>
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label">Jenis Pengajuan <span class="text-danger">*</span></label>
                        <select name="jenis" class="form-select" required>
                            <option value="izin">📝 Izin</option>
                            <option value="sakit">🤒 Sakit</option>
                        </select>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" class="form-control" value="<?=date('Y-m-d')?>" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" class="form-control" value="<?=date('Y-m-d')?>" required>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Alasan <span class="text-danger">*</span></label>
                        <textarea name="alasan" class="form-control" rows="4" placeholder="Jelaskan alasan izin/sakit Anda..." required></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Upload Bukti <small class="text-muted">(surat dokter/keterangan, opsional)</small></label>
                        <input type="file" name="file_bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf">
                        <div class="form-text">Format: JPG, PNG, PDF. Maksimal 10MB</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100"><i class="bi bi-send me-2"></i>Kirim Pengajuan</button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Riwayat -->
    <div class="col-xl-7">
        <div class="card">
            <div class="card-header">
                <i class="bi bi-clock-history me-2"></i>Riwayat Pengajuan
                <span class="badge bg-primary ms-auto"><?=count($riwayatIzin)?> pengajuan</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($riwayatIzin)): ?>
                <div class="text-center py-5 text-muted"><i class="bi bi-envelope" style="font-size:36px;"></i><p class="mt-2">Belum ada pengajuan izin.</p></div>
                <?php else: ?>
                <?php foreach ($riwayatIzin as $iz):
                    $sbadge=['pending'=>'warning','disetujui'=>'success','ditolak'=>'danger'];
                    $stext=['pending'=>'Menunggu','disetujui'=>'Disetujui','ditolak'=>'Ditolak'];
                ?>
                <div class="px-3 py-3 border-bottom">
                    <div class="d-flex justify-content-between align-items-start mb-1">
                        <div>
                            <span class="badge <?=$iz['jenis']==='sakit'?'bg-info text-dark':'bg-primary'?>"><?=ucfirst($iz['jenis'])?></span>
                            <small class="text-muted ms-2">
                                <?=formatTanggalID($iz['tanggal_mulai'])?>
                                <?=$iz['tanggal_mulai']!==$iz['tanggal_selesai'] ? (' s/d '.formatTanggalID($iz['tanggal_selesai'])) : ''?>
                            </small>
                        </div>
                        <span class="badge bg-<?=$sbadge[$iz['status_izin']]?>"><?=$stext[$iz['status_izin']]?></span>
                    </div>
                    <p class="mb-1" style="font-size:13px;"><?=e($iz['alasan'])?></p>
                    <?php if ($iz['file_bukti']): ?>
                    <a href="<?=APP_URL?>/<?=e($iz['file_bukti'])?>" target="_blank" style="font-size:12px;"><i class="bi bi-paperclip me-1"></i>Lihat Bukti</a>
                    <?php endif; ?>
                    <?php if ($iz['catatan_guru']): ?>
                    <div class="p-2 rounded mt-2" style="background:#f8fafc;font-size:12px;"><strong>Catatan:</strong> <?=e($iz['catatan_guru'])?> <?=$iz['diproses_nama']?'— '.e($iz['diproses_nama']):''?></div>
                    <?php endif; ?>
                    <small class="text-muted d-block mt-1">Diajukan: <?=date('d/m/Y H:i', strtotime($iz['created_at']))?></small>
                </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
