<?php

namespace Tests;

use PHPUnit\Framework\TestCase;
use TiMacDonald\CachedValuestore\CachedValuestore;

class AtomicWriteTest extends TestCase
{
    protected string $directory;

    protected string $filename;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/cached-valuestore-'.bin2hex(random_bytes(6));
        mkdir($this->directory);

        $this->filename = $this->directory.'/settings.json';
    }

    protected function tearDown(): void
    {
        chmod($this->directory, 0755);

        foreach (glob($this->directory.'/{,.}*', GLOB_BRACE) ?: [] as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        rmdir($this->directory);
    }

    public function test_put_replaces_the_file_instead_of_rewriting_it()
    {
        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);
        $inodeBefore = fileinode($this->filename);

        $valuestore->put('second', 2);
        clearstatcache();

        $this->assertNotSame($inodeBefore, fileinode($this->filename));
        $this->assertSame(['first' => 1, 'second' => 2], CachedValuestore::make($this->filename)->all());
    }

    public function test_put_keeps_the_permissions_of_the_existing_file()
    {
        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);
        chmod($this->filename, 0640);

        $valuestore->put('second', 2);
        clearstatcache();

        $this->assertSame(0640, fileperms($this->filename) & 0777);
    }

    public function test_put_keeps_the_group_of_the_existing_file()
    {
        $group = $this->supplementaryGroup();
        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);
        chgrp($this->filename, $group);
        $inodeBefore = fileinode($this->filename);

        $valuestore->put('second', 2);
        clearstatcache();

        $this->assertSame($group, filegroup($this->filename));
        $this->assertNotSame($inodeBefore, fileinode($this->filename));
    }

    public function test_a_new_file_gets_the_permissions_of_a_plain_write()
    {
        CachedValuestore::make($this->filename, ['first' => 1]);

        $this->assertSame(0666 & ~umask(), fileperms($this->filename) & 0777);
    }

    public function test_put_leaves_no_temporary_file()
    {
        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);

        $valuestore->put('second', 2);
        $valuestore->put('third', 3);

        $this->assertSame(['settings.json'], array_values(array_diff(scandir($this->directory), ['.', '..'])));
    }

    public function test_put_writes_in_place_when_the_directory_is_not_writable()
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $this->markTestSkipped('root écrit dans un répertoire en lecture seule.');
        }

        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);
        chmod($this->filename, 0666);
        $inodeBefore = fileinode($this->filename);
        chmod($this->directory, 0555);

        $valuestore->put('second', 2);
        clearstatcache();

        $this->assertSame(['first' => 1, 'second' => 2], CachedValuestore::make($this->filename)->all());
        $this->assertSame($inodeBefore, fileinode($this->filename));
    }

    public function test_put_writes_through_a_symbolic_link()
    {
        $target = $this->directory.'/target.json';
        file_put_contents($target, json_encode(['first' => 1]));
        symlink($target, $this->filename);

        CachedValuestore::make($this->filename)->put('second', 2);
        clearstatcache();

        $this->assertTrue(is_link($this->filename));
        $this->assertSame(['first' => 1, 'second' => 2], json_decode(file_get_contents($target), true));
    }

    public function test_flush_removes_the_file()
    {
        $valuestore = CachedValuestore::make($this->filename, ['first' => 1]);

        $valuestore->flush();

        $this->assertFileDoesNotExist($this->filename);
    }

    private function supplementaryGroup(): int
    {
        if (! function_exists('posix_getgroups')) {
            $this->markTestSkipped('extension posix absente.');
        }

        $groups = array_values(array_diff(posix_getgroups(), [posix_getegid()]));

        if ($groups === []) {
            $this->markTestSkipped("l'utilisateur des tests n'appartient à aucun groupe secondaire.");
        }

        return $groups[0];
    }
}
