<?php
// modules/guru/sesi_absensi.php — Kelola Sesi & Tampilkan QR Code
require_once __DIR__ . '/../../includes/config.php';
require_once __DIR__ . '/../../includes/qr_helper.php';
requireLogin('guru');

$db     = getDB();
$guruId = $_SESSION['user_id'];
$id     = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

// ── TUTUP SESI ────────────────────────────────────────────────
if ($action === 'selesai' && $id) {
    $db->prepare("UPDATE sesi_absensi SET status='selesai' WHERE id=? AND guru_id=?")->execute([$id, $guruId]);
    setFlash('success', 'Sesi absensi ditutup.');
    header('Location: ' . APP_URL . '/modules/guru/sesi_absensi.php');
    exit;
}

// ── UPDATE STATUS ABSEN MURID MANUAL ─────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $detailId = (int)($_POST['detail_id'] ?? 0);
    $status   = sanitize($_POST['status'] ?? '');
    $ket      = sanitize($_POST['keterangan'] ?? '');
    $validStatus = ['hadir', 'izin', 'sakit', 'alpha'];
    if ($detailId && in_array($status, $validStatus)) {
        $db->prepare("UPDATE detail_absensi SET status=?,keterangan=?,metode_absen='guru_manual',waktu_absen=NOW() WHERE id=?")
           ->execute([$status, $ket ?: null, $detailId]);
        setFlash('success', 'Status absensi murid diperbarui.');
    }
    header('Location: ' . APP_URL . '/modules/guru/sesi_absensi.php?id=' . $_POST['sesi_id']);
    exit;
}

