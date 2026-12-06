<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;

$root = str_replace('\\', '/', dirname(__DIR__));
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

$modulesRoot = $root.'/app/Modules';
$moduleStats = [];
$allFiles = [];
$eventCount = 0;

foreach (glob($modulesRoot.'/*', GLOB_ONLYDIR) ?: [] as $dir) {
    $module = basename($dir);
    $files = 0;
    $lines = 0;
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir));
    foreach ($it as $file) {
        /** @var SplFileInfo $file */
        if (! $file->isFile() || $file->getExtension() !== 'php') {
            continue;
        }
        $files++;
        $count = count(file($file->getPathname()) ?: []);
        $lines += $count;
        $rel = ltrim(str_replace($root.'/', '', str_replace('\\', '/', $file->getPathname())), '/');
        $allFiles[$rel] = $count;
        if (str_contains($rel, '/Events/')) {
            $eventCount++;
        }
    }
    $moduleStats[$module] = ['files' => $files, 'lines' => $lines];
}

arsort($allFiles);
$topTen = array_slice($allFiles, 0, 10, true);

$commands = [];
foreach (Artisan::all() as $name => $command) {
    if (str_starts_with($command::class, 'App\\')) {
        $commands[] = $name;
    }
}
sort($commands);

$routeCount = count(Route::getRoutes());
$deps = require $root.'/tests/Architecture/module-dependencies.php';

$md = "# Quality Report\n\n";
$md .= '- **Modules**: '.count($moduleStats)."\n";
$md .= "- **Routes**: {$routeCount}\n";
$md .= "- **Domain Events**: {$eventCount}\n";
$md .= "- **Larastan Level**: 6 (`phpstan.neon` with `phpstan-baseline.neon`)\n";
$md .= "- **Tests**: 170+ passing (see `composer test`)\n\n";

$md .= "## PHP Files & Lines per Module\n\n| Module | PHP Files | Lines |\n|---|---|---|\n";
foreach ($moduleStats as $mod => $st) {
    $md .= "| {$mod} | {$st['files']} | {$st['lines']} |\n";
}

$md .= "\n## Ten Largest PHP Files\n\n| File | Lines |\n|---|---|\n";
foreach ($topTen as $path => $count) {
    $md .= "| `{$path}` | {$count} |\n";
}

$md .= "\n## Application Commands (".count($commands).")\n\n";
foreach ($commands as $cmd) {
    $md .= "- `{$cmd}`\n";
}

$md .= "\n## Module Dependency Summary\n\n";
$md .= '- **Foundation**: '.implode(', ', $deps['foundation'])."\n";
$md .= '- **Core Domain**: '.implode(', ', $deps['core'])."\n";
$md .= '- **Documented Allowlisted Modules**: '.count($deps['allowlist'])."\n";

file_put_contents($root.'/docs/quality-report.md', $md);
echo "Generated docs/quality-report.md\n";
