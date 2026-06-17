<?php
// modules/guru/jadwal_saya.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];

$jadwal = $db->prepare("
    SELECT j.*, k.nama_kelas, mp.nama as mapel, mp.kode
    FROM jadwal j JOIN kelas k ON k.id=j.kelas_id JOIN mata_pelajaran mp ON mp.id=j.mapel_id
    WHERE j.guru_id=? AND j.aktif=1
    ORDER BY FIELD(j.hari,'Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'), j.jam_mulai
");
$jadwal->execute([$guruId]);
$jadwal = $jadwal->fetchAll();

$jadwalGrouped = [];
foreach ($jadwal as $j) $jadwalGrouped[$j['hari']][] = $j;

$hariList   = ['Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$hariIni    = hariID(date('Y-m-d'));
$pageTitle  = 'Jadwal Saya';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Jadwal Mengajar Saya</h4><p class="page-sub">Jadwal mingguan — Hari ini: <strong><?=$hariIni?></strong></p></div>
</div>

<?php if (empty($jadwal)): ?>
<div class="card"><div class="card-body text-center py-5 text-muted">
    <i class="bi bi-calendar-x" style="font-size:40px;"></i>
    <p class="mt-2">Belum ada jadwal mengajar. Hubungi administrator untuk mengatur jadwal.</p>
</div></div>
<?php else: ?>
<div class="row g-3">
    <?php foreach ($hariList as $hari): if (!isset($jadwalGrouped[$hari])) continue; ?>
    <div class="col-md-6 col-xl-4">
        <div class="card h-100 <?=$hari===$hariIni?'border-primary':''?>">
            <div class="card-header <?=$hari===$hariIni?'text-white':''?>" style="<?=$hari===$hariIni?'background:var(--primary);':''?>">
                <i class="bi bi-calendar-day me-2"></i><?=$hari?>
                <?php if ($hari===$hariIni): ?><span class="badge bg-warning text-dark ms-2">Hari Ini</span><?php endif; ?>
                <span class="badge <?=$hari===$hariIni?'bg-light text-dark':'bg-primary'?> ms-auto"><?=count($jadwalGrouped[$hari])?> sesi</span>
            </div>
            <div class="card-body p-0">
                <?php foreach ($jadwalGrouped[$hari] as $j): ?>
                <div class="d-flex gap-3 px-3 py-3 border-bottom align-items-start">
                    <div style="flex-shrink:0;width:56px;text-align:center;">
                        <div class="fw-800" style="font-size:14px;color:var(--primary);"><?=substr($j['jam_mulai'],0,5)?></div>
                        <div style="font-size:11px;color:var(--text-muted);">–<?=substr($j['jam_selesai'],0,5)?></div>
                    </div>
                    <div class="flex-grow-1">
                        <div class="fw-700" style="font-size:13px;"><?=e($j['mapel'])?></div>
                        <div style="font-size:12px;color:var(--text-muted);"><?=e($j['nama_kelas'])?><?=$j['ruangan']?' · '.e($j['ruangan']):''?></div>
                        <span class="badge bg-secondary mt-1" style="font-size:10px;"><?=e($j['kode'])?> · Jam ke-<?=$j['jam_ke']?></span>
                    </div>
                    <?php if ($hari === $hariIni): ?>
                    <a href="<?=APP_URL?>/modules/guru/buat_sesi.php" class="btn btn-success btn-sm flex-shrink-0" style="font-size:11px;">
                        <i class="bi bi-plus"></i> Absen
                    </a>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
