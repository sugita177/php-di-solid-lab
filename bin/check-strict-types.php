<?php

declare(strict_types=1);

$directories = [
    __DIR__ . '/../src',
    __DIR__ . '/../tests',
];

$violations = [];

foreach ($directories as $directory) {
    if (!is_dir($directory)) {
        continue;
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS)
    );

    /** @var SplFileInfo $file */
    foreach ($iterator as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }

        $content = file_get_contents($file->getPathname());
        if ($content === false) {
            fwrite(STDERR, "Failed to read file: {$file->getPathname()}\n");
            exit(1);
        }

        if (!preg_match('/^\s*<\?php\s+declare\(strict_types=1\);/s', $content)) {
            $relativePath = str_replace(dirname(__DIR__) . DIRECTORY_SEPARATOR, '', $file->getPathname());
            $violations[] = $relativePath;
        }
    }
}

if ($violations !== []) {
    fwrite(STDERR, "Missing `declare(strict_types=1);` in:\n");
    foreach ($violations as $violation) {
        fwrite(STDERR, "  - {$violation}\n");
    }
    exit(1);
}

echo "All PHP files declare strict_types=1.\n";
