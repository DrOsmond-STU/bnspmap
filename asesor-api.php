<?php
/**
 * Data asesor (hanya untuk pengguna yang sudah masuk).
 *   GET ?lsp=<slug>       -> daftar asesor satu LSP
 *   GET ?q=<kata kunci>   -> cari asesor (nama, no. registrasi, atau domisili) beserta LSP tempatnya terdaftar
 * Sumber: <config>/crawler/data/asesor-data.json, ditulis oleh crawler dari bnsp.go.id.
 */
declare(strict_types=1);
require __DIR__ . '/lib/crawl-state.php';

require_login('asset');
session_write_close();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: private, no-store');

function out(array $d, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($d, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$file = config_dir() . '/crawler/data/asesor-data.json';
if (!is_file($file)) {
    out(['available' => false, 'message' => 'Data asesor belum diambil. Jalankan crawl dari halaman Update data.']);
}
$data = json_decode((string) file_get_contents($file), true) ?: ['lsp' => [], 'asesor' => []];
$updated = date('Y-m-d', filemtime($file));

if (isset($_GET['lsp'])) {
    $slug = (string) $_GET['lsp'];
    $list = $data['asesor'][$slug] ?? null;
    out(['available' => true, 'updated' => $updated, 'crawled' => $list !== null, 'asesor' => $list ?? []]);
}

$q = trim((string) ($_GET['q'] ?? ''));
$norm = function (string $s): string {
    $s = function_exists('mb_strtolower') ? mb_strtolower($s, 'UTF-8') : strtolower($s);
    return trim(preg_replace('/\s+/', ' ', $s));
};
$tokens = array_values(array_filter(explode(' ', $norm($q)), function ($t) { return $t !== ''; }));
if (!$tokens || strlen(implode('', $tokens)) < 3) {
    // tanpa kata kunci: kembalikan ringkasan saja
    $unique = [];
    foreach ($data['asesor'] as $list) foreach ($list as $a) $unique[$a[1] !== '' ? $a[1] : $a[0]] = true;
    out(['available' => true, 'updated' => $updated, 'summary' => ['lsp' => count($data['asesor']), 'asesor' => count($unique)], 'results' => []]);
}

$limit = 200;
$people = [];
foreach ($data['asesor'] as $slug => $list) {
    foreach ($list as $a) {
        [$nama, $noreg, $dom] = $a + ['', '', ''];
        $hay = $norm("$nama $noreg $dom");
        foreach ($tokens as $t) {
            if (strpos($hay, $t) === false) continue 2;
        }
        $key = $noreg !== '' ? $norm($noreg) : $norm($nama);
        if (!isset($people[$key])) {
            $people[$key] = ['nama' => $nama, 'noreg' => $noreg, 'domisili' => $dom, 'lsp' => []];
        }
        $people[$key]['lsp'][] = ['slug' => (string) $slug, 'nama' => $data['lsp'][$slug] ?? (string) $slug];
    }
}
uasort($people, function ($x, $y) { return strcasecmp($x['nama'], $y['nama']); });
out(['available' => true, 'updated' => $updated, 'total' => count($people), 'limit' => $limit, 'results' => array_values(array_slice($people, 0, $limit))]);
