<?php

declare(strict_types=1);

/**
 * Copyright © 2026 Rajib Adhikary. All Rights Reserved.
 * Developed by HelpOfAi (HOA) — https://helpofai.com
 */

/**
 * Automated Copyright Header Enforcer (based on LICENSE.md §4, §5, §6).
 *
 * Usage:
 *   php scripts/ensure-copyright.php --check           # Fail (exit 1) if any file is missing the canonical copyright
 *   php scripts/ensure-copyright.php --apply           # Add/restore copyright headers in all eligible source files
 *   php scripts/ensure-copyright.php --apply --staged  # Auto-fix only git-staged files (used by .githooks/pre-commit)
 *   php scripts/ensure-copyright.php --apply --file=path/to/file.php [--modified-by="Name" --desc="Summary"]
 */
const HOA_COPYRIGHT_LINE = 'Copyright © 2026 Rajib Adhikary. All Rights Reserved.';
const HOA_ATTRIBUTION_LINE = 'Developed by HelpOfAi (HOA) — https://helpofai.com';

const HOA_SCAN_DIRS = [
    'app',
    'config',
    'routes',
    'database',
    'resources/views',
    'public/js',
    'public/css',
    'hoa-extension',
    'relay-nodes',
    'cloudflare-worker',
    'tests',
    'scripts',
];

const HOA_ALLOWED_EXTS = ['php', 'js', 'mjs', 'css'];

$args = array_slice($argv, 1);
$modeCheck = in_array('--check', $args, true);
$modeApply = in_array('--apply', $args, true) || ! $modeCheck;
$modeStaged = in_array('--staged', $args, true);
$singleFile = null;
$modifiedBy = null;
$modDesc = null;

foreach ($args as $arg) {
    if (str_starts_with($arg, '--file=')) {
        $singleFile = substr($arg, 7);
    } elseif (str_starts_with($arg, '--modified-by=')) {
        $modifiedBy = trim(substr($arg, 14));
    } elseif (str_starts_with($arg, '--desc=')) {
        $modDesc = trim(substr($arg, 7));
    }
}

$root = dirname(__DIR__);
$files = resolveTargetFiles($root, $modeStaged, $singleFile);

$missing = [];
$updated = [];
$skipped = 0;

foreach ($files as $absPath) {
    $rel = normalizeRelPath($root, $absPath);
    if (! isEligibleFile($rel, $absPath)) {
        $skipped++;

        continue;
    }

    $content = file_get_contents($absPath);
    if ($content === false) {
        continue;
    }

    $hasCanonical = hasCanonicalCopyright($content);
    $needsModNotice = ($modifiedBy !== null && $modifiedBy !== '' && ! str_contains($content, $modifiedBy));

    if ($hasCanonical && ! $needsModNotice) {
        continue;
    }

    if ($modeCheck && ! $modeApply) {
        $missing[] = $rel;

        continue;
    }

    $newContent = $content;
    if (! $hasCanonical) {
        $newContent = insertCopyrightHeader($rel, $newContent, $modifiedBy, $modDesc);
    } elseif ($needsModNotice) {
        $newContent = appendModificationNotice($rel, $newContent, $modifiedBy, $modDesc);
    }

    if ($newContent !== $content) {
        file_put_contents($absPath, $newContent, LOCK_EX);
        $updated[] = $rel;
    }
}

if ($modeCheck && ! $modeApply) {
    if ($missing === []) {
        echo 'OK: All scanned source files contain the canonical HelpOfAi copyright notice.'.PHP_EOL;
        exit(0);
    }

    fwrite(STDERR, 'Missing or altered copyright notice in '.count($missing)." file(s):\n");
    foreach ($missing as $f) {
        fwrite(STDERR, "  - {$f}\n");
    }
    fwrite(STDERR, "Run: php scripts/ensure-copyright.php --apply\n");
    exit(1);
}

echo 'Copyright sync complete: updated '.count($updated).' file(s), skipped '.$skipped.' non-eligible file(s).'.PHP_EOL;
foreach ($updated as $f) {
    echo "  + {$f}\n";
}
exit(0);

/**
 * @return list<string>
 */
function resolveTargetFiles(string $root, bool $stagedOnly, ?string $singleFile): array
{
    if ($singleFile !== null && $singleFile !== '') {
        $candidate = str_starts_with($singleFile, $root) ? $singleFile : $root.DIRECTORY_SEPARATOR.$singleFile;

        return is_file($candidate) ? [realpath($candidate) ?: $candidate] : [];
    }

    if ($stagedOnly) {
        $cmd = 'git -C '.escapeshellarg($root).' diff --cached --name-only --diff-filter=ACMR';
        $output = [];
        @exec($cmd, $output);
        $list = [];
        foreach ($output as $rel) {
            $rel = trim($rel);
            if ($rel === '') {
                continue;
            }
            $abs = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($abs)) {
                $list[] = $abs;
            }
        }

        return $list;
    }

    $found = [];
    foreach (HOA_SCAN_DIRS as $dir) {
        $fullDir = $root.DIRECTORY_SEPARATOR.str_replace('/', DIRECTORY_SEPARATOR, $dir);
        if (! is_dir($fullDir)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($fullDir, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $file) {
            if ($file instanceof SplFileInfo && $file->isFile()) {
                $found[] = $file->getPathname();
            }
        }
    }
    sort($found);

    return $found;
}

