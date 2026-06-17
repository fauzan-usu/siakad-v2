<?php
// modules/superadmin/penugasan_guru.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

// Hapus penugasan
if ($_GET['action'] ?? '' === 'hapus') {
    $id = (int)($_GET['id'] ?? 0);
    if ($id) {
        $db->prepare("DELETE FROM guru_mengajar WHERE id=?")->execute([$id]);
        setFlash('success', 'Penugasan berhasil dihapus.');
    }
    header('Location: ' . APP_URL . '/modules/superadmin/penugasan_guru.php'); exit;
}

// Tambah penugasan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $guru  = (int)($_POST['guru_id'] ?? 0);
    $kelas = (int)($_POST['kelas_id'] ?? 0);
    $mapel = (int)($_POST['mapel_id'] ?? 0);
    $ta    = sanitize($_POST['tahun_ajaran'] ?? '2024/2025');
    if ($guru && $kelas && $mapel) {
        try {
            $db->prepare("INSERT INTO guru_mengajar (guru_id,kelas_id,mapel_id,tahun_ajaran) VALUES (?,?,?,?)")
               ->execute([$guru, $kelas, $mapel, $ta]);
            setFlash('success', 'Penugasan guru berhasil ditambahkan.');
            logAktivitas('Tambah penugasan guru', "Guru ID $guru → Kelas ID $kelas Mapel ID $mapel");
        } catch (PDOException $e) {
            setFlash('error', 'Penugasan ini sudah ada untuk tahun ajaran tersebut.');
        }
    } else {
        setFlash('error', 'Semua field wajib diisi.');
    }
    header('Location: ' . APP_URL . '/modules/superadmin/penugasan_guru.php'); exit;
}

$guruList  = $db->query("SELECT id, nama FROM users WHERE role='guru' AND aktif=1 ORDER BY nama")->fetchAll();
$kelasList = $db->query("SELECT id, nama_kelas, tingkat, tahun_ajaran FROM kelas WHERE aktif=1 ORDER BY tingkat, nama_kelas")->fetchAll();
$mapelList = $db->query("SELECT id, nama, kode FROM mata_pelajaran WHERE aktif=1 ORDER BY nama")->fetchAll();

// Filter
$filterGuru  = (int)($_GET['guru_id'] ?? 0);
$filterKelas = (int)($_GET['kelas_id'] ?? 0);

$sql = "
    SELECT gm.*, u.nama as guru, k.nama_kelas, k.tingkat, k.tahun_ajaran, mp.nama as mapel, mp.kode
    FROM guru_mengajar gm
    JOIN users u ON u.id=gm.guru_id
    JOIN kelas k ON k.id=gm.kelas_id
    JOIN mata_pelajaran mp ON mp.id=gm.mapel_id
    WHERE 1=1
";
$params = [];
if ($filterGuru)  { $sql .= " AND gm.guru_id=?";  $params[] = $filterGuru; }
if ($filterKelas) { $sql .= " AND gm.kelas_id=?"; $params[] = $filterKelas; }
$sql .= " ORDER BY k.tingkat, k.nama_kelas, mp.nama";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$penugasanList = $stmt->fetchAll();

$pageTitle = 'Penugasan Guru Mengajar';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div>
        <h4 class="page-title">Penugasan Guru Mengajar</h4>
        <p class="page-sub">Kelola penugasan guru ke kelas dan mata pelajaran</p>
    </div>
</div>

<div class="row g-3">
    <!-- Form Tambah -->
    <div class="col-xl-4">
        <div class="card">
            <div class="card-header"><i class="bi bi-diagram-3 me-2 text-primary"></i>Tambah Penugasan</div>
            <div class="card-body">
                <form method="POST">
                    <div class="mb-3">
                        <label class="form-label">Guru <span class="text-danger">*</span></label>
                        <select name="guru_id" class="form-select" required>
                            <option value="">— Pilih Guru —</option>
                            <?php foreach ($guruList as $g): ?>
                            <option value="<?=$g['id']?>"><?=e($g['nama'])?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Kelas <span class="text-danger">*</span></label>
                        <select name="kelas_id" class="form-select" required>
                            <option value="">— Pilih Kelas —</option>
                            <?php foreach ($kelasList as $k): ?>
                            <option value="<?=$k['id']?>"><?=e($k['nama_kelas'])?> (<?=e($k['tahun_ajaran'])?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                        <select name="mapel_id" class="form-select" required>
                            <option value="">— Pilih Mapel —</option>
                            <?php foreach ($mapelList as $m): ?>
                            <option value="<?=$m['id']?>"><?=e($m['nama'])?> (<?=e($m['kode'])?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Tahun Ajaran</label>
                        <input type="text" name="tahun_ajaran" class="form-control" value="2024/2025">
                    </div>
                    <button type="submit" class="btn btn-primary w-100">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Penugasan
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Daftar Penugasan -->
    <div class="col-xl-8">
        <!-- Filter -->
        <div class="card mb-3">
            <div class="card-body py-2">
                <form method="GET" class="d-flex gap-2 flex-wrap align-items-center">
                    <select name="guru_id" class="form-select form-select-sm" style="max-width:200px;">
                        <option value="">Semua Guru</option>
                        <?php foreach ($guruList as $g): ?>
                        <option value="<?=$g['id']?>" <?=$filterGuru==$g['id']?'selected':''?>><?=e($g['nama'])?></option>
                        <?php endforeach; ?>
                    </select>
                    <select name="kelas_id" class="form-select form-select-sm" style="max-width:160px;">
                        <option value="">Semua Kelas</option>
                        <?php foreach ($kelasList as $k): ?>
                        <option value="<?=$k['id']?>" <?=$filterKelas==$k['id']?'selected':''?>><?=e($k['nama_kelas'])?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="btn btn-primary btn-sm"><i class="bi bi-search"></i></button>
                    <a href="?" class="btn btn-outline-secondary btn-sm">Reset</a>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <i class="bi bi-table me-2"></i>Daftar Penugasan
                <span class="badge bg-primary ms-auto"><?=count($penugasanList)?> penugasan</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead><tr><th>#</th><th>Guru</th><th>Kelas</th><th>Mata Pelajaran</th><th>T.A.</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if(empty($penugasanList)): ?>
                            <tr><td colspan="6" class="text-center py-4 text-muted">Belum ada penugasan.</td></tr>
                            <?php else: ?>
                            <?php foreach ($penugasanList as $i => $p): ?>
                            <tr>
                                <td><?=$i+1?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-c" style="width:28px;height:28px;font-size:10px;background:var(--primary);"><?=getInitials($p['guru'])?></div>
                                        <span style="font-size:12.5px;"><?=e($p['guru'])?></span>
                                    </div>
                                </td>
                                <td><span class="badge bg-info text-dark"><?=e($p['nama_kelas'])?></span></td>
                                <td>
                                    <span class="badge bg-secondary me-1"><?=e($p['kode'])?></span>
                                    <?=e($p['mapel'])?>
                                </td>
                                <td><small><?=e($p['tahun_ajaran'])?></small></td>
                                <td>
                                    <a href="?action=hapus&id=<?=$p['id']?>"
                                       class="btn btn-danger btn-sm"
                                       onclick="return confirm('Hapus penugasan ini?')">
                                        <i class="bi bi-trash"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
