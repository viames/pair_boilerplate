<?php

declare(strict_types=1);

$root = dirname(__DIR__);
$metadata = json_decode(file_get_contents($root . '/composer.json'), true, flags: JSON_THROW_ON_ERROR);
$constraint = $metadata['require']['viames/pair'] ?? '';
$preview = preg_match('/^5\.\d+\.\d+-(alpha|beta|rc)\.\d+$/D', $constraint);
if (!$preview && !preg_match('/^dev-v5-([0-9a-f]{8})$/D', $constraint, $snapshot)) {
	// Stable starters are verified against the framework's offline release fixture.
	$frameworkRoot = getenv('PAIR_FRAMEWORK_PATH') ?: dirname(__DIR__, 2) . '/pair';
	$test = $frameworkRoot . '/tests/Integration/Composer/install.php';
	if (!is_file($test)) {
		fwrite(STDERR, "Set PAIR_FRAMEWORK_PATH to a Pair checkout containing the installation test.\n");
		exit(1);
	}
	exit(runInstallCommand([PHP_BINARY, $test, $root], $root));
}

$directory = sys_get_temp_dir() . '/pair-boilerplate-install-' . bin2hex(random_bytes(6));
if (!mkdir($directory, 0700)) {
	throw new RuntimeException('Cannot create a temporary installation directory.');
}

try {
	$composer = getenv('COMPOSER_BINARY') ?: 'composer';
	installCommand([$composer, 'archive', '--format=zip', '--dir=' . $directory, '--file=starter', '--no-interaction'], $root);
	$zip = new ZipArchive();
	if (true !== $zip->open($directory . '/starter.zip')) {
		throw new RuntimeException('Cannot open the starter fixture archive.');
	}
	// Give the generated starter an artifact version while preserving its real Pair requirement.
	$archiveMetadata = json_decode($zip->getFromName('composer.json'), true, flags: JSON_THROW_ON_ERROR);
	$archiveMetadata['version'] = '5.0.0-dev';
	$zip->addFromString('composer.json', json_encode($archiveMetadata, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
	$zip->close();

	$project = $directory . '/app';
	$source = json_encode(['type' => 'artifact', 'url' => $directory], JSON_THROW_ON_ERROR);
	installCommand([$composer, 'create-project', '--no-dev', '--no-interaction', '--no-progress', '--repository=' . $source,
		'viames/pair_boilerplate', $project, '5.0.0-dev'], $directory);
	$lock = json_decode(file_get_contents($project . '/composer.lock'), true, flags: JSON_THROW_ON_ERROR);
	$packages = array_column($lock['packages'], null, 'name');
	$reference = $packages['viames/pair']['source']['reference'] ?? '';
	// Verify the exact prerelease tag or the commit pinned by a development snapshot.
	$matches = $preview
		? ($packages['viames/pair']['version'] ?? '') === $constraint
		: str_starts_with($reference, $snapshot[1]);
	if (!$matches || is_file($project . '/.env')) {
		throw new RuntimeException('The fresh project must install the pinned Pair version without writing database configuration.');
	}

	installCommand([PHP_BINARY, 'bin/pair', 'make:module', 'orders'], $project);
	installCommand([PHP_BINARY, 'vendor/bin/pair', 'make:api', 'catalogapi'], $project);
	if (!is_file($project . '/modules/orders/controller.php') || !is_file($project . '/modules/catalogapi/controller.php')) {
		throw new RuntimeException('The Pair CLI did not generate the starter modules.');
	}
	$probe = <<<'PROBE'
$_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['REQUEST_METHOD'] = 'GET';
require 'public/index.php';
PROBE;
	$process = proc_open([PHP_BINARY, '-r', $probe], [STDIN, ['pipe', 'w'], STDERR], $pipes, $project);
	if (!is_resource($process)) {
		throw new RuntimeException('Unable to start the fresh installer.');
	}
	$html = stream_get_contents($pipes[1]);
	fclose($pipes[1]);
	if (proc_close($process) !== 0 || !is_string($html) || !str_contains($html, 'Create your app') || is_file($project . '/.env')) {
		throw new RuntimeException('The first installer page did not render correctly.');
	}
	if (getenv('PAIR_INSTALL_DB_NAME') !== false) {
		installCommand([PHP_BINARY, 'tests/install-database.php'], $project);
	}
	echo "PASS: create-project, pinned Pair version, both generators and installer.\n";
} finally {
	$entries = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS),
		RecursiveIteratorIterator::CHILD_FIRST);
	foreach ($entries as $entry) {
		if ($entry->isDir() && !$entry->isLink()) {
			rmdir($entry->getPathname());
		} else {
			unlink($entry->getPathname());
		}
	}
	rmdir($directory);
}

/** Run a child in the test directory using the current PHP and Composer environment. */
function runInstallCommand(array $command, string $directory): int {

	$process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $directory);
	if (!is_resource($process)) {
		throw new RuntimeException('Unable to start the starter installation test.');
	}
	return proc_close($process);

}

/** Fail the test when an installation step exits unsuccessfully. */
function installCommand(array $command, string $directory): void {

	if (runInstallCommand($command, $directory) !== 0) {
		throw new RuntimeException('Starter installation check failed: ' . implode(' ', $command));
	}

}
