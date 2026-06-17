<?php
// modules/murid/jadwal.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db      = getDB();
$muridId = $_SESSION['user_id'];

$kelasMurid = $db->prepare("SELECT k.* FROM murid_kelas mk JOIN kelas k ON k.id=mk.kelas_id WHERE mk.murid_id=? AND mk.aktif=1 LIMIT 1");
$kelasMurid->execute([$muridId]);
$kelasMurid = $kelasMurid->fetch();

$jadwal = [];
if ($kelasMurid) {
    $s = $db->prepare("SELECT j.*,mp.nama as mapel,mp.kode,u.nama as guru FROM jadwal j JOIN mata_pelajaran mp ON mp.id=j.mapel_id JOIN users u ON u.id=j.guru_id WHERE j.kelas_id=? AND j.aktif=1 ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai");
    $s->execute([$kelasMurid['id']]);
    $jadwal = $s->fetchAll();
}

$jadwalGrouped = [];
foreach ($jadwal as $j) $jadwalGrouped[$j['hari']][] = $j;
$hariList = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hariIni  = hariID(date('Y-m-d'));

$pageTitle = 'Jadwal Kelas';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h4 class="page-title">Jadwal Pelajaran</h4>
        <p class="page-sub"><?=$kelasMurid?'Kelas '.e($kelasMurid['nama_kelas']):'Belum terdaftar di kelas'?> · Hari ini: <strong><?=$hariIni?></strong></p>
    </div>
</div>

<?php if (!$kelasMurid): ?>
<div class="card"><div class="card-body text-center py-5 text-muted">Anda belum terdaftar di kelas manapun.</div></div>
<?php elseif (empty($jadwal)): ?>
<div class="card"><div class="card-body text-center py-5 text-muted">
    <i class="bi bi-calendar-x" style="font-size:40px;"></i><p class="mt-2">Jadwal belum tersedia untuk kelas Anda.</p>
</div></div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($hariList as $hari): if (!isset($jadwalGrouped[$hari])) continue; ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 <?=$hari===$hariIni?'border-success':''?>">
            <div class="card-header" style="<?=$hari===$hariIni?'background:#059669;color:#fff;':''?>">
                <i class="bi bi-calendar-day me-2"></i><?=$hari?>
                <?php if ($hari===$hariIni): ?><span class="badge bg-warning text-dark ms-2">Hari Ini</span><?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php foreach ($jadwalGrouped[$hari] as $j): ?>
                <div class="d-flex gap-3 px-3 py-3 border-bottom">
                    <div style="width:56px;flex-shrink:0;text-align:center;">
                        <div class="fw-800" style="font-size:13px;color:var(--primary);"><?=substr($j['jam_mulai'],0,5)?></div>
                        <small class="text-muted">–<?=substr($j['jam_selesai'],0,5)?></small>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-700" style="font-size:13px;"><?=e($j['mapel'])?></div>
                        <div style="font-size:12px;color:var(--text-muted);"><?=e($j['guru'])?><?=$j['ruangan']?' · '.e($j['ruangan']):''?></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
