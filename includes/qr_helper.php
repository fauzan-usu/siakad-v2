<?php
// includes/qr_helper.php
// Generate QR Code secara offline menggunakan phpqrcode (tidak butuh internet)
// PENTING: membutuhkan ekstensi PHP GD aktif. Cek di XAMPP: php.ini -> uncomment extension=gd

if (!extension_loaded('gd')) {
    die('<div style="font-family:sans-serif;padding:30px;max-width:600px;margin:40px auto;background:#fff3cd;border:2px solid #ffc107;border-radius:10px;">
        <h3 style="color:#856404;">⚠️ Ekstensi PHP GD Belum Aktif</h3>
        <p>Fitur QR Code membutuhkan ekstensi <strong>GD</strong> yang belum aktif di XAMPP Anda.</p>
        <p><strong>Cara mengaktifkan:</strong></p>
        <ol style="font-size:14px;">
            <li>Buka file <code>C:\xampp\php\php.ini</code></li>
            <li>Cari baris <code>;extension=gd</code></li>
            <li>Hapus tanda titik koma (;) di depannya menjadi <code>extension=gd</code></li>
            <li>Simpan, lalu restart Apache via XAMPP Control Panel</li>
        </ol>
    </div>');
}

require_once __DIR__ . '/qrlib/phpqrcode.php';

/**
 * Generate QR Code dan simpan sebagai file PNG, mengembalikan path relatif.
 * @param string $data    Data yang akan di-encode (biasanya URL absensi)
 * @param string $filename Nama file unik (tanpa ekstensi)
 * @return string Path relatif ke file PNG (untuk dipakai di <img src="">)
 */
function generateQRCodeFile(string $data, string $filename): string {
    $dir = UPLOAD_PATH . 'qr/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);

    $filePath = $dir . $filename . '.png';

    // Generate hanya jika belum ada (token QR unik per sesi, jadi cache aman)
    if (!file_exists($filePath)) {
        QRcode::png($data, $filePath, QR_ECLEVEL_M, 8, 2);
    }

    return 'uploads/qr/' . $filename . '.png';
}

/**
 * Generate QR Code langsung sebagai base64 data URI (tanpa simpan file).
 * Berguna untuk QR yang sangat sementara / sekali tampil.
 */
function generateQRCodeBase64(string $data): string {
    ob_start();
    QRcode::png($data, null, QR_ECLEVEL_M, 8, 2);
    $imageData = ob_get_clean();
    return 'data:image/png;base64,' . base64_encode($imageData);
}
