<?php

declare(strict_types=1);

/*
 * docs/api/v1/*.json を郵便番号の先頭2文字ごとにまとめ、
 * docs/api/batched/{先頭2文字}.json に出力する。
 *
 * 出力形式（1行1件）:
 * [
 * {...0010000.jsonの内容...},
 * {...0010010.jsonの内容...}
 * ]
 *
 * usage: php bin/batch.php [sourceDir] [destDir]
 */

$root = dirname(__DIR__);
$sourceDir = $argv[1] ?? $root.'/docs/api/v1';
$destDir = $argv[2] ?? $root.'/docs/api/batched';

$files = glob($sourceDir.'/*.json');
if ($files === false || $files === []) {
    fwrite(STDERR, "No JSON files found in {$sourceDir}\n");
    exit(1);
}
sort($files, SORT_STRING);

/** @var array<string, list<string>> $groups */
$groups = [];
foreach ($files as $file) {
    $code = basename($file, '.json');
    if (preg_match('/^\d{7}$/', $code) !== 1) {
        continue;
    }
    $groups[substr($code, 0, 2)][] = $file;
}

if (!is_dir($destDir) && !mkdir($destDir, 0777, true) && !is_dir($destDir)) {
    fwrite(STDERR, "Failed to create {$destDir}\n");
    exit(1);
}

// 既存の出力を一旦削除（消えたプレフィックスのファイルを残さないため）
foreach (glob($destDir.'/*.json') ?: [] as $old) {
    unlink($old);
}

foreach ($groups as $prefix => $groupFiles) {
    $out = fopen("{$destDir}/{$prefix}.json", 'w');
    if ($out === false) {
        fwrite(STDERR, "Failed to open {$destDir}/{$prefix}.json\n");
        exit(1);
    }
    fwrite($out, "[\n");
    foreach ($groupFiles as $i => $file) {
        $content = trim((string) file_get_contents($file));
        // 壊れたJSONを混入させない
        json_decode($content, flags: JSON_THROW_ON_ERROR);
        fwrite($out, ($i === 0 ? '' : ",\n").$content);
    }
    fwrite($out, "\n]\n");
    fclose($out);
}

printf("Wrote %d files (%d postal codes) to %s\n", count($groups), array_sum(array_map('count', $groups)), $destDir);
