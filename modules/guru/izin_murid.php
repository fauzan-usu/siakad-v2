<?php
// modules/guru/izin_murid.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];

// Proses persetujuan/penolakan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $izinId  = (int)($_POST['izin_id'] ?? 0);
    $status  = sanitize($_POST['status_izin'] ?? '');
    $catatan = sanitize($_POST['catatan'] ?? '');
    if ($izinId && in_array($status, ['disetujui','ditolak'])) {
        $db->prepare("UPDATE pengajuan_izin SET status_izin=?,diproses_oleh=?,catatan_guru=? WHERE id=?")
           ->execute([$status, $guruId, $catatan?:null, $izinId]);

        // Jika disetujui, update semua detail_absensi di rentang tanggal tsb
        if ($status === 'disetujui') {
            $izinData = $db->prepare("SELECT * FROM pengajuan_izin WHERE id=?");
            $izinData->execute([$izinId]);
            $izin = $izinData->fetch();
            if ($izin) {
                $sesiDlmRentang = $db->prepare("
                    SELECT id FROM sesi_absensi WHERE kelas_id=? AND tanggal BETWEEN ? AND ?
                ");
                $sesiDlmRentang->execute([$izin['kelas_id'], $izin['tanggal_mulai'], $izin['tanggal_selesai']]);
                $updStmt = $db->prepare("UPDATE detail_absensi SET status=?,metode_absen='guru_manual',keterangan=? WHERE sesi_id=? AND murid_id=?");
                foreach ($sesiDlmRentang->fetchAll() as $sesi) {
                    $updStmt->execute([$izin['jenis'], "Disetujui guru: $catatan", $sesi['id'], $izin['murid_id']]);
                }
                // Notif ke murid
                addNotif($izin['murid_id'], 'Izin Disetujui', "Pengajuan {$izin['jenis']} Anda pada " . formatTanggalID($izin['tanggal_mulai']) . " telah disetujui.", 'success', APP_URL . '/modules/murid/pengajuan_izin.php');
            }
        } else {
            // Notif penolakan
            $izinData = $db->prepare("SELECT murid_id, jenis, tanggal_mulai FROM pengajuan_izin WHERE id=?");
            $izinData->execute([$izinId]);
            $izin = $izinData->fetch();
            if ($izin) addNotif($izin['murid_id'], 'Izin Ditolak', "Pengajuan {$izin['jenis']} Anda pada " . formatTanggalID($izin['tanggal_mulai']) . " ditolak. Alasan: $catatan", 'danger', APP_URL . '/modules/murid/pengajuan_izin.php');
        }
        setFlash('success', "Pengajuan izin berhasil " . ($status === 'disetujui' ? 'disetujui' : 'ditolak') . ".");
    }
    header('Location: ' . APP_URL . '/modules/guru/izin_murid.php'); exit;
}

$statusF = sanitize($_GET['status'] ?? '');
$kelasF  = (int)($_GET['kelas_id'] ?? 0);

// Kelas yang diajar guru ini
$kelasDiajar = $db->prepare("SELECT DISTINCT k.id,k.nama_kelas FROM guru_mengajar gm JOIN kelas k ON k.id=gm.kelas_id WHERE gm.guru_id=? AND k.aktif=1 ORDER BY k.nama_kelas");
$kelasDiajar->execute([$guruId]);
$kelasDiajar = $kelasDiajar->fetchAll();
$kelasIds = array_column($kelasDiajar, 'id');

$sql = "
    SELECT pi.*, u.nama as murid_nama, u.nis, k.nama_kelas, proc.nama as diproses_nama
    FROM pengajuan_izin pi
    JOIN users u ON u.id=pi.murid_id
    JOIN kelas k ON k.id=pi.kelas_id
    LEFT JOIN users proc ON proc.id=pi.diproses_oleh
    WHERE pi.kelas_id IN (" . (count($kelasIds) ? implode(',', $kelasIds) : '0') . ")
";
$params = [];
if ($statusF) { $sql .= " AND pi.status_izin=?"; $params[] = $statusF; }
if ($kelasF)  { $sql .= " AND pi.kelas_id=?"; $params[] = $kelasF; }
$sql .= " ORDER BY pi.created_at DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$izinList = $stmt->fetchAll();

// Count pending
$pending = count(array_filter($izinList, fn($i) => $i['status_izin'] === 'pending'));

