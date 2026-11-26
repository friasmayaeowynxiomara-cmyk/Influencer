<?php
/**
 * minijuegos/lista_aesthetic.php
 * Endpoint público que lista AUTOMÁTICAMENTE los stickers de "Aesthetic Room".
 * GET → JSON: ["name1.png","name2.jpg", ...] (solo extensiones reales .png/.jpg/.webp/.gif)
 */
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Access-Control-Allow-Origin: *');
header('Cache-Control: no-store');

$exts = ['png' => 1, 'jpg' => 1, 'jpeg' => 1, 'webp' => 1, 'gif' => 1];
$dir  = __DIR__ . '/Aesthetic Room';

$out = [];
if (is_dir($dir)) {
    foreach (scandir($dir, SCANDIR_SORT_ASCENDING) as $f) {
        if ($f === '.' || $f === '..') continue;
        $info = pathinfo($f);
        $ext  = strtolower($info['extension'] ?? '');
        if (isset($exts[$ext]) && is_file($dir . '/' . $f)) {
            $out[] = $f;
        }
    }
}

echo json_encode($out, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