function normalizeRelPath(string $root, string $absPath): string
{
    $normRoot = rtrim(str_replace('\\', '/', $root), '/').'/';
    $normAbs = str_replace('\\', '/', $absPath);

    return str_starts_with($normAbs, $normRoot) ? substr($normAbs, strlen($normRoot)) : $normAbs;
}

function isEligibleFile(string $rel, string $absPath): bool
{
    $lower = strtolower($rel);
    if (str_contains($lower, '/vendor/') || str_starts_with($lower, 'vendor/') || str_contains($lower, '/node_modules/')) {
        return false;
    }
    if (str_ends_with($lower, '.min.js') || str_ends_with($lower, '.min.css')) {
        return false;
    }
    $ext = strtolower(pathinfo($absPath, PATHINFO_EXTENSION));

    return in_array($ext, HOA_ALLOWED_EXTS, true);
}

function hasCanonicalCopyright(string $content): bool
{
    // Inspect the top of the file (first 2,000 bytes) so buried text cannot satisfy header protection.
    $head = substr($content, 0, 2000);

    return str_contains($head, HOA_COPYRIGHT_LINE) && str_contains($head, 'https://helpofai.com');
}

function buildHeaderLines(?string $modifiedBy = null, ?string $modDesc = null): array
{
    $lines = [
        HOA_COPYRIGHT_LINE,
        HOA_ATTRIBUTION_LINE,
    ];
    if ($modifiedBy !== null && $modifiedBy !== '') {
        $lines[] = '';
        $lines[] = 'Modified by: '.$modifiedBy;
        $lines[] = 'Modification Date: '.gmdate('Y-m-d');
        $lines[] = 'Description: '.($modDesc !== null && $modDesc !== '' ? $modDesc : 'Authorized modification.');
    }

    return $lines;
}

function insertCopyrightHeader(string $rel, string $content, ?string $modifiedBy, ?string $modDesc): string
{
    $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
    $lower = strtolower($rel);
    $lines = buildHeaderLines($modifiedBy, $modDesc);

    // 1. Blade templates: use Blade comments so HTML bytes (<!DOCTYPE html>) are untouched
    if (str_ends_with($lower, '.blade.php')) {
        $block = '{{--'.($eol).implode($eol, array_map(static fn (string $l): string => $l === '' ? '' : ' * '.$l, $lines)).$eol.'--}}'.$eol;

        return $block.$content;
    }

    $ext = strtolower(pathinfo($rel, PATHINFO_EXTENSION));
    $comment = '/**'.$eol.implode($eol, array_map(static fn (string $l): string => $l === '' ? ' *' : ' * '.$l, $lines)).$eol.' */'.$eol;

    // 2. PHP files: keep <?php (and optional declare(strict_types=1);) on top
    if ($ext === 'php') {
        if (preg_match('/^(<\?php\s*(?:declare\s*\(\s*strict_types\s*=\s*1\s*\)\s*;\s*)?)/i', $content, $m)) {
            $prefix = rtrim($m[1], "\r\n").$eol.$eol;
            $rest = ltrim(substr($content, strlen($m[1])), "\r\n");

            return $prefix.$comment.$eol.$rest;
        }

        return '<?php'.$eol.$eol.$comment.$eol.$content;
    }

    // 3. JS / MJS / CSS files: preserve shebang (#!) on line 1 when present
    if (str_starts_with($content, '#!')) {
        $pos = strpos($content, "\n");
        if ($pos !== false) {
            $shebang = rtrim(substr($content, 0, $pos), "\r").$eol;
            $rest = ltrim(substr($content, $pos + 1), "\r\n");

            return $shebang.$comment.$eol.$rest;
        }
    }

    return $comment.$eol.$content;
}

function appendModificationNotice(string $rel, string $content, string $modifiedBy, ?string $modDesc): string
{
    $eol = str_contains($content, "\r\n") ? "\r\n" : "\n";
    $lower = strtolower($rel);
    $date = gmdate('Y-m-d');
    $desc = ($modDesc !== null && $modDesc !== '') ? $modDesc : 'Authorized modification.';

    if (str_ends_with($lower, '.blade.php')) {
        $entry = " * Modified by: {$modifiedBy}{$eol} * Modification Date: {$date}{$eol} * Description: {$desc}{$eol}--}}";

        return preg_replace('/--\}\}/', $entry, $content, 1) ?? $content;
    }

    $entry = " *{$eol} * Modified by: {$modifiedBy}{$eol} * Modification Date: {$date}{$eol} * Description: {$desc}{$eol} */";

    return preg_replace('/\s*\*\//', $eol.$entry, $content, 1) ?? $content;
}
