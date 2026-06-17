<?php
// modules/superadmin/kelas.php — Manajemen Kelas & Penugasan Murid
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');

$db     = getDB();
$action = $_GET['action'] ?? 'list';
$id     = (int)($_GET['id'] ?? 0);
$error  = '';

// ── HAPUS KELAS ─────────────────────────────────────────────
if ($action === 'hapus' && $id) {
    $db->prepare("UPDATE kelas SET aktif=0 WHERE id=?")->execute([$id]);
    setFlash('success', 'Kelas berhasil dinonaktifkan.');
    header('Location: ' . APP_URL . '/modules/superadmin/kelas.php');
    exit;
}

// ── KELUARKAN MURID DARI KELAS ───────────────────────────────
if ($action === 'keluarkan') {
    $muridId  = (int)($_GET['murid_id'] ?? 0);
    $kelasId  = (int)($_GET['kelas_id'] ?? 0);
    if ($muridId && $kelasId) {
        $db->prepare("UPDATE murid_kelas SET aktif=0 WHERE murid_id=? AND kelas_id=?")->execute([$muridId, $kelasId]);
        setFlash('success', 'Murid berhasil dikeluarkan dari kelas.');
    }
    header('Location: ' . APP_URL . '/modules/superadmin/kelas.php?action=kelola_murid&id=' . $kelasId);
    exit;
}

// ── SIMPAN KELAS ─────────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_kelas'])) {
    $namaKelas   = sanitize($_POST['nama_kelas'] ?? '');
    $tingkat     = sanitize($_POST['tingkat'] ?? '');
    $jurusan     = sanitize($_POST['jurusan'] ?? '');
    $tahunAjaran = sanitize($_POST['tahun_ajaran'] ?? TAHUN_AJARAN_AKTIF);
    $waliId      = (int)($_POST['wali_kelas_id'] ?? 0) ?: null;
    $editId      = (int)($_POST['edit_id'] ?? 0);

    if (!$namaKelas || !$tingkat) {
        $error  = 'Nama kelas dan tingkat wajib diisi.';
        $action = $editId ? 'edit' : 'tambah';
    } else {
        if ($editId) {
            $db->prepare("UPDATE kelas SET nama_kelas=?,tingkat=?,jurusan=?,tahun_ajaran=?,wali_kelas_id=? WHERE id=?")
               ->execute([$namaKelas, $tingkat, $jurusan ?: null, $tahunAjaran, $waliId, $editId]);
            setFlash('success', 'Data kelas berhasil diperbarui.');
        } else {
            $db->prepare("INSERT INTO kelas (nama_kelas,tingkat,jurusan,tahun_ajaran,wali_kelas_id) VALUES (?,?,?,?,?)")
               ->execute([$namaKelas, $tingkat, $jurusan ?: null, $tahunAjaran, $waliId]);
            setFlash('success', 'Kelas baru berhasil dibuat.');
        }
        header('Location: ' . APP_URL . '/modules/superadmin/kelas.php');
        exit;
    }
}

// ── TAMBAH MURID KE KELAS ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_murid'])) {
    $muridIds = $_POST['murid_ids'] ?? [];
    $kelasId  = (int)($_POST['kelas_id'] ?? 0);
    $tahun    = sanitize($_POST['tahun_ajaran'] ?? TAHUN_AJARAN_AKTIF);
    $added    = 0;
    foreach ($muridIds as $mid) {
        $mid = (int)$mid;
        try {
            // Cek jika sudah ada, update aktif
            $exist = $db->prepare("SELECT id FROM murid_kelas WHERE murid_id=? AND kelas_id=? AND tahun_ajaran=?");
            $exist->execute([$mid, $kelasId, $tahun]);
            if ($exist->fetch()) {
                $db->prepare("UPDATE murid_kelas SET aktif=1 WHERE murid_id=? AND kelas_id=? AND tahun_ajaran=?")
                   ->execute([$mid, $kelasId, $tahun]);
            } else {
                $db->prepare("INSERT INTO murid_kelas (murid_id,kelas_id,tahun_ajaran) VALUES (?,?,?)")
                   ->execute([$mid, $kelasId, $tahun]);
            }
            $added++;
        } catch (PDOException $e) {}
    }
    setFlash('success', "$added murid berhasil ditambahkan ke kelas.");
    header('Location: ' . APP_URL . '/modules/superadmin/kelas.php?action=kelola_murid&id=' . $kelasId);
    exit;
}

// ── DATA UNTUK EDIT ─────────────────────────────────────────
$editData = null;
if (($action === 'edit') && $id) {
    $s = $db->prepare("SELECT * FROM kelas WHERE id=?");
    $s->execute([$id]);
    $editData = $s->fetch();
}

