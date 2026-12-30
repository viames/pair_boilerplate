![Pair Starter — From a clean project to a working application.](https://raw.githubusercontent.com/viames/pair_boilerplate/main/.github/assets/cover.jpg)

# Pair boilerplate

[Packagist](https://packagist.org/packages/viames/pair_boilerplate) · [Install](#installation) · [Requirements](#requirements) · [Architecture](#architecture) · [Pair for Codex](https://github.com/viames/pair-plugin)

Skeleton project for building applications with [Pair PHP Framework](https://github.com/viames/pair).

[![Latest Stable Version](https://poser.pugx.org/viames/pair_boilerplate/v/stable)](https://packagist.org/packages/viames/pair_boilerplate)
[![Total Downloads](https://poser.pugx.org/viames/pair_boilerplate/downloads)](https://packagist.org/packages/viames/pair_boilerplate)
[![License](https://poser.pugx.org/viames/pair_boilerplate/license)](https://packagist.org/packages/viames/pair_boilerplate)

This repository provides a ready-to-install baseline for small and medium PHP applications such as CRM tools, internal portals and web back offices. It includes authentication, users and groups, ACL management, localization, a REST API entry point, OAuth2 support, migrations and a generator for CRUD modules.

Bundled modules use `Pair\Web\Controller`, `PageResponse` and typed `*PageState` classes. Crafter generates the controller, state and layouts for new modules.

## Release status

[Pair Boilerplate 5.0.0-alpha.4](https://github.com/viames/pair_boilerplate/releases/tag/5.0.0-alpha.4)
is a prerelease for the [full Pair 5 framework](https://github.com/viames/pair/releases/tag/5.0.0-alpha.4).
Composer installs `viames/pair` for forms, templates, the inspector and Crafter.
The [stable 4.0.0 starter](https://github.com/viames/pair_boilerplate/tree/4.0.0)
accepts [Pair 4.6.0](https://github.com/viames/pair/releases/tag/4.6.0) through
its `^4.1.12` constraint. Existing applications keep their own lock files.
See [RELEASING.md](RELEASING.md) for tests, publication order and the public
installation gate.

## Requirements

- PHP 8.4.1 or later within PHP 8; PHP 8.4 and 8.5 are tested.
- MySQL 8.0 or later; fresh installation is tested on 8.0, 8.4 and 26.10.
- Apache with `mod_rewrite` enabled.
- Composer 2.2 or newer for CLI support with custom vendor or bin directories.
- PHP extensions:
  - `curl`
  - `fileinfo`
  - `intl`
  - `json`
  - `mbstring`
  - `pdo`
  - `pdo_mysql`

## Installation

From your local Apache document root, install
[Pair Boilerplate 5.0.0-alpha.4 from Packagist](https://packagist.org/packages/viames/pair_boilerplate#5.0.0-alpha.4).

```shell
composer create-project viames/pair_boilerplate my_project_name 5.0.0-alpha.4
cd my_project_name
composer show viames/pair
```

This boilerplate pins `viames/pair` to `5.0.0-alpha.4`. Check the installed
version with the last command. For the [stable Pair 4 starter](https://github.com/viames/pair_boilerplate/blob/4.0.0/README.md#installation),
replace `5.0.0-alpha.4` with `"^4.0"`.

Open the new project's URL in your browser.

```text
http://localhost/my_project_name
```

The installer checks the environment, creates a database or accepts an empty one,
imports the schema and seed data, writes `.env`, creates the first administrator
and removes itself on success. Keep the installer private until setup is complete.

A populated database is rejected before schema, seed or collation writes. Use the migration runner for an existing application.

Save the generated password before leaving the confirmation page. Sign in with
the administrator email and that password. The welcome page shows the app name
and installed Pair version. Change your password and run [Self test](#self-test).
In development you can also open Crafter or copy the command to create your
first module. After running it in the project directory, visit `/orders` under
your app URL.

Customize the welcome page in [modules/user/layouts/welcome.php](modules/user/layouts/welcome.php).
The installer, login and welcome screens share [entry.css](public/css/entry.css)
and [entry.js](public/js/entry.js). They work without a frontend build or a CDN.

## Apache Configuration

The shipped [public rules](public/.htaccess) use `Order`, `Allow` and `Deny`.
Apache 2.4 needs `mod_access_compat` for those directives. For an equivalent
configuration using `Require`, see the [Pair Apache guide](https://github.com/viames/pair/wiki/htaccess).

On Debian/Ubuntu, enable Apache `mod_rewrite` with the distribution command below. On other systems, enable the module through that Apache installation:

```shell
sudo a2enmod rewrite
```

Make sure the project directory allows `.htaccess` rules. A typical configuration is:

```apache
<Directory /var/www/html>
    Options FollowSymLinks
    AllowOverride All
</Directory>
```

## MySQL Configuration

Use a dedicated new or empty database. The installer creates its schema with
`utf8mb4` and `utf8mb4_unicode_ci`; Pair configures communication at the connection
level. Existing server-wide charset, SQL-mode and authentication settings do not
need to be replaced by a boilerplate-specific MySQL configuration.

The installation account needs access to initialize only this application's
schema. Do not give it unrelated application databases. The installer refuses
a schema containing tables, including before changing its default collation.

## Configuration

Runtime configuration is stored in `.env`. The installer generates it for new
projects. Use [the starter template](.env.example) for settings specific to this
project and [the Pair environment reference](https://github.com/viames/pair/wiki/Configuration-file)
for framework settings.

Important Pair options include:

- `PAIR_AUDIT_ALL`
- `PAIR_SINGLE_SESSION`
- `PAIR_AUTH_BY_EMAIL`
- `PAIR_LOGGER_EMAIL_RECIPIENTS`
- `PAIR_LOGGER_EMAIL_THRESHOLD`
- `PAIR_LOGGER_TELEGRAM_CHAT_IDS`
- `PAIR_LOGGER_TELEGRAM_THRESHOLD`
- `PAIR_MOBILE_ACCESS_TOKEN_LIFETIME`
- `PAIR_MOBILE_REFRESH_TOKEN_LIFETIME`

The generated `.env` also contains cryptographic keys. Keep those values private and do not commit real production secrets.

## Updates and Migrations

Install the project's locked dependencies:

```shell
composer install
```

When preparing a Pair dependency update in a development checkout, run
`composer update viames/pair` and review the resulting lockfile diff.

Composer copies `pair.css` and `PairLogBar.js` into `public/assets` on autoload
generation. Keep the rest of `vendor` private.

Composer runs `php migrate-cli.php` after install and update. Without `.env`,
the hook exits successfully before connecting to the database. When configured,
it applies Pair vendor migrations first and application migrations next.
Prepare dependencies in an isolated release directory. Use
`composer install --no-scripts` when you need to stage those dependencies
independently of the database. Then run `php bin/assets.php` in that directory
and schedule `php migrate-cli.php` against the intended schema.

Application migrations live in `/migrations` and should use the `YYYYMMDD_description.sql` naming convention. Treat migration files as append-only after they have been applied to an environment.

To check a Pair 4 application before replacing its dependencies, run the
scanner from this Pair 5 checkout and point it at a copy of the old app.

```shell
composer run upgrade:check -- --path=/absolute/path/to/pair4-copy --json
```

Review the findings alongside the [Pair 5 upgrade guide](https://github.com/viames/pair/blob/5.0.0-alpha.4/UPGRADE_V5.md).
The starter migration renames `rules.admin_only` to `rules.super_only` and keeps
the existing flags and group destinations. Test this change on a database copy
before switching code. New installations include the final column and a welcome
destination for the administrator group.

A new project resolves dependencies and receives its own `composer.lock`.
Commit that lock with the application. The starter excludes it from distributions.

## Development Commands

Run the bundled repository tests in a starter checkout or before completing
browser installation:

```shell
composer test
```

These checks inspect installer sources/schema as well as application behavior.
Successful browser installation removes the installer, so an installed app no
longer contains those source fixtures. Keep application-specific regression
tests separate from these starter release checks.

Run the Pair CLI wrapper:

```shell
composer run pair -- --help
```

Generate a module:

```shell
vendor/bin/pair make:module orders
```

Generate a model and read model from an explicit table name and field list.
Register the resource in your [API controller](https://github.com/viames/pair/wiki/API#automatic-crud-with-crudcontroller).
Use [Crafter](#crafter-module) to generate a web module from the database.

```shell
vendor/bin/pair make:crud order --table=orders --fields=id,customer_id,total_amount
```

Verify the distributable installation path before publishing the starter:

```shell
php tests/install.php
```

For this preview, the command archives the local starter and resolves its
pinned framework through Composer. It checks the generated lock, both CLI
entrypoints and the first installer page. Run `composer test` separately
for the starter unit suite. Supply only disposable
`PAIR_INSTALL_DB_*` credentials for the optional fresh-schema/administrator test.
See [RELEASING.md](RELEASING.md) for the complete gate and remaining browser checks.

## Cron

Schedule `cronjob.php` every minute on Linux:

```cron
* * * * * cd /var/www/html/my_project_name && /usr/bin/php cronjob.php
```

Adjust the project directory and PHP CLI path, and install the entry in the
crontab of the account that runs the application.

## Self-Test

After installation:

1. Log in as an administrator.
2. Open the `Self test` module.
3. Confirm that every check is green.
4. Fix every reported red `X` before treating the environment as ready.

The checks cover the installed schema and application/session settings. Optional
Web Push storage is checked only when its subscription table has been provisioned;
server-wide charset/collation defaults are not requirements of this application.

## Folder Structure

A generated application has the following structure; `.env`, `temp`, `vendor`
and its own `composer.lock` are created during dependency/application installation.

```text
/classes
/installer
    /sql
        schema.sql
        seed.sql
/migrations
/modules
    /module1
        /assets
        /classes
        controller.php
        model.php
        /layouts
            default.php
/public
    /assets
    /css
    /images
    /js
    /plugins
    .htaccess
    index.php
/temp
/templates
    /basic
        default.php
        login.php
        404.php
/translations
    en-GB.ini
    it-IT.ini
/vendor
/widgets
.env
.env.example
.gitignore
.htaccess
composer.json
composer.lock
cronjob.php
migrate-cli.php
README.md
routes.php
```

The `/installer/sql` folder contains the fresh-install baseline split into schema and seed files. The `/migrations` folder contains append-only upgrade migrations.

## Architecture

Pair modules are organized around Controller, Model, state classes and layouts.

### Controller

Controllers should contain routing, access checks and request orchestration. Keep business rules, SQL details and presentation markup out of controllers.

Controllers return explicit responses such as `PageResponse` and pass typed state objects to layouts.

### Model

Models should contain business logic, queries and form handling that is shared by multiple pages of the same module. Keep request routing and presentation markup out of models.

### Page State and Layouts

Typed `*PageState` classes carry the data needed by a page. Layout files render HTML and should stay presentation-focused, with only simple conditions, loops and escaped output.

## Crafter Module

The `crafter` module scans database tables that are not yet associated with a module and generates Pair module code for CRUD workflows.

For best results:

- use InnoDB tables;
- define primary keys clearly;
- type every field correctly;
- define foreign key relationships where they express real data ownership or lookup behavior;
- review generated code before shipping it.

## Coding Conventions

Use CamelCase for PHP classes and variables:

```php
$mySpecialClass = new MySpecialClass();
```

Use uppercase constants separated by underscores:

```php
define('CUSTOMIZED_CONSTANT', TRUE);
```

Prefer clear multiline conditions:

```php
if (is_null($var)) {
    $var = 0;
} else {
    $var = 1;
}
```

Use short inline conditions only when readability stays high:

```php
$var = is_null($var) ? 0 : 1;
```

Use tabs for indentation in `.php` files, configured at 4 spaces visually.

In inline PHP templates, avoid abbreviated PHP tags and use `print` consistently with the existing codebase:

```php
<?php print $var ?>
```

Comment every PHP and JavaScript function. Add comments for non-trivial blocks when the intent is not immediately obvious:

```php
/**
 * Render the setup form with the current installer state.
 */
public function printSetupPage(): void {
    // ...
}
```

## Public Text

When adding user-facing HTML, wiki content, documentation, notifications or error messages, check grammar before finishing the change. For Italian text, verify accents and wording carefully.

## Contributing

Pull requests are welcome. Keep changes focused, include tests when behavior changes and update documentation when commands, requirements, API behavior or installation steps change.

## License

MIT
