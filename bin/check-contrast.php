<?php

declare(strict_types=1);

$css = file_get_contents(dirname(__DIR__).'/resources/css/tokens.css') ?: '';

/** @return array<string, string> */
function parseVars(string $block): array
{
    $vars = [];
    if (preg_match_all('/(--[a-z0-9-]+)\s*:\s*(#[0-9a-fA-F]{6})\s*;/', $block, $matches, PREG_SET_ORDER) > 0) {
        foreach ($matches as $m) {
            $vars[$m[1]] = $m[2];
        }
    }

    return $vars;
}

function luminance(string $hex): float
{
    $r = hexdec(substr($hex, 1, 2)) / 255;
    $g = hexdec(substr($hex, 3, 2)) / 255;
    $b = hexdec(substr($hex, 5, 2)) / 255;

    $norm = static fn (float $c): float => $c <= 0.03928 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4;

    return 0.2126 * $norm($r) + 0.7152 * $norm($g) + 0.0722 * $norm($b);
}

function contrastRatio(string $fg, string $bg): float
{
    $l1 = luminance($fg);
    $l2 = luminance($bg);
    $light = max($l1, $l2);
    $dark = min($l1, $l2);

    return ($light + 0.05) / ($dark + 0.05);
}

preg_match('/:root\s*\{([^}]+)\}/', $css, $lightMatch);
preg_match('/\[data-theme="dark"\]\s*\{([^}]+)\}/', $css, $darkMatch);

$modes = [
    'light' => parseVars($lightMatch[1] ?? ''),
    'dark' => parseVars($darkMatch[1] ?? ''),
];

$pairs = [
    ['--text', '--background'],
    ['--text', '--surface'],
    ['--text-secondary', '--surface'],
    ['--text-muted', '--surface'],
    ['--on-ink', '--ink'],
];

$failures = [];
foreach ($modes as $mode => $vars) {
    foreach ($pairs as [$fgKey, $bgKey]) {
        if (! isset($vars[$fgKey], $vars[$bgKey])) {
            continue;
        }
        $ratio = contrastRatio($vars[$fgKey], $vars[$bgKey]);
        if ($ratio < 4.5) {
            $failures[] = sprintf('%s %s on %s = %.2f (< 4.5)', $mode, $fgKey, $bgKey, $ratio);
        }
    }
}

if ($failures !== []) {
    fwrite(STDERR, "Contrast check failed:\n".implode("\n", $failures)."\n");
    exit(1);
}

echo "WCAG contrast check passed (>= 4.5:1 for all text token pairs in light & dark modes).\n";
