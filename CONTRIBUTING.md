# Contributing to Cattr

Thank you for your interest in contributing to Cattr.

This guide describes both the technical development workflow and the rules used to review and accept changes into the Cattr server application.

The repository contains the Laravel backend, Vue frontend, module system, production container configuration, and release pipeline.

For frontend and backend extension APIs, see the [developer guides](./docs/developer/README.md). The generated [HTTP API reference](https://cattr-app.github.io/server-application/api/) is published separately.

For general questions and ideas, use [GitHub Discussions](https://github.com/orgs/cattr-app/discussions). For bugs and actionable feature requests, use [GitHub Issues](https://github.com/cattr-app/server-application/issues).

## Contribution workflow

An Issue is not required before opening a pull request.

If a pull request does not reference an existing Issue, its description must provide enough context for reviewers to understand the change without reconstructing the problem themselves.

For bug fixes, describe:

- what is currently wrong;
- how the problem can be reproduced;
- what behavior is expected;
- how the proposed change fixes it.

For new functionality, describe:

- what problem or use case the change addresses;
- why the functionality belongs in Cattr;
- the proposed behavior;
- any user-visible, API, configuration, or deployment changes.

Large contributions are welcome even when they were not discussed in advance. However, discussing substantial changes first can reduce the risk of spending significant effort on an approach that may not fit the project's direction.

For major or breaking changes, open an Issue or Discussion before implementation.

This includes changes that significantly affect:

- public APIs;
- database compatibility;
- deployment architecture;
- authentication or authorization;
- the module system;
- persistent data formats;
- compatibility with existing clients;
- other fundamental application behavior.

A formal RFC process is not currently required.

## Pull request scope

A pull request should normally address one logical task.

Avoid combining unrelated:

- bug fixes;
- refactoring;
- formatting;
- dependency updates;
- feature work.

Do not reformat unrelated files as part of a functional change.

Dependency updates should normally be submitted separately from application changes.

If a new dependency is necessary to implement a feature or fix, explain why it is needed and why the functionality should not reasonably be implemented using existing dependencies.

Maintainers may ask for a large pull request to be split before review or merge.

## Pull request requirements

Before a pull request can be merged, changes relevant to the pull request must pass the applicable:

- automated and manual tests;
- frontend linting and formatting checks;
- documentation updates.

Changes to user-visible behavior should update the corresponding user documentation where appropriate.

New or significantly changed UI sections must include screenshots in the pull request description so reviewers can evaluate the result without running the application locally.

For substantial new UI functionality, updating the client-facing documentation is strongly encouraged and may be required during review.

Backend bug fixes must include a test of the matching type that fails without the fix (see [Test types](#test-types)).

Database changes must include appropriate migrations.

Public API or configuration changes must be documented.

Changes should preserve backwards compatibility unless a breaking change has been discussed and accepted beforehand.

## Review and approval

Every pull request requires at least one approval from a Cattr maintainer before it can be merged.

The approval requirement applies to the project rather than to any particular individual maintainer. Project maintenance may change over time, and no contribution should depend on the continued availability of a specific person.

Maintainers may make small corrections directly to a contributor's branch when repository permissions allow it, for example to fix a typo or resolve a minor review issue.

Contributors should not rely on maintainers to complete unfinished work. Significant changes requested during review should normally be implemented by the contributor.

A technically correct contribution may still require changes or remain unmerged if it introduces disproportionate maintenance cost, conflicts with existing architecture, duplicates planned work, or does not fit the current direction of the project.

When this happens, maintainers should explain the reason during review whenever practical.

## Merge policy

Changes enter `main` through pull requests.

The repository uses **merge commits** when merging pull requests into `main`.

Squash merging is not used.

Rebase merging is not used.

This policy preserves the original contributor commits and their cryptographic signatures.

Merge commits may also be used between development branches when appropriate.

Direct pushes to `main` should not be used for normal development.

## Commit messages

Cattr uses [Conventional Commits](https://www.conventionalcommits.org/).

Because pull requests are not squash-merged, individual commits should have meaningful Conventional Commit messages.

Examples:

```text
feat: add project report filter
fix: prevent duplicate time intervals
refactor: simplify project permissions
docs: update installation instructions
test: cover offline synchronization
chore: update frontend dependencies
```

Keep commits focused and understandable independently of the pull request description.

Avoid placeholder history such as:

```text
fix
fix again
review fixes
wip
final fix
```

Prefer amending or reorganizing local commits before publishing them when doing so does not rewrite already shared and reviewed history.

### Optional local Git hooks

Install the project's [hk](https://hk.jdx.dev/) hooks through [mise](https://mise.jdx.dev/).

```bash
mise run setup-hooks
```

The `commit-msg` hook validates Conventional Commit messages. The `pre-commit`
hook checks staged files and can apply fixes to them. Both hooks are configured
in `hk.pkl`.

## Commit sign-off

Every contribution commit must include a Developer Certificate of Origin style sign-off.

Create signed-off commits with:

```bash
git commit -s
```

This adds a trailer similar to:

```text
Signed-off-by: Your Name <you@example.com>
```

By signing off a contribution, you certify that you have the right to submit it and to provide the rights required by the project and its Contributor License Agreement.

The sign-off must correspond to the contributor making the commit.

## Cryptographic commit signatures

All commits merged into `main` must also be cryptographically signed and verifiable by GitHub.

The DCO sign-off and cryptographic signature are separate requirements.

A sign-off:

```bash
git commit -s
```

adds the `Signed-off-by` declaration.

A cryptographic signature:

```bash
git commit -S
```

signs the Git commit object.

They can be used together:

```bash
git commit -S -s -m "fix: prevent duplicate time intervals"
```

Configure Git to sign commits with a GPG key associated with your GitHub account.

Submitted commits should appear as **Verified** on GitHub.

Do not rebase contributor commits as part of the merge process, because rebasing creates new commit objects and does not preserve the original cryptographic signatures.

## Contributor License Agreement

External contributions require acceptance of the Cattr Contributor License Agreement before they can be merged.

See [CLA.md](./CLA.md).

The CLA exists because Cattr may be distributed both under the project's public SSPL license and under separate commercial licensing terms.

The agreement ensures that the project owner has the rights required to use, modify, distribute, sublicense, and license contributed code as part of Cattr while defining the rights retained by the contributor.

The CLA and DCO serve different purposes:

- the CLA defines the rights granted to the project owner;
- the DCO sign-off confirms that the contributor has the right to make that grant;
- the cryptographic signature verifies the origin of the individual commit.

Contributors covered by a separate employment, contractor, or intellectual-property agreement with the project owner may be governed by that agreement instead.

### Accepting the CLA

In a public pull request, accept the CLA by commenting `/cla-sign <version>` as requested by the Cattr CLA Bot.

Some contributions never go through a public pull request, for example a security fix prepared in a temporary private fork of a security advisory. For these, the Company designates a second mechanism under sections 1.3 and 2 of the CLA: an acceptance trailer in a commit that you author and sign.

```text
Cattr-CLA: 1 sha256:<digest of CLA.md>
```

The version and the digest must be those of the CLA in effect when the release containing the commit is built, which is normally the version in effect when the contribution is merged. The digest is the SHA-256 of [CLA.md](./CLA.md), as shown in the CLA check comment of any pull request, or computed with `sha256sum CLA.md`.

The trailer counts as your acceptance only when the commit proves that it is yours:

- you are the primary author of the commit;
- the commit is signed, and GitHub shows the signature as verified. Any signature type that GitHub verifies counts (GPG, SSH or S/MIME);
- the signature was made by your own GitHub account, not by someone else and not by GitHub itself;
- the trailer is in the last paragraph of the commit message, with the exact format above.

A commit that is rebased, amended or applied by someone else is signed by that person, so its trailer no longer counts. Co-authors accept with `/cla-sign` or with a trailer in a commit they authored and signed themselves.

The commit stays in the project history, which serves as the record of your acceptance. Before a release is built, the release workflow verifies that every contributor of the commits since the previous release has accepted the CLA, in the registry or with such a trailer. A release is not built while that is not the case.

## AI-assisted contributions

AI-assisted development is allowed.

There are no separate restrictions on the use of coding assistants, language models, code completion tools, or similar systems.

The contributor remains fully responsible for all submitted code.

In particular, the contributor must:

- understand every submitted change;
- be able to explain and maintain it;
- verify its correctness;
- verify its security implications;
- ensure appropriate test coverage;
- ensure that the submitted code can legally be contributed;
- ensure that generated or suggested code does not introduce incompatible licensing obligations.

The use of an AI tool does not transfer responsibility from the contributor to the tool or its provider.

## Backwards compatibility

Cattr is an existing application with deployed installations and external clients.

Contributions should therefore preserve compatibility by default.

Take particular care when changing:

- database schemas and migrations;
- public API behavior;
- API response formats;
- configuration variables;
- authentication flows;
- module interfaces;
- stored data;
- desktop-client integration;
- container behavior.

Breaking changes may be accepted, but they should first be discussed through an Issue or Discussion and should include a clear migration path where practical.

## Repository overview

The repository contains both the server-side application and the web frontend.

| Path                      | Purpose                                                |
| ------------------------- | ------------------------------------------------------ |
| `app/`                    | Laravel application code                               |
| `bootstrap/app.php`       | Application setup: routing, middleware, and exceptions |
| `bootstrap/providers.php` | Service providers registered for the application       |
| `config/`                 | Application configuration                              |
| `database/`               | Migrations, seeders, and factories                     |
| `routes/`                 | API, web, and operational routes                       |
| `routes/console.php`      | Artisan commands and scheduled tasks                   |
| `resources/frontend/`     | Vue frontend application                               |
| `modules/`                | Backend modules                                        |
| `tests/`                  | PHP, JavaScript, and browser tests                     |
| `runtime/`                | Runtime configuration for Caddy, PHP, and cron         |
| `init/`                   | Container entrypoint and Pebble service configuration  |
| `build/Containerfile`     | Frontend, backend, and production image build stages   |
| `mise.toml`, `mise.lock`  | Development tools, tasks, and locked tool versions     |
| `mise.container.toml`     | Additional tools packaged into the runtime image       |
| `.github/workflows/`      | GitHub Actions workflows                               |
| `deployments/`            | Compose configuration and Helm chart                   |

The production application is distributed as a single container containing the backend, compiled frontend, Caddy, Laravel Octane, queue worker, Laravel Reverb, and scheduled jobs.

The build stages use a Debian-based mise image. The final image uses Alpine
with PHP 8.5, Caddy, Pebble, and supercronic.

## Development requirements

Use mise to install the pinned PHP, Node.js, pnpm, and linting tools declared in
[`mise.toml`](./mise.toml) and [`mise.lock`](./mise.lock). The project requires
mise 2026.12.6 or newer, Composer 2.x, and a MySQL-compatible database. CI tests
against MySQL 8.4.

If you supply your own PHP installation, it must provide the extensions required
by `composer.json`, including GD, Intl, JSON, OpenSSL, PDO, and ZIP, plus the
PDO MySQL driver.

## Getting started

Clone the repository:

```bash
git clone https://github.com/cattr-app/server-application.git
cd server-application
```

Create your local environment file:

```bash
cp .env.example .env
```

Install the project's locked tool versions. The commands below assume mise is
active in your shell. You can also use `mise exec -- <command>` for individual
commands.

```bash
mise trust
mise install --locked
```

Install dependencies and generate the application key.

```bash
composer install
pnpm install --frozen-lockfile
mise run bootstrap:key
```

## Database setup

Configure the database connection in `.env`. Set `APP_URL=http://127.0.0.1:8000`
when using the local development server at its default address.

A typical local MySQL configuration is:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=cattr
DB_USERNAME=cattr
DB_PASSWORD=password
```

Create the database before applying migrations.

Initialize the schema and required application data:

```bash
mise run bootstrap:db
```

The initial seeder is required for a working Cattr installation.

Create the storage symlink:

```bash
php artisan storage:link
```

Create an administrator account:

```bash
php artisan cattr:make:admin
```

Administrator defaults can be configured through:

```dotenv
APP_ADMIN_EMAIL=admin@cattr.app
APP_ADMIN_PASSWORD=password
APP_ADMIN_NAME=Admin
```

The built-in defaults are intended only for local development.

Do not use default credentials on a publicly accessible installation.

## Running locally

Start the backend:

```bash
php artisan serve
```

Start the frontend watcher in another terminal:

```bash
pnpm watch
```

The application is available by default at:

```text
http://127.0.0.1:8000
```

Some functionality requires additional processes.

Start the queue worker:

```bash
php artisan queue:work --queue=default,thumbnails
```

The `thumbnails` queue holds the jobs of `cattr:screenshots:thumbnails` (missing thumbnail repair); it is listed
after `default`, so a large backlog never delays other jobs.

Start the realtime server:

```bash
php artisan reverb:start
```

When working on scheduled jobs:

```bash
php artisan schedule:work
```

The local development server does not reproduce the complete production runtime.

Production uses Caddy on port 8080 and Laravel Octane with Swoole. Pebble supervises
Caddy, Octane, Reverb, the queue worker, and scheduled jobs in the rootless runtime.

## Frontend development

The frontend lives under:

```text
resources/frontend/
```

Build once in development mode:

```bash
pnpm dev
```

Watch source files:

```bash
pnpm watch
```

Create a production frontend build:

```bash
pnpm prod
```

Run the same lint and formatting checks used by the frontend job in CI.

```bash
hk check --all
```

Use `hk check --all --step eslint` to run ESLint on Vue files under
`resources/frontend/`. For a check or auto-fix scoped to files you changed,
pass their paths to `hk check` or `hk fix`.

The frontend currently uses Vue 2.7, Vue Router 3, Vuex 3, Laravel Mix, and Webpack 5.

Generated frontend output should not be committed.

## Backend development

The backend is a Laravel 13 application running on PHP 8.5.

Available Artisan commands can be inspected with:

```bash
php artisan
```

Generate Laravel IDE helpers:

```bash
mise run bootstrap:helpers
```

Keep generated IDE helper files out of contributions.

When modifying the database schema, create a new migration instead of modifying migrations that may already have shipped.

When changing API behavior, check whether the corresponding API documentation also needs to be updated.

## Tests

Backend tests live under:

```text
tests/Unit/
tests/Feature/
```

`mockery/mockery` is kept in `require-dev` even though the suite does not call it
directly: Laravel's console test helper `$this->artisan()` (`PendingCommand`) needs it
for output expectations, and `$this->mock()` / `$this->partialMock()` / `$this->spy()`
helpers depend on it as well.

Create a testing environment from the example if you are setting it up for the
first time.

```bash
cp .env.testing.example .env.testing
```

Create a separate testing database, then configure its connection in
`.env.testing`. The example uses the database name below.

```dotenv
DB_DATABASE=cattr_tests
```

For the PHP test commands below, use a shell that has not exported the
development application's `.env` variables. Mise activation can export them,
and exported values take precedence over `.env.testing` in Laravel. The
`--no-env` flag keeps mise from loading the development environment while
selecting the project's PHP.

Generate a key and initialize the testing database.

```bash
mise --no-env exec -- php artisan key:generate --env=testing
mise --no-env exec -- php artisan migrate --env=testing
mise --no-env exec -- php artisan db:seed --env=testing --class=InitialSeeder
```

Run all backend tests:

```bash
mise --no-env exec -- vendor/bin/phpunit
```

Run unit tests:

```bash
mise --no-env exec -- vendor/bin/phpunit --testsuite Unit
```

Run feature tests:

```bash
mise --no-env exec -- vendor/bin/phpunit --testsuite Feature
```

Local coverage requires PCOV or Xdebug with coverage mode enabled. CI generates
advisory coverage reports in a separate job using PCOV.

Run the JavaScript tests in `tests/js/` with `pnpm test`. For Playwright smoke,
journey, and visual tests, use the matching Playwright container and seeded
application described in the [browser test guide](./tests/e2e/README.md).

### Test types

Most application logic lives in controllers, policies, Eloquent queries and observers, so feature tests are the default. Unit tests are used narrowly.

Some existing tests in the `Unit` suite use the Laravel test case and need
the testing database. Use the table below to choose a suite for new tests.

| Type                    | What it covers                                                                                                                                                  | How to recognise it                                                                  |
| ----------------------- | --------------------------------------------------------------------------------------------------------------------------------------------------------------- | ------------------------------------------------------------------------------------ |
| Feature, HTTP (default) | everything that goes through a route: authorization and policies, FormRequest validation, filters, response shape, database changes, dispatched events and jobs | the test calls an endpoint                                                           |
| Feature, no HTTP        | artisan commands, seeders, queued jobs, listeners, observers                                                                                                    | needs the database or the application container, but there is no route               |
| Unit                    | pure logic without the database: enums and their rules, duration and timezone calculations in reports, module flag parsing, helpers                             | extends `PHPUnit\Framework\TestCase`, touches neither the database nor the container |

Rule of thumb: if a test needs the database or the application container, it is a feature test. If the logic can be checked by passing input and comparing the output, it is a unit test.

Unit tests are worth it where logic has many input combinations that would be slow to cover through HTTP; a table-driven unit test covers them in milliseconds. Example: `ScreenshotsState` with global overrides, the viewer's role and the lock flag.

Do not:

- mock Eloquent or repositories to test a controller "in isolation": such tests check how the code calls the ORM, not what it does;
- chase a coverage percentage with unit tests: endpoint coverage matters more.

Every backend bug fix comes with a test of the matching type that reproduces the bug.

### Endpoint coverage

`tests/Feature/Routes/GetRoutesSmokeTest.php` calls every registered `GET` route as an admin on seeded data and fails if any of them returns a 5xx. A new `GET` route with a path parameter needs a seeded value in the test; a route that cannot be called this way goes to the test's exclusion list with a reason.

The smoke test only catches crashes. To list the routes that no feature test calls, run:

```bash
mise --no-env run route-coverage
```

It runs the Feature suite with `ROUTE_COVERAGE_LOG` set, so that `tests/TestCase.php` records every matched route, and prints the remaining routes as a Markdown checklist. The smoke test does not count as coverage. Pass `--log=<file>` to report from the log of an earlier run.

Before submitting a contribution, run the tests and validation relevant to the changed code.

## Code style

Follow the style of the surrounding code.

Basic editor settings are defined in `.editorconfig`.

The hk configuration runs ESLint for Vue files, Oxlint for JavaScript and
TypeScript, and Oxfmt for formatting. See [`eslint.config.js`](./eslint.config.js),
[`.oxlintrc.json`](./.oxlintrc.json), and [`.oxfmtrc.json`](./.oxfmtrc.json).

PHP code should follow the existing project style. Run `vendor/bin/phpcs -n`
to check for errors using [`phpcs.xml`](./phpcs.xml).

Avoid unrelated formatting changes in functional pull requests.

## Dependencies

PHP dependencies are managed with Composer.

Commit changes to `composer.lock` together with dependency changes.

For example:

```bash
composer require vendor/package
```

Frontend dependencies are managed with pnpm.

Commit changes to `pnpm-lock.yaml` together with dependency changes.

For example:

```bash
pnpm add package
```

For development-only dependencies:

```bash
pnpm add -D package
```

Do not manually edit lockfiles.

Frontend dependency installation must remain reproducible with:

```bash
pnpm install --frozen-lockfile
```

The frontend workspace layout is defined in `pnpm-workspace.yaml`. Update it when adding or moving workspace packages.

Do not rely on transitive dependencies being available at the project root. If Cattr imports a package directly, declare that package as a direct dependency or development dependency as appropriate.

New production dependencies should be justified in the pull request description.

Consider:

- why the dependency is needed;
- whether existing project dependencies can already solve the problem;
- maintenance status;
- security history;
- transitive dependency cost;
- licensing compatibility.

Routine dependency upgrades should normally be submitted separately from unrelated feature or bug-fix work.

## Module system

Cattr always initializes built-in frontend modules. External frontend and backend modules
are bundled or installed with the application, but **disabled by default**.

Enable each external module independently with an explicit environment variable:

```text
MODULE_FRONTEND_AMAZING_CAT_REDMINE_INTEGRATION_ENABLED=true
MODULE_BACKEND_CATTR_REDMINE_INTEGRATION_ENABLED=true
MODULE_FRONTEND_AMAZING_CAT_GITLAB_INTEGRATION_ENABLED=true
MODULE_BACKEND_CATTR_GITLAB_INTEGRATION_ENABLED=true
MODULE_FRONTEND_AMAZING_CAT_DEMO_MODULE_ENABLED=true
MODULE_BACKEND_CATTR_DEMO_ENABLED=true
```

Only the exact lowercase string `true` enables an external module. Missing variables,
`false`, `1`, and other values disable it. Backend and frontend activation flags
are resolved by Laravel's `artisan config:cache` into `bootstrap/cache/config.php`
when the container starts. A changed container environment takes effect after the
container is recreated; no image rebuild is needed. Set backend flags
consistently for the application, queue, scheduler, and migration roles.

The flag name is the module identifier converted to upper snake case with the rules in
[docs/dev/module-activation-flags.md](docs/dev/module-activation-flags.md): `CattrRedmineIntegration`
(backend `module.json` name) becomes `MODULE_BACKEND_CATTR_REDMINE_INTEGRATION_ENABLED`,
`AmazingCat_RedmineIntegration` (frontend `ModuleConfig.moduleName`) becomes
`MODULE_FRONTEND_AMAZING_CAT_REDMINE_INTEGRATION_ENABLED`. The same algorithm is implemented in
`App\Services\ModuleActivatorService::flagName()` and `resources/frontend/core/utils/moduleFlagName.js`
and both are tested against `tests/fixtures/module-flag-names.json`. Frontend and backend modules
are installed and enabled independently and do not depend on one another's flags.

Backend module discovery still reads `module.json` for names and providers. Its `active` field
does **not** control activation, and `modules*.json` files are not consulted. Artisan
`module:enable` / `module:disable` refuse to run; `module:delete` and the activator reset only log
a warning that nothing changed. The legacy `modules` database table has been dropped.

External frontend package registration is build-time configuration in
`resources/frontend/etc/modules.config.json` (with the existing optional overlays). For example:

```json
{
  "AmazingCat_RedmineIntegration": {
    "type": "package",
    "ref": "@amazingcat/cattr-redmine-integration"
  }
}
```

The key of each entry must equal the package's `ModuleConfig.moduleName`: the frontend derives the
flag name from that key before the chunk is downloaded.

These files **only determine what gets bundled**, not what gets enabled. Package modules are
emitted as separate webpack chunks and are imported lazily only when their runtime flag is
`true`, so disabled modules do not ship in the main bundle. An optional module must already
be installed when building the image; adding an env flag cannot install missing code. Local
frontend modules are discovered in `resources/frontend/vendor_modules/<vendor>/<module>/module.init.js`;
`ModuleConfig.enabled` has no effect on activation. Internal frontend modules always initialize.

### Installing backend modules

Backend modules are ordinary Composer packages of type `laravel-module`; `nwidart/laravel-modules`
discovers `module.json` both in `modules/` and in `vendor/*/*`. The Composer merge plugin is no
longer used, so a directory dropped into `modules/` does not get its dependencies or autoload
installed; install modules through Composer instead:

```bash
# published package
composer require cattr/redmine_integration-module

# local checkout, symlinked for development (any path outside the repository works)
composer config repositories.redmine path ../redmine-integration
composer require cattr/redmine_integration-module:@dev
```

The path repository is a local setting; do not commit it. Then set
`MODULE_BACKEND_<FLAG_NAME>_ENABLED=true` in `.env`, run `php artisan migrate` for the module
migrations and restart Octane. `php artisan module:list` shows what was discovered and whether
the flag enabled it.

### Installing frontend modules

Frontend modules are npm packages. Add the package (or link a local checkout) and register it in
`modules.config.json` (or a local overlay):

```bash
pnpm add @amazingcat/cattr-redmine-integration
# or, for a local checkout
pnpm link ../redmine-integration/frontend
```

Then set `MODULE_FRONTEND_<FLAG_NAME>_ENABLED=true` and rebuild the assets (`pnpm prod` or
`pnpm watch`).

### Building an image with modules

The published `ghcr.io/cattr-app/server` image bundles the modules declared in
`composer.json`, `package.json`, and `resources/frontend/etc/modules.config.json`.
To include your own modules, start from a checkout of the Cattr release you
deploy and update the build inputs.

- Add backend packages to `composer.json` and `composer.lock` with `composer require`.
- Add frontend packages to `package.json` and `pnpm-lock.yaml` with `pnpm add`,
  then register them in `resources/frontend/etc/modules.config.json`. Use the
  package's `ModuleConfig.moduleName` as its key.

The backend stage runs Composer and generates an optimized autoloader. The
frontend stage installs from the frozen pnpm lockfile and bundles registered
external frontend modules as separate lazy chunks. Build with
`build/Containerfile` once the manifests and lockfiles include your modules.

```bash
podman build -f build/Containerfile -t cattr-server-modules .
```

Then enable the modules in the container environment (for every role that runs the backend:
application, queue, scheduler and migration) and recreate the containers:

```text
MODULE_BACKEND_<FLAG_NAME>_ENABLED=true
MODULE_FRONTEND_<FLAG_NAME>_ENABLED=true
```

Module migrations run with the regular `migrate` role or start-up migration. To check the result:

```bash
podman run --rm --env-file .env cattr-server-modules exec php artisan module:list
```

The module must be listed as enabled; in the browser, its frontend chunk is requested after login
when its frontend flag is `true`.

## Container architecture

The [Containerfile](./build/Containerfile) starts from a Debian-based mise image
and uses separate stages for frontend assets, backend dependencies, and runtime
tools.
It assembles the production image on Alpine using the static PHP binary and
the Caddy, Pebble, and supercronic executables. The latter three are pinned in
`mise.container.toml` and `mise.container.lock`.

Build the application image locally with Podman on Linux `amd64`.

```bash
podman build -f build/Containerfile -t cattr-server .
```

The final image runs as UID/GID `10000` and uses `/opt/cattr/app` as its working
directory. Laravel writes to `/opt/cattr/app/storage` and
`/opt/cattr/app/bootstrap/cache`. The image exposes Caddy on `8080`, Reverb on
`8081`, and Octane on `8090`.

## Runtime services

The production container uses Pebble to manage its services and initialization steps.

The runtime includes:

```text
Caddy
Laravel Octane
Laravel Queue
Laravel Reverb
supercronic
```

The default `all` role also prepares application state, applies migrations and
the initial seeder, and creates the administrator account when required. Split
deployments can use roles such as `web`, `queue`, `scheduler`, `migrate`, and
`provision`.

Test changes to `runtime/`, `init/`, `build/Containerfile`, or runtime tool pins
with a production-style container build.

Operational endpoints include:

```text
GET /actuator/health/liveness
GET /actuator/health/readiness
GET /actuator/prometheus
```

## Release pipeline

[`release.yml`](./.github/workflows/release.yml) validates tags matching `v*`
and builds the server image with Buildah. The release and container CI
workflows share the [image build action](./.github/actions/build-image/action.yml)
and its GHCR layer cache. Releases publish `ghcr.io/cattr-app/server` and
attach a build provenance attestation.

The image tag is the version without the leading `v`. Prereleases such as
`v4.1.0-rc.1` get an exact-version tag. The highest stable release also gets
`latest`. Invalid tags, including versions with SemVer build metadata
(`+...`), fail validation before the image build. The
[Release checks workflow](./.github/workflows/release-check.yml) tests the tag
classifier and verifies that CI and releases use the same build action.

Helm releases use separate `helm/v*` tags. The
[Helm release workflow](./.github/workflows/helm-release.yml) validates the chart
and its referenced server image before publishing to
`oci://ghcr.io/cattr-app/helm/server`.

## Docker Compose

`deployments/compose.yml` is a standalone local container setup. It builds the
application image from `build/Containerfile`, starts Percona Server for
MySQL, and waits for the database health check before starting Cattr.
It does not require a pre-created external network.

Create `.env` in the repository root from the example if needed. If you reuse a native development
configuration, set `DB_HOST=db` and use the database credentials declared in
`deployments/compose.yml`. Build and start the stack from the repository root.

The default Compose project name is `cattr`. To reuse a stack created under a
different project name, pass `-p <previous-project-name>` to each command.

```bash
podman-compose -f deployments/compose.yml up -d --build
```

The application is available on `http://127.0.0.1:8080`. The database is
published on port `3306` for local tooling. The Compose service mounts the
named volume `backend_storage` at `/opt/cattr/app/storage`; the database uses
the separate `database` volume.

Useful commands:

```bash
podman-compose -f deployments/compose.yml logs -f app
podman-compose -f deployments/compose.yml ps
podman-compose -f deployments/compose.yml down
```

`down` preserves named volumes. Add `-v` to `down` only when a clean
database and empty Laravel storage volume are intentionally required.

The container runs as UID/GID `10000`. Its entrypoint creates the writable
Laravel directories under `/opt/cattr/app/storage`, including logs, framework
cache/sessions/views, screenshots, and module/public data.

## Documentation

When changing developer workflows, update this file.

When changing product behavior, configuration, installation, or public APIs, update the corresponding project documentation.

Relevant resources:

- [Cattr Documentation](https://docs.cattr.app)
- [API Documentation](https://cattr-app.github.io/server-application/api/)

Keep the root `README.md` focused primarily on Cattr as a product.

Detailed development, build, and contribution instructions belong here.

## License

Cattr Server is distributed under the [Server Side Public License 1.0](./LICENSE).

External contributions are additionally subject to the [Cattr Contributor License Agreement](./CLA.md).
