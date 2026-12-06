<?php

declare(strict_types=1);

it('enforces module dependency boundaries', function (): void {
    $config = require __DIR__.'/module-dependencies.php';
    $foundation = $config['foundation'];
    $core = $config['core'];
    $allowlist = $config['allowlist'];
    $root = dirname(__DIR__, 2).'/app/Modules';

    $violations = [];
    foreach (glob($root.'/*', GLOB_ONLYDIR) ?: [] as $moduleDir) {
        $module = basename($moduleDir);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($moduleDir));

        foreach ($it as $file) {
            /** @var SplFileInfo $file */
            if (! $file->isFile() || $file->getExtension() !== 'php' || str_contains(str_replace('\\', '/', $file->getPathname()), '/Database/Seeders/')) {
                continue;
            }

            $content = file_get_contents($file->getPathname()) ?: '';
            if (preg_match_all('/^use\s+App\\\\Modules\\\\([A-Za-z]+)\\\\([A-Za-z]+)/m', $content, $matches, PREG_SET_ORDER) === 0) {
                continue;
            }

            foreach ($matches as $m) {
                $target = $m[1];
                $layer = $m[2];

                if ($target === $module) {
                    continue;
                }
                if (in_array($target, $foundation, true) || in_array($target, $core, true)) {
                    continue;
                }
                if (in_array($layer, $config['allowed_cross_module_types'], true)) {
                    continue;
                }
                if (in_array($target, $allowlist[$module] ?? [], true)) {
                    continue;
                }

                $violations[] = "{$module} -> {$target}\\{$layer} in ".basename($file->getPathname());
            }
        }
    }

    expect($violations)->toBe([]);
});
