<?php
// modules/guru/cetak_qr.php — Tampilan QR fullscreen untuk proyektor/print
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/qr_helper.php';
requireLogin('guru');
$db     = getDB();
$guruId = $_SESSION['user_id'];
$id     = (int)($_GET['id'] ?? 0);

$sesi = $db->prepare("
    SELECT sa.*,k.nama_kelas,mp.nama as mapel
    FROM sesi_absensi sa JOIN kelas k ON k.id=sa.kelas_id JOIN mata_pelajaran mp ON mp.id=sa.mapel_id
    WHERE sa.id=? AND sa.guru_id=?
");
$sesi->execute([$id, $guruId]);
$sesi = $sesi->fetch();

if (!$sesi) { header('Location: ' . APP_URL . '/modules/guru/sesi_absensi.php'); exit; }

$qrUrl  = APP_URL . '/modules/murid/absen_qr.php?token=' . urlencode($sesi['token_qr']);
$qrFile = generateQRCodeFile($qrUrl, 'sesi_' . $sesi['id'] . '_' . substr($sesi['token_qr'], 0, 12));
$profSekolah = profilSekolah();
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>QR Absensi — <?=e($sesi['nama_kelas'])?></title>
<style>
@media print { .no-print { display:none!important; } body { background:#fff!important; } }
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Segoe UI',sans-serif;background:#0F2849;min-height:100vh;display:flex;align-items:center;justify-content:center;padding:20px;}
.qr-card{background:#fff;border-radius:24px;padding:50px 60px;text-align:center;box-shadow:0 30px 80px rgba(0,0,0,.4);max-width:550px;}
.school-name{font-size:14px;color:#64748b;font-weight:600;text-transform:uppercase;letter-spacing:1px;margin-bottom:6px;}
.kelas-mapel{font-size:28px;font-weight:800;color:#1A3C6E;margin-bottom:4px;}
.guru-name{font-size:14px;color:#64748b;margin-bottom:20px;}
.qr-img{width:320px;height:320px;border:8px solid #1A3C6E;border-radius:16px;padding:10px;background:#fff;}
.instruksi{margin-top:20px;font-size:15px;color:#374151;font-weight:600;}
.waktu-info{margin-top:14px;display:flex;justify-content:center;gap:20px;font-size:13px;color:#64748b;}
.waktu-info strong{color:#1A3C6E;}
.btn-print{margin-top:24px;background:#F59E0B;color:#fff;border:none;padding:12px 30px;border-radius:10px;font-weight:700;font-size:14px;cursor:pointer;}
.btn-back{margin-top:10px;background:transparent;color:#64748b;border:1px solid #d1d5db;padding:10px 24px;border-radius:10px;font-weight:600;font-size:13px;cursor:pointer;text-decoration:none;display:inline-block;}
.status-live{display:inline-flex;align-items:center;gap:6px;background:#dcfce7;color:#15803d;padding:6px 16px;border-radius:20px;font-size:13px;font-weight:700;margin-top:10px;}
.dot-pulse{width:8px;height:8px;background:#22c55e;border-radius:50%;animation:pulse 1.5s infinite;}
@keyframes pulse{0%,100%{opacity:1;}50%{opacity:.3;}}
</style>
</head>
<body>
<div class="qr-card">
    <div class="school-name"><?=e($profSekolah['nama_sekolah'] ?? APP_NAME)?></div>
    <div class="kelas-mapel"><?=e($sesi['nama_kelas'])?> — <?=e($sesi['mapel'])?></div>
    <div class="guru-name"><?=hariID($sesi['tanggal'])?>, <?=formatTanggalID($sesi['tanggal'])?></div>

    <img src="<?=APP_URL?>/<?=e($qrFile)?>" class="qr-img" alt="QR Absensi">

    <div class="instruksi">📱 Scan QR Code ini untuk absen</div>
    <div class="waktu-info">
        <span>Jam: <strong><?=substr($sesi['jam_mulai'],0,5)?>–<?=substr($sesi['jam_selesai'],0,5)?></strong></span>
        <span>Batas Absen: <strong><?=date('H:i', strtotime($sesi['batas_waktu_absen']))?></strong></span>
    </div>

    <?php if ($sesi['status']==='aktif' && strtotime($sesi['batas_waktu_absen']) > time()): ?>
    <div class="status-live"><span class="dot-pulse"></span> ABSENSI SEDANG BERLANGSUNG</div>
    <?php else: ?>
    <div class="status-live" style="background:#fee2e2;color:#b91c1c;">🔒 ABSENSI TELAH DITUTUP</div>
    <?php endif; ?>

    <div class="no-print">
        <br>
        <button class="btn-print" onclick="window.print()">🖨️ Cetak / Print QR</button>
        <br>
        <a href="<?=APP_URL?>/modules/guru/sesi_absensi.php?id=<?=$sesi['id']?>" class="btn-back">← Kembali ke Detail Sesi</a>
    </div>
</div>
</body>
</html>
