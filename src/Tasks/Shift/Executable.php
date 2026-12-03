<?php
/*
 * Fusion - PHP Package Manager
 * Copyright © Valvoid
 *
 * This program is free software: you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation, either version 3 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

namespace Valvoid\Fusion\Tasks\Shift;

use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Events\Errors\Error;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;

/**
 * Encapsulated logic of the shift task that restores executable
 * wrapper files for recycled root packages.
 */
class Executable
{
    /** @var string State dir with generated wrappers. */
    private string $state;

    /** @var string Root dir to restore wrappers to. */
    private string $root;

    /**
     * Constructs the encapsulated logic.
     *
     * @param Directory $directory Current working directory.
     * @param Dir $dir Wrapper for standard directory operations.
     * @param File $file Wrapper for standard file operations.
     * @param array $paths Executable paths in root package.
     * @throws Error Internal error.
     */
    public function __construct(
        private readonly Directory $directory,
        private readonly Dir $dir,
        private readonly File $file,
        array $paths)
    {
        // executables by default at root dir
        $this->state = $this->directory->getStateDir();
        $this->root = $this->directory->getRootDir();

        // check if custom nested dir inside new state dir
        // current maybe broken
        foreach ($paths as $path)
            if ($this->dir->is($this->state . $path)) {
                $this->state .= $path;
                $this->root .= $path;

                // just get sure
                $this->directory->createDir($this->root);

                // first match
                break;
            }
    }

    /**
     * Shifts executable wrapper.
     *
     * @throws Error Internal error.
     */
    public function shift(): void
    {
        $filenames = $this->dir->getFilenames($this->state);

        foreach ($filenames as $filename) {
            if ($filename === '.' || $filename === '..')
                continue;

            $file = "$this->state/$filename";

            if (!$this->file->is($file))
                continue;

            // do not load entire content
            // dir maybe contains big files
            // need only second line to check for marker
            $handle = $this->file->open($file, "r");

            if ($handle === false)
                throw new Error(
                    "Cant open file '$file'"
                );

            $lines = [];
            $lines[] = $this->file->getLine($handle); // windows marker line
            $lines[] = $this->file->getLine($handle); // unix-like marker line

            if (!$this->file->close($handle))
                throw new Error(
                    "Cant close file '$file'"
                );

            foreach ($lines as $line)
                if ($line !== false &&
                    (str_contains($line, "# valvoid/fusion") ||
                    str_contains($line, "rem valvoid/fusion"))) {

                    // keep permissions
                    $this->directory->copy($file, "$this->root/$filename");

                    break;
                }
        }
    }
}