$pageTitle = 'Persetujuan Izin Murid';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h4 class="page-title">Persetujuan Izin / Sakit</h4>
        <p class="page-sub"><?=$pending > 0 ? "<span class='text-danger fw-700'>$pending pengajuan menunggu persetujuan</span>" : "Semua pengajuan sudah diproses"?></p>
    </div>
</div>

<!-- Filter -->
<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
            <select name="status" class="form-select form-select-sm" style="width:150px;">
                <option value="">Semua Status</option>
                <?php foreach (['pending'=>'Pending','disetujui'=>'Disetujui','ditolak'=>'Ditolak'] as $v=>$l): ?>
                <option value="<?=$v?>" <?=$statusF===$v?'selected':''?>><?=$l?></option>
                <?php endforeach; ?>
            </select>
            <select name="kelas_id" class="form-select form-select-sm" style="width:150px;">
                <option value="">Semua Kelas</option>
                <?php foreach ($kelasDiajar as $k): ?>
                <option value="<?=$k['id']?>" <?=$kelasF==$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
        </form>
    </div>
</div>

<div class="row g-3">
    <?php if (empty($izinList)): ?>
    <div class="col-12"><div class="card"><div class="card-body text-center py-5 text-muted">
        <i class="bi bi-envelope-check" style="font-size:40px;"></i><p class="mt-2">Tidak ada pengajuan izin ditemukan.</p>
    </div></div></div>
    <?php else: foreach ($izinList as $iz):
        $sbadge = ['pending'=>'warning','disetujui'=>'success','ditolak'=>'danger'];
        $stext  = ['pending'=>'Pending','disetujui'=>'Disetujui','ditolak'=>'Ditolak'];
    ?>
    <div class="col-md-6">
        <div class="card h-100 <?=$iz['status_izin']==='pending'?'border-warning':''?>">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                    <div>
                        <div class="fw-700" style="font-size:14px;color:var(--primary);"><?=e($iz['murid_nama'])?></div>
                        <small class="text-muted">NIS: <?=e($iz['nis']??'-')?> · <?=e($iz['nama_kelas'])?></small>
                    </div>
                    <span class="badge bg-<?=$sbadge[$iz['status_izin']]?>"><?=$stext[$iz['status_izin']]?></span>
                </div>
                <div class="d-flex gap-2 mb-2">
                    <span class="badge <?=$iz['jenis']==='sakit'?'bg-info text-dark':'bg-primary'?>">
                        <?=ucfirst($iz['jenis'])?>
                    </span>
                    <small class="text-muted">
                        <?=formatTanggalID($iz['tanggal_mulai'])?>
                        <?=$iz['tanggal_mulai']!==$iz['tanggal_selesai'] ? (' s/d '.formatTanggalID($iz['tanggal_selesai'])) : ''?>
                    </small>
                </div>
                <div class="p-2 rounded mb-2" style="background:#f8fafc;font-size:13px;">
                    <strong>Alasan:</strong> <?=e($iz['alasan'])?>
                </div>
                <?php if ($iz['catatan_guru']): ?>
                <div class="p-2 rounded mb-2" style="background:#fef3c7;font-size:12.5px;">
                    <strong>Catatan Guru:</strong> <?=e($iz['catatan_guru'])?>
                </div>
                <?php endif; ?>
                <small class="text-muted">Diajukan: <?=date('d/m/Y H:i', strtotime($iz['created_at']))?></small>
                <?php if ($iz['diproses_nama']): ?><br><small class="text-muted">Diproses: <?=e($iz['diproses_nama'])?></small><?php endif; ?>
            </div>
            <?php if ($iz['status_izin'] === 'pending'): ?>
            <div class="card-footer bg-white border-top pt-2">
                <form method="POST">
                    <input type="hidden" name="izin_id" value="<?=$iz['id']?>">
                    <div class="mb-2">
                        <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan guru (opsional)">
                    </div>
                    <div class="d-flex gap-2">
                        <button type="submit" name="status_izin" value="disetujui" class="btn btn-success btn-sm flex-grow-1">
                            <i class="bi bi-check-lg me-1"></i>Setujui
                        </button>
                        <button type="submit" name="status_izin" value="ditolak" class="btn btn-danger btn-sm flex-grow-1">
                            <i class="bi bi-x-lg me-1"></i>Tolak
                        </button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>
    <?php endforeach; endif; ?>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
