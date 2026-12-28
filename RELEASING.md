# Releasing the Pair 5 starter

The `main` branch requires the full **viames/pair ^5.0.0-alpha.2@alpha** package.
Starter **4.0.0** remains the stable Pair 4 release. Tests use local artifact
versions and never publish packages or tags.

## Preview scope

Check the browser installer, first login, generated module and Self test on
a fresh database. Check normal and super-user permissions separately. For an
upgrade test, use an isolated copy of the previous schema. Verify the rule
column rename preserves its values and a second migration run has no work.

Keep the generated `composer.lock` with the consuming application. The starter
template excludes this lock so every new app resolves its own dependencies.

## Verify candidates before publication

Use a Pair 5 checkout matching the CI reference (currently `5.0.0-alpha.2`).
Install the framework's dev dependencies and run these checks from the starter.

```sh
composer install
composer run upgrade:check
composer test
PAIR_FRAMEWORK_PATH=/path/to/pair-5 php tests/install.php
```

The default framework path is `../pair`. See the framework's
[installation test guide](https://github.com/viames/pair/tree/5.0.0-alpha.2/tests/Integration/Composer)
for Composer/zip requirements, offline artifact resolution and diagnostics.

For the fresh-database gate, provision an isolated MySQL instance or empty
`pair_test_...` schema, give a dedicated account grants only on that schema and
supply `PAIR_INSTALL_DB_HOST`, `PAIR_INSTALL_DB_NAME`, `PAIR_INSTALL_DB_USER` and
`PAIR_INSTALL_DB_PASS`. CI tests PHP 8.4/8.5 with MySQL 8.0, 8.4 and 26.10.
The test refuses populated schemas and cleans only the schema it claimed empty.
Never pass application credentials. The installer/unit tests do not replace
manual acceptance of browser login, authorization and the Self test module.

The installation test labels local archives with candidate versions and uses an
offline artifact repository. It runs actual `composer create-project` without
`dev-main`, checks both CLI entrypoints and renders the first installer page.
Verify the public preview separately after a branch push with
`composer create-project viames/pair_boilerplate my-project dev-main`.

## Stable publication order

1. If this starter changes its minimum Pair requirement, publish the required
   stable framework version first. Remove the alpha allowance before tagging a
   stable starter, then verify stable Composer resolution and the generated
   `vendor/bin/pair` from that published release. Follow the
   [Pair release procedure](https://github.com/viames/pair/blob/main/RELEASING.md).
2. Verify the starter diff and test matrix. Keep `.env`, vendor trees, temporary
   data and any locally generated template lock out of the release commit.
3. Tag the prepared starter commit with the next unused stable version, push
   the commit and annotated tag, and publish its GitHub Release. Keep published
   tags immutable.
4. Verify the new version appears in Packagist, then run from a clean directory:

   ```sh
   composer create-project viames/pair_boilerplate my-project
   cd my-project
   composer show viames/pair
   vendor/bin/pair make:module orders
   ```

5. Complete the browser installer against a disposable database. Verify login,
   generated password handling, a protected page and the Self test module.
6. Update the starter release status and the framework README and wiki quick
   starts with the verified stable release.

Publishing these packages does not authorize a consuming application's commit,
deployment or dependency update. Rollback of an existing application follows
its previous lock and release process. For a broken published starter, publish
a new patch tag rather than changing an existing release.