// ── DATA KELOLA MURID ────────────────────────────────────────
$kelasInfo = null;
$muridDiKelas = [];
$muridBelumKelas = [];
if ($action === 'kelola_murid' && $id) {
    $s = $db->prepare("SELECT * FROM kelas WHERE id=?");
    $s->execute([$id]);
    $kelasInfo = $s->fetch();

    $muridDiKelas = $db->prepare("
        SELECT u.*, mk.nomor_absen, mk.id as mk_id
        FROM murid_kelas mk
        JOIN users u ON u.id = mk.murid_id
        WHERE mk.kelas_id = ? AND mk.aktif = 1
        ORDER BY mk.nomor_absen, u.nama
    ");
    $muridDiKelas->execute([$id]);
    $muridDiKelas = $muridDiKelas->fetchAll();

    // Murid yang belum ada di kelas ini
    $idsInClass = array_column($muridDiKelas, 'id');
    $placeholders = $idsInClass ? implode(',', array_fill(0, count($idsInClass), '?')) : '0';
    $muridBelumKelas = $db->prepare("
        SELECT u.* FROM users u
        WHERE u.role='murid' AND u.aktif=1 AND u.id NOT IN ($placeholders)
        ORDER BY u.nama
    ");
    $muridBelumKelas->execute($idsInClass ?: [0]);
    $muridBelumKelas = $muridBelumKelas->fetchAll();
}

// ── LIST KELAS ───────────────────────────────────────────────
$kelasList = $db->query("
    SELECT k.*,
           u.nama as wali_kelas,
           COUNT(DISTINCT mk.murid_id) as total_murid
    FROM kelas k
    LEFT JOIN users u ON u.id = k.wali_kelas_id
    LEFT JOIN murid_kelas mk ON mk.kelas_id = k.id AND mk.aktif=1
    WHERE k.aktif=1
    GROUP BY k.id
    ORDER BY k.tingkat, k.nama_kelas
")->fetchAll();

$guruList = $db->query("SELECT id, nama FROM users WHERE role='guru' AND aktif=1 ORDER BY nama")->fetchAll();

$pageTitle = 'Manajemen Kelas';
include __DIR__ . '/../../includes/header.php';
?>

<?php if ($action === 'kelola_murid' && $kelasInfo): ?>
<!-- ══════════════════ KELOLA MURID DI KELAS ══════════════════ -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
    <div>
        <h5 class="mb-0 fw-bold" style="color:var(--primary);">Kelola Murid — <?= e($kelasInfo['nama_kelas']) ?></h5>
        <small class="text-muted">Tahun Ajaran <?= e($kelasInfo['tahun_ajaran']) ?></small>
    </div>
</div>

<div class="row g-3">
    <!-- Murid di Kelas -->
    <div class="col-md-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <span><i class="bi bi-people me-2"></i>Murid di Kelas Ini</span>
                <span class="badge bg-primary"><?= count($muridDiKelas) ?> murid</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($muridDiKelas)): ?>
                <div class="text-center py-4 text-muted">
                    <i class="bi bi-person-x" style="font-size:32px;"></i>
                    <p class="mb-0 mt-2">Belum ada murid di kelas ini.</p>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr>
                            <th>#</th><th>Nama Murid</th><th>No. Absen</th><th>Aksi</th>
                        </tr></thead>
                        <tbody>
                            <?php foreach ($muridDiKelas as $i => $m): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle" style="width:30px;height:30px;font-size:11px;background:#1A3C6E;">
                                            <?= getInitials($m['nama']) ?>
                                        </div>
                                        <?= e($m['nama']) ?>
                                    </div>
                                </td>
                                <td><?= $m['nomor_absen'] ?? '-' ?></td>
                                <td>
                                    <a href="?action=keluarkan&murid_id=<?= $m['id'] ?>&kelas_id=<?= $id ?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Keluarkan <?= e($m['nama']) ?> dari kelas ini?')">
                                        <i class="bi bi-person-dash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Tambah Murid -->
    <div class="col-md-5">
        <div class="card">
            <div class="card-header"><i class="bi bi-person-plus me-2"></i>Tambah Murid ke Kelas</div>
            <div class="card-body">
                <?php if (empty($muridBelumKelas)): ?>
                <p class="text-muted mb-0">Semua murid sudah terdaftar di kelas ini, atau belum ada murid lain yang tersedia.</p>
                <?php else: ?>
                <form method="POST">
                    <input type="hidden" name="tambah_murid" value="1">
                    <input type="hidden" name="kelas_id" value="<?= $id ?>">
                    <input type="hidden" name="tahun_ajaran" value="<?= e($kelasInfo['tahun_ajaran']) ?>">
                    <label class="form-label">Pilih Murid (bisa pilih lebih dari satu)</label>
                    <select name="murid_ids[]" class="form-select form-select-sm mb-3" multiple size="8" required>
                        <?php foreach ($muridBelumKelas as $m): ?>
                        <option value="<?= $m['id'] ?>"><?= e($m['nama']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted d-block mb-3">
                        <i class="bi bi-info-circle me-1"></i>
                        Tahan Ctrl (Windows) atau Cmd (Mac) untuk pilih lebih dari satu murid.
                    </small>
                    <button type="submit" class="btn btn-primary btn-sm w-100">
                        <i class="bi bi-person-plus me-1"></i>Tambahkan ke Kelas
                    </button>
                </form>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ══════════════════ LIST KELAS ══════════════════ -->

<div class="d-flex align-items-center justify-content-between mb-4">
    <div>
        <h5 class="mb-0 fw-bold" style="color:var(--primary);">Manajemen Kelas</h5>
        <small class="text-muted"><?= count($kelasList) ?> kelas aktif</small>
    </div>
    <a href="?action=tambah" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Buat Kelas Baru
    </a>
</div>

<?php if ($action === 'tambah' || $action === 'edit'): ?>
<div class="card mb-4">
    <div class="card-header">
        <i class="bi bi-building me-2"></i>
        <?= $action === 'edit' ? 'Edit Kelas' : 'Buat Kelas Baru' ?>
    </div>
    <div class="card-body">
        <?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?>
        <form method="POST">
            <input type="hidden" name="save_kelas" value="1">
            <input type="hidden" name="edit_id" value="<?= $editData['id'] ?? '' ?>">
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Nama Kelas <span class="text-danger">*</span></label>
                    <input type="text" name="nama_kelas" class="form-control"
                           placeholder="Contoh: VII A"
                           value="<?= e($editData['nama_kelas'] ?? '') ?>" required>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tingkat <span class="text-danger">*</span></label>
                    <input type="text" name="tingkat" class="form-control"
                           placeholder="VII"
                           value="<?= e($editData['tingkat'] ?? '') ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Jurusan <small class="text-muted">(opsional)</small></label>
                    <input type="text" name="jurusan" class="form-control"
                           placeholder="IPA, IPS, dll"
                           value="<?= e($editData['jurusan'] ?? '') ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Tahun Ajaran</label>
                    <input type="text" name="tahun_ajaran" class="form-control"
                           value="<?= e($editData['tahun_ajaran'] ?? TAHUN_AJARAN_AKTIF) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Wali Kelas</label>
                    <select name="wali_kelas_id" class="form-select">
                        <option value="">— Pilih Wali Kelas —</option>
                        <?php foreach ($guruList as $g): ?>
                        <option value="<?= $g['id'] ?>"
                            <?= ($editData['wali_kelas_id'] ?? '') == $g['id'] ? 'selected' : '' ?>>
                            <?= e($g['nama']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="mt-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i><?= $action === 'edit' ? 'Simpan Perubahan' : 'Buat Kelas' ?>
                </button>
                <a href="?" class="btn btn-outline-secondary">Batal</a>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="row g-3">
    <?php foreach ($kelasList as $k): ?>
    <div class="col-md-4">
        <div class="card h-100">
            <div class="card-body">
                <div class="d-flex align-items-start justify-content-between">
                    <div>
                        <h5 class="fw-800 mb-1" style="color:var(--primary);"><?= e($k['nama_kelas']) ?></h5>
                        <p class="text-muted mb-2" style="font-size:12px;">
                            Tingkat <?= e($k['tingkat']) ?><?= $k['jurusan'] ? ' · ' . e($k['jurusan']) : '' ?>
                            · <?= e($k['tahun_ajaran']) ?>
                        </p>
                    </div>
                    <span class="badge bg-primary" style="font-size:13px;"><?= $k['total_murid'] ?> Murid</span>
                </div>
                <?php if ($k['wali_kelas']): ?>
                <div class="d-flex align-items-center gap-2 mt-2 p-2 rounded" style="background:#f8fafc;font-size:12.5px;">
                    <i class="bi bi-person-badge text-primary"></i>
                    <span>Wali Kelas: <strong><?= e($k['wali_kelas']) ?></strong></span>
                </div>
                <?php endif; ?>
            </div>
            <div class="card-footer bg-white border-top-0 pt-0 pb-3 px-3 d-flex gap-2">
                <a href="?action=kelola_murid&id=<?= $k['id'] ?>"
                   class="btn btn-outline-primary btn-sm flex-grow-1">
                    <i class="bi bi-people me-1"></i>Kelola Murid
                </a>
                <a href="?action=edit&id=<?= $k['id'] ?>"
                   class="btn btn-warning btn-sm" title="Edit">
                    <i class="bi bi-pencil"></i>
                </a>
                <a href="?action=hapus&id=<?= $k['id'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Nonaktifkan kelas <?= e($k['nama_kelas']) ?>?')"
                   title="Hapus">
                    <i class="bi bi-trash"></i>
                </a>
            </div>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
