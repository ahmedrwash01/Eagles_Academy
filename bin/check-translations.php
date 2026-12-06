<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$errors = [];

/**
 * @param  array<string, mixed>  $array
 * @return list<string>
 */
function flattenKeys(array $array, string $prefix = ''): array
{
    $keys = [];
    foreach ($array as $k => $v) {
        $full = $prefix === '' ? (string) $k : $prefix.'.'.$k;
        if (is_array($v)) {
            array_push($keys, ...flattenKeys($v, $full));
        } else {
            $keys[] = $full;
        }
    }

    return $keys;
}

$langDirs = glob($root.'/app/Modules/*/Resources/lang', GLOB_ONLYDIR) ?: [];
if (is_dir($root.'/lang')) {
    $langDirs[] = $root.'/lang';
}

foreach ($langDirs as $langDir) {
    $arFiles = glob($langDir.'/ar/*.php') ?: [];
    $enFiles = glob($langDir.'/en/*.php') ?: [];

    $arMap = [];
    foreach ($arFiles as $f) {
        $arMap[basename($f)] = $f;
    }
    $enMap = [];
    foreach ($enFiles as $f) {
        $enMap[basename($f)] = $f;
    }

    $allNames = array_unique(array_merge(array_keys($arMap), array_keys($enMap)));
    $relDir = ltrim(str_replace(['\\', $root.'/'], ['/', ''], $langDir), '/');

    foreach ($allNames as $file) {
        if (! isset($arMap[$file])) {
            $errors[] = "{$relDir}: missing AR file {$file}";

            continue;
        }
        if (! isset($enMap[$file])) {
            $errors[] = "{$relDir}: missing EN file {$file}";

            continue;
        }

        $arData = require $arMap[$file];
        $enData = require $enMap[$file];
        $arKeys = is_array($arData) ? flattenKeys($arData) : [];
        $enKeys = is_array($enData) ? flattenKeys($enData) : [];

        foreach (array_diff($arKeys, $enKeys) as $missingEn) {
            $errors[] = "{$relDir}/en/{$file}: missing key '{$missingEn}'";
        }
        foreach (array_diff($enKeys, $arKeys) as $missingAr) {
            $errors[] = "{$relDir}/ar/{$file}: missing key '{$missingAr}'";
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, "Translation parity check failed:\n".implode("\n", $errors)."\n");
    exit(1);
}

echo "Translation parity check passed.\n";
