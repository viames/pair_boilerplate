<?php

class Installer {

	/**
	 * Absolute path to project root.
	 */
	private string $rootFolder;

	/**
	 * Subfolder of this project from web-server root.
	 */
	private string $baseUri;

	/**
	 * DB handler.
	 */
	private ?PDO $dbh;

	/**
	 * Flag to set DB_UTF8 constant.
	 */
	private bool $forceDbUtf8 = false;

	/**
	 * List of installer notifications.
	 */
	private array $notifications = [];

	/** Available only during the request that created the administrator. */
	private ?string $adminPassword = null;

	/**
	 * List of installer errors.
	 */
	private array $errors = [];

	/**
	 * Initialize installer paths from the current request.
	 */
	public function __construct() {

		// the app root
		$this->rootFolder = dirname(dirname(__FILE__));

		// Normalize the project subpath so generated URLs do not start with a double slash.
		$baseUri = dirname(dirname((string)parse_url($_SERVER['PHP_SELF'], PHP_URL_PATH)));
		$this->baseUri = '/' === $baseUri ? '' : rtrim($baseUri, '/');

		if (PHP_SESSION_NONE === session_status()) {
			session_start();
		}

	}

	/**
	 * Build a root-relative URL for installer assets and form actions.
	 */
	private function url(string $path = ''): string {

		return $this->baseUri . '/' . ltrim($path, '/');

	}

	/**
	 * Escape public installer output for safe HTML rendering.
	 */
	private function escape(string $value): string {

		return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

	}

	/**
	 * Normalize user input that must fit on one line in generated files or messages.
	 */
	private function singleLine(?string $value): string {

		return trim(str_replace(["\r", "\n", "\0"], [' ', ' ', ''], (string)$value));

	}

	/**
	 * Format a string value for the simple Pair .env parser.
	 */
	private function envString(?string $value): string {

		return '"' . $this->singleLine($value) . '"';

	}

	/**
	 * Return true when a MySQL identifier is safe to embed in quoted SQL identifier syntax.
	 */
	private function isValidMysqlIdentifier(string $identifier): bool {

		return (bool)preg_match('/^[A-Za-z0-9_]{1,64}$/', $identifier);

	}

	/**
	 * Quote a MySQL identifier after validating its allowed installer format.
	 */
	private function mysqlIdentifier(string $identifier): string {

		if (!$this->isValidMysqlIdentifier($identifier)) {
			throw new \InvalidArgumentException('Invalid MySQL identifier: ' . $identifier);
		}

		return '`' . $identifier . '`';

	}

	/**
	 * Return the current installer CSRF token, creating it when missing.
	 */
	private function csrfToken(): string {

		if (!isset($_SESSION['installer_csrf_token']) || !is_string($_SESSION['installer_csrf_token'])) {
			$_SESSION['installer_csrf_token'] = bin2hex(random_bytes(32));
		}

		return $_SESSION['installer_csrf_token'];

	}

	/**
	 * Validate the submitted installer CSRF token.
	 */
	private function hasValidCsrfToken(): bool {

		$token = $_POST['csrfToken'] ?? '';

		return is_scalar($token) && hash_equals($this->csrfToken(), (string)$token);

	}

	/**
	 * Add an informational message to the installer output.
	 */
	public function addNotification($text) {

		$this->notifications[] = $text;

	}

	/**
	 * Return collected informational messages.
	 */
	public function getNotifications() {

		return $this->notifications;

	}

	/**
	 * Add an error message to the installer output.
	 */
	public function addError($text) {

		$this->errors[] = $text;

	}

	/**
	 * Return collected installer errors.
	 */
	public function getErrors() {

		return $this->errors;

	}

