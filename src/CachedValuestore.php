<?php

namespace TiMacDonald\CachedValuestore;

use Spatie\Valuestore\Valuestore;

class CachedValuestore extends Valuestore
{
    protected $cache;

    /**
     * Get all values from the store.
     *
     * @return array
     */
    public function all(): array
    {
        return $this->cache ?? $this->cache = parent::all();
    }

    /**
     * Set the valuestore contents.
     *
     * The file is replaced atomically: the values are written to a temporary
     * file in the same directory, which is then renamed over the target. A
     * concurrent reader sees the previous contents or the new ones, never an
     * empty or partial file. The replaced file keeps its permissions, owner
     * and group. When no temporary file can be created in that directory (not
     * writable, missing), or when the process may not give it the owner and
     * group of the existing file (another user wrote it), the file is written
     * in place, as spatie/valuestore does.
     *
     * @param  array $values
     * @return $this
     */
    protected function setContent(array $values): static
    {
        $this->cache = $values;

        if ($values === []) {
            return parent::setContent($values);
        }

        // A symbolic link is written through, not replaced by a regular file.
        $target = realpath($this->fileName) ?: $this->fileName;
        $directory = dirname($target);
        $temporaryFile = @tempnam($directory, basename($target));

        // tempnam() falls back to the system temporary directory when it
        // cannot create the file in the given one: rename() would then cross
        // filesystems and no longer be atomic.
        if ($temporaryFile === false || dirname($temporaryFile) !== realpath($directory)) {
            if ($temporaryFile !== false) {
                @unlink($temporaryFile);
            }

            return parent::setContent($values);
        }

        // tempnam() creates the file with 0600 permissions.
        chmod($temporaryFile, file_exists($target)
            ? fileperms($target) & 0777
            : 0666 & ~umask());

        // rename() would hand the file to the process user: a web server that
        // reads it through its owner or group would then lose access.
        if (file_exists($target) && ! $this->takeOwnershipOf($target, $temporaryFile)) {
            @unlink($temporaryFile);

            return parent::setContent($values);
        }

        if (file_put_contents($temporaryFile, json_encode($values)) === false) {
            @unlink($temporaryFile);

            return $this;
        }

        rename($temporaryFile, $target);

        return $this;
    }

    /**
     * Gives the temporary file the owner and group of the target. Changing
     * the owner takes root, changing the group a member of it: false when the
     * process may not do so.
     */
    private function takeOwnershipOf(string $target, string $temporaryFile): bool
    {
        $owner = fileowner($target);
        $group = filegroup($target);

        if (fileowner($temporaryFile) !== $owner) {
            @chown($temporaryFile, $owner);
        }

        if (filegroup($temporaryFile) !== $group) {
            @chgrp($temporaryFile, $group);
        }

        clearstatcache(true, $temporaryFile);

        return fileowner($temporaryFile) === $owner && filegroup($temporaryFile) === $group;
    }

    /**
     * Clears the local cache.
     *
     * @return $this
     */
    public function clearCache()
    {
        $this->cache = null;

        return $this;
    }
}
