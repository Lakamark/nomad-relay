<?php

declare(strict_types=1);

use NomadRelay\Monorepo\Release\ReleasePreparer;
use NomadRelay\Monorepo\Release\ReleaseVersion;

// Release preparation also works before the root Composer install.
require_once __DIR__ . '/ReleaseChannel.php';
require_once __DIR__ . '/ReleaseVersion.php';
require_once __DIR__ . '/Exception/InvalidChangelogException.php';
require_once __DIR__ . '/ChangelogReader.php';
require_once __DIR__ . '/ChangelogPreparer.php';
require_once __DIR__ . '/DocumentationUpdater.php';
require_once __DIR__ . '/ReleasePreparer.php';

if (PHP_SAPI !== 'cli' || !isset($argv, $argc)) {
    exit(1);
}

$usage = 'Usage: php scripts/release/prepare.php <core|toolkit|skeleton> <version> [--dry-run] [--date=YYYY-MM-DD]';
if ($argc === 2 && in_array($argv[1], ['--help', '-h'], true)) {
    echo $usage, PHP_EOL;
    exit(0);
}

try {
    if ($argc < 3) {
        throw new InvalidArgumentException($usage);
    }

    $package = $argv[1];
    $target = ReleaseVersion::fromString($argv[2]);
    $dryRun = false;
    $date = null;
    $zone = new DateTimeZone('America/Toronto');

    foreach (array_slice($argv, 3) as $option) {
        if ($option === '--dry-run' && !$dryRun) {
            $dryRun = true;
        } elseif ($date === null && preg_match('/\A--date=([0-9]{4}-[0-9]{2}-[0-9]{2})\z/', $option, $match)) {
            $date = DateTimeImmutable::createFromFormat('!Y-m-d', $match[1], $zone);
            if (!$date || $date->format('Y-m-d') !== $match[1] || $date->format('Y') === '0000') {
                throw new InvalidArgumentException('Invalid release date. Expected YYYY-MM-DD.');
            }
        } else {
            throw new InvalidArgumentException("Unknown or repeated option: $option\n$usage");
        }
    }

    $date ??= new DateTimeImmutable('today', $zone);
    $preparer = new ReleasePreparer(dirname(__DIR__, 2));
    $changes = $preparer->plan($package, $target, $date);

    printf("%s %s (%s)\n", $package, $target->tag(), $date->format('Y-m-d'));
    foreach ($changes as $path => $change) {
        echo $path, PHP_EOL;
        $old = preg_split('/\r\n|\r|\n/', $change['before']);
        $new = preg_split('/\r\n|\r|\n/', $change['after']);
        if ($old === false || $new === false) {
            throw new RuntimeException("Cannot preview $path.");
        }
        foreach (array_diff($old, $new) as $line) {
            echo '- ', $line, PHP_EOL;
        }
        foreach (array_diff($new, $old) as $line) {
            echo '+ ', $line, PHP_EOL;
        }
    }

    if ($dryRun) {
        printf("Dry run: %d files would change. No files written.\n", count($changes));
    } else {
        $preparer->apply($changes);
        printf("Updated %d files. Review the changes with git diff.\n", count($changes));
    }
} catch (Throwable $error) {
    fwrite(STDERR, 'Release preparation failed: ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
