<?php

declare(strict_types=1);

$root = str_replace('\\', '/', dirname(__DIR__));
$errors = [];

$rtlUnsafe = '/\b(?:ml|mr|pl|pr|left|right|text-left|text-right|rounded-l|rounded-r|border-l|border-r)-/';
$hexColor = '/#[0-9a-fA-F]{3,8}\b/';
$inlineStyle = '/\sstyle\s*=\s*"/';
$inlineScript = '/<script(?![^>]*\bsrc=)/i';

$allowlistPath = $root.'/.frontend-allowlist';
$allowed = [];
if (is_file($allowlistPath)) {
    foreach (file($allowlistPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        $line = trim(explode('#', $line, 2)[0]);
        if ($line !== '') {
            $allowed[$line] = true;
        }
    }
}

$scanDirs = [$root.'/app/Modules', $root.'/resources/views', $root.'/resources/css'];
foreach ($scanDirs as $dir) {
    if (! is_dir($dir)) {
        continue;
    }

    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile()) {
            continue;
        }

        $name = $file->getFilename();
        if (! str_ends_with($name, '.blade.php') && ! str_ends_with($name, '.css')) {
            continue;
        }

        $rel = ltrim(str_replace($root.'/', '', str_replace('\\', '/', $file->getPathname())), '/');
        if ($rel === 'resources/css/tokens.css') {
            continue;
        }

        $lines = file($file->getPathname()) ?: [];
        foreach ($lines as $idx => $line) {
            $ln = $idx + 1;
            $key = "{$rel}:{$ln}";

            if (preg_match($rtlUnsafe, $line) === 1 && ! isset($allowed[$key]) && ! isset($allowed[$rel])) {
                $errors[] = "{$key}: RTL-unsafe utility";
            }
            if (preg_match($hexColor, $line) === 1 && ! isset($allowed[$key]) && ! isset($allowed[$rel])) {
                $errors[] = "{$key}: hard-coded hex color";
            }
            if (str_ends_with($name, '.blade.php') && preg_match($inlineStyle, $line) === 1 && ! isset($allowed[$key]) && ! isset($allowed[$rel])) {
                $errors[] = "{$key}: inline style attribute";
            }
            if (str_ends_with($name, '.blade.php') && preg_match($inlineScript, $line) === 1 && ! isset($allowed[$key]) && ! isset($allowed[$rel])) {
                $errors[] = "{$key}: inline <script> tag";
            }
        }
    }
}

if ($errors !== []) {
    fwrite(STDERR, "Frontend conventions check failed:\n".implode("\n", $errors)."\n");
    exit(1);
}

echo "Frontend conventions check passed.\n";