// ── DETAIL SESI + ABSENSI MURID ─────────────────────────────
$sesiDetail = null;
$daftarAbsensi = [];
if ($id) {
    $s = $db->prepare("
        SELECT sa.*, k.nama_kelas, mp.nama as mapel
        FROM sesi_absensi sa
        JOIN kelas k ON k.id = sa.kelas_id
        JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
        WHERE sa.id = ? AND sa.guru_id = ?
    ");
    $s->execute([$id, $guruId]);
    $sesiDetail = $s->fetch();

    if ($sesiDetail) {
        $daftarAbsensi = $db->prepare("
            SELECT da.*, u.nama, u.username
            FROM detail_absensi da
            JOIN users u ON u.id = da.murid_id
            WHERE da.sesi_id = ?
            ORDER BY u.nama
        ");
        $daftarAbsensi->execute([$id]);
        $daftarAbsensi = $daftarAbsensi->fetchAll();
    }
}

// ── LIST SEMUA SESI ────────────────────────────────────────────
$sesiList = $db->prepare("
    SELECT sa.*, k.nama_kelas, mp.nama as mapel,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
           COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM sesi_absensi sa
    JOIN kelas k ON k.id = sa.kelas_id
    JOIN mata_pelajaran mp ON mp.id = sa.mapel_id
    LEFT JOIN detail_absensi da ON da.sesi_id = sa.id
    WHERE sa.guru_id = ?
    GROUP BY sa.id
    ORDER BY sa.tanggal DESC, sa.jam_mulai DESC
    LIMIT 30
");
$sesiList->execute([$guruId]);
$sesiList = $sesiList->fetchAll();

$pageTitle = $sesiDetail ? 'Detail Sesi Absensi' : 'Kelola Sesi & QR Code';
include __DIR__ . '/../../includes/header.php';

// URL QR absen murid
$qrAbsenUrl = $sesiDetail ? APP_URL . '/modules/murid/absen_qr.php?token=' . urlencode($sesiDetail['token_qr']) : '';
?>

<?php if ($sesiDetail): ?>
<!-- ══════════════════ DETAIL SESI ══════════════════ -->
<div class="d-flex align-items-center gap-3 mb-4">
    <a href="?" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left"></i></a>
    <div>
        <h5 class="mb-0 fw-bold" style="color:var(--primary);">
            <?= e($sesiDetail['nama_kelas']) ?> — <?= e($sesiDetail['mapel']) ?>
        </h5>
        <small class="text-muted">
            <?= hariID($sesiDetail['tanggal']) ?>, <?= formatTanggalID($sesiDetail['tanggal']) ?>
            · <?= substr($sesiDetail['jam_mulai'],0,5) ?> – <?= substr($sesiDetail['jam_selesai'],0,5) ?>
        </small>
    </div>
    <?php if ($sesiDetail['status'] === 'aktif'): ?>
    <div class="ms-auto">
        <a href="?action=selesai&id=<?= $sesiDetail['id'] ?>"
           class="btn btn-warning btn-sm"
           onclick="return confirm('Tutup sesi absensi ini?')">
            <i class="bi bi-stop-circle me-1"></i>Tutup Sesi
        </a>
    </div>
    <?php endif; ?>
</div>

<div class="row g-3">
    <!-- QR CODE -->
    <div class="col-md-4">
        <div class="card text-center">
            <div class="card-header"><i class="bi bi-qr-code me-2"></i>QR Code Absensi</div>
            <div class="card-body">
                <div class="qr-display">
                    <!-- QR Code dirender OFFLINE (tidak butuh internet) menggunakan phpqrcode -->
                    <?php
                    $qrFilePath = generateQRCodeFile($qrAbsenUrl, 'sesi_' . $sesiDetail['id'] . '_' . substr($sesiDetail['token_qr'], 0, 12));
                    ?>
                    <img src="<?= APP_URL ?>/<?= e($qrFilePath) ?>" alt="QR Code Absensi" class="img-fluid rounded mb-2">
                    <div class="text-muted" style="font-size:11.5px;">Scan QR ini untuk absen (berfungsi tanpa internet)</div>
                </div>

                <?php
                $isAktif  = $sesiDetail['status'] === 'aktif';
                $isBelum  = strtotime($sesiDetail['batas_waktu_absen']) > time();
                $bisaAbsen = $isAktif && $isBelum;
                ?>
                <div class="mt-3">
                    <span class="badge <?= $bisaAbsen ? 'bg-success' : 'bg-secondary' ?> w-100 py-2">
                        <?= $bisaAbsen ? '✅ Absensi Sedang Berjalan' : '🔒 Absensi Ditutup' ?>
                    </span>
                    <small class="text-muted d-block mt-1">
                        Batas absen: <?= date('H:i', strtotime($sesiDetail['batas_waktu_absen'])) ?>
                    </small>
                </div>

                <div class="mt-3">
                    <a href="<?= APP_URL ?>/modules/guru/cetak_qr.php?id=<?= $sesiDetail['id'] ?>" target="_blank" class="btn btn-outline-success btn-sm w-100">
                        <i class="bi bi-printer me-1"></i>Tampilkan Layar Penuh / Cetak
                    </a>
                </div>

                <div class="mt-3">
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="urlAbsen"
                               value="<?= e($qrAbsenUrl) ?>" readonly>
                        <button class="btn btn-outline-secondary" onclick="copyUrl()">
                            <i class="bi bi-copy"></i>
                        </button>
                    </div>
                    <small class="text-muted">Atau bagikan link ini ke murid</small>
                </div>
            </div>
        </div>

        <!-- Rekap Cepat -->
        <div class="card mt-3">
            <div class="card-header"><i class="bi bi-bar-chart me-2"></i>Rekap Sesi Ini</div>
            <div class="card-body">
                <?php
                $statusCount = ['hadir'=>0,'izin'=>0,'sakit'=>0,'alpha'=>0];
                foreach ($daftarAbsensi as $d) $statusCount[$d['status']]++;
                $total = count($daftarAbsensi);
                ?>
                <?php foreach ([
                    ['hadir','Hadir','success'],
                    ['izin','Izin','warning'],
                    ['sakit','Sakit','info'],
                    ['alpha','Alpha','danger'],
                ] as [$k,$l,$c]): ?>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-<?= $c ?>"><?= $l ?></span>
                    <div class="d-flex align-items-center gap-2">
                        <div class="progress" style="width:80px;height:6px;border-radius:10px;">
                            <div class="progress-bar bg-<?= $c ?>" style="width:<?= $total ? round($statusCount[$k]/$total*100) : 0 ?>%"></div>
                        </div>
                        <strong style="min-width:24px;text-align:right;"><?= $statusCount[$k] ?></strong>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- DAFTAR HADIR -->
    <div class="col-md-8">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="bi bi-list-check me-2"></i>Daftar Hadir Murid</span>
                <span class="badge bg-primary"><?= $total ?> murid</span>
            </div>
            <div class="card-body p-0">
                <?php if (empty($daftarAbsensi)): ?>
                <div class="text-center py-4 text-muted">Belum ada murid di kelas ini.</div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover mb-0">
                        <thead>
                            <tr><th>#</th><th>Nama Murid</th><th>Status</th><th>Waktu</th><th>Metode</th><th>Edit</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($daftarAbsensi as $i => $da): ?>
                            <tr>
                                <td><?= $i+1 ?></td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="avatar-circle" style="width:28px;height:28px;font-size:10px;background:var(--primary);">
                                            <?= getInitials($da['nama']) ?>
                                        </div>
                                        <?= e($da['nama']) ?>
                                    </div>
                                </td>
                                <td><?= statusBadge($da['status']) ?></td>
                                <td>
                                    <small class="text-muted">
                                        <?= $da['waktu_absen'] ? date('H:i', strtotime($da['waktu_absen'])) : '—' ?>
                                    </small>
                                </td>
                                <td>
                                    <?php
                                    $metodeBadge = [
                                        'qr_scan'      => '<span class="badge bg-success" style="font-size:10px;">QR</span>',
                                        'manual_sistem'=> '<span class="badge bg-info text-dark" style="font-size:10px;">Sistem</span>',
                                        'guru_manual'  => '<span class="badge bg-warning text-dark" style="font-size:10px;">Guru</span>',
                                    ];
                                    echo $da['metode_absen'] ? ($metodeBadge[$da['metode_absen']] ?? '-') : '<span class="text-muted">—</span>';
                                    ?>
                                </td>
                                <td>
                                    <button class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalEdit"
                                            data-detail-id="<?= $da['id'] ?>"
                                            data-status="<?= $da['status'] ?>"
                                            data-nama="<?= e($da['nama']) ?>"
                                            data-ket="<?= e($da['keterangan'] ?? '') ?>">
                                        <i class="bi bi-pencil"></i>
                                    </button>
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
</div>

<!-- Modal Edit Status Absen -->
<div class="modal fade" id="modalEdit" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Edit Status Absensi</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST">
                <input type="hidden" name="update_status" value="1">
                <input type="hidden" name="sesi_id" value="<?= $sesiDetail['id'] ?>">
                <input type="hidden" name="detail_id" id="modalDetailId">
                <div class="modal-body">
                    <p><strong id="modalNama"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Status Kehadiran</label>
                        <select name="status" id="modalStatus" class="form-select">
                            <option value="hadir">✅ Hadir</option>
                            <option value="izin">📝 Izin</option>
                            <option value="sakit">🤒 Sakit</option>
                            <option value="alpha">❌ Alpha</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keterangan <small class="text-muted">(opsional)</small></label>
                        <input type="text" name="keterangan" id="modalKet" class="form-control"
                               placeholder="Misal: Surat dokter no. 123">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<?php else: ?>
<!-- ══════════════════ LIST SESI ══════════════════ -->

<div class="d-flex align-items-center justify-content-between mb-4">
    <h5 class="mb-0 fw-bold" style="color:var(--primary);">Sesi Absensi Saya</h5>
    <a href="<?= APP_URL ?>/modules/guru/buat_sesi.php" class="btn btn-success btn-sm">
        <i class="bi bi-plus-lg me-1"></i>Buat Sesi Baru
    </a>
</div>

<div class="card">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                    <tr><th>Kelas</th><th>Mata Pelajaran</th><th>Tanggal</th><th>Waktu</th>
                        <th>H</th><th>I</th><th>S</th><th>A</th><th>Status</th><th>Aksi</th></tr>
                </thead>
                <tbody>
                    <?php if (empty($sesiList)): ?>
                    <tr><td colspan="10" class="text-center py-4 text-muted">Belum ada sesi absensi.</td></tr>
                    <?php else: ?>
                    <?php foreach ($sesiList as $s):
                        $sbadge = ['aktif'=>'success','selesai'=>'secondary','dibatalkan'=>'danger'];
                    ?>
                    <tr>
                        <td><strong><?= e($s['nama_kelas']) ?></strong></td>
                        <td><?= e($s['mapel']) ?></td>
                        <td><small><?= formatTanggalID($s['tanggal']) ?></small></td>
                        <td><small><?= substr($s['jam_mulai'],0,5) ?>–<?= substr($s['jam_selesai'],0,5) ?></small></td>
                        <td><span class="badge bg-success"><?= $s['hadir'] ?></span></td>
                        <td><span class="badge bg-warning text-dark"><?= $s['izin'] ?></span></td>
                        <td><span class="badge bg-info text-dark"><?= $s['sakit'] ?></span></td>
                        <td><span class="badge bg-danger"><?= $s['alpha'] ?></span></td>
                        <td><span class="badge bg-<?= $sbadge[$s['status']] ?>"><?= ucfirst($s['status']) ?></span></td>
                        <td>
                            <a href="?id=<?= $s['id'] ?>" class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-eye"></i>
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
<?php endif; ?>

<?php
$extraJS = <<<JS
<script>
// Modal edit status — isi data
const modalEl = document.getElementById('modalEdit');
if (modalEl) {
    modalEl.addEventListener('show.bs.modal', function(e) {
        const btn = e.relatedTarget;
        document.getElementById('modalDetailId').value = btn.dataset.detailId;
        document.getElementById('modalNama').textContent = btn.dataset.nama;
        document.getElementById('modalStatus').value = btn.dataset.status;
        document.getElementById('modalKet').value = btn.dataset.ket;
    });
}

// Copy URL
function copyUrl() {
    const inp = document.getElementById('urlAbsen');
    if (!inp) return;
    inp.select();
    document.execCommand('copy');
    alert('Link absensi berhasil disalin!');
}
</script>
JS;
?>
<?php include __DIR__ . '/../../includes/footer.php'; ?>