	/**
	 * Check filesystem permissions required by the installer.
	 */
	public function checkFoldersErrors() {

		// check root folder writable
		if (!is_writable($this->rootFolder)) {
			$this->addError('The folder ' . $this->rootFolder . ' is not writable. Please grant ' .
					'write permission to web-server running this application.');
		}

		foreach (['/installer/sql/schema.sql', '/installer/sql/seed.sql'] as $relativePath) {
			$file = $this->rootFolder . $relativePath;

			if (!is_readable($file)) {
				$this->addError('Installer SQL file ' . $file . ' is not readable.');
			}
		}

	}

	/**
	 * Check Apache requirements used by the boilerplate.
	 */
	public function checkApacheErrors() {

		// test apache
		if (function_exists('apache_get_modules')) {
			$aModules = \apache_get_modules();
			if (!in_array('mod_rewrite', $aModules)) {
				$this->addError('Apache mod_rewrite is not loaded.');
			}
		}

		// htaccess
		if (!file_exists($this->rootFolder . '/.htaccess')) {
			$this->addError('Apache .htaccess file not found in application root folder.');
		}

	}

	/**
	 * Check PHP version and extension requirements.
	 */
	public function checkPhpErrors($requiredVersion, $extensions) {

		// check PHP extensions
		foreach ($extensions as $ext) {
			if (!extension_loaded($ext)) {
				$this->addError('Missing PHP extension ' . $ext);
			}
		}

		// check PHP version
		if (version_compare(phpversion(), $requiredVersion, "<")) {
			$this->addError('PHP version required is ' . $requiredVersion . ' or greater. This web-server is running PHP ' . phpversion());
		}

	}

	/**
	 * Validate required submitted installer fields.
	 */
	public function checkRequiredFields() {

		$v = $this->getPostVars();

		if (!$this->hasValidCsrfToken()) {
			$this->addError('Installer session token is not valid. Reload the page and try again.');
			return;
		}

		// list of required field names
		$requiredFields = ['productName', 'dbHost', 'dbName',
				'dbUser', 'name', 'surname', 'email'];

		// check that all fields are submitted
		foreach ($requiredFields as $f) {
			if ('' == $v[$f]) {
				$this->addError('A valid value for ' . $f . ' is required');
			}
		}

		if ('' !== $v['email'] and false === filter_var($v['email'], FILTER_VALIDATE_EMAIL)) {
			$this->addError('A valid administrator email address is required.');
		}

		if ('' !== $v['dbName'] and !$this->isValidMysqlIdentifier($v['dbName'])) {
			$this->addError('Database name can contain only letters, numbers and underscores, up to 64 characters.');
		}

	}

	/**
	 * Connect to the configured database server.
	 */
	public function connectToDbms() {

		$v = $this->getPostVars();

		try {
			$this->dbh = new \PDO(
				'mysql:host=' . $v['dbHost'] . ';charset=utf8mb4',
				$v['dbUser'],
				$v['dbPass'],
				[
					\PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
					\PDO::ATTR_DEFAULT_FETCH_MODE => \PDO::FETCH_OBJ,
				]
			);

			if (!is_a($this->dbh, 'PDO')) {
				throw new \PDOException('DB-handler is not valid, connection failed');
			}
		} catch (Exception $e) {
			$this->addError('MySQL connection failed: ' . $e->getMessage());
			return false;
		}

		return true;

	}

	/**
	 * Check the connected database server version.
	 */
	public function checkDbmsVersion($requiredVersion) {

		try {
			// Read the server version from the active connection before importing schema files.
			$sth = $this->dbh->prepare('SELECT VERSION()');
			$sth->execute();
			$version = $sth->fetch(\PDO::FETCH_COLUMN);
		} catch (Exception $e) {
			$this->addError('MySQL version check failed: ' . $e->getMessage());
			return;
		}

		if (version_compare($version, $requiredVersion) < 0) {
			$this->addError('MySQL version required is ' . $requiredVersion . ' or greater. You are using MySQL ' . $version);
		}

	}

