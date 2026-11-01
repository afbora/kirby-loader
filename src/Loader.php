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
            // a closure can return a root, a list of roots or nothing
            if ($root instanceof Closure) {
                $root = $root();
            }

            foreach (A::wrap($root) as $path) {
                // skip empty and not supported values
                if (is_string($path) === false || $path === '') {
                    continue;
                }

                $this->pluginsLoader($this->getRootPath($path));
            }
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
        // absolute paths to existing directories are used as they are
        if ($this->isAbsolute($root) === true && is_dir($root) === true) {
            return $root;
        }

        // all other paths are relative to the index root
        return App::instance()->root() . '/' . ltrim($root, '/\\');
    }

    protected function isAbsolute(string $path): bool
    {
        return
            str_starts_with($path, '/') === true ||
            str_starts_with($path, '\\') === true ||
            preg_match('/^[a-z]:[\/\\\\]/i', $path) === 1;
    }
}
