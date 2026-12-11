<?php
// Offline only. Without a lock we can verify the installed tree, not reproduce it.
function packageMap(array $packages): array
{
    $out = [];
    foreach ($packages as $p) {
        $out[$p['name']] = [$p['version'], $p['source']['reference'] ?? null, $p['dist']['reference'] ?? null];
    }
    ksort($out);
    return $out;
}

// Only the stable, positive-major caret ranges used in this project.
// Leave other constraints and pre-release versions to Composer.
function matchesRange(string $version, string $constraint): bool
{
    if (!preg_match('/^\^([1-9]\d*)\.(\d+)(?:\.(\d+))?$/D', $constraint, $parts)) return false;
    if (!preg_match('/^v?(\d+\.\d+\.\d+)$/D', $version, $actual)) return false;
    $minimum = $parts[1].'.'.$parts[2].'.'.($parts[3] ?? '0');
    return (int)$actual[1] === (int)$parts[1] && version_compare($actual[1], $minimum, '>=');
}

try {
    $root = dirname(__DIR__);
    $read = static fn($p) => json_decode(file_get_contents($root.'/'.$p), true, 512, JSON_THROW_ON_ERROR);
    $data = $read('vendor/composer/installed.json');
    $packages = $data['packages'] ?? $data;
    $installed = packageMap($packages);
    if (is_file($root.'/composer.lock')) {
        $lock = $read('composer.lock');
        if (packageMap(array_merge($lock['packages'], $lock['packages-dev'] ?? [])) !== $installed) exit(1);
    } else {
        if (!in_array('--allow-installed', $argv, true)) exit(1);
        $manifest = $read('composer.json');
        $stamp = $root.'/.runtime/composer.sha256';
        if (is_file($stamp)) {
            $previous = explode(':', trim(file_get_contents($stamp)))[0];
            if (strcasecmp($previous, hash_file('sha256', $root.'/composer.json')) !== 0) exit(1);
        }
        foreach (array_merge($manifest['require'], $manifest['require-dev'] ?? []) as $name => $range) {
            $version = $name === 'php' ? PHP_VERSION : ($installed[$name][0] ?? '');
            if (!matchesRange($version, $range)) exit(1);
        }
        foreach ($packages as $package) {
            if (($package['type'] ?? '') === 'metapackage') continue;
            $dir = $package['install-path'] ?? '../'.$package['name'];
            if (!is_file($root.'/vendor/composer/'.$dir.'/composer.json')) exit(1);
        }
    }
    require $root.'/vendor/autoload.php';
    if (!class_exists(Illuminate\Foundation\Application::class) || !class_exists(Laravel\Reverb\ReverbServiceProvider::class)) exit(1);
} catch (Throwable $e) {
    fwrite(STDERR, "Local Composer dependencies need repair: ".$e->getMessage().PHP_EOL);
    exit(1);
}