	/**
	 * Detect whether the database server needs UTF-8 normalization.
	 */
	public function checkDbUtf8() {

		// check about charsets and collations
		$settings = array(
			'character_set_client'		=> 'utf8mb4',
			'character_set_connection'	=> 'utf8mb4',
			'character_set_database'	=> 'utf8mb4',
			'character_set_results'		=> 'utf8mb4',
			'character_set_server'		=> 'utf8mb4',
			'collation_connection'		=> 'utf8mb4_unicode_ci',
			'collation_database'		=> 'utf8mb4_unicode_ci',
			'collation_server'			=> 'utf8mb4_unicode_ci');

		try {
			// Ask the DBMS for the active charset and collation settings.
			$sth = $this->dbh->prepare('SHOW VARIABLES WHERE Variable_name LIKE \'character\_set\_%\' OR Variable_name LIKE \'collation%\'');
			$sth->execute();
			$list = $sth->fetchAll(\PDO::FETCH_OBJ);
		} catch (Exception $e) {
			$this->addError('Charset and collation check failed: ' . $e->getMessage());
			return;
		}

		// compare settings
		foreach ($list as $row) {
			if (array_key_exists($row->Variable_name, $settings)) {
				if ($settings[$row->Variable_name] != $row->Value) {
					$this->addNotification('Charset and collation will be forced to utf8mb4');
					$this->forceDbUtf8 = true;
				}
			}
		}

	}

