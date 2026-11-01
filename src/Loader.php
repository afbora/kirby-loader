<?php

namespace Afbora;

use Closure;
use Kirby\Cms\App;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Toolkit\A;

class Loader
{
    protected array $roots = [];

    public function __construct()
    {
        $this->roots = A::wrap(option('afbora.loader.roots', []));
    }

    public function register(): void
    {
        foreach ($this->roots as $root) {
            if (is_string($root) === true) {
                $root = $this->getRootPath($root);
            } elseif ($root instanceof Closure) {
                $root = $this->getRootPath($root());
            } else {
                // not supported type
                continue;
            }

            $this->pluginsLoader($root);
        }
    }

    protected function pluginsLoader(string $root): void
    {
        // check and register directly plugin directory
        if ($this->readDir($root) === true) {
            return;
        }

        // read directory and register all plugins in given path
        foreach (Dir::read($root) as $dirname) {
            // skip hidden and disabled plugins like the core does
            if (
                str_starts_with($dirname, '.') === true ||
                str_starts_with($dirname, '_') === true
            ) {
                continue;
            }

            $this->readDir($root . '/' . $dirname);
        }
    }

    protected function readDir(string $root): bool
    {
        if (is_dir($root) === false) {
            return false;
        }

        $entry  = $root . '/index.php';
        $script = $root . '/index.js';
        $styles = $root . '/index.css';

        if (is_file($entry) === true) {
            F::loadOnce($entry, allowOutput: false);
        } elseif (is_file($script) === true || is_file($styles) === true) {
            App::plugin(
                name: 'plugins/' . basename($root),
                extends: [],
                root: $root
            );
        } else {
            return false;
        }

        return true;
    }

    protected function getRootPath(string $root): string
    {
        $baseRoot = App::instance()->root();

        if (
            is_dir($root) === false &&
            strpos($root, $baseRoot) === false
        ) {
            return $baseRoot . DIRECTORY_SEPARATOR . ltrim($root, DIRECTORY_SEPARATOR);
        }

        return $root;
    }
}
