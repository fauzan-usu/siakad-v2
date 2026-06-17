<?php
// api/export_absensi.php — Export rekap absensi ke CSV (bisa dibuka di Excel)
require_once __DIR__ . '/../includes/config.php';
requireLogin();
$db = getDB();

$bulan  = (int)($_GET['bulan'] ?? date('n'));
$tahun  = (int)($_GET['tahun'] ?? date('Y'));
$kelasF = (int)($_GET['kelas_id'] ?? 0);
$mapelF = (int)($_GET['mapel_id'] ?? 0);

// Batasi akses guru hanya ke kelas yang diajarnya
$guruFilter = '';
$guruParams = [];
if ($_SESSION['role'] === 'guru') {
    $guruFilter = " AND mk.kelas_id IN (SELECT DISTINCT kelas_id FROM guru_mengajar WHERE guru_id=?)";
    $guruParams[] = $_SESSION['user_id'];
}

$sql = "
    SELECT u.nis, u.nama, k.nama_kelas,
           COUNT(CASE WHEN da.status='hadir' THEN 1 END) as hadir,
           COUNT(CASE WHEN da.status='izin'  THEN 1 END) as izin,
           COUNT(CASE WHEN da.status='sakit' THEN 1 END) as sakit,
           COUNT(CASE WHEN da.status='alpha' THEN 1 END) as alpha,
           COUNT(da.id) as total
    FROM users u
    JOIN murid_kelas mk ON mk.murid_id=u.id AND mk.aktif=1
    JOIN kelas k ON k.id=mk.kelas_id
    LEFT JOIN detail_absensi da ON da.murid_id=u.id
    LEFT JOIN sesi_absensi sa ON sa.id=da.sesi_id
        AND MONTH(sa.tanggal)=? AND YEAR(sa.tanggal)=?
        AND (? = 0 OR sa.kelas_id=?) AND (? = 0 OR sa.mapel_id=?)
    WHERE u.role='murid' AND u.aktif=1 $guruFilter
";
$params = array_merge([$bulan,$tahun,$kelasF,$kelasF?:0,$mapelF,$mapelF?:0], $guruParams);
if ($kelasF) { $sql .= " AND mk.kelas_id=?"; $params[] = $kelasF; }
$sql .= " GROUP BY u.id ORDER BY k.nama_kelas, u.nama";

$stmt = $db->prepare($sql);
$stmt->execute($params);
$data = $stmt->fetchAll();

$namaBulan = ['','Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$filename = 'Rekap_Absensi_' . $namaBulan[$bulan] . '_' . $tahun . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');

$out = fopen('php://output', 'w');
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF)); // BOM untuk UTF-8 Excel

fputcsv($out, ['Rekap Absensi - ' . $namaBulan[$bulan] . ' ' . $tahun]);
fputcsv($out, []);
fputcsv($out, ['No', 'NIS', 'Nama Murid', 'Kelas', 'Hadir', 'Izin', 'Sakit', 'Alpha', 'Total', 'Persentase Hadir']);

$no = 1;
foreach ($data as $row) {
    $pct = $row['total'] > 0 ? round($row['hadir'] / $row['total'] * 100, 1) : 0;
    fputcsv($out, [
        $no++, $row['nis'] ?: '-', $row['nama'], $row['nama_kelas'],
        $row['hadir'], $row['izin'], $row['sakit'], $row['alpha'], $row['total'], $pct . '%'
    ]);
}

fclose($out);
exit;
