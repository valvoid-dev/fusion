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

namespace Valvoid\Fusion\Tasks\Register;

use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Events\Errors\Error;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Fusion\Wrappers\Link;
use Valvoid\Fusion\Wrappers\System;

/**
 * Encapsulated logic of the register task that generates wrapper
 * files for executable path indicators.
 */
class Executable
{
    /** @var string Unix or Windows. */
    private readonly string $type;

    /** @var string|null Scoped system- or user-wide bin directory. */
    private ?string $bin = null;

    /**
     * Constructs the encapsulated logic.
     *
     * @param string $scope Setting for system- or user-wide.
     * @param File $file Wrapper for standard file operations.
     * @param Link $link Wrapper for standard link operations.
     * @param Dir $dir Wrapper for standard directory operations.
     * @param Log $log Event log.
     * @param Directory $directory Current working directory.
     * @param System $system Wrapper for standard system operations.
     * @param string $root Stateful root where to save nested wrappers
     * @param int $depth Directory depth for nested wrappers.
     * @throws Error Internal error.
     */
    public function __construct(
        private readonly string $scope,
        private readonly File $file,
        private readonly Link $link,
        private readonly Dir $dir,
        private readonly Log $log,
        private readonly Directory $directory,
        private readonly System $system,
        private readonly string $root,
        private readonly int $depth)
    {
        $osFamily = $this->system->getOsFamily();

        if ($osFamily === "Linux" || $osFamily === "Darwin")
            $this->type = "unix";

        elseif ($osFamily === "Windows")
            $this->type = "windows";

        else throw new Error(
            "This OS family ($osFamily) is not supported. " .
            "You can register executables on Linux, Darwin " .
            "(macOS) or Windows."
        );

        // clear existing state files
        if ($this->file->exists($root)) {
            $filenames = $this->dir->getFilenames($root);

            if ($filenames === false)
                throw new Error(
                    "Cant read directory '$root'."
                );

            foreach ($filenames as $filename) {
                if ($filename === '.' || $filename === '..')
                    continue;

                $file = "$root/$filename";

                if (!$this->file->is($file))
                    continue;

                // do not load entire content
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
                        if (!$this->file->unlink($file))
                            throw new Error(
                                "Cant unlink '$file'"
                            );

                        break;
                    }
            }

        } elseif (!$this->dir->create($root))
            throw new Error(
                "Cant create directory '$root'."
            );
    }

    /**
     * Prepares bin directory for unix-like operating systems.
     *
     * @throws Error Internal error.
     */
    private function prepareUnixBinDirectory(): void
    {
        // conventional directory
        // maybe does not exist yet
        if (!$this->dir->is($this->bin)) {
            if (!$this->dir->create($this->bin))
                throw new Error(
                    "Cant create '$this->bin'. Check permissions."
                );

            // nothing to clear
            return;

        } elseif (!$this->dir->writable($this->bin))
            throw new Error(
                "Cant write to '$this->bin'. Check permissions."
            );

        $filenames = $this->dir->getFilenames($this->bin);
        $cwd = $this->directory->getRootDir();
        $segments = substr_count($cwd, '/');

        if ($filenames === false)
            throw new Error(
                "Cant read '$this->bin'."
            );

        foreach ($filenames as $filename) {
            if ($filename === "." || $filename === "..")
                continue;

            $file = "$this->bin/$filename";

            // need only wrapper files
            if ($this->link->is($file) || $this->dir->is($file))
                continue;

            // do not load entire content
            // need only second line to check for marker
            $handle = $this->file->open($file, "r");

            if ($handle === false)
                throw new Error(
                    "Cant open file '$file'"
                );

            $this->file->getLine($handle); // skip shebang line
            $marker = $this->file->getLine($handle); // marker line
            $dir = $this->file->getLine($handle); // target line

            if (!$this->file->close($handle))
                throw new Error(
                    "Cant close file '$file'"
                );

            if ($marker === false || $dir === false ||
                !str_contains($marker, "# valvoid/fusion") ||
                preg_match("/^require '(.+)';$/", $dir, $matches) !== 1)
                continue;

            $dir = stripcslashes($matches[1]);
            $offset = substr_count($dir, '/') - $segments;

            if ($offset > 0)
                $dir = dirname($dir, $offset);

            if ($dir === $cwd &&
                !$this->file->unlink($file))
                throw new Error(
                    "Cant unlink '$file'"
                );
        }
    }

    /**
     * Registers executable.
     *
     * @param string $id Package identifier.
     * @param string $dir Path inside root project.
     * @param string $path Path to executable inside package.
     * @throws Error Internal error.
     */
    public function register(string $id, string $dir, string $path): void
    {
        if ($this->type === "unix") {
            ($dir !== "") ?
                $this->registerUnixDependency($id, $dir, $path) :
                $this->registerUnixRoot($id, $path);

        // root package has empty target dir since
        // package dir is relative to root
        } elseif ($dir !== "")
            $this->registerWindowsDependency($id, $dir, $path);

        else $this->registerWindowsRoot($id, $path);
    }

    /**
     * Registers Unix-like dependency package executables.
     *
     * @param string $id Package identifier.
     * @param string $dir Path inside root project.
     * @param string $path Path to executable inside package.
     * @throws Error Internal error.
     */
    private function registerUnixDependency(string $id, string $dir,
        string $path): void
    {
        // last path segment as filename
        $filename = basename($path);
        $file = "$this->root/$filename";

        // resolve filename collision
        if ($this->file->exists($file))
            $file = $this->getUniqueFile($file, $id, "");

        if (false === $this->file->put(
                $file,
                "#!/usr/bin/env php\n" .
                "<?php # valvoid/fusion\n" .
                "require dirname(__FILE__, $this->depth) . " .
                var_export($dir . $path, true) . ";"))
            throw new Error(
                "Cant write file '$file'."
            );

        if (!$this->file->chmod($file, 0755))
            throw new Error(
                "Cant make executable '$file'"
            );
    }

    /**
     * Registers Windows dependency package executables.
     *
     * @param string $id Package identifier.
     * @param string $dir Path inside root project.
     * @param string $path Path to executable inside package.
     * @throws Error Internal error.
     */
    private function registerWindowsDependency(string $id, string $dir,
        string $path): void
    {
        // last path segment as filename
        $filename = basename($path);
        $file = "$this->root/$filename";

        // resolve filename collision
        if ($this->file->exists("$file.bat"))
            $file = $this->getUniqueFile($file, $id, ".bat");

        else $file .= ".bat";

        $target = "%~dp0";

        for ($i = $this->depth - 1; $i > 0; --$i)
            $target .= '..\\';

        // drop leading slash
        $target .= substr($dir, 1) . $path;
        $target = str_replace("/","\\", $target);

        if (false === $this->file->put(
                $file,
                "rem valvoid/fusion\r\n" .
                "@php \"$target\" %*"))
            throw new Error(
                "Cant write file '$file'."
            );
    }

    /**
     * Returns unique file.
     *
     * @param string $file File to make unique.
     * @param string $id Package identifier.
     * @param string $extension File extension.
     * @return string Unique file.
     */
    private function getUniqueFile(string $file, string $id,
        string $extension): string
    {
        $collision = basename($file);
        $segments = explode("/", $id);
        $segments = array_reverse($segments);
        $index = 0;

        // omit package name if it matches executable name
        if ($collision === $segments[0])
            array_shift($segments);

        // windows executables require ".bat" extension
        while ($this->file->exists($file . $extension) ||

            // conventional unix-like bins use symlinks
            // also check for dangling symlinks
            $this->link->is($file . $extension)) {
            $suffix = array_shift($segments) ??
                $index++;

            $file .= "_$suffix";
        }

        $this->log->notice(
            "Executable '$collision' registered as '" .
            basename($file . $extension) .
            "' due to a filename collision."
        );

        return $file . $extension;
    }

    /**
     * Registers Unix-like root executable.
     *
     * @param string $id Package identifier.
     * @param string $path Path to executable inside package.
     * @throws Error Internal error.
     */
    private function registerUnixRoot(string $id, string $path): void
    {
        if ($this->bin === null) {

            // user-wide executable
            if ($this->scope === "user") {
                $paths = $this->getEnvVariable("PATH");
                $paths = explode(PATH_SEPARATOR, $paths);

                // use conventional dir
                // maybe not propagated yet
                $this->bin = $this->getEnvVariable("HOME") .
                    "/.local/bin";

                if (!in_array($this->bin, $paths, true))
                    $this->log->notice(
                        "Add '\$HOME/.local/bin' to your " .
                        "user-wide PATH variable to use executables."
                    );
            }

            // system-wide executable
            // no need to propagate
            else $this->bin = "/usr/local/bin";

            $this->prepareUnixBinDirectory();
        }

        // last path segment as filename
        $target = $this->directory->getRootDir() . $path;
        $filename = basename($path);
        $file = "$this->bin/$filename";

        // resolve filename collision
        // conventional bin dir contain files and
        // symbolic links
        if ($this->file->exists($file) ||
            $this->link->is($file))
            $file = $this->getUniqueFile($file, $id, "");

        if (false === $this->file->put(
                $file,
                "#!/usr/bin/env php\n" .
                "<?php # valvoid/fusion\n" .
                "require " . var_export($target, true) . ";"))
            throw new Error(
                "Cant write file '$file'."
            );

        // shebang usage needs executable permissions
        if (!$this->file->chmod($file, 0755))
            throw new Error(
                "Can't change file mode '$file'."
            );
    }

    /**
     * Registers Windows root executable.
     *
     * @param string $id Package identifier.
     * @param string $path Path to executable inside package.
     * @throws Error Internal error.
     */
    private function registerWindowsRoot(string $id, string $path): void
    {
        if ($this->bin === null) {

            // user- or system-wide executable
            // no conventional dirs
            // maybe not propagated yet
            $this->bin = $this->getEnvVariable(
                ($this->scope === "user") ?
                    "USERPROFILE" :
                    "ProgramFiles"
            );

            // normalize to forward slash
            $this->bin = str_replace('\\', '/', $this->bin);
            $this->bin .= "/Valvoid/bin";

            // Windows paths are case-insensitive
            $paths = $this->getEnvVariable("PATH");
            $paths = str_replace('\\', '/', $paths);
            $paths = explode(PATH_SEPARATOR, $paths);
            $propagated = false;

            foreach ($paths as $entry)
                if (strcasecmp($entry, $this->bin) === 0) {
                    $propagated = true;

                    break;
                }

            if (!$propagated)
                $this->log->notice(
                    "Add '%" .
                    (($this->scope === "user") ?
                        "USERPROFILE" :
                        "ProgramFiles") .
                    "%/Valvoid/bin' to your $this->scope-wide PATH " .
                    "variable to use executables."
                );

            $this->prepareWindowsBinDirectory();
        }

        $target = $this->directory->getRootDir() . $path;
        $filename = basename($path);
        $file = "$this->bin/$filename";

        if ($this->file->exists("$file.bat") ||
            $this->link->is("$file.bat"))
            $file = $this->getUniqueFile($file, $id, ".bat");

        else $file .= ".bat";

        if (false === $this->file->put(
                $file,
                "rem valvoid/fusion\r\n" .
                "@php \"$target\" %*"))
            throw new Error(
                "Cant write file '$file'."
            );
    }

    /**
     * Prepares bin directory for Windows operating system.
     *
     * @throws Error Internal error.
     */
    private function prepareWindowsBinDirectory(): void
    {
        // custom directory
        // maybe does not exist yet
        if (!$this->dir->is($this->bin)) {
            if (!$this->dir->create($this->bin))
                throw new Error(
                    "Cant create '$this->bin'. Check permissions."
                );

            // nothing to clear
            return;

        } elseif (!$this->dir->writable($this->bin))
            throw new Error(
                "Cant write to '$this->bin'. Check permissions."
            );

        $filenames = $this->dir->getFilenames($this->bin);
        $cwd = $this->directory->getRootDir();
        $segments = substr_count($cwd, '/');

        if ($filenames === false)
            throw new Error(
                "Cant read '$this->bin'."
            );

        foreach ($filenames as $filename) {
            if ($filename === "." || $filename === ".." ||
                !str_ends_with($filename, ".bat"))
                continue;

            $file = "$this->bin/$filename";

            // actually no symlinks but get sure
            if ($this->link->is($file) || $this->dir->is($file))
                continue;

            $handle = $this->file->open($file, "r");

            if ($handle === false)
                throw new Error(
                    "Cant open file '$file'."
                );

            $marker = $this->file->getLine($handle); // marker line
            $target = $this->file->getLine($handle); // target line

            if (!$this->file->close($handle))
                throw new Error(
                    "Cant close file '$file'."
                );

            if ($marker === false || $target === false ||
                !str_contains($marker, "rem valvoid/fusion") ||
                preg_match('/^@php "(.+)" %\*$/i', $target, $matches) !== 1)
                continue;

            $dir = $matches[1];
            $offset = substr_count($dir, '/') - $segments;

            if ($offset > 0)
                $dir = dirname($dir, $offset);

            if ($dir === $cwd &&
                !$this->file->unlink($file))
                throw new Error(
                    "Cant unlink '$file'"
                );
        }
    }

    /**
     * Returns the value of an environment variable.
     *
     * @param string $name Environment variable name.
     * @return string Value of an environment variable.
     * @throws Error Internal error.
     */
    private function getEnvVariable(string $name): string
    {
        $variable = $this->system->getEnvVariable($name);

        if ($variable === false)
            throw new Error(
                "Cant resolve '$name' variable."
            );

        return $variable;
    }
}