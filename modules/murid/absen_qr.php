<?php
// modules/murid/absen_qr.php — Absen via QR Code / Token
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');

$db      = getDB();
$muridId = $_SESSION['user_id'];
$token   = sanitize($_GET['token'] ?? '');
$result  = null; // 'success' | 'already' | 'expired' | 'invalid' | 'not_in_class'

// ── PROSES ABSEN VIA TOKEN (dari URL QR) ─────────────────────
if ($token) {
    // Cari sesi berdasarkan token
    $sesi = $db->prepare("
        SELECT sa.*, k.nama_kelas, mp.nama as mapel
        FROM sesi_absensi sa
        JOIN kelas k ON k.id = sa.kelas_id
        JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
        WHERE sa.token_qr = ?
    ");
    $sesi->execute([$token]);
    $sesi = $sesi->fetch();

    if (!$sesi) {
        $result = 'invalid';
    } elseif ($sesi['status'] !== 'aktif' || strtotime($sesi['batas_waktu_absen']) < time()) {
        $result = 'expired';
        $resultSesi = $sesi;
    } else {
        // Pastikan murid memang terdaftar di kelas ini
        $cekKelas = $db->prepare("
            SELECT id FROM murid_kelas WHERE murid_id=? AND kelas_id=? AND aktif=1
        ");
        $cekKelas->execute([$muridId, $sesi['kelas_id']]);
        if (!$cekKelas->fetch()) {
            $result = 'not_in_class';
            $resultSesi = $sesi;
        } else {
            // Cek sudah absen belum
            $cekAbsen = $db->prepare("
                SELECT * FROM detail_absensi WHERE sesi_id=? AND murid_id=?
            ");
            $cekAbsen->execute([$sesi['id'], $muridId]);
            $existingAbsen = $cekAbsen->fetch();

            if ($existingAbsen && $existingAbsen['status'] === 'hadir') {
                $result = 'already';
                $resultSesi = $sesi;
                $existingTime = $existingAbsen['waktu_absen'];
            } else {
                // Update atau insert absen HADIR
                if ($existingAbsen) {
                    $db->prepare("
                        UPDATE detail_absensi
                        SET status='hadir', metode_absen='qr_scan', waktu_absen=NOW()
                        WHERE sesi_id=? AND murid_id=?
                    ")->execute([$sesi['id'], $muridId]);
                } else {
                    $db->prepare("
                        INSERT INTO detail_absensi (sesi_id, murid_id, status, metode_absen, waktu_absen)
                        VALUES (?, ?, 'hadir', 'qr_scan', NOW())
                    ")->execute([$sesi['id'], $muridId]);
                }
                $result = 'success';
                $resultSesi = $sesi;
                $absenTime = date('H:i:s');
            }
        }
    }
}

$pageTitle = 'Absen QR Code';
include __DIR__ . '/../../includes/header.php';
?>

<!-- Jika ada token & ada hasil -->
<?php if ($token && $result): ?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-5">

        <?php if ($result === 'success'): ?>
        <div class="text-center py-4">
            <div style="width:100px;height:100px;background:#dcfce7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:50px;">
                ✅
            </div>
            <h4 class="fw-800 text-success mb-2">Absensi Berhasil!</h4>
            <p class="text-muted mb-4">Kehadiran Anda telah tercatat oleh sistem.</p>
            <div class="card text-start">
                <div class="card-body">
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Nama</span>
                        <strong><?= e($_SESSION['nama']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Kelas</span>
                        <strong><?= e($resultSesi['nama_kelas']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Mata Pelajaran</span>
                        <strong><?= e($resultSesi['mapel']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">Tanggal</span>
                        <strong><?= formatTanggalID($resultSesi['tanggal']) ?></strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Waktu Absen</span>
                        <strong class="text-success"><?= $absenTime ?></strong>
                    </div>
                </div>
            </div>
            <span class="badge bg-success px-3 py-2 mt-3" style="font-size:14px;">
                <i class="bi bi-check-circle me-1"></i>HADIR
            </span>
        </div>

        <?php elseif ($result === 'already'): ?>
        <div class="text-center py-4">
            <div style="width:100px;height:100px;background:#dbeafe;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:50px;">
                ℹ️
            </div>
            <h4 class="fw-800 text-primary mb-2">Sudah Absen Sebelumnya</h4>
            <p class="text-muted">Anda sudah tercatat <strong class="text-success">HADIR</strong> pada sesi ini.</p>
            <div class="card">
                <div class="card-body">
                    <p class="mb-1"><strong><?= e($resultSesi['mapel']) ?></strong> — <?= e($resultSesi['nama_kelas']) ?></p>
                    <p class="mb-0 text-muted" style="font-size:13px;">
                        Waktu absen: <?= $existingTime ? date('H:i', strtotime($existingTime)) : '—' ?>
                    </p>
                </div>
            </div>
        </div>

        <?php elseif ($result === 'expired'): ?>
        <div class="text-center py-4">
            <div style="width:100px;height:100px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:50px;">
                ⏰
            </div>
            <h4 class="fw-800 text-danger mb-2">Waktu Absen Telah Lewat</h4>
            <p class="text-muted">
                Batas waktu absensi untuk sesi ini telah berakhir pada
                <strong><?= date('H:i', strtotime($resultSesi['batas_waktu_absen'])) ?></strong>.
            </p>
            <p class="text-muted" style="font-size:13px;">Hubungi guru Anda jika masih ingin mencatat kehadiran.</p>
        </div>

        <?php elseif ($result === 'not_in_class'): ?>
        <div class="text-center py-4">
            <div style="width:100px;height:100px;background:#fef3c7;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:50px;">
                🚫
            </div>
            <h4 class="fw-800 text-warning mb-2">Bukan Kelas Anda</h4>
            <p class="text-muted">QR code ini untuk kelas <strong><?= e($resultSesi['nama_kelas']) ?></strong>, sedangkan Anda tidak terdaftar di kelas tersebut.</p>
        </div>

        <?php elseif ($result === 'invalid'): ?>
        <div class="text-center py-4">
            <div style="width:100px;height:100px;background:#f1f5f9;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 20px;font-size:50px;">
                ❓
            </div>
            <h4 class="fw-800 text-secondary mb-2">QR Code Tidak Valid</h4>
            <p class="text-muted">Token tidak ditemukan. Pastikan Anda scan QR code yang benar dari guru Anda.</p>
        </div>
        <?php endif; ?>

        <div class="text-center mt-4">
            <a href="<?= APP_URL ?>/modules/murid/dashboard.php" class="btn btn-outline-primary btn-sm me-2">
                <i class="bi bi-house me-1"></i>Dashboard
            </a>
            <a href="<?= APP_URL ?>/modules/murid/riwayat_absensi.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-clock-history me-1"></i>Riwayat
            </a>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ══════════════════ HALAMAN SCAN QR ══════════════════ -->
<div class="row justify-content-center">
    <div class="col-md-7 col-lg-6">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="<?= APP_URL ?>/modules/murid/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="mb-0 fw-bold" style="color:var(--primary);">Absen via Scan QR Code</h5>
        </div>

        <!-- Tab Mode -->
        <ul class="nav nav-tabs mb-3" id="absenTab">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tab-kamera">
                    <i class="bi bi-camera me-1"></i>Scan dengan Kamera
                </button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tab-manual-token">
                    <i class="bi bi-link-45deg me-1"></i>Input Token/Link
                </button>
            </li>
        </ul>

        <div class="tab-content">
            <!-- TAB KAMERA -->
            <div class="tab-pane fade show active" id="tab-kamera">
                <div class="card">
                    <div class="card-body text-center">
                        <div id="reader" style="width:100%;max-width:350px;margin:0 auto;border-radius:12px;overflow:hidden;"></div>
                        <div id="scanStatus" class="mt-3 text-muted" style="font-size:13.5px;">
                            <i class="bi bi-camera"></i> Klik tombol di bawah untuk mulai scan.
                        </div>
                        <button id="btnStartScan" class="btn btn-success mt-3"
                                onclick="startScanner()">
                            <i class="bi bi-qr-code-scan me-2"></i>Mulai Scan Kamera
                        </button>
                        <button id="btnStopScan" class="btn btn-secondary mt-3 d-none"
                                onclick="stopScanner()">
                            <i class="bi bi-stop-circle me-2"></i>Hentikan Scan
                        </button>
                        <p class="text-muted mt-3" style="font-size:12px;">
                            <i class="bi bi-info-circle me-1"></i>
                            Arahkan kamera ke QR Code yang ditampilkan guru di depan kelas.
                            Izinkan akses kamera browser saat diminta.
                        </p>
                    </div>
                </div>
            </div>

            <!-- TAB INPUT TOKEN / LINK -->
            <div class="tab-pane fade" id="tab-manual-token">
                <div class="card">
                    <div class="card-body">
                        <p class="text-muted" style="font-size:13.5px;">
                            Masukkan token atau tempel link absensi yang dibagikan guru Anda.
                        </p>
                        <form method="GET" action="">
                            <div class="mb-3">
                                <label class="form-label">Token / Link Absensi</label>
                                <input type="text" name="token_input" id="tokenInput"
                                       class="form-control" placeholder="Tempel link atau token di sini...">
                                <div class="form-text">
                                    Contoh: <code>http://localhost/siakad_v2/modules/murid/absen_qr.php?token=abc123...</code>
                                    atau cukup bagian tokennya saja.
                                </div>
                            </div>
                            <button type="button" class="btn btn-primary" onclick="submitToken()">
                                <i class="bi bi-check-circle me-2"></i>Proses Absensi
                            </button>
                        </form>
                        <!-- Hidden form untuk redirect -->
                        <form id="formToken" method="GET" action="" class="d-none">
                            <input type="hidden" name="token" id="hiddenToken">
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Library html5-qrcode -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>
<script>
let html5QrCode = null;

function startScanner() {
    document.getElementById('btnStartScan').classList.add('d-none');
    document.getElementById('btnStopScan').classList.remove('d-none');
    document.getElementById('scanStatus').innerHTML =
        '<span class="text-success"><i class="bi bi-camera-video"></i> Kamera aktif — arahkan ke QR Code...</span>';

    html5QrCode = new Html5Qrcode("reader");
    html5QrCode.start(
        { facingMode: "environment" }, // Kamera belakang
        { fps: 10, qrbox: { width: 250, height: 250 } },
        function(decodedText, decodedResult) {
            // QR berhasil dibaca
            stopScanner();
            processQR(decodedText);
        },
        function(errorMessage) {
            // Abaikan error per-frame
        }
    ).catch(function(err) {
        document.getElementById('scanStatus').innerHTML =
            '<span class="text-danger"><i class="bi bi-exclamation-triangle"></i> Tidak dapat mengakses kamera. ' +
            'Pastikan izin kamera sudah diberikan.</span>';
        document.getElementById('btnStartScan').classList.remove('d-none');
        document.getElementById('btnStopScan').classList.add('d-none');
    });
}

function stopScanner() {
    if (html5QrCode) {
        html5QrCode.stop().then(() => {
            document.getElementById('btnStartScan').classList.remove('d-none');
            document.getElementById('btnStopScan').classList.add('d-none');
        }).catch(err => console.log(err));
    }
}

function processQR(text) {
    // Ekstrak token dari URL jika berupa full URL
    let token = text;
    try {
        const url = new URL(text);
        const t = url.searchParams.get('token');
        if (t) token = t;
    } catch(e) {
        // bukan URL, gunakan text langsung sebagai token
    }

    document.getElementById('scanStatus').innerHTML =
        '<span class="text-success"><i class="bi bi-check-circle"></i> QR berhasil dibaca! Memproses absensi...</span>';

    // Redirect ke halaman ini dengan token
    window.location.href = window.location.pathname + '?token=' + encodeURIComponent(token);
}

function submitToken() {
    const raw = document.getElementById('tokenInput').value.trim();
    if (!raw) { alert('Masukkan token atau link absensi terlebih dahulu.'); return; }

    let token = raw;
    try {
        const url = new URL(raw);
        const t = url.searchParams.get('token');
        if (t) token = t;
    } catch(e) {}

    document.getElementById('hiddenToken').value = token;
    document.getElementById('formToken').submit();
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
