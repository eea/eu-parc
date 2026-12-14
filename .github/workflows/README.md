# GitHub Actions Workflows - Automated Sync

This repository uses automated workflow synchronization from our [central template repository](https://github.com/eaudeweb/drupal-workflows-template) to maintain consistent CI/CD practices across all projects.

It is based on https://github.com/AndreasAugustin/actions-template-sync for synchronization.

## How It Works

Workflows from this repository are automatically synchronized from the central template repository:
- **Sync Frequency**: Every Monday 5:00 AM UTC
- **Sync Method**: Automatic pull requests
- **Template Branch**: `main`

When the template repository is updated, a pull request will be automatically created in this repository with the latest workflow changes.

## Available Workflows

This template includes the following workflows:

- **tag-based PROD deployment** - deployments using tags
- **tag-based PROD deployment (multisite)** - deployments using tags
- **branch-based deployment** - automated deployment based on branch push
- **SQL Dump** - database backup workflows for test/prod
- **Database Sync** - database synchronization between environments
- **Cleanup Git Tags** - cleanup old Git tags and branches based on a specified date/count retention policy
- **Quality assurance** - code quality checks (PHPLint, PHPMD, PHPCS, PHPStan) on pull requests and pushes to `main`/`master`
- **Security updates (composer)** - daily `composer audit` of `composer.lock`; vulnerable packages are updated and a pull request is opened automatically
- **Playwright tests** - visual tests and accessibility checks (axe, Pa11y) on the TEST instance after each TEST deployment - opt-in, see [Playwright variables](#playwright-variables)
- **Refresh Playwright Visual Baselines** - captures the reference screenshots from PROD and publishes them to Nextcloud, after each PROD to TEST sync - opt-in

## Project Configuration

### Workflow Synchronization Setup

To enable automatic workflow synchronization, you need to configure one secret:

| Secret Name           | Description                                 | How to obtain                |
|-----------------------|---------------------------------------------|------------------------------|
| `TEMPLATE_SYNC_TOKEN` | Personal Access Token for syncing workflows | Ask someone from DevOps Team |

### Workflow Configuration

The workflows in this repository are standardized and use the following **GitHub secrets** and **variables** for project-specific configuration.

#### Required Secrets

Configure these in **Settings** → **Secrets and variables** → **Actions** → **Secrets**:

| Secret Name | Description | Example |
|-------------|-------------|---------|
| `PROD_SSH_USER` | SSH username for deployments | web |
| `PROD_SSH_HOST` | Host for production deployments | IP |
| `PROD_SSH_HOST_APP2` | Host for production deployments (app2) - if necessary | IP |
| `PROD_SSH_KEY` | SSH private key for production deployments | (private key content) |
| `STATUSCAKE_API_KEY` | api key for connection to StatusCake |  |
| `PROD_STATUSCAKE_ID` | id of the production website in StatusCake |  |
| `DISCORD_WEBHOOK` | Discord webhook URL for notifications |  |
| `NEXTCLOUD_USER` | Nextcloud username (for database upload/download to Eaudeweb Drive) |  |
| `NEXTCLOUD_APP_PASSWORD` | Nextcloud app password (for database upload/download to Eaudeweb Drive) |  |

#### Required Variables

Configure these in **Settings** → **Secrets and variables** → **Actions** → **Variables**:

| Variable Name | Description | Example |
|----------------------------|--------------------------------------------------------------------------------------------------------|----------------------|
| `PROD_URL`                 | Production website URL                                                                                 | https://example.org  |
| `PROD_PHP_VERSION`         | PHP version to be used on the production server                                                        | `8.3` |
| `PROD_PROJECT_DIR`         | Disk path to the website symlink on the production server                                              | `/var/www/html/example.org` |
| `PROD_ARTIFACTS_DIR`       | Disk path to the artifacts directory (where actual release artifacts) on the production server         | /var/www/artifacts/example.org |
| `PROD_SETTINGS_FILE `      | Disk path to the `settings.local.php` on the production server                                         | `/var/www/config/example.org/settings.local.php` |
| `PROD_PUBLIC_FILES_DIR`    | Disk path to ther public files directory on the production server                                      | `/var/www/config/example.org/files` |
| `PROD_ROBO_FILE`           | (Optional) Disk path to the `robo.yml` file on the production server                                   | `/var/www/config/example.org/robo.yml` |
| `PROD_LOCAL_SERVICES_FILE` | (Optional) Disk path to the local services file on the production server                               | `/var/www/config/example.org/services.local.yml` |
| `RETAIN_RELEASES`          | (Optional) Number of releases to retain on the production server                                       | 5 |
| `PROD_RUNNER`              | (Optional) Label of the runner used by the PROD jobs - see [Runners](#runners)                         | `drupal-runner-v2` |
| `ENABLE_NODEJS`            | (Optional) Flag to enable Node.js setup during workflow execution. When `true`, `actions/setup-node` is executed. |  `true`/`false` |
| `NODE_VERSION_FILE`        | (Optional) Disk path to the Node.js version (e.g. `.nvmrc`, `.node-version`)                                      | `.nvmrc` |
| `COMPILE_THEME_SCRIPT`     | (Optional) Disk path to the theme compilation script executed during the deployments - [see](https://github.com/eaudeweb/iucn.org/blob/main/.github/workflows/deploy-dev.yml#L31). If empty, the compile step is skipped. | `scripts/compile-theme.sh` |
| `TEST_ENABLE_MAINTENANCE_MODE` / `DEV_ENABLE_MAINTENANCE_MODE` | (Optional) Put the TEST/DEV instance in maintenance mode during the deployments. Defaults to `true`, set it to `false` to keep the instance online. For PROD, maintenance mode is chosen when the deployment is started. | `false` |

> **Important**: Same variables and secrets are needed for the test environment workflows, prefixed with `TEST_` instead of `PROD_`.

#### Quality assurance variables

The PHP version used for the checks is `PROD_PHP_VERSION`. The variables below are optional, configure them in **Settings** → **Secrets and variables** → **Actions** → **Variables** only when the default does not fit the project:

| Variable Name        | Description                                                                 | Default |
|----------------------|-----------------------------------------------------------------------------|---------|
| `QA_RUNNER`          | Runner label for the code quality job                                       | `ubuntu-latest` |
| `QA_PHPLINT`         | Run PHPLint                                                                 | `true` |
| `QA_PHPMD`           | Run PHP Mess Detector (uses `phpmd.xml` from the project root, if present)  | `true` |
| `QA_PHPCS`           | Run PHP Code Sniffer                                                        | `true` |
| `QA_PHPCS_STANDARDS` | PHPCS standards, or path to a ruleset file (e.g. `phpcs.xml`)               | `Drupal,DrupalPractice` |
| `QA_PHPSTAN`         | Run PHPStan (uses `phpstan.neon` from the project root, if present)         | `false` |
| `QA_PHPSTAN_LEVEL`   | PHPStan level (1..9)                                                        | `5` |

#### Security updates (composer)

The `sec-composer-update.yml` workflow runs daily at 05:30 UTC and hourly on Wednesday evening (Drupal security release window), or manually from the **Actions** tab. It:

1. runs `composer audit --locked`, which reads advisories from Packagist and `packages.drupal.org` (Drupal core and contrib security advisories);
2. updates only the vulnerable packages (`drupal/core*` together, because `drupal/core-recommended` pins core dependencies), using the `PROD_PHP_VERSION` PHP version (`/usr/bin/php<version>` on the runner, with `composer` and `jq` installed, as on `drupal-runner-v2`). Each update first tries `--minimal-changes`, then retries without it when the package is still vulnerable;
3. opens or refreshes a pull request from the `security/composer-update` branch against the default branch, listing the advisories, the version changes and the packages that still need a manual update (e.g. the fix exists only in a newer minor/major version than allowed by `composer.json`);
4. sends a Discord notification when the pull request is created or updated, or once a day while advisories remain unresolved.

The pull request is **never merged automatically**. Before merging, deploy it on the test instance, run `drush updb` and check that custom patches still apply.

No extra token is needed: the pull request is opened with `GITHUB_TOKEN`, which does not trigger `pull_request` workflows, so the workflow dispatches `qa-code.yml` and `sec-gitleaks.yml` (when present) on the pull request branch.

**Repository settings**: enable **Settings** → **Actions** → **General** → **Allow GitHub Actions to create and approve pull requests**, otherwise the workflow cannot open the pull request.

To disable it, use **Actions** → **Security updates (composer)** → **⋯** → **Disable workflow** (the state is kept across template syncs), or add it to `.template-sync-ignore`.

All settings are optional:

| Name | Type | Description | Default |
|------|------|-------------|---------|
| `SEC_UPDATE_RUNNER`      | Variable | Runner label | `drupal-runner-v2` |
| `SEC_UPDATE_REVIEWERS`   | Variable | Comma-separated GitHub usernames requested as reviewers | |
| `DISCORD_WEBHOOK`        | Secret   | Discord notifications (shared with the deployment workflows) | |

**Note**: `SEC_UPDATE_RUNNER=ubuntu-latest` works, but `ubuntu-latest` only has current PHP version (8.3). With a different PROD_PHP_VERSION, the step fails with a clear message, unless `config.platform.php` is set in `composer.json`.

#### Playwright variables

The Playwright workflows (`playwright.yml`, `playwright-visual-baseline.yml`) are synced to every project, but they only run when the `ENABLE_PLAYWRIGHT` variable is `true`. In the other projects their jobs are skipped.

They run:

- **Playwright tests** - after each successful `Deploy TEST instance`, or manually. The visual tests compare the TEST instance with the reference screenshots from Nextcloud. The accessibility checks run only when `playwright.a11y.config.ts` exists in the Playwright directory. The reports are uploaded to `<TEST_NEXTCLOUD_PATH>/playwright/`.
- **Refresh Playwright Visual Baselines** - after each successful `Sync PRODUCTION to TEST` or `Dump PROD SQL database`, or manually. The reference screenshots are captured from `PROD_URL` and published to Nextcloud.

The two workflows never run at the same time, so the baselines are not downloaded while they are being published.

Variables:

| Variable Name          | Description                                                                         | Default |
|------------------------|-------------------------------------------------------------------------------------|---------|
| `ENABLE_PLAYWRIGHT`    | Enable the Playwright workflows                                                     | `false` |
| `PLAYWRIGHT_RUNNER`    | Runner label for the Playwright jobs (needs Docker and permissions to install the browser dependencies) | `docker` |
| `PLAYWRIGHT_DIR`       | Directory of the Playwright project, relative to the repository root               | `playwright` |
| `PROD_URL`             | Website from which the reference screenshots are captured                           | |
| `TEST_URL`             | Website that is tested                                                              | |
| `NEXTCLOUD_BASE_URL`   | Nextcloud base URL                                                                  | |
| `PROD_NEXTCLOUD_PATH`  | Nextcloud path where the reference screenshots are published                        | |
| `TEST_NEXTCLOUD_PATH`  | Nextcloud path where the reports are uploaded (in the `playwright/` subdirectory)   | |

Secrets (besides `NEXTCLOUD_USER` and `NEXTCLOUD_APP_PASSWORD`):

| Secret Name                       | Description |
|-----------------------------------|-------------|
| `TEST_USERNAME` / `TEST_PASSWORD` | (Optional) Basic auth credentials of the TEST instance |
| `PROD_USERNAME` / `PROD_PASSWORD` | (Optional) Basic auth credentials of the PROD instance, usually only needed before the go-live |

The Playwright directory of the project must contain:

- `.nvmrc` and `package-lock.json`;
- `bin/baselines.sh`, which downloads (`pull`) or publishes (`push`) the reference screenshots, using the `NEXTCLOUD_*` environment variables;
- the npm scripts `reference` (captures the reference screenshots from `PROD_URL`), `a11y` (axe) and `pa11y`;
- a Playwright project named `test`, which writes its report in `playwright-report/`;
- (optional) `playwright.a11y.config.ts`, which writes its report in `playwright-report-a11y/` and `a11y-output/`.

The basic auth credentials are empty when the secrets are not set, so the Playwright config should only send them when they have a value.

#### Runners

There is no global runner variable: each environment and workflow family has its own variable. When a variable is not set, the default runner is used.

| Variable Name       | Used by                                                                                                   | Default |
|---------------------|-----------------------------------------------------------------------------------------------------------|---------|
| `PROD_RUNNER`       | `deploy-prod*.yml`, `sql-dump-prod.yml`, `config-info-prod.yml`, the PROD dump job of `sync-test.yml` / `sync-dev.yml` | `drupal-runner-v2` |
| `TEST_RUNNER`       | `deploy-test*.yml`, `sql-dump-test.yml`, the import and files jobs of `sync-test.yml`                    | `drupal-runner-v2` |
| `DEV_RUNNER`        | `deploy-dev*.yml`, `sql-dump-dev.yml`, the import and files jobs of `sync-dev.yml`                       | `drupal-runner-v2` |
| `QA_RUNNER`         | `qa-code.yml`                                                                                             | `ubuntu-latest` |
| `SEC_UPDATE_RUNNER` | `sec-composer-update.yml`                                                                                 | `drupal-runner-v2` |
| `PLAYWRIGHT_RUNNER` | `playwright.yml`, `playwright-visual-baseline.yml`                                                        | `docker` |

`template-sync.yml`, `cleanup-tags.yml` and `sec-gitleaks.yml` always run on `ubuntu-latest`.

## Customizing Workflow Synchronization

Some workflows are optional, if your don't have a test environment, don't create the test* deployment workflows. Create a `.template-sync-ignore` file in `.github/workflows/` to exclude specific workflows from being synced, for instance:

```bash
# Ignore test-related workflows (if no test environment exists)
.github/workflows/*test*.yml
.github/workflows/deploy-test.yml
# Ignore SQL dump and database sync workflows (if not needed)
.github/workflows/sql-dump.yml
.github/workflows/database-sync.yml
# Ignore multisite production deployment workflow (if not needed)
.github/workflows/deploy-prod-multisite.yml
```

## Handling updates

When workflows are updated in the template repository, a pull request is opened automatically with the changes, labeled with `template-sync`, `automated` and specific message.

> **Important**
>
> - Existing workflow files will **not** be deleted through the template sync pull request.
> - If a workflow file exists in your repository but its filename does not match any workflow file from the template, it will be ignored and will not be modified.

## Manually

If you need to sync workflows immediately (without waiting for the daily schedule), follow these steps to create the pull-request:

1. Go to **Actions** tab
2. Select **"Sync workflows from template"** workflow
3. Click **"Run workflow"** button
