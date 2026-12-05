<?php

$extensionRoot = dirname(__DIR__, 2);
$projectRoot = dirname($extensionRoot, 2);

$autoloadCandidates = array_filter([
    getenv('FLARUM_VENDOR_AUTOLOAD') ?: null,
    $extensionRoot.'/vendor/autoload.php',
    $projectRoot.'/site/vendor/autoload.php',
    $projectRoot.'/vendor/autoload.php',
]);

$autoloadFile = null;
foreach ($autoloadCandidates as $candidate) {
    if (is_file($candidate)) {
        $autoloadFile = $candidate;
        break;
    }
}

if ($autoloadFile === null) {
    throw new RuntimeException('Unable to locate Composer vendor/autoload.php for unit tests.');
}

require $autoloadFile;

spl_autoload_register(static function (string $class) use ($extensionRoot): void {
    $prefixes = [
        'Yuyuko233\\VfxskillDailyCheckInStreak\\Tests\\' => $extensionRoot.'/tests/',
        'Yuyuko233\\VfxskillDailyCheckInStreak\\' => $extensionRoot.'/src/',
    ];

    foreach ($prefixes as $prefix => $basePath) {
        if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
            continue;
        }

        $relativePath = str_replace('\\', '/', substr($class, strlen($prefix))).'.php';
        $filePath = $basePath.$relativePath;

        if (is_file($filePath)) {
            require $filePath;
        }

        return;
    }
}, true, true);
