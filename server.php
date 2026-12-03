<?php

use App\Support\FileAccessPath;

/*
 * Router untuk `php artisan serve` (server bawaan PHP).
 *
 * Server bawaan PHP menyajikan file yang ada di public/ langsung, tanpa
 * membaca .htaccess. Karena itu path upload sensitif harus dipaksa masuk ke
 * index.php agar middleware file.access tetap berjalan, sama seperti di Apache.
 *
 * Path dinormalisasi lebih dulu karena server bawaan PHP menyajikan path apa
 * adanya: tanpa normalisasi, varian seperti `/x/../p_id/file.pdf`, `//p_id/...`,
 * atau `/./p_id/...` bisa lolos dari pencocokan prefix.
 */

require_once __DIR__.'/vendor/autoload.php';

$publicPath = getcwd();

$requestUri = $_SERVER['REQUEST_URI'] ?? '/';

if (preg_match('#^https?://#i', $requestUri)) {
    $requestUri = parse_url($requestUri, PHP_URL_PATH) ?? '/';
} else {
    $requestUri = explode('?', $requestUri, 2)[0];
}

$uri = urldecode($requestUri);
$normalized = FileAccessPath::normalize($uri);

if (
    $normalized['traversal']
    || preg_match('#^/(?:coi|plo|izin_disnaker|izin_operasi|izin_usaha|sertifikat_kalibrasi|skhp|nib|p_id|pir|project_specs|eca_fsca|ems|gms|iso_metric|engineering_data|laporan_inspection|readiness_ta|readiness_oh|readiness_rtnrt|contract_new|historical_memorandum)/#i', $normalized['path'])
    || preg_match('#^/(?:coi_certificates|eca_fsca_files|ems_files|file_historical_memorandum|file_lampiran_memo|file_sertifikat_kalibrasi|file_skhp|gms_files|iso_metric_files|izin_disnaker_certificates|izin_operasi_certificates|plo_certificates)\.zip$#i', $normalized['path'])
) {
    // Pakai path kanonik agar varian `//p_id/...` tetap cocok dengan route
    // file dan diperiksa middleware (bukan dianggap host oleh Symfony).
    $_SERVER['REQUEST_URI'] = $normalized['path'];
    $_SERVER['SCRIPT_NAME'] = '/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $publicPath.'/index.php';

    require_once $publicPath.'/index.php';

    return;
}

if ($normalized['path'] !== '/' && file_exists($publicPath.$normalized['path'])) {
    return false;
}

require_once $publicPath.'/index.php';
