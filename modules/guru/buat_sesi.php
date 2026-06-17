<?php
// modules/guru/buat_sesi.php — Buat Sesi Absensi + Generate QR
require_once __DIR__ . '/../../includes/config.php';
requireLogin('guru');

$db     = getDB();
$guruId = $_SESSION['user_id'];
$error  = '';

// Kelas yang diajar guru ini (dengan mapel)
$kelasList = $db->prepare("
    SELECT DISTINCT k.id as kelas_id, k.nama_kelas, k.tingkat
    FROM guru_mengajar gm
    JOIN kelas k ON k.id = gm.kelas_id
    WHERE gm.guru_id = ? AND k.aktif=1
    ORDER BY k.tingkat, k.nama_kelas
");
$kelasList->execute([$guruId]);
$kelasList = $kelasList->fetchAll();

// Mapel berdasarkan kelas yang dipilih (akan difilter via JS/POST)
$mapelByKelas = [];
$mapelAll = $db->prepare("
    SELECT gm.kelas_id, mp.id as mapel_id, mp.nama as mapel_nama
    FROM guru_mengajar gm
    JOIN mata_pelajaran mp ON mp.id = gm.mapel_id
    WHERE gm.guru_id = ?
    ORDER BY mp.nama
");
$mapelAll->execute([$guruId]);
foreach ($mapelAll->fetchAll() as $row) {
    $mapelByKelas[$row['kelas_id']][] = $row;
}

// ── PROSES SIMPAN ─────────────────────────────────────────────
$sesiBaruId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kelasId    = (int)($_POST['kelas_id'] ?? 0);
    $mapelId    = (int)($_POST['mapel_id'] ?? 0);
    $tanggal    = sanitize($_POST['tanggal'] ?? '');
    $jamMulai   = sanitize($_POST['jam_mulai'] ?? '');
    $jamSelesai = sanitize($_POST['jam_selesai'] ?? '');
    $batasWaktu = sanitize($_POST['batas_waktu'] ?? '');
    $keterangan = sanitize($_POST['keterangan'] ?? '');

    if (!$kelasId || !$mapelId || !$tanggal || !$jamMulai || !$jamSelesai || !$batasWaktu) {
        $error = 'Semua field bertanda wajib harus diisi.';
    } else {
        // Verifikasi guru memang mengajar kelas+mapel ini
        $verify = $db->prepare("SELECT id FROM guru_mengajar WHERE guru_id=? AND kelas_id=? AND mapel_id=?");
        $verify->execute([$guruId, $kelasId, $mapelId]);
        if (!$verify->fetch()) {
            $error = 'Anda tidak memiliki akses untuk kelas/mata pelajaran yang dipilih.';
        } else {
            $token = generateQRToken();
            $batasDatetime = $tanggal . ' ' . $batasWaktu . ':00';

            $stmt = $db->prepare("
                INSERT INTO sesi_absensi
                    (kelas_id, guru_id, mapel_id, tanggal, jam_mulai, jam_selesai, token_qr, batas_waktu_absen, keterangan)
                VALUES (?,?,?,?,?,?,?,?,?)
            ");
            $stmt->execute([
                $kelasId, $guruId, $mapelId, $tanggal,
                $jamMulai, $jamSelesai, $token, $batasDatetime,
                $keterangan ?: null
            ]);
            $sesiBaruId = $db->lastInsertId();

            // Auto-populate detail_absensi dengan status 'alpha' untuk semua murid di kelas
            $muridKelas = $db->prepare("
                SELECT murid_id FROM murid_kelas WHERE kelas_id=? AND aktif=1
            ");
            $muridKelas->execute([$kelasId]);
            $insStmt = $db->prepare("
                INSERT IGNORE INTO detail_absensi (sesi_id, murid_id, status) VALUES (?,?,'alpha')
            ");
            foreach ($muridKelas->fetchAll() as $mk) {
                $insStmt->execute([$sesiBaruId, $mk['murid_id']]);
            }

            setFlash('success', 'Sesi absensi berhasil dibuat! QR Code siap digunakan.');
            header('Location: ' . APP_URL . '/modules/guru/sesi_absensi.php?id=' . $sesiBaruId);
            exit;
        }
    }
}

$pageTitle = 'Buat Sesi Absensi';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-xl-8">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="<?= APP_URL ?>/modules/guru/dashboard.php" class="btn btn-outline-secondary btn-sm">
                <i class="bi bi-arrow-left"></i>
            </a>
            <h5 class="mb-0 fw-bold" style="color:var(--primary);">Buat Sesi Absensi Baru</h5>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="bi bi-qr-code me-2 text-success"></i>Formulir Sesi Absensi
            </div>
            <div class="card-body">
                <?php if ($error): ?>
                <div class="alert alert-danger"><i class="bi bi-exclamation-triangle me-2"></i><?= e($error) ?></div>
                <?php endif; ?>

                <form method="POST" id="formSesi">
                    <div class="row g-3">
                        <!-- Kelas -->
                        <div class="col-md-6">
                            <label class="form-label">Kelas <span class="text-danger">*</span></label>
                            <select name="kelas_id" id="selectKelas" class="form-select" required>
                                <option value="">— Pilih Kelas —</option>
                                <?php foreach ($kelasList as $k): ?>
                                <option value="<?= $k['kelas_id'] ?>"
                                    <?= ($_POST['kelas_id'] ?? '') == $k['kelas_id'] ? 'selected' : '' ?>>
                                    <?= e($k['nama_kelas']) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <!-- Mata Pelajaran (dinamis sesuai kelas) -->
                        <div class="col-md-6">
                            <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                            <select name="mapel_id" id="selectMapel" class="form-select" required>
                                <option value="">— Pilih Kelas dulu —</option>
                            </select>
                        </div>

                        <!-- Tanggal -->
                        <div class="col-md-4">
                            <label class="form-label">Tanggal <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal" class="form-control"
                                   value="<?= $_POST['tanggal'] ?? date('Y-m-d') ?>" required>
                        </div>

                        <!-- Jam Mulai -->
                        <div class="col-md-4">
                            <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                            <input type="time" name="jam_mulai" class="form-control"
                                   value="<?= $_POST['jam_mulai'] ?? date('H:00') ?>" required>
                        </div>

                        <!-- Jam Selesai -->
                        <div class="col-md-4">
                            <label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                            <input type="time" name="jam_selesai" class="form-control"
                                   value="<?= $_POST['jam_selesai'] ?? date('H', strtotime('+90 minutes')) . ':30' ?>" required>
                        </div>

                        <!-- Batas Waktu Absen -->
                        <div class="col-md-6">
                            <label class="form-label">Batas Waktu Murid Absen <span class="text-danger">*</span></label>
                            <input type="time" name="batas_waktu" class="form-control"
                                   value="<?= $_POST['batas_waktu'] ?? date('H', strtotime('+30 minutes')) . ':' . date('i') ?>"
                                   required>
                            <div class="form-text">Setelah waktu ini, murid tidak bisa lagi absen mandiri.</div>
                        </div>

                        <!-- Keterangan -->
                        <div class="col-md-6">
                            <label class="form-label">Keterangan <small class="text-muted">(opsional)</small></label>
                            <input type="text" name="keterangan" class="form-control"
                                   placeholder="Misal: Ulangan Harian, Praktikum, dll"
                                   value="<?= e($_POST['keterangan'] ?? '') ?>">
                        </div>
                    </div>

                    <!-- Info box -->
                    <div class="alert alert-info mt-3" style="font-size:13px;">
                        <i class="bi bi-info-circle me-2"></i>
                        Setelah sesi dibuat, sistem akan otomatis menghasilkan <strong>QR Code unik</strong>
                        yang bisa ditampilkan ke murid. Semua murid di kelas akan tercatat <em>Alpha</em>
                        secara default, lalu berubah saat mereka melakukan absen.
                    </div>

                    <div class="d-flex gap-2 mt-2">
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-qr-code me-2"></i>Buat Sesi & Generate QR
                        </button>
                        <a href="<?= APP_URL ?>/modules/guru/sesi_absensi.php" class="btn btn-outline-secondary">Lihat Semua Sesi</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php
// Pass mapel data ke JS
$mapelJson = json_encode($mapelByKelas);
$prevMapelVal = (int)($_POST['mapel_id'] ?? 0);
$extraJS = <<<JS
<script>
const mapelData = $mapelJson;
const selectKelas = document.getElementById('selectKelas');
const selectMapel = document.getElementById('selectMapel');
const prevMapel   = '$prevMapelVal';

function updateMapel() {
    const kelasId = selectKelas.value;
    selectMapel.innerHTML = '';
    if (!kelasId || !mapelData[kelasId]) {
        selectMapel.innerHTML = '<option value="">— Pilih Kelas dulu —</option>';
        return;
    }
    selectMapel.innerHTML = '<option value="">— Pilih Mata Pelajaran —</option>';
    mapelData[kelasId].forEach(function(mp) {
        const opt = document.createElement('option');
        opt.value = mp.mapel_id;
        opt.textContent = mp.mapel_nama;
        if (prevMapel && mp.mapel_id == prevMapel) opt.selected = true;
        selectMapel.appendChild(opt);
    });
}

selectKelas.addEventListener('change', updateMapel);
// Trigger on load jika ada nilai POST
if (selectKelas.value) updateMapel();
</script>
JS;
?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
