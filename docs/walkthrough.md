# Walkthrough

**📚 Step-by-step tutorial for beginners**

The goal of this walkthrough is to publish a complete example app with PAP from scratch.

This tutorial is about setting up PAP for a project. To use PAP in a project
which is configured already, see [Use PAP](../README.md#usage) instead.

**What you'll learn:**
- Setting up deployment stages
- Configuring file synchronization
- Building and minifying assets
- Managing dependencies
- Running tests and smoke tests
- Complete publication workflow
- Publishing from a CI pipeline
- Some additional tips and tricks for development

**Prerequisites:** Git repository, SSH access to target server, basic command line knowledge

**Time:** ~15 minutes

## Example App

Our example contains some assets, has some dependencies to other packages,
and will be available on a test and live stage.

This is the fictional file structure:

```tree
.
├── .gitignore
├── composer.json
├── composer.lock
├── theme
│   ├── index.html
│   └── assets
│       ├── logo.png
│       ├── script.js
│       └── stylesheet.css
├── docs
│   └── installation-guide.md
├── README.md
├── src
│   └── App.php
├── tests
│   └── AppTest.php
├── web
│   └── index.php
└── vendor
```

## Installation

At the beginning we install PAP in the project repository. As a best practice
we don't add PAP as dependency to the app itself, but create a subfolder for
the whole publishing process instead.

```
composer create-project pixelbrackets/pap-skeleton build
```

The skeleton project provides all required files to run PAP. The file
`build/pap.yml` holds *all* needed settings.

Alternatively, you can install PAP and generate configuration files interactively:

```
mkdir build && cd build
composer init --name="yourvendor/yourproject-build"
composer require pixelbrackets/pap
./vendor/bin/pap init
```

The `init` wizard asks for stage name, SSH host, sync paths and more,
then generates the `pap.yml` and `pap.local.template.yml` for you.

## Commands

Before we start configuring PAP, here are some helpful tips for working with PAP commands:

- Run `./vendor/bin/pap` to see all available tasks
- Add `--help` to each task command, to see all available options
- Add `--simulate` to each task command to trigger a dry run first
  - User defined scripts and remote commands are not executed in this mode
  - Sync runs a rsync dry run and lists all files which _would_ change on the stage
- Most tasks have a stage as target, passed as argument (eg. `deploy live`) or with `--stage <stagename>`
- If no stage name is passed, the default stage is used — by default this is "local",
  but you can change it with `default-stage` in `pap.local.yml` (see [Configuration](configuration.md))
- Run `./vendor/bin/pap show` to see a pretty print of your configuration for debugging

## Stages

First we set up all target stages. Below the key `stages` we define one stage
called `test` and another one called `live`. Both stages run on the same host
`example.com`, but have different SSH users, working directories and domains.

The setup looks like this:

```yaml
stages:
  test:
    user: web173
    host: example.com
    origin: https://test.app.example.com/
    working-directory: /var/web173/app/www/
  live:
    user: web178
    host: example.com
    origin: https://app.example.com/
    working-directory: /var/web178/app/www/
```

When we run `./vendor/bin/pap show stages` we should get a list
of all configured stages now.

To test the connection we may use the `ssh:connect` task.
Run `./vendor/bin/pap ssh:connect test`. If everything is correct
it will connect to the target stage and switch into the working directory.

Throughout this walkthrough we'll use the `test` stage in our examples now.
You may replace it with `live` when you want to publish to the live stage
or omit the stage to use the default local stage.

If your dev environment serves the app directly from the Git checkout,
your local stage does not need `user`, `host` or `working-directory` —
when no `host` is configured, PAP skips file synchronization.
A minimal local stage looks like this:

```yaml
stages:
  local:
    origin: http://localhost:8000
```

## Synchronization

Now we set up the file synchronization. We don't need to sync documentation
files or tests, but everything else may be sent to the target stage.

We also want to sync the `vendor/` directory, because installing dependencies
on the target stage may be slow or not possible at all.

In PAP all paths start in the root directory of our Git repository. Regardless of
the location of the PAP configuration file.

So for our example app the sync paths may look like this:

```yaml
settings:
  sync-paths:
    - source: src/
      target: src/
    - source: web/
      target: web/
    - source: vendor/
      target: vendor/
    - source: composer.json
      target: composer.json
    - source: composer.lock
      target: composer.lock
```

You may wonder why the `source` and `target` paths have separate entries. The reason is that
in monorepos some teams split backend and frontend code in separate Git directories
like `src/php/` and `src/html/` and need to deploy them to different locations 
on the target stage (like `app/`, `public/`, …). In our simple example app the Git repository
structure matches the target stage structure, so source and target paths happen to be the same.

To test the synchronization we run the command
`./vendor/bin/pap sync test`. It will sync all files to the test stage.
On the next execution of the command only new and changed files will be synced.

We may run `./vendor/bin/pap view test` to open a browser and point to
the configured URL of the test stage, which is `https://test.app.example.com/`
in our case.

Right now the app dependencies and assets are still missing. Let's see how we
can build them in the next chapter.

## Assets

Our repository contains a prepared theme with assets we want to minify
and then move to the public web directory.

PAP has a task to do basic asset build operations. For our example app this
setup would be sufficient:

```yaml
settings:
  assets:
    mirror:
      # Note: /web/assets/ should be in the .gitignore file
      source: theme/assets/
      target: web/assets/
    minify-css:
      - source: theme/assets/stylesheet.css
        target: web/assets/stylesheet.css
    minify-js:
      - source: theme/assets/script.js
        target: web/assets/script.js
    # …see also »minify-img« and »concat«
```

Run `./vendor/bin/pap buildassets` to start the build process.

If these basic tasks are not sufficient, then you may run custom commands to
start npm, yarn, grunt, gulp or whatever frontend task runner you want to use.

```yaml
settings:
  assets:
    scripts:
      - npm ci
      - grunt build
```

The build command will then execute these scripts instead.

## Dependencies

Run `./vendor/bin/pap buildapp` to let Composer fetch all dependencies of your app locally.

## Deployment

The command `./vendor/bin/pap deploy test` combines all the above
commands. It will fetch dependencies, build assets, sync all files,
and run `composer install` on the target stage to install remaining dependencies.

**This is the key benefit of PAP:** Your teammates don't need to memorize multiple build
steps or understand the complete deployment process. Just document the deployment command
and everyone is able to publish the app. Perfect for new team members, CI/CD pipelines,
or when you manage multiple projects.

## Tests

Tests should be a part of your publication process. The setup is optional,
but it reduces having to remember multiple test commands for different projects.

PAP supports several popular test methods out of the box (linting, unit tests,
smoke tests, integration tests), but not all testing tools for simplicity reasons.
However, you can easily adapt any test command to your needs using custom scripts,
as shown in the examples below.

### Static Analysis / Linting

PAP provides a basic PHP syntax check, which will catch fatal errors in your
PHP code before you try to deploy it to the target stage.

Setup which directories should be checked:

```yaml
settings:
  lint:
    lint-paths:
      - src/
```

Run `./vendor/bin/pap lint` to check the `src` directory only.

### Unit Tests

Unit tests verify your code logic before deployment. PAP supports running
PHPUnit or any other unit test framework on your local code.

```yaml
settings:
  unit-test:
    phpunit:
      working-directory: ./
      config: phpunit.xml
```

Run `./vendor/bin/pap test:unit` to run your unit tests.

Alternatively, you can use custom scripts for other test runners:

```yaml
settings:
  unit-test:
    scripts:
      - composer test
```

### Smoke test

After the deployment we may want to run a so-called smoke test to check that
the app did not crash. PAP offers a command to do so. It will use the domain
setup for each stage.

Run `./vendor/bin/pap test:smoke test` to run a quick availability test.

### Integration Tests

Integration tests verify that your complete application works correctly as a whole.
It will test how all parts (code, templates, APIs) work together in the target environment.

PAP supports Codeception for integration testing by default:

```yaml
settings:
  integration-test:
    codeception:
      working-directory: test/
      suite: acceptance
```

Run `./vendor/bin/pap test:integration test` to run integration tests against the deployed app.

## Publication

The complete configuration file for our example app looks like this:

```yaml
settings:
  sync-paths:
    - source: src/
      target: src/
    - source: web/
      target: web/
    - source: vendor/
      target: vendor/
    - source: composer.json
      target: composer.json
    - source: composer.lock
      target: composer.lock
  assets:
    mirror:
      source: theme/assets/
      target: web/assets/
    minify-css:
      - source: theme/assets/stylesheet.css
        target: web/assets/stylesheet.css
    minify-js:
      - source: theme/assets/script.js
        target: web/assets/script.js
  lint:
    lint-paths:
      - src/
  unit-test:
    phpunit:
      working-directory: ./
      config: phpunit.xml
  integration-test:
    codeception:
      working-directory: test/
      suite: acceptance

stages:
  test:
    user: web173
    host: example.com
    origin: https://test.app.example.com/
    working-directory: /var/web173/app/www/
  live:
    user: web178
    host: example.com
    origin: https://app.example.com/
    working-directory: /var/web178/app/www/
```

`./vendor/bin/pap publish` will run the full publication stack for us:

- lint
- test:unit
- deploy
  - buildassets
  - buildapp
  - synchronize
- test:smoke
- test:integration

PAP will skip any command which is not configured in the configuration file.
So it is okay to run the `publish` command even when you sync static files only.

**🎉 That's it! Your app is now published to the test stage.**

## Continuous Integration

The same command publishes the app in a CI pipeline as well. You don't need
a separate setup, just repeat the same command you run locally in your pipeline as well.

The CI runner needs PHP, Composer, Git, SSH and rsync, and an SSH key with access to the stage.
Store the private key and the host key of the stage as secret variables `SSH_PRIVATE_KEY`
and `SSH_KNOWN_HOSTS` (the output of `ssh-keyscan example.com`).

_Example für GitLab (`.gitlab-ci.yml`)_:

```yaml
publish:
  image: composer:2
  rules:
    - if: $CI_COMMIT_BRANCH == "main"
  before_script:
    - apk add --no-cache rsync openssh-client
    - mkdir -p ~/.ssh
    - echo "$SSH_PRIVATE_KEY" > ~/.ssh/id_ed25519 && chmod 600 ~/.ssh/id_ed25519
    - echo "$SSH_KNOWN_HOSTS" > ~/.ssh/known_hosts
  script:
    - composer install --working-dir=build
    - ./build/vendor/bin/pap publish live --no-interaction
```

_Example for GitHub (`.github/workflows/publish.yml`)_:

```yaml
name: Publish
on:
  push:
    branches: [main]
jobs:
  publish:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - run: |
          mkdir -p ~/.ssh
          echo "${{ secrets.SSH_PRIVATE_KEY }}" > ~/.ssh/id_ed25519 && chmod 600 ~/.ssh/id_ed25519
          echo "${{ secrets.SSH_KNOWN_HOSTS }}" > ~/.ssh/known_hosts
      - run: composer install --working-dir=build
      - run: ./build/vendor/bin/pap publish live --no-interaction
```

## Next Steps

PAP provides more [commands](../README.md#usage) and
[configuration](configuration.md) options. Take a look at the existing
documentation, it should help you to publish even more complex structures.

Useful standalone commands for development:

- `./vendor/bin/pap watch` - Automatically sync files when changes are detected
  - Defaults to the local stage again, but you may also send changes to another stage
    using `./vendor/bin/pap watch <stagename>`
- `./vendor/bin/pap composer:command test <my composer command or script>` - Run
  arbitrary Composer commands on a stage
  - For example your app has registered a custom Composer script `composer clear-cache`,
    you may run it on the test stage using `./vendor/bin/pap composer:command test "clear-cache"`
- `./vendor/bin/pap ssh:connect test` - Connect to a stage via SSH

…or use these commands for quick debugging:

- `./vendor/bin/pap show stages` - Display all configured stages of the current project
- `./vendor/bin/pap validate` - Check the configuration files for unknown keys, wrong types and missing values
- `./vendor/bin/pap ssh:exec test "<command>"` - Execute a single command on a stage
  - Examples:

    Check PHP version on live `pap ssh:exec live -c "php -v"`

    View last 50 lines of application log `pap ssh:exec test -c "tail -n 50 var/log/app.log"`

    Remove error log file on test stage `pap ssh:exec test -c "rm var/log/error.log"`

    Check disk space `pap ssh:exec live -c "df -h"`

    Push a local SQL file to stage and import it `pap sync test && pap ssh:exec test -c "vendor/bin/typo3 database:import < ~/www/dump.sql"`

…and some final tricks:

- Some commands and most options have a short alias, run `./vendor/bin/pap --help` to see them
  - For example `pap ssh live` is an alias for `pap ssh:connect live`
  - The above-mentioned command `./vendor/bin/pap composer:command test "clear-cache"`
    is aliased as `./vendor/bin/pap composer test "clear-cache"`
- When you want to use PAP in CI scripts or agents, then pass the `--no-interaction` flag
  to let all tasks with questions run with default answers (safety checks still stop a task)
- When you switch a lot between projects, you may consider installing PAP globally
  → See [Global Installation](../README.md#global-installation) for details
- Set `default-stage` in `pap.local.yml` to change the default target stage per machine.
  This way `pap deploy` does the right thing on every machine — a developer deploys
  to `local`, while CI deploys to `live`, without passing `--stage` every time

You missed something or spotted an error? [Contributions](../CONTRIBUTING.md) are welcome!
