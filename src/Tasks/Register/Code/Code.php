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

namespace Valvoid\Fusion\Tasks\Register\Code;

use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Events\Errors\Error as InternalError;
use Valvoid\Fusion\Wrappers\File;

/**
 * Encapsulated logic of the register task that generates
 * the common project autoloader and package prefixes.
 */
class Code
{
    /** @var array Namespace prefixes to path. */
    private array $prefixes = [];

    /** @var array ASAP script files. */
    private array $asap = [];

    /** @var array Individual package state dirs. */
    private array $states = [];

    /**
     * Constructs the encapsulated logic.
     *
     * @param File $file Wrapper for standard file operations.
     * @param Directory $directory Current working directory.
     */
    public function __construct(
        private readonly File $file,
        private readonly Directory $directory,
    ) {}

    /**
     * Collects injectable autoloader code.
     *
     * @param string $state Stateful directory with inflated code.
     * @param string $path Package path relative to project root.
     */
    public function collectInflatedCode(string $state, string $path): void
    {
        $file = "$state/lazy.php";
        $this->states[] = $state;

        if ($this->file->exists($file)) {
            $map = $this->file->require($file);

            foreach ($map as $loadable => $file) {

                // leading slash
                // .php extension
                $file = substr($file, 1);
                $file = substr($file, 0, -4);
                $file = explode('/', $file);
                $file = array_reverse($file);

                $loadable = explode('\\', $loadable);
                $loadable = array_reverse($loadable);

                foreach ($loadable as $i => $segment) {
                    if (!isset($file[$i]) || $segment != $file[$i])
                        break;

                    unset($loadable[$i]);
                    unset($file[$i]);
                }

                $loadable = array_reverse($loadable);
                $loadable = implode('\\', $loadable);
                $file = array_reverse($file);
                $file = implode('/', $file);

                // prevent trailing slash
                $this->prefixes[$loadable] = ($file != "") ?
                    "$path/$file" :
                    $path;
            }
        }

        $file = "$state/asap.php";

        if ($this->file->exists($file)) {
            $list = $this->file->require($file);

            foreach ($list as $file)
                $this->asap[] = $path . $file;
        }
    }

    /**
     * Writes ASAP and prefixed autoloader to internal or external
     * state cache directory.
     *
     * @param string $dir Directory.
     * @param string $path Path.
     * @throws InternalError
     */
    public function writeAutoloader(string $dir, string $path): void
    {
        $this->directory->createDir($dir);

        // sort key list
        // longer prefix first
        krsort($this->prefixes, SORT_STRING);

        $depth = substr_count($path, '/');
        $autoloader = $this->file->get(__DIR__ . "/Autoloader.php");

        if ($autoloader === false)
            throw new InternalError(
                "Cant read the snapshot file \"" .
                __DIR__ . "/Autoloader.php\"."
            );

        $autoloader = str_replace(
            ", 2)",
            ", $depth)",
            $autoloader
        );

        if ($this->asap) {
            $content = "";

            foreach ($this->asap as $file)
                $content .= "\n\t\t'$file',";

            $autoloader = str_replace(
                "\$asap = []",
                "\$asap = [$content\n\t]",
                $autoloader
            );
        }

        if ($this->prefixes) {
            $content = "";

            foreach ($this->prefixes as $loadable => $file)
                $content .= "\n\t\t'$loadable' => '$file',";

            $autoloader = str_replace(
                "\$prefixes = []",
                "\$prefixes = [$content\n\t]",
                $autoloader
            );
        }

        if (!$this->file->put(
            "$dir/Autoloader.php",
            $autoloader))
            throw new InternalError(
                "Cant write '$dir/Autoloader.php'."
            );
    }

    /**
     * Writes prefix to each package.
     * @throws InternalError
     */
    public function writePrefixes(): void
    {
        $content = "";

        // parse to readable code
        foreach ($this->prefixes as $prefix => $path)
            $content .= "\n\t'$prefix' => '$path',";

        foreach ($this->states as $dir)
            if (false === $this->file->put(
                    "$dir/prefixes.php",
                    "<?php\n" .
                    "return [$content\n];"))
                throw new InternalError(
                    "Cant write '$dir/prefixes.php'."
                );
    }
}