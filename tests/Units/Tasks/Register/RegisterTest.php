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

namespace Valvoid\Fusion\Tests\Units\Tasks\Register;

use Valvoid\Box\Box;
use Valvoid\Fusion\Dir\Dir;
use Valvoid\Fusion\Log\Events\Infos\Content;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Metadata\External\External;
use Valvoid\Fusion\Metadata\Internal\Category as InternalCategory;
use Valvoid\Fusion\Metadata\External\Category as ExternalCategory;
use Valvoid\Fusion\Metadata\Internal\Internal;
use Valvoid\Fusion\Tasks\Group;
use Valvoid\Fusion\Tasks\Register\Code\Code;
use Valvoid\Fusion\Tasks\Register\Executable;
use Valvoid\Fusion\Tasks\Register\Register;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class RegisterTest extends Wrapper
{
    public function testNestedExecutableRoot(): void
    {
        $box = $this->createMock(Box::class);
        $group = $this->createMock(Group::class);
        $directory = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $file = $this->createMock(File::class);
        $internal = $this->createMock(Internal::class);
        $content = $this->createMock(Content::class);
        $executable = $this->createMock(Executable::class);
        $code = $this->createMock(Code::class);
        $task = new Register(
            box: $box,
            group: $group,
            directory: $directory,
            log: $log,
            file: $file,
            config: ["scope" => "#scope"]
        );

        $group->fake("hasDownloadable")
            ->return(false)
            ->fake("getRootMetadata")
            ->return($internal)
            ->fake("getInternalMetas")
            ->return([
                "i0" => $internal,
                "i1" => $internal,
            ]);

        $internal->fake("getExecutablePaths")
            ->return(["/#e0"]) // init executable
            ->repeat(1) // loop call
            ->return(["/#e1", "/#e1.1"])
            ->fake("getCategory")
            ->return(InternalCategory::RECYCLABLE)
            ->repeat(1)
            ->fake("getContent")
            ->return(["###"])
            ->repeat(1)
            ->fake("getSource")
            ->return("/#s0")
            ->return("/#s1")
            ->fake("getStatefulPath")
            ->return("/#c0")
            ->return("/#c1")
            ->return("/#c0") // autoloader
            ->fake("getDir")
            ->return("") // root
            ->return("/#deps/i1");

        $log->fake("info")
            ->return(null)
            ->repeat(2);

        $box->fake("get")
            ->return($executable)
            ->expect(class: Executable::class,
                arguments: [
                    "scope" => "#scope",
                    "file" => $file,
                    "directory" => $directory,
                    "root" => "/#root/#e0", // subpath
                    "depth" => 2])
            ->return($code)
            ->expect(class: Code::class,
                arguments: [
                    "file" => $file,
                    "directory" => $directory])

            ->return($content)
            ->expect(class: Content::class,
                arguments: ["content" => ["###"]])
            ->repeat(1);

        $code->fake("collectInflatedCode")
            ->expect(state: "/#s0/#c0", path: "") // root = ""
            ->expect(state: "/#s1/#c1", path: "/#deps/i1") // deps
            ->fake("writeAutoloader")
            ->expect(dir: "#stateful", path: "/#c0")
            ->fake("writePrefixes")
            ->expect();

        $executable->fake("register")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1.1");

        $directory->fake("getRootDir")
            ->return("/#root")
            ->fake("getStatefulDir")
            ->return("#stateful");

        // collect executables in subpath
        $file->fake("is")
            ->expect(file: "/#root/#e0")
            ->return(false)
            ->expect(file: "/#s0/#e0")
            ->expect(file: "/#s1/#e1")
            ->return(true)
            ->expect(file: "/#s1/#e1.1");

        $task->execute();
    }

    public function testRegisterCurrentState(): void
    {
        $box = $this->createMock(Box::class);
        $group = $this->createMock(Group::class);
        $directory = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $file = $this->createMock(File::class);
        $internal = $this->createMock(Internal::class);
        $content = $this->createMock(Content::class);
        $executable = $this->createMock(Executable::class);
        $code = $this->createMock(Code::class);
        $task = new Register(
            box: $box,
            group: $group,
            directory: $directory,
            log: $log,
            file: $file,
            config: ["scope" => "#scope"]
        );

        $group->fake("hasDownloadable")
            ->return(false)
            ->fake("getRootMetadata")
            ->return($internal)
            ->fake("getInternalMetas")
            ->return([
                "i0" => $internal,
                "i1" => $internal,
                "i2" => $internal,
                "i3" => $internal // obsolete
            ]);

        $internal->fake("getExecutablePaths")
            ->return(["/#e0"]) // init executable
            ->repeat(1) // loop call
            ->return(["/#e1", "/#e1.1"])
            ->return(["/#e2"])
            ->fake("getCategory")
            ->return(InternalCategory::RECYCLABLE)
            ->repeat(2)
            ->return(InternalCategory::OBSOLETE)
            ->fake("getContent")
            ->return(["###"])
            ->repeat(2)
            ->fake("getSource")
            ->return("/#s0")
            ->return("/#s1")
            ->return("/#s2")
            ->fake("getStatefulPath")
            ->return("/#c0")
            ->return("/#c1")
            ->return("/#c2")
            ->return("/#c0") // autoloader
            ->fake("getDir")
            ->return("") // root
            ->return("/#deps/i1")
            ->return("/#deps/i2");

        $log->fake("info")
            ->return(null)
            ->repeat(3);

        $box->fake("get")
            ->return($executable)
            ->expect(class: Executable::class,
                arguments: [
                    "scope" => "#scope",
                    "file" => $file,
                    "directory" => $directory,
                    "root" => "/#root",
                    "depth" => 1])
            ->return($code)
            ->expect(class: Code::class,
                arguments: [
                    "file" => $file,
                    "directory" => $directory])

            ->return($content)
            ->expect(class: Content::class,
                arguments: ["content" => ["###"]])
            ->repeat(2);

        $code->fake("collectInflatedCode")
            ->expect(state: "/#s0/#c0", path: "") // root = ""
            ->expect(state: "/#s1/#c1", path: "/#deps/i1") // deps
            ->expect(state: "/#s2/#c2", path: "/#deps/i2")
            ->fake("writeAutoloader")
            ->expect(dir: "#stateful", path: "/#c0")
            ->fake("writePrefixes")
            ->expect();

        $executable->fake("register")
            ->expect(id: "i0", dir: "", path: "/#e0")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1.1")
            ->expect(id: "i2", dir: "/#deps/i2", path: "/#e2");

        $directory->fake("getRootDir")
            ->return("/#root")
            ->fake("getStatefulDir")
            ->return("#stateful");

        // no executable path only real files
        $file->fake("is")
            ->expect(file: "/#root/#e0")
            ->return(true)
            ->expect(file: "/#s0/#e0")
            ->expect(file: "/#s1/#e1")
            ->expect(file: "/#s1/#e1.1")
            ->expect(file: "/#s2/#e2");

        $task->execute();
    }

    public function testRegisterNewState(): void
    {
        $box = $this->createMock(Box::class);
        $group = $this->createMock(Group::class);
        $directory = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $file = $this->createMock(File::class);
        $internal = $this->createMock(Internal::class);
        $external = $this->createMock(External::class);
        $content = $this->createMock(Content::class);
        $executable = $this->createMock(Executable::class);
        $code = $this->createMock(Code::class);
        $task = new Register(
            box: $box,
            group: $group,
            directory: $directory,
            log: $log,
            file: $file,
            config: ["scope" => "#scope"]
        );

        $group->fake("hasDownloadable")
            ->return(true)
            ->fake("getRootMetadata")
            ->return($external)
            ->fake("getInternalMetas")
            ->return([
                "i0" => $internal,
                "i3" => $internal
            ])
            ->fake("getExternalMetas")
            ->return([
                "i0" => $external,
                "i1" => $external,
                "i2" => $external
            ]);

        $internal->fake("getCategory")
            ->return(InternalCategory::OBSOLETE)
            ->return(InternalCategory::RECYCLABLE)
            ->fake("getDir")
            ->return("/#deps/i3")
            ->fake("getContent")
            ->return(["###"])
            ->fake("getStatefulPath")
            ->return("/#c3")
            ->fake("getExecutablePaths")
            ->return(["/#e3"]);

        $external->fake("getExecutablePaths")
            ->return(["/#e0"]) // init executable
            ->repeat(1) // loop call
            ->return(["/#e1", "/#e1.1"])
            ->return(["/#e2"])
            ->fake("getId")
            ->return("i0") // box init executable
            ->repeat(1) // autoloader
            ->fake("getCategory")
            ->return(ExternalCategory::DOWNLOADABLE)
            ->repeat(2)
            ->fake("getContent")
            ->return(["###"])
            ->repeat(2)
            ->fake("getStatefulPath")
            ->return("/#c0")
            ->return("/#c1")
            ->return("/#c2")
            ->return("/#c0") // root call
            ->fake("getDir")
            ->return("")
            ->return("/#deps/i1")
            ->return("/#deps/i2");

        $log->fake("info")
            ->return(null)
            ->repeat(4);

        $box->fake("get")
            ->return($executable)
            ->expect(class: Executable::class,
                arguments: [
                    "scope" => "#scope",
                    "file" => $file,
                    "directory" => $directory,
                    "root" => "/#root/i0", // temp state root
                    "depth" => 1])
            ->return($code)
            ->expect(class: Code::class,
                arguments: [
                    "file" => $file,
                    "directory" => $directory])

            ->return($content)
            ->expect(class: Content::class, arguments: ["content" => ["###"]])
            ->repeat(3);

        $directory->fake("getPackagesDir")
            ->return("/#root");

        $code->fake("collectInflatedCode")
            ->expect(state: "/#root/i0/#c0", path: "") // root = ""
            ->expect(state: "/#root/i1/#c1", path: "/#deps/i1") // deps
            ->expect(state: "/#root/i2/#c2", path: "/#deps/i2")

            // complete new state is in cache dir -> so recycle
            ->expect(state: "/#root/i3/#c3", path: "/#deps/i3")
            ->fake("writeAutoloader")
            ->expect(dir: "/#root/i0/#c0", path: "/#c0")
            ->fake("writePrefixes")
            ->expect();

        $executable->fake("register")
            ->expect(id: "i0", dir: "", path: "/#e0")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1")
            ->expect(id: "i1", dir: "/#deps/i1", path: "/#e1.1")
            ->expect(id: "i2", dir: "/#deps/i2", path: "/#e2")
            ->expect(id: "i3", dir: "/#deps/i3", path: "/#e3");

        // no executable path only real files
        $file->fake("is")
            ->expect(file: "/#root/i0/#e0") // box init
            ->return(true)
            ->expect(file: "/#root/i0/#e0") //loop
            ->expect(file: "/#root/i1/#e1")
            ->expect(file: "/#root/i1/#e1.1")
            ->expect(file: "/#root/i2/#e2")
            ->expect(file: "/#root/i3/#e3");

        $task->execute();
    }
}