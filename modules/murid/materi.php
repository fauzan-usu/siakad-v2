<?php
// modules/murid/materi.php — Lihat Materi Pelajaran
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');

$db      = getDB();
$muridId = $_SESSION['user_id'];

// Kelas murid
$kelasMurid = $db->prepare("SELECT mk.kelas_id FROM murid_kelas mk WHERE mk.murid_id=? AND mk.aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasMurid = $kelasMurid->fetchColumn();

$mapelF = (int)($_GET['mapel_id'] ?? 0);

// Daftar mapel yang tersedia untuk kelas ini
$mapelList = [];
if ($kelasMurid) {
    $q = $db->prepare("SELECT DISTINCT mp.id, mp.nama FROM materi m JOIN mata_pelajaran mp ON mp.id=m.mapel_id WHERE m.kelas_id=? AND m.aktif=1 ORDER BY mp.nama");
    $q->execute([$kelasMurid]);
    $mapelList = $q->fetchAll();
}

$materiList = [];
if ($kelasMurid) {
    $sql = "SELECT m.*, u.nama as guru, mp.nama as mapel FROM materi m JOIN users u ON u.id=m.guru_id JOIN mata_pelajaran mp ON mp.id=m.mapel_id WHERE m.kelas_id=? AND m.aktif=1";
    $params = [$kelasMurid];
    if ($mapelF) { $sql .= " AND m.mapel_id=?"; $params[] = $mapelF; }
    $sql .= " ORDER BY m.tanggal_publish DESC, m.created_at DESC";
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    $materiList = $stmt->fetchAll();
}

$pageTitle = 'Materi Pelajaran';
include __DIR__ . '/../../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= APP_URL ?>/modules/murid/dashboard.php" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Materi Pelajaran</h5>
</div>

<?php if ($mapelList): ?>
<div class="d-flex flex-wrap gap-2 mb-4">
    <a href="?" class="btn btn-sm <?= !$mapelF?'btn-primary':'btn-outline-primary' ?>">Semua</a>
    <?php foreach ($mapelList as $mp): ?>
    <a href="?mapel_id=<?=$mp['id']?>" class="btn btn-sm <?=$mapelF==(int)$mp['id']?'btn-primary':'btn-outline-primary'?>">
        <?=e($mp['nama'])?>
    </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($materiList)): ?>
<div class="card"><div class="card-body text-center py-5 text-muted">
    <i class="bi bi-book" style="font-size:40px;"></i>
    <p class="mt-2 mb-0">Belum ada materi yang tersedia untuk kelas Anda.</p>
</div></div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($materiList as $m): ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex gap-2 mb-2">
                    <div style="width:40px;height:40px;background:<?=$m['tipe']==='link'?'#dbeafe':'#f0fdf4'?>;border-radius:10px;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <i class="bi bi-<?=$m['tipe']==='link'?'link-45deg':'file-earmark-richtext'?>" style="font-size:18px;color:<?=$m['tipe']==='link'?'#1d4ed8':'#15803d'?>"></i>
                    </div>
                    <div>
                        <div class="fw-700" style="color:var(--primary);font-size:13.5px;"><?=e($m['judul'])?></div>
                        <small class="text-muted"><?=e($m['mapel'])?> · <?=e($m['guru'])?></small>
                    </div>
                </div>
                <?php if ($m['deskripsi']): ?>
                <p style="font-size:12.5px;color:#374151;"><?=e($m['deskripsi'])?></p>
                <?php endif; ?>
                <?php if ($m['tipe']==='teks' && $m['konten']): ?>
                <div class="border rounded-2 p-2 mt-2" style="background:#f8fafc;font-size:12.5px;max-height:120px;overflow-y:auto;white-space:pre-wrap;"><?=e(mb_substr($m['konten'],0,400))?></div>
                <?php elseif ($m['tipe']==='link' && $m['konten']): ?>
                <a href="<?=e($m['konten'])?>" target="_blank" class="btn btn-outline-primary btn-sm mt-2">
                    <i class="bi bi-box-arrow-up-right me-1"></i>Buka Materi
                </a>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white border-top pt-2" style="font-size:11.5px;">
                <i class="bi bi-calendar3 me-1 text-muted"></i>
                <span class="text-muted"><?=formatTanggalID($m['tanggal_publish']?:$m['created_at'])?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
