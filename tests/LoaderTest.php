<?php

namespace Afbora\Tests;

use Afbora\Loader;
use Kirby\Cms\App;
use Kirby\Exception\DuplicateException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\TestCase;

#[CoversClass(Loader::class)]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class LoaderTest extends TestCase
{
    public const FIXTURES = __DIR__ . '/fixtures';

    protected function setUp(): void
    {
        // let PHPUnit report deprecations instead of Whoops
        App::$enableWhoops = false;
    }

    protected function load(mixed $roots): App
    {
        $app = new App([
            'roots' => [
                'index' => static::FIXTURES . '/index',
            ],
            'options' => [
                'debug'               => true,
                'afbora.loader.roots' => $roots,
            ],
        ]);

        (new Loader())->register();

        return $app;
    }

    protected function assertPlugins(array $expected, App $app): void
    {
        $actual = array_keys($app->plugins());

        sort($expected);
        sort($actual);

        $this->assertSame($expected, $actual);
    }

    public function testFolderOfPlugins(): void
    {
        $app = $this->load(['plugins']);

        $this->assertPlugins(['plugins/anon', 'plugins/styles', 'test/php'], $app);
    }

    public function testRootWithLeadingSlash(): void
    {
        $app = $this->load(['/plugins']);

        $this->assertPlugins(['plugins/anon', 'plugins/styles', 'test/php'], $app);
    }

    public function testAbsoluteRoot(): void
    {
        $app = $this->load([static::FIXTURES . '/outside']);

        $this->assertPlugins(['plugins/shared'], $app);
    }

    public function testRootIsPlugin(): void
    {
        $app = $this->load(['theme', 'scripts']);

        $this->assertPlugins(['test/theme', 'plugins/scripts'], $app);
    }

    public function testSingleRoot(): void
    {
        $app = $this->load('theme');

        $this->assertPlugins(['test/theme'], $app);
    }

    public function testClosure(): void
    {
        $app = $this->load([fn () => 'plugins']);

        $this->assertPlugins(['plugins/anon', 'plugins/styles', 'test/php'], $app);
    }

    public function testClosureWithList(): void
    {
        $app = $this->load([fn () => ['theme', 'scripts']]);

        $this->assertPlugins(['test/theme', 'plugins/scripts'], $app);
    }

    public function testEmptyAndUnsupportedRoots(): void
    {
        $app = $this->load([fn () => null, fn () => '', null, '', 1, false]);

        $this->assertPlugins([], $app);
    }

    public function testMissingRoot(): void
    {
        $app = $this->load(['missing', static::FIXTURES . '/missing']);

        $this->assertPlugins([], $app);
    }

    public function testAnonymousPluginRoot(): void
    {
        $this->load(['plugins']);

        $this->assertSame(
            realpath(static::FIXTURES . '/index/plugins/anon'),
            realpath(App::plugin('plugins/anon')->root())
        );
    }

    public function testRelativeRootIgnoresWorkingDirectory(): void
    {
        chdir(static::FIXTURES . '/outside');

        $app = $this->load(['plugins']);

        $this->assertPlugins(['plugins/anon', 'plugins/styles', 'test/php'], $app);
    }

    public function testDuplicatePlugin(): void
    {
        App::plugin(
            name: 'plugins/anon',
            extends: [],
            root: static::FIXTURES . '/outside/shared'
        );

        $this->expectException(DuplicateException::class);
        $this->expectExceptionMessage('The plugin "plugins/anon" has already been registered');

        $this->load(['plugins']);
    }
}
