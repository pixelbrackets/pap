# PAP

![Logo](./docs/icon.png)

**P**HP **A**pp **P**ublication

[![Version](https://img.shields.io/packagist/v/pixelbrackets/pap.svg?style=flat-square)](https://packagist.org/packages/pixelbrackets/pap/)
[![Build Status](https://img.shields.io/gitlab/pipeline/pixelbrackets/pap?style=flat-square)](https://gitlab.com/pixelbrackets/pap/pipelines)
[![Made With](https://img.shields.io/badge/made_with-php-blue?style=flat-square)](https://gitlab.com/pixelbrackets/pap#requirements)
[![License](https://img.shields.io/badge/license-gpl--2.0--or--later-blue.svg?style=flat-square)](https://spdx.org/licenses/GPL-2.0-or-later.html)
[![Contribution](https://img.shields.io/badge/contributions_welcome-%F0%9F%94%B0-brightgreen.svg?labelColor=brightgreen&style=flat-square)](https://gitlab.com/pixelbrackets/pap/-/blob/master/CONTRIBUTING.md)

Toolchain to publish a PHP App. One YAML file. One command set. Any project.

**⚡ Same commands in every project** - Learn once, use everywhere.
No need to memorize different deployment steps for each project.

**📝 One YAML file** - All deployment configuration in one place.
No scattered scripts, no complex build tools.

**🚀 15 minute setup** - Add PAP to any project in minutes.
No coupling with your app code, works as standalone build directory.

**👥 Team and CI-friendly** - New teammates and CI robots can deploy
without understanding the internals. Just one command: `pap publish`.

![Screenshot](./docs/screenshot.png)

## Quickstart

**Use PAP** - The project is configured already, you want to publish it:

```bash
cd build/                     # change to the directory where PAP is configured, eg. build/
composer install              # fetch PAP
./vendor/bin/pap publish live # run lint + test + deploy + verify tasks on live stage
```

**Add PAP** - You want to set up PAP for a project:

```bash
composer create-project pixelbrackets/pap-skeleton build # create build directory with PAP
cd build/                                                # change to the directory where PAP is configured
./vendor/bin/pap init                                    # edit the pap.yml or generate it interactively
./vendor/bin/pap publish live                            # run lint + test + deploy + verify tasks on live stage
```

## What it does

- Build Assets - Minify & concat CSS, JavaScript, SVG assets
- Build App - Prepare expected directory structures & fetch packages
- Lint - Identify errors before the app is running
- Unit Test - Run unit tests against local code
- Deploy - Sync files to configurable target stages (local, test, live, …)
- Verify - Do a smoke test to verify that the app is still working
- Test - Run integration tests against deployed app

## Design Principles

**KISS approach** - Not made for every condition, but easy to use and integrate

- Fixed set of task commands (but you can run custom scripts within them)
- YAML configuration with local overrides support
- Works as standalone build directory (no coupling with app code)
- CI/CD friendly - same commands work for humans and robots
- Minimal requirements: Git, PHP, Composer, rsync, SSH
- Multiple deployment stages (local, test, live, …)
- Monorepo support
- No rollback (use Git to revert changes)
- No provisioning (deploy only)

When to use alternatives: Need custom task workflows, atomic releases, advanced rollback strategies,
or server provisioning? Tools like [Deployer](https://deployer.org/), [Capistrano](https://capistranorb.com/),
or [Ansible](https://www.ansible.com/) offer more features. PAPs sweet spot is that it is *deliberately* simple -
perfect for small to medium projects where complexity isn't worth the overhead.

## Requirements

- cURL, SSH & rsync
- Git
- PHP
- Composer
- SSH-Account on target stage(s) with read & write access,
  and right to run cURL, rsync and PHP

## Source

https://gitlab.com/pixelbrackets/pap/

Mirror https://github.com/pixelbrackets/pap/ (Issues & Pull Requests mirrored to GitLab)

## Documentation

https://pixelbrackets.gitlab.io/pap/

For LLMs and AI agents: llms.txt ([web](https://pixelbrackets.gitlab.io/pap/llms.txt) / [local](./llms.txt))

## Usage

This section gives a brief overview of available commands and common tasks,
when PAP is already set up for a project. For new projects, see [Installation](#installation).

### Preparations

If the project already uses PAP, then all you need to do on your machine is fetching PAP using Composer,
no additional steps required.

```bash
# cd <path where pap is configured eg. build/>
composer install
./vendor/bin/pap list
```

### Common Tasks

**Quick Tips:**
- Run `./vendor/bin/pap` to see all available tasks
- Add `--help` to each task command to see all available options
- Add `--simulate` to each task command to trigger a dry run first
  - User defined scripts and remote commands are not executed in this mode
  - Sync runs a rsync dry run and lists all files which _would_ change on the stage
- Add `--no-interaction` to run tasks in scripts, all questions are answered with their default value
- Most tasks have a stage as target, passed as argument (eg. `deploy live`) or with `--stage <stagename>`
  - If no stage name is passed, the name "local" is used as default - use this for development on your local machine

Some common tasks are:

**Publish to live stage (full chain - lint, test, deploy, verify):**
```bash
./vendor/bin/pap publish live
```

**Deploy to live stage (without lint and tests):**
```bash
./vendor/bin/pap deploy live
```

**Deploy to local stage (default, for development):**
```bash
./vendor/bin/pap deploy
```

**Sync files without building assets:**
```bash
./vendor/bin/pap sync
```

**Watch and auto-sync on file changes:**
```bash
./vendor/bin/pap watch              # Defaults to local stage
./vendor/bin/pap watch live         # Watch and sync to live stage
```

**Lint files:**
```bash
./vendor/bin/pap lint
```

**SSH:**
```bash
./vendor/bin/pap ssh test                    # Open interactive shell on test stage
./vendor/bin/pap ssh:exec test "php -v"      # Execute single command
```

**Examine:**
```bash
./vendor/bin/pap view live # Opens the live stage URL in default browser
```

**Verify:**
```bash
./vendor/bin/pap show stages # Show all configured stages and their details
./vendor/bin/pap show json # Print the merged configuration as JSON
./vendor/bin/pap validate # Check the configuration files for errors
```

### Commands

**Task Hierarchy** - Understanding the full publication stack:

```
publish (Complete release workflow)
├── lint (Validate code syntax)
├── test:unit (Run unit tests against local code)
├── deploy (Full deployment)
│   ├── build (Prepare application)
│   │   ├── buildassets (Process CSS/JS/images)
│   │   └── buildapp (Prepare directory structure and install composer dependencies locally)
│   ├── sync (Transfer files via rsync)
│   └── composer:install (Install remaining dependencies and trigger post-install commands on target stage)
├── test:smoke (Quick HTTP check)
└── test:integration (Run integration tests against deployed app)

Common standalone tasks:
├── init (Generate configuration interactively)
├── show stages (Get a list of all configured stages)
├── sync (Quick file synchronisation without rebuilding)
├── watch (Auto-sync on file changes)
├── lint:fix (Auto-fix code style issues)
├── ssh:connect (SSH into stage)
├── ssh:exec (Execute command on stage)
└── view (Open stage URL in browser)
```

**All Available Commands:**

<!-- Generate using `./bin/pap list` and sort alphabetically -->

```
build             Alias to run »buildassets« and »buildapp«
buildapp          Build PHP structure for desired target stage (move files, fetch dependencies)
buildassets       Build HTML assets (convert, concat, minify…)
composer:command  Execute Composer command in working directory on target stage
composer:install  Install packages with Composer
deploy            Run full deployment stack (build, sync, composer command)
help              Display help for a command
init              Generate configuration interactively
lint              Alias to run »lint:check«
lint:check        Lint files (Check only)
lint:fix          Lint files (Fix)
list              List commands
publish           Run full publication stack (lint, test:unit, deploy, test:smoke, test:integration)
show              Pretty print configuration for debugging
ssh               Alias to run »ssh:connect«
ssh:connect       Open SSH connection to target stage
ssh:exec          Execute command in working directory on target stage via SSH
sync              Synchronize files to target stage
test              Alias to run »test:integration«
test:integration  Run integration tests against target stage
test:smoke        Run a build verification test against target stage
test:unit         Run unit tests against local code
validate          Validate the configuration files
view              Open the public URL of target stage in the browser
watch             Sync changed files automatically to target stage
```

## Installation

Install PAP on your machine or in your CI environment, and configure it to suit your projects needs.

**📚 Prefer a guided tour?** Instead of the quick steps below, follow the
[step-by-step walkthrough tutorial](./docs/walkthrough.md). It explains each step in detail,
from setting up PAP to publishing your PHP webapp or website (~15 minutes).

### New Projects

The recommend way to add PAP to a new project is to use the provided
[skeleton package](https://github.com/pixelbrackets/pap-skeleton).
This creates a `build/` directory with all required configuration files and the PAP executable in one command.
This keeps the build configuration apart from your project code.

```bash
composer create-project pixelbrackets/pap-skeleton build
cd build
./vendor/bin/pap list
```

Now edit the shipped example `pap.yml` to configure your deployment stages,
or run `./vendor/bin/pap init` to replace it with a configuration generated interactively.

Alternatively, add PAP to an existing directory and use the built-in init wizard
to generate configuration files interactively:

```bash
composer require pixelbrackets/pap
./vendor/bin/pap init
```

The wizard asks for stage name, SSH credentials, sync paths and more,
then generates the according `pap.yml` file.

### Configuration

PAP is configured with YAML files:

- **`pap.yml`** - Mandatory, shared settings and stages (committed to Git)
- **`pap.local.yml`** - Optional, local overrides (add to `.gitignore`)

The skeleton package provides these files as templates. Just edit `pap.yml` to configure:
- Deployment stages (local, test, live)
- Sync paths (which files to deploy)
- Build tasks (assets, dependencies)
- Lint and test commands

All configuration paths are relative to your Git repository root, so you can place the configuration
in any subdirectory (typically `build/`) and are still good to go.

- 📝 [Reference: All available configuration options](./docs/configuration.md)
- 📖 [Walkthrough: Publish your first app](./docs/walkthrough.md) - Complete beginner guide with example app (15 min)

### Global Installation (Advanced)

When you want to run PAP in multiple projects of your machine,
you can install it globally as a phar executable or self-contained binary.

Distribution repository: https://github.com/pixelbrackets/pap-dist/releases

**Binary** (Linux):

```bash
wget https://github.com/pixelbrackets/pap-dist/releases/latest/download/pap-linux-x64
sudo mv pap-linux-x64 /usr/local/bin/pap
sudo chmod +x /usr/local/bin/pap
pap list
```

The binary bundles a specific PHP version, so it works independent of your projects PHP version.
**Security Note:** The bundled PHP version may lag behind security updates. For production deployments
within public CI workflows, prefer the standard Composer installation to control PHP updates via system updates.

**PHAR** (all platforms):

```bash
wget https://github.com/pixelbrackets/pap-dist/releases/latest/download/pap.phar
php pap.phar list
```

### CI/CD Usage

**GitLab CI example:**

```yaml
deploy:
  stage: deploy
  image: composer:latest
  script:
    - cd build && composer install  # Installs PAP via Composer
    - vendor/bin/pap deploy live # Deploy app to live stage using the versioned configuration files
```

**GitHub Actions example:**

```yaml
- name: Install dependencies
  run: cd build && composer install

- name: Deploy
  run: cd build && vendor/bin/pap deploy live
```

## Updates

See [Upgrade Guide](./docs/upgrade-guide.md)

## License

GNU General Public License version 2 or later

The GNU General Public License can be found at https://www.gnu.org/copyleft/gpl.html.

## Author

Dan Kleine (<mail@pixelbrackets.de> / [@pixelbrackets](https://pixelbrackets.de))

## Changelog

See [CHANGELOG.md](./CHANGELOG.md)

## Contribution

This script is Open Source, so please use, share, patch, extend or fork it.

[Contributions](./CONTRIBUTING.md) are welcome!

## Feedback

Please send some [feedback](https://pixelbrackets.de/) and share how this
package has proven useful to you or how you may help to improve it.
