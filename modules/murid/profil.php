<?php
// modules/murid/profil.php
require_once __DIR__ . '/../../includes/config.php';
requireLogin('murid');
$db   = getDB();
$user = currentUser();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_profil'])) {
        $nama   = sanitize($_POST['nama'] ?? '');
        $email  = sanitize($_POST['email'] ?? '');
        $tlp    = sanitize($_POST['telepon'] ?? '');
        $alamat = sanitize($_POST['alamat'] ?? '');
        $tempat = sanitize($_POST['tempat_lahir'] ?? '');
        $tglLhr = sanitize($_POST['tgl_lahir'] ?? '');
        $jk     = sanitize($_POST['jenis_kelamin'] ?? '');

        $avatarPath = null;
        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === 0) {
            $up = uploadFile($_FILES['avatar'], 'avatar', ['jpg','jpeg','png','gif','webp']);
            if ($up['ok']) $avatarPath = $up['path'];
        }

        $sql = "UPDATE users SET nama=?,email=?,telepon=?,alamat=?,tempat_lahir=?,tgl_lahir=?,jenis_kelamin=?" . ($avatarPath ? ",avatar=?" : "") . " WHERE id=?";
        $params = [$nama,$email,$tlp?:null,$alamat?:null,$tempat?:null,$tglLhr?:null,$jk?:null];
        if ($avatarPath) $params[] = $avatarPath;
        $params[] = $user['id'];
        $db->prepare($sql)->execute($params);
        $_SESSION['nama'] = $nama;
        setFlash('success', 'Profil berhasil diperbarui.');
    } elseif (isset($_POST['ganti_password'])) {
        $lama  = $_POST['password_lama'] ?? '';
        $baru  = $_POST['password_baru'] ?? '';
        $ulang = $_POST['password_ulang'] ?? '';

        if (!password_verify($lama, $user['password'])) {
            setFlash('error', 'Password lama tidak sesuai.');
        } elseif (strlen($baru) < 6) {
            setFlash('error', 'Password baru minimal 6 karakter.');
        } elseif ($baru !== $ulang) {
            setFlash('error', 'Konfirmasi password tidak sama.');
        } else {
            $db->prepare("UPDATE users SET password=? WHERE id=?")->execute([password_hash($baru, PASSWORD_DEFAULT), $user['id']]);
            setFlash('success', 'Password berhasil diubah.');
        }
    }
    header('Location: ' . APP_URL . '/modules/murid/profil.php'); exit;
}

$kelasInfo = $db->prepare("SELECT k.nama_kelas,mk.nomor_absen FROM murid_kelas mk JOIN kelas k ON k.id=mk.kelas_id WHERE mk.murid_id=? AND mk.aktif=1 LIMIT 1");
$kelasInfo->execute([$user['id']]);
$kelasInfo = $kelasInfo->fetch();

$pageTitle = 'Profil Saya';
include __DIR__ . '/../../includes/header.php';
?>

<div class="page-header"><div><h4 class="page-title">Profil Saya</h4><p class="page-sub">Kelola informasi pribadi dan keamanan akun</p></div></div>

<div class="row g-3">
    <!-- Info Profil -->
    <div class="col-xl-4">
        <div class="card text-center">
            <div class="card-body">
                <?php if (!empty($user['avatar']) && file_exists(APP_PATH . $user['avatar'])): ?>
                <img src="<?=APP_URL?>/<?=e($user['avatar'])?>" style="width:100px;height:100px;border-radius:50%;object-fit:cover;border:3px solid var(--accent);">
                <?php else: ?>
                <div class="avatar-c mx-auto" style="width:100px;height:100px;font-size:32px;background:#10B981;"><?=getInitials($user['nama'])?></div>
                <?php endif; ?>
                <h5 class="fw-800 mt-3 mb-0"><?=e($user['nama'])?></h5>
                <p class="text-muted" style="font-size:13px;">NIS: <?=e($user['nis']??'-')?></p>
                <?php if ($kelasInfo): ?>
                <span class="badge bg-success">Kelas <?=e($kelasInfo['nama_kelas'])?> · No. <?=$kelasInfo['nomor_absen']??'-'?></span>
                <?php endif; ?>
                <hr>
                <div class="text-start" style="font-size:13px;">
                    <p class="mb-1"><i class="bi bi-envelope me-2 text-muted"></i><?=e($user['email'])?></p>
                    <p class="mb-1"><i class="bi bi-telephone me-2 text-muted"></i><?=e($user['telepon']??'Belum diisi')?></p>
                    <p class="mb-1"><i class="bi bi-geo-alt me-2 text-muted"></i><?=e($user['alamat']??'Belum diisi')?></p>
                    <p class="mb-0"><i class="bi bi-calendar me-2 text-muted"></i><?=$user['tgl_lahir']?formatTanggalID($user['tgl_lahir']):'Belum diisi'?></p>
                </div>
            </div>
        </div>
    </div>

    <!-- Form Edit -->
    <div class="col-xl-8">
        <div class="card mb-3">
            <div class="card-header"><i class="bi bi-person-circle me-2 text-primary"></i>Edit Informasi Pribadi</div>
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="update_profil" value="1">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Nama Lengkap</label>
                            <input type="text" name="nama" class="form-control" value="<?=e($user['nama'])?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="<?=e($user['email'])?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Telepon</label>
                            <input type="text" name="telepon" class="form-control" value="<?=e($user['telepon']??'')?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Jenis Kelamin</label>
                            <select name="jenis_kelamin" class="form-select">
                                <option value="">— Pilih —</option>
                                <option value="L" <?=($user['jenis_kelamin']??'')==='L'?'selected':''?>>Laki-laki</option>
                                <option value="P" <?=($user['jenis_kelamin']??'')==='P'?'selected':''?>>Perempuan</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" class="form-control" value="<?=e($user['tempat_lahir']??'')?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tgl_lahir" class="form-control" value="<?=e($user['tgl_lahir']??'')?>">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Alamat</label>
                            <textarea name="alamat" class="form-control" rows="2"><?=e($user['alamat']??'')?></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Foto Profil</label>
                            <input type="file" name="avatar" class="form-control" accept="image/*">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary mt-3"><i class="bi bi-save me-2"></i>Simpan Perubahan</button>
                </form>
            </div>
        </div>

        <div class="card">
            <div class="card-header"><i class="bi bi-shield-lock me-2 text-warning"></i>Ganti Password</div>
            <div class="card-body">
                <form method="POST">
                    <input type="hidden" name="ganti_password" value="1">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Password Lama</label>
                            <input type="password" name="password_lama" class="form-control" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Password Baru</label>
                            <input type="password" name="password_baru" class="form-control" minlength="6" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ulangi Password Baru</label>
                            <input type="password" name="password_ulang" class="form-control" minlength="6" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-warning mt-3"><i class="bi bi-key me-2"></i>Ubah Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
