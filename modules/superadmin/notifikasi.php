<?php
// modules/superadmin/notifikasi.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

if (($_GET['action'] ?? '') === 'baca_semua') {
    $db->prepare("UPDATE notifikasi SET dibaca=1 WHERE user_id=?")->execute([$_SESSION['user_id']]);
    setFlash('success', 'Semua notifikasi ditandai sudah dibaca.');
    header('Location: ' . APP_URL . '/modules/superadmin/notifikasi.php'); exit;
}
if (($_GET['action'] ?? '') === 'hapus_semua') {
    $db->prepare("DELETE FROM notifikasi WHERE user_id=?")->execute([$_SESSION['user_id']]);
    setFlash('success', 'Semua notifikasi dihapus.');
    header('Location: ' . APP_URL . '/modules/superadmin/notifikasi.php'); exit;
}

$notifs = $db->prepare("SELECT * FROM notifikasi WHERE user_id=? ORDER BY created_at DESC LIMIT 50");
$notifs->execute([$_SESSION['user_id']]);
$notifs = $notifs->fetchAll();

$pageTitle = 'Notifikasi';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Notifikasi</h4><p class="page-sub"><?=count($notifs)?> notifikasi</p></div>
    <?php if (!empty($notifs)): ?>
    <div class="d-flex gap-2">
        <a href="?action=baca_semua" class="btn btn-outline-primary btn-sm"><i class="bi bi-check2-all me-1"></i>Tandai Semua Dibaca</a>
        <a href="?action=hapus_semua" class="btn btn-outline-danger btn-sm" onclick="return confirm('Hapus semua notifikasi?')"><i class="bi bi-trash me-1"></i>Hapus Semua</a>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <div class="card-body p-0">
        <?php if (empty($notifs)): ?>
        <div class="text-center py-5 text-muted"><i class="bi bi-bell-slash" style="font-size:40px;"></i><p class="mt-2">Tidak ada notifikasi.</p></div>
        <?php else: ?>
        <?php foreach ($notifs as $n):
            $tipeColor = ['info'=>'#3b82f6','success'=>'#22c55e','warning'=>'#f59e0b','danger'=>'#ef4444'];
            $tipeIcon  = ['info'=>'info-circle','success'=>'check-circle','warning'=>'exclamation-triangle','danger'=>'x-circle'];
            $col = $tipeColor[$n['tipe']] ?? '#6b7280';
            $ico = $tipeIcon[$n['tipe']] ?? 'bell';
        ?>
        <a href="<?=APP_URL?>/api/baca_notif.php?id=<?=$n['id']?>&r=<?=urlencode($n['link']??'')?>"
           class="d-flex gap-3 px-4 py-3 border-bottom text-decoration-none text-dark <?=$n['dibaca']?'':'bg-light'?>">
            <div style="width:38px;height:38px;border-radius:50%;background:<?=$col?>20;color:<?=$col?>;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                <i class="bi bi-<?=$ico?>"></i>
            </div>
            <div class="flex-grow-1">
                <div class="fw-<?=$n['dibaca']?'500':'700'?>" style="font-size:13.5px;"><?=e($n['judul'])?></div>
                <div class="text-muted" style="font-size:12.5px;"><?=e($n['pesan'])?></div>
                <small class="text-muted"><?=date('d/m/Y H:i', strtotime($n['created_at']))?></small>
            </div>
            <?php if (!$n['dibaca']): ?><div style="width:8px;height:8px;background:#ef4444;border-radius:50%;flex-shrink:0;margin-top:5px;"></div><?php endif; ?>
        </a>
        <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
