<?php
/* Sajikan data LSP hanya untuk pengguna yang sudah masuk. File aslinya diblokir dari akses langsung (.htaccess). */
declare(strict_types=1);
require __DIR__ . '/lib/crawl-state.php';

require_login('asset');
session_write_close();

$file = live_data_file();   // hasil crawl terakhir, atau data bawaan repo
header('Content-Type: application/javascript; charset=utf-8');
header('Cache-Control: private, max-age=3600');
header('X-Content-Type-Options: nosniff');
header('Vary: Accept-Encoding');

// versi gzip yang ditulis crawler (data ±3 MB -> ±0,5 MB)
$gz = "$file.gz";
if (strpos($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '', 'gzip') !== false && is_file($gz) && filemtime($gz) >= filemtime($file)) {
    if (function_exists('apache_setenv')) {
        @apache_setenv('no-gzip', '1');   // jangan dikompres dua kali oleh server
    }
    @ini_set('zlib.output_compression', '0');
    header('Content-Encoding: gzip');
    header('Content-Length: ' . filesize($gz));
    readfile($gz);
    exit;
}
header('Content-Length: ' . filesize($file));
readfile($file);
