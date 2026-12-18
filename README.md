# User Tags

A Piwigo plugin. Visitors can add tags to photos and delete them from the photo page. An administrator chooses who can do it (minimum status, groups, users) and can make the changes wait for validation.

Requires Piwigo 16 and PHP 8.3 or later.

[![User Tags](https://github.com/nikrou/user_tags/actions/workflows/tests.yml/badge.svg)](https://github.com/nikrou/user_tags/actions/workflows/tests.yml)
![PHPSTan level](https://img.shields.io/badge/PHPStan-level%209-brightgreen.svg?style=flat)

## Install the PHP dependencies

The plugin loads its classes with the Composer autoloader (`vendor/autoload.php`). Run Composer once in a clone of the repository:

```sh
$ composer install
```

The archive created by `make dist` contains the `vendor/` directory.

## Build the JavaScript and CSS files

The build tools and the sources are in `assets/`: TypeScript in `assets/src/ts`, Sass in `assets/src/scss`. The built files go to `js/` and `css/` at the root of the plugin, which are not committed.

```sh
$ cd assets
$ npm ci
$ npm run build    # build once
$ npm run watch    # rebuild on change
$ npm run check    # type-check the TypeScript code
```

`make dist` builds the files and creates the archive in `target/`.

## Tests

The PHP tests use [PHPUnit](https://phpunit.de/) and some functions of Piwigo core. By default, they look for a Piwigo checkout in `../Piwigo`. Set `PIWIGO_ROOT` to use another directory:

```sh
$ composer test
$ PIWIGO_ROOT=/path/to/piwigo composer test
```

The TypeScript tests use [Vitest](https://vitest.dev/) with happy-dom, without a browser:

```sh
$ cd assets
$ npm test
```

## Static code analysis

Analysis is made using [PHPStan](https://github.com/phpstan/phpstan) :

```sh
$ composer phpstan
```

The analysis is made with level 9 but the idea is to increase that level and fix more and more possible issues.

## Update code

Code is automatically updated using [Rector](https://packagist.org/packages/rector/rector)

```
$ composer rector
```

Rector enables you to take account of changes to the language from one version to the next and to rewrite the code accordingly.

## Formatting code

Code is automatically formatted using [PHP CS Fixer](https://github.com/FriendsOfPHP/PHP-CS-Fixer) following rules from [config file](./.php-cs-fixer.dist.php).

```sh
$ composer php-cs-fixer
```
