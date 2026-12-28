<?php

declare(strict_types=1);

/** Exercise fresh-install schema, administrator creation and configuration using an explicit disposable DB. */
$project = dirname(__DIR__);
$name = getenv('PAIR_INSTALL_DB_NAME') ?: '';
if (!preg_match('/^pair_test_[A-Za-z0-9_]+$/D', $name)) {
	fwrite(STDERR, "PAIR_INSTALL_DB_NAME must begin with pair_test_.\n");
	exit(1);
}
if (file_exists($project . '/.env')) {
	fwrite(STDERR, "The database installation test requires an unconfigured disposable project.\n");
	exit(1);
}
define('APPLICATION_PATH', $project);
define('TEMP_PATH', $project . '/temp/');
define('URL_PATH', '/starter');
require $project . '/vendor/autoload.php';
$host = getenv('PAIR_INSTALL_DB_HOST') ?: '127.0.0.1';
$user = getenv('PAIR_INSTALL_DB_USER') ?: 'pair_test';
$password = getenv('PAIR_INSTALL_DB_PASS') ?: '';
$pdo = new PDO('mysql:host=' . $host . ';charset=utf8mb4', $user, $password, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = $pdo->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
$tables->execute([$name]);
if ((int)$tables->fetchColumn() !== 0) {
	fwrite(STDERR, "Refusing to test or clean a database containing existing tables.\n");
	exit(1);
}
$source = file_get_contents($project . '/installer/start.php');
$end = strpos($source, '$installer = new Installer();');
if ($end === false) {
	throw new RuntimeException('Installer entrypoint marker not found.');
}
eval(substr($source, 5, $end - 5));
$installer = (new ReflectionClass(Installer::class))->newInstanceWithoutConstructor();
(new ReflectionProperty(Installer::class, 'rootFolder'))->setValue($installer, $project);
(new ReflectionProperty(Installer::class, 'baseUri'))->setValue($installer, '/starter');
(new ReflectionProperty(Installer::class, 'dbh'))->setValue($installer, $pdo);
$_POST = ['productName' => 'Pair installation test', 'dbHost' => $host, 'dbName' => $name,
	'dbUser' => $user, 'dbPass' => $password, 'name' => 'Test', 'surname' => 'Administrator', 'email' => 'admin@example.invalid'];
$exitCode = 0;
try {
	if (!$installer->createDb()) {
		throw new RuntimeException('Fresh schema import failed: ' . implode('; ', $installer->getErrors()));
	}
	$installer->createUser();
	$installer->createTempFolder();
	$installer->createConfigFile();
	if ($installer->getErrors() !== []) {
		throw new RuntimeException('Administrator/configuration setup failed.');
	}
	// Verify the password the installer actually renders, not an internal notification.
	ob_start();
	$installer->printFinalPage();
	$confirmation = ob_get_clean();
	if (!preg_match('/data-credential>([^<]+)<\/code>/', $confirmation, $match)
		or !str_contains($confirmation, 'href="/starter/"')) {
		throw new RuntimeException('The installer did not present usable credentials and the project login URL.');
	}
	$credential = $match[1];
	$hash = $pdo->query("SELECT hash FROM users WHERE username = 'admin@example.invalid'")->fetchColumn();
	if (!is_string($credential) || !is_string($hash) || !password_verify($credential, $hash)) {
		throw new RuntimeException('Generated administrator credential does not verify.');
	}
	$pdo->query('SELECT credential_id, public_key, sign_count FROM user_passkeys LIMIT 0');
	$migrations = $pdo->query("SELECT file FROM migrations WHERE source = 'pair' AND result = 1")->fetchAll(PDO::FETCH_COLUMN);
	foreach (glob($project . '/vendor/viames/pair/migrations/*.sql') as $migration) {
		if (!in_array(basename($migration), $migrations, true)) {
			throw new RuntimeException('Missing baseline migration: ' . basename($migration));
		}
	}
	Pair\Core\Env::load();
	if (Pair\Orm\Database::value('SELECT @@character_set_connection') !== 'utf8mb4') {
		throw new RuntimeException('Generated configuration did not open a Unicode framework connection.');
	}
	if (!defined('BASE_TIMEZONE')) {
		define('BASE_TIMEZONE', Pair\Core\Env::get('UTC_DATE') ? 'UTC' : date_default_timezone_get());
	}
	// Authenticate through the framework to catch schema/binding drift beyond password hashing.
	$login = Pair\Models\User::doTokenLogin('admin@example.invalid', $credential);
	$user = new Pair\Models\User((int)$login->userId);
	if ($login->error || !$user->isLoaded() || !$user->super || !$user->canAccess('selftest', 'default')) {
		throw new RuntimeException('The generated administrator cannot authenticate or access protected modules.');
	}
	$landing = $user->landing();
	if ($landing?->module !== 'user' or $landing->action !== 'welcome' or $user->localeId !== Pair\Models\Locale::getDefault()?->id) {
		throw new RuntimeException('The new administrator must start on the welcome page in the application locale.');
	}
	if ($pdo->query('SELECT a.id FROM acl a LEFT JOIN rules r ON r.id = a.rule_id WHERE r.id IS NULL LIMIT 1')->fetchColumn() !== false) {
		throw new RuntimeException('Every seeded permission must reference an installed rule.');
	}
	// Exercise the ACL query that super users normally bypass, without changing the saved account.
	$user->super = false;
	if (!$user->canAccess('users') or $user->canAccess('selftest')) {
		throw new RuntimeException('Group grants must include regular rules and exclude super-only rules.');
	}
	// The module route file registers paths relative to /users.
	$router = Pair\Core\Router::getInstance();
	require $project . '/routes.php';
	require $project . '/modules/users/routes.php';
	if ('userEdit' !== $router->getModuleActionFromCustomUrl('/edit/42')?->action
		or 'groupEdit' !== $router->getModuleActionFromCustomUrl('/groups/edit/42')?->action
		or null !== $router->getModuleActionFromCustomUrl('/edit/invalid')) {
		throw new RuntimeException('Numeric user and group edit links must match the installed Pair router.');
	}
	// A new process must establish its own lazy PDO connection before checking migration status.
	$process = proc_open([PHP_BINARY, $project . '/migrate-cli.php'], [STDIN, STDOUT, STDERR], $pipes, $project);
	if (!is_resource($process) or proc_close($process) !== 0) {
		throw new RuntimeException('Configured starter migration hook failed.');
	}
	$phpunit = getenv('PAIR_INSTALL_PHPUNIT');
	if ($phpunit !== false && is_file($phpunit)) {
		// With the fresh .env present, exercise controller cases skipped by the unconfigured smoke.
		$process = proc_open([PHP_BINARY, $phpunit, '-c', $project . '/phpunit.xml.dist'], [STDIN, STDOUT, STDERR], $pipes, $project);
		if (!is_resource($process) || proc_close($process) !== 0) {
			throw new RuntimeException('Configured starter PHPUnit suite failed.');
		}
	}
	if ($installer->createDb() !== false) {
		throw new RuntimeException('A repeated installation accepted a populated database.');
	}
	if ($pdo->query("SELECT hash FROM users WHERE username = 'admin@example.invalid'")->fetchColumn() !== $hash) {
		throw new RuntimeException('Repeated setup changed an existing administrator.');
	}
	echo 'PASS: fresh MySQL schema, all migration markers, passkeys, verifiable administrator, generated .env and occupied-schema safeguard.' . PHP_EOL;
} catch (Throwable $error) {
	fwrite(STDERR, $error->getMessage() . PHP_EOL);
	$exitCode = 1;
} finally {
	// This schema was verified empty before the test claimed ownership; never clean an existing app.
	$pdo->exec('DROP DATABASE `' . $name . '`');
	@unlink($project . '/.env');
	$_POST = [];
}
exit($exitCode);
