<?php
// modules/murid/absen_manual.php — Absen Manual (tanpa scan kamera)
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');

$db      = getDB();
$muridId = $_SESSION['user_id'];

// Cari kelas murid
$kelasMurid = $db->prepare("
    SELECT k.* FROM murid_kelas mk
    JOIN kelas k ON k.id = mk.kelas_id
    WHERE mk.murid_id = ? AND mk.aktif = 1
    LIMIT 1
");
$kelasMurid->execute([$muridId]);
$kelasMurid = $kelasMurid->fetch();

// Sesi aktif tersedia untuk kelas murid
$sesiAktif = [];
if ($kelasMurid) {
    $stmt = $db->prepare("
        SELECT sa.*, mp.nama as mapel, u.nama as guru
        FROM sesi_absensi sa
        JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
        JOIN users u ON u.id = sa.guru_id
        WHERE sa.kelas_id = ? AND sa.status='aktif' AND sa.batas_waktu_absen >= NOW()
        ORDER BY sa.created_at DESC
    ");
    $stmt->execute([$kelasMurid['id']]);
    $sesiAktif = $stmt->fetchAll();

    // Cek status absen murid untuk setiap sesi
    foreach ($sesiAktif as &$s) {
        $cek = $db->prepare("SELECT * FROM detail_absensi WHERE sesi_id=? AND murid_id=?");
        $cek->execute([$s['id'], $muridId]);
        $s['absen_saya'] = $cek->fetch();
    }
    unset($s);
}

// Proses absen manual
$successMsg = '';
$errorMsg   = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sesiId = (int)($_POST['sesi_id'] ?? 0);

    if (!$sesiId) {
        $errorMsg = 'Pilih sesi absensi terlebih dahulu.';
    } else {
        // Validasi sesi masih aktif dan murid di kelas ini
        $valSesi = $db->prepare("
            SELECT sa.* FROM sesi_absensi sa
            JOIN murid_kelas mk ON mk.kelas_id = sa.kelas_id
            WHERE sa.id = ? AND mk.murid_id = ? AND mk.aktif=1
              AND sa.status='aktif' AND sa.batas_waktu_absen >= NOW()
        ");
        $valSesi->execute([$sesiId, $muridId]);
        $valSesi = $valSesi->fetch();

        if (!$valSesi) {
            $errorMsg = 'Sesi tidak valid atau waktu absensi sudah berakhir.';
        } else {
            $cek = $db->prepare("SELECT * FROM detail_absensi WHERE sesi_id=? AND murid_id=?");
            $cek->execute([$sesiId, $muridId]);
            $existing = $cek->fetch();

            if ($existing && $existing['status'] === 'hadir') {
                $errorMsg = 'Anda sudah tercatat HADIR pada sesi ini.';
            } else {
                if ($existing) {
                    $db->prepare("UPDATE detail_absensi SET status='hadir',metode_absen='manual_sistem',waktu_absen=NOW() WHERE sesi_id=? AND murid_id=?")
                       ->execute([$sesiId, $muridId]);
                } else {
                    $db->prepare("INSERT INTO detail_absensi (sesi_id,murid_id,status,metode_absen,waktu_absen) VALUES (?,?,'hadir','manual_sistem',NOW())")
                       ->execute([$sesiId, $muridId]);
                }
                $successMsg = 'Absensi berhasil dicatat! Status: HADIR.';
                // Refresh sesi
                header('Location: ' . APP_URL . '/modules/murid/absen_manual.php?success=1');
                exit;
            }
        }
    }
}

$pageTitle = 'Absen Manual';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-md-7">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="<?= APP_URL ?>/modules/murid/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="mb-0 fw-bold" style="color:var(--primary);">Absen Manual via Sistem</h5>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="alert alert-success">
            <i class="bi bi-check-circle-fill me-2"></i>
            <strong>Berhasil!</strong> Absensi Anda telah tercatat sebagai HADIR.
        </div>
        <?php endif; ?>

        <?php if ($errorMsg): ?>
        <div class="alert alert-danger"><?= e($errorMsg) ?></div>
        <?php endif; ?>

        <?php if (!$kelasMurid): ?>
        <div class="alert alert-warning">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Anda belum terdaftar di kelas manapun. Hubungi administrator sekolah.
        </div>

        <?php elseif (empty($sesiAktif)): ?>
        <div class="card">
            <div class="card-body text-center py-5">
                <i class="bi bi-calendar-x" style="font-size:48px;color:#94a3b8;"></i>
                <h5 class="mt-3 fw-700" style="color:var(--primary);">Tidak Ada Sesi Absensi Aktif</h5>
                <p class="text-muted">
                    Saat ini tidak ada sesi absensi yang sedang berjalan untuk kelas
                    <strong><?= e($kelasMurid['nama_kelas']) ?></strong>.
                    Tunggu guru membuka sesi absensi, atau gunakan fitur Scan QR Code.
                </p>
                <a href="<?= APP_URL ?>/modules/murid/absen_qr.php" class="btn btn-primary btn-sm mt-2">
                    <i class="bi bi-qr-code-scan me-1"></i>Coba Scan QR
                </a>
            </div>
        </div>

        <?php else: ?>
        <!-- Ada sesi aktif -->
        <div class="card mb-3">
            <div class="card-header">
                <i class="bi bi-calendar-check me-2 text-success"></i>
                Sesi Absensi Aktif — Kelas <?= e($kelasMurid['nama_kelas']) ?>
            </div>
            <div class="card-body">
                <p class="text-muted" style="font-size:13.5px;">
                    Pilih sesi absensi yang ingin Anda ikuti, lalu klik <strong>Catat Kehadiran</strong>.
                </p>
                <form method="POST">
                    <?php foreach ($sesiAktif as $s): ?>
                    <?php $sudahHadir = ($s['absen_saya']['status'] ?? '') === 'hadir'; ?>
                    <div class="border rounded-3 p-3 mb-3 <?= $sudahHadir ? 'border-success bg-light' : 'border-primary' ?>">
                        <div class="d-flex align-items-start gap-3">
                            <?php if (!$sudahHadir): ?>
                            <input type="radio" name="sesi_id" value="<?= $s['id'] ?>"
                                   class="form-check-input mt-1 flex-shrink-0"
                                   style="width:18px;height:18px;" required>
                            <?php else: ?>
                            <i class="bi bi-check-circle-fill text-success mt-1 flex-shrink-0" style="font-size:18px;"></i>
                            <?php endif; ?>
                            <div class="flex-grow-1">
                                <div class="fw-700" style="color:var(--primary);"><?= e($s['mapel']) ?></div>
                                <div class="text-muted" style="font-size:12.5px;">
                                    Guru: <?= e($s['guru']) ?><br>
                                    <i class="bi bi-clock me-1"></i><?= substr($s['jam_mulai'],0,5) ?> – <?= substr($s['jam_selesai'],0,5) ?>
                                    <span class="mx-1">·</span>
                                    Batas absen: <strong><?= date('H:i', strtotime($s['batas_waktu_absen'])) ?></strong>
                                </div>
                                <?php if ($sudahHadir): ?>
                                <span class="badge bg-success mt-1">✅ Sudah Hadir</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>

                    <button type="submit" class="btn btn-success w-100 mt-2">
                        <i class="bi bi-pencil-square me-2"></i>Catat Kehadiran Saya
                    </button>
                </form>
            </div>
        </div>

        <div class="alert alert-light border" style="font-size:12.5px;">
            <i class="bi bi-info-circle me-2 text-primary"></i>
            Absen manual dicatat dengan metode <strong>"Sistem"</strong>. Untuk pengalaman terbaik,
            gunakan <a href="<?= APP_URL ?>/modules/murid/absen_qr.php">Scan QR Code</a>.
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
