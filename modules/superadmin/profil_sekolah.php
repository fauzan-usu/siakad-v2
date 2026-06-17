<?php
// modules/superadmin/profil_sekolah.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('superadmin');
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = sanitize($_POST['nama_sekolah'] ?? '');
    $npsn     = sanitize($_POST['npsn'] ?? '');
    $alamat   = sanitize($_POST['alamat'] ?? '');
    $telepon  = sanitize($_POST['telepon'] ?? '');
    $email    = sanitize($_POST['email'] ?? '');
    $website  = sanitize($_POST['website'] ?? '');
    $kepala   = sanitize($_POST['kepala_sekolah'] ?? '');
    $ta       = sanitize($_POST['tahun_ajaran_aktif'] ?? '');
    $semester = sanitize($_POST['semester'] ?? 'Ganjil');

    if (!$nama || !$ta) {
        setFlash('error', 'Nama sekolah dan tahun ajaran aktif wajib diisi.');
    } else {
        // Handle logo upload
        $logoPat = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === 0) {
            $up = uploadFile($_FILES['logo'], 'avatar', ['jpg','jpeg','png','gif','webp']);
            if ($up['ok']) $logoPat = $up['path'];
            else { setFlash('error', $up['error']); header('Location: ' . APP_URL . '/modules/superadmin/profil_sekolah.php'); exit; }
        }

        $cek = $db->query("SELECT id FROM profil_sekolah LIMIT 1")->fetchColumn();
        if ($cek) {
            $sql = "UPDATE profil_sekolah SET nama_sekolah=?,npsn=?,alamat=?,telepon=?,email=?,website=?,kepala_sekolah=?,tahun_ajaran_aktif=?,semester=?" . ($logoPat ? ",logo_path=?" : "") . " WHERE id=1";
            $params = [$nama,$npsn,$alamat,$telepon,$email,$website,$kepala,$ta,$semester];
            if ($logoPat) $params[] = $logoPat;
            $db->prepare($sql)->execute($params);
        } else {
            $db->prepare("INSERT INTO profil_sekolah (nama_sekolah,npsn,alamat,telepon,email,website,kepala_sekolah,tahun_ajaran_aktif,semester) VALUES (?,?,?,?,?,?,?,?,?)")
               ->execute([$nama,$npsn,$alamat,$telepon,$email,$website,$kepala,$ta,$semester]);
        }
        logAktivitas('Update profil sekolah', "Nama: $nama, TA: $ta");
        setFlash('success', 'Profil sekolah berhasil diperbarui.');
    }
    header('Location: ' . APP_URL . '/modules/superadmin/profil_sekolah.php'); exit;
}

$profil = $db->query("SELECT * FROM profil_sekolah LIMIT 1")->fetch() ?: [];
$pageTitle = 'Profil Sekolah';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header">
    <div><h4 class="page-title">Profil Sekolah</h4><p class="page-sub">Konfigurasi informasi dan identitas sekolah</p></div>
</div>

<div class="row g-3 justify-content-center">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header"><i class="bi bi-building-gear me-2 text-primary"></i>Informasi Sekolah</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <div class="row g-3">
                        <!-- Logo Preview -->
                        <div class="col-12 text-center mb-2">
                            <?php if (!empty($profil['logo_path']) && file_exists(APP_PATH . $profil['logo_path'])): ?>
                            <img src="<?=APP_URL?>/<?=e($profil['logo_path'])?>" alt="Logo" style="height:80px;border-radius:10px;border:2px solid var(--border);padding:4px;background:#fff;">
                            <?php else: ?>
                            <div style="width:80px;height:80px;background:#dbeafe;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto;font-size:32px;color:#1d4ed8;"><i class="bi bi-building"></i></div>
                            <?php endif; ?>
                            <div class="mt-2">
                                <label class="form-label">Logo Sekolah</label>
                                <input type="file" name="logo" class="form-control form-control-sm" accept="image/*" style="max-width:300px;margin:0 auto;">
                            </div>
                        </div>

                        <div class="col-md-8">
                            <label class="form-label">Nama Sekolah <span class="text-danger">*</span></label>
                            <input type="text" name="nama_sekolah" class="form-control" value="<?=e($profil['nama_sekolah']??'')?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">NPSN</label>
                            <input type="text" name="npsn" class="form-control" value="<?=e($profil['npsn']??'')?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat Sekolah</label>
                            <textarea name="alamat" class="form-control" rows="2"><?=e($profil['alamat']??'')?></textarea>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?=e($profil['telepon']??'')?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Email Sekolah</label>
                            <input type="email" name="email" class="form-control" value="<?=e($profil['email']??'')?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Website</label>
                            <input type="text" name="website" class="form-control" placeholder="https://" value="<?=e($profil['website']??'')?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Kepala Sekolah</label>
                            <input type="text" name="kepala_sekolah" class="form-control" value="<?=e($profil['kepala_sekolah']??'')?>">
                        </div>

                        <hr class="my-1">
                        <div class="col-12"><p class="fw-700 mb-0" style="color:var(--primary);font-size:13px;">⚙️ Konfigurasi Akademik Aktif</p></div>

                        <div class="col-md-4">
                            <label class="form-label">Tahun Ajaran Aktif <span class="text-danger">*</span></label>
                            <input type="text" name="tahun_ajaran_aktif" class="form-control" placeholder="2024/2025" value="<?=e($profil['tahun_ajaran_aktif']??'2024/2025')?>" required>
                            <div class="form-text">Format: 2024/2025</div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Semester Aktif</label>
                            <select name="semester" class="form-select">
                                <option value="Ganjil" <?=($profil['semester']??'Ganjil')==='Ganjil'?'selected':''?>>Ganjil</option>
                                <option value="Genap"  <?=($profil['semester']??'')==='Genap'?'selected':''?>>Genap</option>
                            </select>
                        </div>
                    </div>

                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-2"></i>Simpan Profil Sekolah
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
