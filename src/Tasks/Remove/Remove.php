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

namespace Valvoid\Fusion\Tasks\Remove;

use Valvoid\Box\Box;
use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Events\Errors\Error;
use Valvoid\Fusion\Log\Events\Errors\Lifecycle;
use Valvoid\Fusion\Log\Events\Infos\Content;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Tasks\Group;
use Valvoid\Fusion\Tasks\Task;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Fusion\Wrappers\Link;
use Valvoid\Fusion\Wrappers\System;

/**
 * Remove task to delete package files.
 */
class Remove extends Task
{
    /**
     * Constructs the task.
     *
     * @param Box $box Dependency injection container.
     * @param Log $log Event log.
     * @param System $system Wrapper for standard system operations.
     * @param Group $group Tasks group.
     * @param Dir $dir Wrapper for standard directory operations.
     * @param File $file Wrapper for standard file operations.
     * @param Directory $directory Current working directory.
     * @param Link $link Wrapper for standard link operations.
     * @param array $config Task config.
     */
    public function __construct(
        private readonly Box $box,
        private readonly Log $log,
        private readonly System $system,
        private readonly Group $group,
        private readonly Dir $dir,
        private readonly File $file,
        private readonly Directory $directory,
        private readonly Link $link,
        array $config)
    {
        parent::__construct($config);
    }

    /**
     * Executes the task.
     *
     * @throws Lifecycle Hook error.
     * @throws Error Internal error.
     */
    public function execute(): void
    {
        $this->log->info("remove internal packages");

        // notify packages
        foreach ($this->group->getInternalMetas() as $metadata) {
            $metadata->onDelete();

            $this->log->info(
                $this->box->get(
                    Content::class,
                    content: $metadata->getContent()
                )
            );
        }

        $osFamily = $this->system->getOsFamily();

        if ($osFamily === "Linux" ||
            $osFamily === "Darwin")
            $this->clearUnixBinDirs();

        elseif ($osFamily === "Windows")
            $this->clearWindowsBinDirs();

        else throw new Error(
            "The OS family ($osFamily) is not one of the " .
            "supported families: Linux, Darwin (macOS) or Windows."
        );

        $this->directory->delete(
            $this->directory->getRootDir()
        );
    }

    /**
     * Removes executable wrappers from Unix-like bin directories.
     *
     * @throws Error Internal error.
     */
    private function clearUnixBinDirs(): void
    {
        $user = $this->getEnvVariable("HOME") . "/.local/bin";
        $system = "/usr/local/bin";
        $bins = [];
        $cwd = $this->directory->getRootDir();
        $segments = substr_count($cwd, '/');

        if ($this->dir->is($user))
            $bins[] = $user;

        if ($this->dir->is($system))
            $bins[] = $system;

        // clear all executable wrappers
        // pointing to this package root dir
        foreach ($bins as $bin) {
            $filenames = $this->dir->getFilenames($bin);

            if ($filenames === false)
                throw new Error(
                    "Cant read '$bin'."
                );

            foreach ($filenames as $filename) {
                if ($filename === "." || $filename === "..")
                    continue;

                $file = "$bin/$filename";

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
    }

    /**
     * Removes executable wrappers from Windows bin directories.
     *
     * @throws Error Internal error.
     */
    private function clearWindowsBinDirs(): void
    {
        $user = $this->getEnvVariable("USERPROFILE") . "/Valvoid/bin";
        $system = $this->getEnvVariable("ProgramFiles") . "/Valvoid/bin";
        $bins = [];
        $cwd = $this->directory->getRootDir();
        $segments = substr_count($cwd, '/');

        if ($this->dir->is($user))
            $bins[] = $user;

        if ($this->dir->is($system))
            $bins[] = $system;

        // clear all executable wrappers
        // pointing to this package root dir
        foreach ($bins as $bin) {
            $filenames = $this->dir->getFilenames($bin);

            if ($filenames === false)
                throw new Error(
                    "Cant read '$bin'."
                );

            foreach ($filenames as $filename) {
                if ($filename === "." || $filename === ".." ||
                    !str_ends_with($filename, ".bat"))
                    continue;

                $file = "$bin/$filename";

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