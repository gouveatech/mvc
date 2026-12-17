<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$readme = file_get_contents($root . '/README.md');
if (!is_string($readme)) {
    throw new RuntimeException('README.md could not be read.');
}

/** @return string */
function extractMarkedPhp(string $source, string $start, string $end): string
{
    $startAt = strpos($source, $start);
    $endAt = strpos($source, $end);
    if ($startAt === false || $endAt === false || $endAt <= $startAt) {
        throw new RuntimeException('A marked Quick Start code block is missing.');
    }

    $section = substr($source, $startAt + strlen($start), $endAt - $startAt - strlen($start));
    if (preg_match('/```php\s*\R(.*?)\R```/s', $section, $match) !== 1) {
        throw new RuntimeException('A marked Quick Start PHP block could not be extracted.');
    }

    return $match[1] . PHP_EOL;
}

function removeTemporaryTree(string $directory, string $temporaryRoot): void
{
    $canonicalDirectory = realpath($directory);
    $canonicalTemporaryRoot = realpath($temporaryRoot);
    if ($canonicalDirectory === false || $canonicalTemporaryRoot === false
        || !str_starts_with(strtolower($canonicalDirectory . DIRECTORY_SEPARATOR), strtolower($canonicalTemporaryRoot . DIRECTORY_SEPARATOR))
    ) {
        throw new RuntimeException('Refusing to remove a directory outside the temporary root.');
    }

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($canonicalDirectory, FilesystemIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST,
    );
    foreach ($iterator as $entry) {
        if (!$entry instanceof SplFileInfo) {
            continue;
        }
        if ($entry->isDir() && !$entry->isLink()) {
            rmdir($entry->getPathname());
        } else {
            unlink($entry->getPathname());
        }
    }
    rmdir($canonicalDirectory);
}

/**
 * @param list<string> $command
 * @return array{0: int, 1: string, 2: string}
 */
function runProcess(array $command, string $workingDirectory): array
{
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes, $workingDirectory);
    if (!is_resource($process)) {
        throw new RuntimeException('Unable to start the Quick Start verification process.');
    }
    fclose($pipes[0]);
    $stdout = stream_get_contents($pipes[1]);
    fclose($pipes[1]);
    $stderr = stream_get_contents($pipes[2]);
    fclose($pipes[2]);

    return [proc_close($process), is_string($stdout) ? $stdout : '', is_string($stderr) ? $stderr : ''];
}

$temporaryRoot = realpath(sys_get_temp_dir());
if ($temporaryRoot === false) {
    throw new RuntimeException('The system temporary directory is not available.');
}
$temporaryFile = tempnam($temporaryRoot, 'gt-mvc-quick-start-');
if ($temporaryFile === false || !unlink($temporaryFile) || !mkdir($temporaryFile)) {
    throw new RuntimeException('Unable to create an independent Quick Start directory.');
}

$consumer = $temporaryFile;
try {
    $sourceDirectory = str_replace('\\', '/', $root . '/src');
    $consumerComposer = [
        'name' => 'gouveatech/mvc-quick-start-consumer',
        'type' => 'project',
        'require' => [
            'php' => '>=8.1 <8.6',
            'gouveatech/core' => '0.1.0',
            'gouveatech/http' => '0.1.0',
        ],
        'autoload' => [
            'psr-4' => ['GouveaTech\\Mvc\\' => $sourceDirectory . '/'],
        ],
        'minimum-stability' => 'stable',
        'prefer-stable' => true,
    ];
    $json = json_encode($consumerComposer, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    file_put_contents($consumer . '/composer.json', $json . PHP_EOL);
    mkdir($consumer . '/views');
    file_put_contents(
        $consumer . '/quick-start.php',
        extractMarkedPhp($readme, '<!-- quick-start:begin -->', '<!-- quick-start:end -->'),
    );
    file_put_contents(
        $consumer . '/views/home.php',
        extractMarkedPhp($readme, '<!-- quick-start-view:begin -->', '<!-- quick-start-view:end -->'),
    );

    $composerPath = 'composer';
    if (PHP_OS_FAMILY === 'Windows') {
        [$whereStatus, $whereOutput, $whereError] = runProcess(['where.exe', 'composer.bat'], $root);
        if ($whereStatus !== 0 || trim($whereOutput) === '') {
            throw new RuntimeException('Composer was not found on PATH.' . $whereError);
        }
        $composerPath = trim(explode(PHP_EOL, trim($whereOutput))[0]);
    }
    $composerCommand = PHP_OS_FAMILY === 'Windows'
        ? ['cmd.exe', '/d', '/c', $composerPath, 'install', '--working-dir=' . $consumer, '--no-interaction', '--prefer-dist', '--no-progress']
        : ['composer', 'install', '--working-dir=' . $consumer, '--no-interaction', '--prefer-dist', '--no-progress'];
    [$installStatus, $installOutput, $installError] = runProcess($composerCommand, $root);
    if ($installStatus !== 0) {
        throw new RuntimeException('Public Core/HTTP dependency installation failed.' . PHP_EOL . $installOutput . $installError);
    }

    $verifyDependencies = '<?php require __DIR__ . "/vendor/autoload.php"; '
        . 'if (Composer\\InstalledVersions::getPrettyVersion("gouveatech/core") !== "v0.1.0" '
        . '|| Composer\\InstalledVersions::getPrettyVersion("gouveatech/http") !== "v0.1.0") { exit(1); }';
    file_put_contents($consumer . '/verify-dependencies.php', $verifyDependencies . PHP_EOL);
    [$verifyStatus, $verifyOutput, $verifyError] = runProcess([PHP_BINARY, $consumer . '/verify-dependencies.php'], $consumer);
    if ($verifyStatus !== 0) {
        throw new RuntimeException('The independent consumer did not install Core and HTTP v0.1.0.' . $verifyOutput . $verifyError);
    }

    [$status, $output, $error] = runProcess([PHP_BINARY, $consumer . '/quick-start.php'], $consumer);
    if ($status !== 0 || !str_contains($output, 'GouveaTech MVC is ready')) {
        throw new RuntimeException('The extracted README Quick Start failed.' . PHP_EOL . $output . $error);
    }
} finally {
    removeTemporaryTree($consumer, $temporaryRoot);
}

fwrite(STDOUT, "PASS: extracted README Quick Start ran with public Core and HTTP v0.1.0.\n");
