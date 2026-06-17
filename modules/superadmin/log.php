<?php
// modules/superadmin/log.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

// Hapus semua log
if ($_GET['action'] ?? '' === 'bersihkan') {
    $db->query("DELETE FROM log_aktivitas WHERE created_at < DATE_SUB(NOW(), INTERVAL 30 DAY)");
    setFlash('success', 'Log lebih dari 30 hari berhasil dibersihkan.');
    header('Location: ' . APP_URL . '/modules/superadmin/log.php'); exit;
}

$page    = max(1, (int)($_GET['p'] ?? 1));
$perPage = 40;
$offset  = ($page - 1) * $perPage;
$search  = sanitize($_GET['q'] ?? '');

$whereSearch = $search ? " AND (la.aksi LIKE ? OR la.keterangan LIKE ? OR u.nama LIKE ?)" : "";
$searchVals  = $search ? ["%$search%", "%$search%", "%$search%"] : [];

$total = $db->prepare("SELECT COUNT(*) FROM log_aktivitas la LEFT JOIN users u ON u.id=la.user_id WHERE 1=1 $whereSearch");
$total->execute($searchVals);
$total = (int)$total->fetchColumn();

$logs = $db->prepare("
    SELECT la.*, u.nama as user_nama, u.role
    FROM log_aktivitas la
    LEFT JOIN users u ON u.id=la.user_id
    WHERE 1=1 $whereSearch
    ORDER BY la.created_at DESC
    LIMIT $perPage OFFSET $offset
");
$logs->execute($searchVals);
$logs = $logs->fetchAll();
$totalPage = ceil($total / $perPage);

$pageTitle = 'Log Aktivitas';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h4 class="page-title">Log Aktivitas Sistem</h4>
        <p class="page-sub">Total <?=number_format($total)?> entri log</p>
    </div>
    <a href="?action=bersihkan" class="btn btn-outline-danger btn-sm"
       onclick="return confirm('Hapus log lebih dari 30 hari?')">
        <i class="bi bi-trash me-1"></i>Bersihkan Log Lama
    </a>
</div>

<div class="card mb-3">
    <div class="card-body py-2">
        <form method="GET" class="d-flex gap-2">
            <input type="text" name="q" class="form-control form-control-sm" style="max-width:280px;"
                   placeholder="Cari aksi, keterangan, atau nama pengguna..." value="<?=e($search)?>">
            <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
            <?php if ($search): ?><a href="?" class="btn btn-outline-secondary btn-sm">Reset</a><?php endif; ?>
        </form>
    </div>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:12.5px;">
                <thead>
                    <tr><th style="width:40px">#</th><th>Waktu</th><th>Pengguna</th><th>Role</th><th>Aksi</th><th>Keterangan</th><th>IP</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                    <tr><td colspan="7" class="text-center py-4 text-muted">Tidak ada log ditemukan.</td></tr>
                    <?php else: ?>
                    <?php foreach ($logs as $i => $log):
                        $roleColors = ['superadmin'=>'danger','guru'=>'primary','murid'=>'success'];
                        $roleColor  = $roleColors[$log['role']??''] ?? 'secondary';
                    ?>
                    <tr>
                        <td class="text-muted"><?=($offset+$i+1)?></td>
                        <td style="white-space:nowrap;">
                            <div><?=date('d/m/Y', strtotime($log['created_at']))?></div>
                            <small class="text-muted"><?=date('H:i:s', strtotime($log['created_at']))?></small>
                        </td>
                        <td>
                            <?php if ($log['user_nama']): ?>
                            <div class="d-flex align-items-center gap-2">
                                <div class="avatar-c" style="width:24px;height:24px;font-size:9px;background:var(--primary);"><?=getInitials($log['user_nama'])?></div>
                                <?=e($log['user_nama'])?>
                            </div>
                            <?php else: ?>
                            <span class="text-muted">Sistem</span>
                            <?php endif; ?>
                        </td>
                        <td><?php if ($log['role']): ?><span class="badge bg-<?=$roleColor?>"><?=ucfirst($log['role'])?></span><?php else: echo '-'; endif; ?></td>
                        <td><strong><?=e($log['aksi'])?></strong></td>
                        <td class="text-muted"><?=e(mb_substr($log['keterangan']??'',0,80))?><?=mb_strlen($log['keterangan']??'')>80?'…':''?></td>
                        <td><code style="font-size:11px;"><?=e($log['ip_address']??'-')?></code></td>
                    </tr>
                    <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Pagination -->
<?php if ($totalPage > 1): ?>
<nav class="mt-3">
    <ul class="pagination pagination-sm justify-content-center">
        <?php for ($i = max(1,$page-3); $i <= min($totalPage,$page+3); $i++): ?>
        <li class="page-item <?=$i===$page?'active':''?>">
            <a class="page-link" href="?q=<?=urlencode($search)?>&p=<?=$i?>"><?=$i?></a>
        </li>
        <?php endfor; ?>
    </ul>
</nav>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
