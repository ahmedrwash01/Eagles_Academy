<?php

declare(strict_types=1);

$root = str_replace('\\', '/', dirname(__DIR__));
$maxLines = 150;

$allowlistPath = $root.'/.file-size-allowlist';
$allowed = [];
if (is_file($allowlistPath)) {
    foreach (file($allowlistPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $path = trim(explode('#', $line, 2)[0]);
        if ($path !== '') {
            $allowed[str_replace('\\', '/', $path)] = true;
        }
    }
}

$roots = ['app', 'routes', 'tests', 'config'];
$offenders = [];

foreach ($roots as $dir) {
    $fullDir = $root.'/'.$dir;
    if (! is_dir($fullDir)) {
        continue;
    }

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fullDir));
    foreach ($it as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile()) {
            continue;
        }

        $name = $file->getFilename();
        if (! str_ends_with($name, '.php') && ! str_ends_with($name, '.blade.php')) {
            continue;
        }

        $rel = ltrim(str_replace($root.'/', '', str_replace('\\', '/', $file->getPathname())), '/');
        if (isset($allowed[$rel]) || str_contains($rel, '/Database/Migrations/') || str_contains($rel, '/Resources/lang/')) {
            continue;
        }

        $lines = count(file($file->getPathname()) ?: []);
        if ($lines > $maxLines) {
            $offenders[] = sprintf('%4d  %s', $lines, $rel);
        }
    }
}

if ($offenders !== []) {
    fwrite(STDERR, "Files exceeding {$maxLines} lines:\n".implode("\n", $offenders)."\n");
    exit(1);
}

echo "File size check passed (all non-allowlisted files <= {$maxLines} lines).\n";
