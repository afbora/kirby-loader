![Kirby Loader](.github/cover.png)

# Kirby Loader

The Kirby Loader allows you to install plugins from multiple root directories. You can easily manage plug-ins by grouping them.

## Requirements

- Kirby 4.3 or newer, Kirby 5 or Kirby 6
- PHP 8.1 or newer

For Kirby 3 and Kirby 4.0 to 4.2, use version 2.

## Installation

### Installation with composer

```ssh
composer require afbora/kirby-loader
```

For Kirby 3 and Kirby 4.0 to 4.2:

```ssh
composer require afbora/kirby-loader:^2.3
```

### Add as git submodule

```ssh
git submodule add https://github.com/afbora/kirby-loader.git site/plugins/kirby-loader
```

## Usage

```php
<?php

return [
    'afbora.loader.roots' => [
        // register folders of plugins
        '/plugins/core',
        '/plugins/payment',
        '/plugins/shipping',

        // register single plugin directory
        '/theme',

        // register absolute path
        '/var/www/shared/plugins',

        // register with callback
        function () {
            return option('custom.option.path');
        },

        // callbacks can also return multiple roots
        fn () => ['/plugins/blog', '/plugins/shop'],
    ]
];

```

- Relative paths are relative to the index root (`$kirby->root()`), with or without a leading slash. Absolute paths to existing directories are used as they are.
- If a root contains an `index.php`, `index.js` or `index.css` file, it is loaded as a single plugin. Otherwise, every directory in the root is loaded as a plugin, like in `site/plugins`.
- Like in `site/plugins`, directories that start with `_` or `.` are skipped. To disable a plugin, rename `my-plugin` to `_my-plugin`.
- Directories with only an `index.js` and/or `index.css` file are registered as anonymous plugins named `plugins/{directory}`, like in `site/plugins`.
- Plugin names must be unique across all roots and `site/plugins`. Kirby throws an error for duplicates.
- Missing roots and callbacks that return `null` are skipped.

## Options

The default values of the package are:

| Option | Default | Values | Description |
|:---|:---|:---|:---|
| afbora.loader.roots | [] | (array) | Array with the roots (strings or callbacks) |

All the values can be updated in the `config.php` file.

## Development

```ssh
composer install
composer test
```