	/**
	 * Create or prepare the application database and import baseline SQL files.
	 */
	public function createDb() {

		// get the variables by http post
		$v = $this->getPostVars();
		$dbIdentifier = null;

		try {
			$dbIdentifier = $this->mysqlIdentifier($v['dbName']);
		} catch (InvalidArgumentException $e) {
			$this->addError('Database name can contain only letters, numbers and underscores, up to 64 characters.');
			return false;
		}

		// check if db exists
		try {
			$sth = $this->dbh->prepare('SELECT * FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
			$sth->execute([$v['dbName']]);
			$db = $sth->fetch(\PDO::FETCH_OBJ);
		} catch (Exception $e) {
			$this->addError('Cannot check if DB exists by information schema: ' . $e->getMessage());
			return false;
		}

		// Fresh installation must never seed or alter an existing application's populated database.
		if (false !== $db) {
			try {
				$sth = $this->dbh->prepare('SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = ?');
				$sth->execute([$v['dbName']]);
				if ((int)$sth->fetchColumn() > 0) {
					$this->addError('Use a new or empty database for a fresh installation.');
					return false;
				}
			} catch (Exception $e) {
				$this->addError('Cannot verify that the installation database is empty.');
				return false;
			}
		}

		// not exists, create a new database
		if (false === $db) {

			$query = 'CREATE DATABASE ' . $dbIdentifier . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';

			try {
				if (false === $this->dbh->exec($query)) {
					throw new \PDOException($this->dbh->errorInfo()[2]);
				}
				$this->addNotification('New database `' . $v['dbName'] . '` has been created.');
			} catch (Exception $e) {
				$this->addError('DB `' . $v['dbName'] . '` creation failed: ' . $e->getMessage());
				return false;
			}

		// db exists, check if charset and collation are utf8mb4
		} else if ('utf8mb4'!=$db->DEFAULT_CHARACTER_SET_NAME or 'utf8mb4_unicode_ci'!=$db->DEFAULT_COLLATION_NAME) {

			$query = 'ALTER DATABASE ' . $dbIdentifier . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';

			try {
				if (false === $this->dbh->exec($query)) {
					throw new \PDOException($this->dbh->errorInfo()[2]);
				}
				$this->addNotification('Existing database ' . $v['dbName'] . ' has been converted to charset and collation utf8mb4.');
			} catch (Exception $e) {
				$this->addError('Change of DB charset and collation failed: ' . $e->getMessage());
				return false;
			}

		}

		// import the schema baseline first, then the bootstrap seed data
		try {
			$this->dbh->exec('USE ' . $dbIdentifier);
			$this->dbh->setAttribute(\PDO::ATTR_EMULATE_PREPARES, 1);
		} catch (Exception $e) {
			$this->addError('Database selection failed: ' . $e->getMessage());
			return false;
		}

		if (!$this->importSqlFile('/installer/sql/schema.sql', 'Schema import failed')) {
			return false;
		}

		if (!$this->importSqlFile('/installer/sql/seed.sql', 'Seed import failed')) {
			return false;
		}

		return true;

	}

	/**
	 * Import a SQL file into the already-selected database.
	 */
	private function importSqlFile(string $relativePath, string $errorPrefix): bool {

		$file = $this->rootFolder . $relativePath;

		if (!file_exists($file)) {
			$this->addError($errorPrefix . ': file ' . $file . ' not found');
			return false;
		}

		$queries = file_get_contents($file);

		if (false === $queries) {
			$this->addError($errorPrefix . ': file ' . $file . ' cannot be read');
			return false;
		}

		try {
			$this->dbh->exec($queries);
		} catch (Exception $e) {
			$this->addError($errorPrefix . ': ' . $e->getMessage());
			return false;
		}

		return true;

	}

	/**
	 * Create and insert a new application user with random password.
	 */
	public function createUser() {

		// get the variables by http post
		$v = $this->getPostVars();

		// check if user exists
		try {
			$sth = $this->dbh->prepare('SELECT COUNT(1) FROM `users` WHERE username = ?');
			$sth->execute([$v['email']]);
			$exists = (bool)$sth->fetchColumn();
		} catch (Exception $e) {
			$this->addError('Error while checking if username is already in use: ' . $e->getMessage());
			$exists = false;
		}

		if ($exists) {
			$this->addError('Cannot create a user with username ' . $v['email'] . ' as it already exists');
			return;
		}

		// random password
		$password = '';

		// list all chars/numbers
		$chars = array_merge(range(0, 9), range('a', 'z'), range('A', 'Z'));

		$charsCount = count($chars);

		// fill in each char of the random password
		for ($i=1; $i <= 15; $i++) {
			if (0 == $i%4) {
				$password .= '-';
				continue;
			}
			$password .= $chars[random_int(0, $charsCount-1)];
		}

		// Use the current Pair password policy for the generated administrator credential.
		$hash = \Pair\Models\User::getHashedPasswordWithSalt($password);

		// Use the same default locale as the guest login page.
		$query =
			'INSERT INTO `users` (`group_id`, `locale_id`, `username`, `hash`, `name`, `surname`, `email`, `super`, `enabled`, `last_login`, `faults`, `pw_reset`)
			VALUES (1, (SELECT id FROM locales WHERE app_default = 1), ?, ?, ?, ?, ?, 1, 1, NULL, 0, NULL)';

		// query parameters
		$params = [$v['email'], $hash, $v['name'], $v['surname'], $v['email']];

		// do the query and log
		try {
			$sth = $this->dbh->prepare($query);
			if (!$sth->execute($params)) {
				throw new \PDOException($sth->errorInfo()[2]);
			}
			$this->adminPassword = $password;
		} catch (Exception $e) {
			$this->addError('User creation failed: ' . $e->getMessage());
		}

	}

	/**
	 * Render collected installer notifications.
	 */
	public function printNotifications() {

		if (count($this->notifications)) {

			foreach ($this->notifications as $p) {
				?><div class="entry-note"><span><?php print nl2br($this->escape((string)$p)) ?></span></div><?php
			}

		}

	}

	/**
	 * Render collected installer errors.
	 */
	public function printErrors() {

		if (count($this->errors)) {

			foreach ($this->errors as $p) {
				?><div class="entry-error" role="alert" tabindex="-1"><span><?php print nl2br($this->escape((string)$p)) ?></span></div><?php
			}

		}

	}

	/**
	 * Start the first-run page using only local assets, including under a project subdirectory.
	 */
	private function printHeader(string $title): void {

		$version = \Composer\InstalledVersions::getPrettyVersion('viames/pair');
		// The installer directory has already been removed when printing the confirmation.
		$revision = max(filemtime($this->rootFolder . '/public/css/entry.css'), filemtime($this->rootFolder . '/public/js/entry.js'));

?><!DOCTYPE html>
<html lang="en">
	<head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1">
		<meta name="robots" content="noindex, nofollow">
		<meta name="theme-color" content="#020529">
		<title><?php print $this->escape($title) ?> · Pair</title>
		<link rel="icon" href="<?php print $this->escape($this->url('images/pair-logo.png')) ?>">
		<link rel="stylesheet" href="<?php print $this->escape($this->url('css/entry.css')) ?>?<?php print $revision ?>">
		<script defer src="<?php print $this->escape($this->url('js/entry.js')) ?>?<?php print $revision ?>"></script>
	</head>
	<body class="entry">
		<header class="entry-cover">
			<img class="entry-logo" src="<?php print $this->escape($this->url('images/pair-logo.png')) ?>" width="108" height="60" alt="Pair">
			<nav class="entry-links" aria-label="Pair resources">
				<a href="https://github.com/viames/pair/releases/tag/<?php print rawurlencode((string)$version) ?>">Pair <?php print $this->escape((string)$version) ?></a>
				<a href="https://github.com/viames/pair/wiki" target="_blank" rel="noopener noreferrer">Documentation <span aria-hidden="true">↗</span></a>
			</nav>
		</header>
<?php

	}

	/**
	 * Show credentials separately from diagnostics, including when installer cleanup fails.
	 */
	private function printCredentials(): void {

		$email = $this->getPostVars()['email'];

?>
			<p>Save this password before leaving. You’ll need it to sign in, then you can change it in your profile.</p>
			<dl class="entry-account">
				<div><dt>Administrator</dt><dd><?php print $this->escape($email) ?></dd></div>
				<div>
					<dt>Generated password</dt>
					<dd class="entry-copy">
						<code id="credential" data-credential><?php print $this->escape($this->adminPassword) ?></code>
						<button type="button" class="entry-tool" data-copy="credential" data-done="Copied" data-failed="Select and copy" aria-live="polite" hidden>Copy</button>
					</dd>
				</div>
			</dl>
<?php

	}

	/**
	 * Render the configuration form without reflecting a submitted database password.
	 */
	public function printSetupPage() {

		$v = $this->getPostVars();
		$this->printHeader('Create your app');

?>
		<main class="entry-body">
			<h1>Create your app</h1>
			<p>Configure the first database connection and administrator account.</p>
			<?php $this->printErrors() ?>
			<?php $this->printNotifications() ?>
			<?php if (null !== $this->adminPassword) {
				$this->printCredentials();
			} else { ?>
			<form class="entry-form" action="<?php print $this->escape($this->url()) ?>" method="post">
				<input type="hidden" name="csrfToken" value="<?php print $this->escape($this->csrfToken()) ?>">
				<div class="entry-field">
					<label for="productName">Application name</label>
					<input type="text" name="productName" id="productName" value="<?php print $this->escape($v['productName']) ?>" autocomplete="organization" required>
				</div>
				<fieldset>
					<legend>Database</legend>
					<p id="db-help">Use a new or empty database on MySQL 8.0 or later.</p>
					<div class="entry-grid">
						<div class="entry-field">
							<label for="dbHost">Host</label>
							<input type="text" name="dbHost" id="dbHost" value="<?php print $this->escape($v['dbHost'] ?: 'localhost') ?>" autocomplete="off" spellcheck="false" required>
						</div>
						<div class="entry-field">
							<label for="dbName">Database name</label>
							<input type="text" name="dbName" id="dbName" value="<?php print $this->escape($v['dbName']) ?>" pattern="[A-Za-z0-9_]{1,64}" maxlength="64" title="Use only letters, numbers and underscores." aria-describedby="db-help" autocomplete="off" spellcheck="false" required>
						</div>
						<div class="entry-field">
							<label for="dbUser">Username</label>
							<input type="text" name="dbUser" id="dbUser" value="<?php print $this->escape($v['dbUser']) ?>" autocomplete="username" autocapitalize="none" spellcheck="false" required>
						</div>
						<div class="entry-field">
							<label for="dbPass">Password <span>(optional)</span></label>
							<div class="entry-password">
								<input type="password" name="dbPass" id="dbPass" autocomplete="current-password">
								<button type="button" class="entry-tool" aria-controls="dbPass" data-reveal data-hide="Hide" hidden>Show</button>
							</div>
						</div>
					</div>
				</fieldset>
				<fieldset>
					<legend>Administrator</legend>
					<p id="account-help">You’ll sign in with this email and a generated password.</p>
					<div class="entry-grid">
						<div class="entry-field">
							<label for="name">First name</label>
							<input type="text" name="name" id="name" value="<?php print $this->escape($v['name']) ?>" autocomplete="given-name" required>
						</div>
						<div class="entry-field">
							<label for="surname">Last name</label>
							<input type="text" name="surname" id="surname" value="<?php print $this->escape($v['surname']) ?>" autocomplete="family-name" required>
						</div>
						<div class="entry-field entry-wide">
							<label for="email">Email</label>
							<input type="email" name="email" id="email" value="<?php print $this->escape($v['email']) ?>" aria-describedby="account-help" autocomplete="email" required>
						</div>
					</div>
				</fieldset>
				<button class="entry-primary" type="submit">Install application <span aria-hidden="true">→</span></button>
			</form>
			<?php } ?>
		</main>
	</body>
</html><?php

	}

	/**
	 * Show the generated credentials only in the response that completes installation.
	 */
	public function printFinalPage() {

		$v = $this->getPostVars();
		$this->printHeader('Installation complete');

?>
		<main class="entry-body entry-compact">
			<h1><?php print $this->escape($v['productName']) ?> is ready.</h1>
			<?php $this->printCredentials() ?>
			<a class="entry-primary" href="<?php print $this->escape($this->url()) ?>">Open sign-in page <span aria-hidden="true">→</span></a>
			<details>
				<summary>Installation details</summary>
				<?php $this->printNotifications() ?>
			</details>
		</main>
	</body>
</html><?php

	}


	/**
	 * Return normalized installer POST variables.
	 */
	public function getPostVars() {

		// list of required field names
		$postVars = ['productName', 'dbHost', 'dbName',
				'dbUser', 'dbPass', 'name', 'surname', 'email'];

		$vars = [];

		foreach ($postVars as $v) {
			$value = $_POST[$v] ?? '';
			$vars[$v] = is_scalar($value) ? $this->singleLine((string)$value) : '';
		}

		return $vars;

	}

	/**
	 * Write the generated environment configuration file.
	 */
	public function createConfigFile() {

		$vars = $this->getPostVars();

		$content =
'# Product
APP_NAME=' . $this->envString($vars['productName']) . '
APP_VERSION=1.0.0
APP_ENV=development
APP_DEBUG=true
UTC_DATE=false

# Database
DB_HOST=' . $this->envString($vars['dbHost']) . '
DB_NAME=' . $this->envString($vars['dbName']) . '
DB_USER=' . $this->envString($vars['dbUser']) . '
DB_PASS=' . $this->envString($vars['dbPass']) . '
DB_UTF8=' . ($this->forceDbUtf8 ? 'true' : 'false') . '

# Options
PAIR_AUDIT_ALL=true
PAIR_SINGLE_SESSION=true
PAIR_AUTH_BY_EMAIL=true
PAIR_LOGGER_EMAIL_RECIPIENTS=
PAIR_LOGGER_EMAIL_THRESHOLD=4
PAIR_LOGGER_TELEGRAM_CHAT_IDS=
PAIR_LOGGER_TELEGRAM_THRESHOLD=4
PAIR_MOBILE_ACCESS_TOKEN_LIFETIME=900
PAIR_MOBILE_REFRESH_TOKEN_LIFETIME=2592000

# Crypt keys
OPTIONS_CRYPT_KEY=' . bin2hex(random_bytes(32)) . '
AES_CRYPT_KEY=' . bin2hex(random_bytes(32)) . '

# Sentry
SENTRY_DSN=

# Insight Hub
INSIGHT_HUB_API_KEY=
INSIGHT_HUB_PERFORMANCE=

# MySqlDump
MYSQLDUMP_PATH=';

		$envFile = $this->rootFolder . '/.env';
		$tempFile = $this->rootFolder . '/.env.tmp';
		$res = file_put_contents($tempFile, $content, LOCK_EX);

		if (false === $res) {
			$this->addError('Write of .env file failed');
			return;
		}

		if (!chmod($tempFile, 0660)) {
			@unlink($tempFile);
			$this->addError('Permission update of .env file failed');
			return;
		}

		if (!rename($tempFile, $envFile)) {
			@unlink($tempFile);
			$this->addError('Activation of .env file failed');
		}

	}

	/**
	 * Create the runtime temp folder when missing.
	 */
	public function createTempFolder() {

		$tempFolder = $this->rootFolder . '/temp';

		if (!(file_exists($tempFolder) and is_dir($tempFolder))) {
			$old = umask(0002);

			try {
				$created = mkdir($tempFolder, 0775, true);
			} finally {
				umask($old);
			}

			if (!$created and !is_dir($tempFolder)) {
				$this->addError('Temporary folder creation failed.');
				return;
			}
		}

		if (!is_writable($tempFolder)) {
			$this->addError('Temporary folder is not writable.');
		}

	}

	/**
	 * Recursively delete a directory tree.
	 */
	public static function deleteDir($dirPath) {

		if (!is_dir($dirPath)) {
			return;
		}

		if (substr($dirPath, strlen($dirPath) - 1, 1) != '/') {
			$dirPath .= '/';
		}

		$files = glob($dirPath . '*', GLOB_MARK);

		foreach ($files as $file) {
			if (is_dir($file)) {
				self::deleteDir($file);
			} else {
				unlink($file);
			}
		}

		rmdir($dirPath);
	}

	/**
	 * Remove the installer folder after a successful installation.
	 */
	public function selfRemove(): bool {

		$folder = $this->rootFolder . '/installer';

		if (!Pair\Helpers\Utilities::deleteFolder($folder)) {
			$this->addError('Folder ' . $folder . ' deletion failed');
			return false;
		}

		$this->addNotification('Installer was deleted');

		return true;

	}

}

$installer = new Installer();
// The response may contain a one-time generated credential.
header('Cache-Control: no-store');

$installer->checkFoldersErrors();
$installer->checkApacheErrors();
$installer->checkPhpErrors('8.4.1', ['curl','fileinfo','intl','json','mbstring','pdo','pdo_mysql']);

// form is submitted, check if can proceed to install
if (count($_POST)) {

	$installer->checkRequiredFields();

	$connected = count($installer->getErrors()) ? false : $installer->connectToDbms();

	// only if db connected
	if ($connected) {

		// check and configure db
			$installer->checkDbmsVersion('8.0');
			$dbCreated = count($installer->getErrors()) ? false : $installer->createDb();

			if ($dbCreated && !count($installer->getErrors())) {

				$installer->checkDbUtf8();

				if (!count($installer->getErrors())) {
					$installer->createUser();
				}

			}

			if ($dbCreated && !count($installer->getErrors())) {

				// create a temporary empty folder
				$installer->createTempFolder();

			// create .env file
			$installer->createConfigFile();

		}

	}

}

// show the setup page
if (!isset($_POST) or !count($_POST) or count($installer->getErrors())) {

	$installer->printSetupPage();

} else {

	// delete itself
	if (!$installer->selfRemove()) {

		$installer->printSetupPage();

	} else {

		// show all notifications and print link to application root
		$installer->printFinalPage();

	}

}
