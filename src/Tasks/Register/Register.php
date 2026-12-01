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

use Exception;
use Valvoid\Box\Box;
use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Events\Errors\Error as InternalError;
use Valvoid\Fusion\Log\Events\Infos\Content;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Metadata\External\Category as ExternalMetaCategory;
use Valvoid\Fusion\Metadata\Internal\Category as InternalMetaCategory;
use Valvoid\Fusion\Metadata\Metadata;
use Valvoid\Fusion\Tasks\Group;
use Valvoid\Fusion\Tasks\Register\Code\Code;
use Valvoid\Fusion\Tasks\Task;
use Valvoid\Fusion\Wrappers\File;

/**
 * Register task to generate the common project autoloader, package
 * prefixes, and wrappers for executable dependency files.
 */
class Register extends Task
{
    /**
     * Constructs the task.
     *
     * @param Box $box Dependency injection container.
     * @param Group $group Tasks group.
     * @param Directory $directory Current working directory.
     * @param Log $log Event log.
     * @param File $file Standard file logic wrapper.
     * @param array $config Task config.
     */
    public function __construct(
        private readonly Box $box,
        private readonly Group $group,
        private readonly Directory $directory,
        private readonly Log $log,
        private readonly File $file,
        array $config)
    {
        parent::__construct($config);
    }

    /**
     * Executes the task.
     *
     * @throws InternalError
     * @throws Exception
     */
    public function execute(): void
    {
        // optional
        // register new state
        $this->group->hasDownloadable() ?
            $this->registerNewState() :
            $this->registerCurrentState();
    }

    /**
     * Register external new state.
     *
     * @throws InternalError
     * @throws Exception
     */
    private function registerNewState(): void
    {
        $this->log->info(
            "register loadable, recyclable, and movable packages"
        );

        $packages = $this->directory->getPackagesDir();
        $rootMetadata = $this->group->getRootMetadata();
        $executable = $this->getExecutable(

            // register dependency executables to root by default
            "$packages/" . $rootMetadata->getId(),
            $rootMetadata->getExecutablePaths());

        $code = $this->box->get(
            Code::class,

            // recycle objects
            directory: $this->directory,
            file: $this->file
        );

        foreach ($this->group->getExternalMetas() as $id => $metadata)
            if ($metadata->getCategory() === ExternalMetaCategory::DOWNLOADABLE) {

                $state = "$packages/$id" . $metadata->getStatefulPath();
                $dir = $metadata->getDir();

                $this->log($metadata);
                $code->collectInflatedCode($state, $dir);

                // root package can also be dependency
                // ignore custom gathering dirs and
                // register only existing executable files
                foreach ($metadata->getExecutablePaths() as $path)
                    if ($this->file->is("$packages/$id$path"))
                        $executable->register($id, $dir, $path);
            }

        foreach ($this->group->getInternalMetas() as $id => $metadata)
            if ($metadata->getCategory() !== InternalMetaCategory::OBSOLETE) {

                $source = "$packages/$id";
                $dir = $metadata->getDir();

                $this->log($metadata);
                $code->collectInflatedCode(
                    $source . $metadata->getStatefulPath(),
                    $dir
                );

                foreach ($metadata->getExecutablePaths() as $path)
                    if ($this->file->is("$source$path"))
                        $executable->register($id, $dir, $path);
            }

        $path = $rootMetadata->getStatefulPath();

        $code->writeAutoloader(
            "$packages/" . $rootMetadata->getId() . $path,
            $path
        );

        $code->writePrefixes();
    }

    /**
     * Register internal state.
     *
     * @throws Exception
     */
    private function registerCurrentState(): void
    {
        $this->log->info(
            "register internal packages"
        );

        $rootMetadata = $this->group->getRootMetadata();
        $executable = $this->getExecutable(

            // register dependency executables to root by default
            $this->directory->getRootDir(),
            $rootMetadata->getExecutablePaths());

        $code = $this->box->get(
            Code::class,

            // recycle objects
            directory: $this->directory,
            file: $this->file
        );

        foreach ($this->group->getInternalMetas() as $id => $metadata) {
            if ($metadata->getCategory() === InternalMetaCategory::OBSOLETE)
                continue;

            $dir = $metadata->getDir();
            $source = $metadata->getSource();

            $this->log($metadata);
            $code->collectInflatedCode(
                $source . $metadata->getStatefulPath(),
                $dir
            );

            foreach ($metadata->getExecutablePaths() as $path)
                if ($this->file->is($source . $path))
                    $executable->register($id, $dir, $path);
        }

        $code->writeAutoloader(
            $this->directory->getStatefulDir(),
            $rootMetadata->getStatefulPath()
        );

        $code->writePrefixes();
    }

    /**
     * Returns executable logic.
     *
     * @param string $root
     * @param array $paths
     * @return Executable
     * @throws Exception
     */
    private function getExecutable(string $root, array $paths): Executable
    {
        $depth = 1;

        // append optional custom subpath for nested executables
        // metadata paths do not reflect real structure so
        // check for real file to get it
        foreach ($paths as $path)
            if (!$this->file->is($root . $path)) {
                $depth += substr_count($path, '/');
                $root .= $path;

                break;
            }

        // recycle file object
        return $this->box->get(
            Executable::class,
            scope: $this->config["scope"],
            file: $this->file,
            directory: $this->directory,
            root: $root,
            depth: $depth
        );
    }

    /**
     * Logs metadata.
     *
     * @param Metadata $metadata
     * @throws Exception
     */
    private function log(Metadata $metadata): void
    {
        $this->log->info(
            $this->box->get(
                Content::class,
                content: $metadata->getContent()
            )
        );
    }
}