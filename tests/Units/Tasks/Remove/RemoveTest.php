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

namespace Valvoid\Fusion\Tests\Units\Tasks\Remove;

use Valvoid\Box\Box;
use Valvoid\Fusion\Log\Events\Infos\Content;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Metadata\Internal\Internal;
use Valvoid\Fusion\Tasks\Group;
use Valvoid\Fusion\Tasks\Remove\Remove;
use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Fusion\Wrappers\Link;
use Valvoid\Fusion\Wrappers\System;
use Valvoid\Reflex\Test\Wrapper;

class RemoveTest extends Wrapper
{
    public function testUnixWrapperCleanup(): void
    {
        $box = $this->createMock(Box::class);
        $log = $this->createMock(Log::class);
        $system = $this->createMock(System::class);
        $group = $this->createMock(Group::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);
        $directory = $this->createMock(Directory::class);
        $link = $this->createMock(Link::class);
        $metadata = $this->createMock(Internal::class);
        $content = $this->createStub(Content::class);

        $log->fake("info")
            ->return(null)
            ->repeat(3);

        $box->fake("get")
            ->return($content)
            ->expect(class: Content::class, arguments: ["content" => ["#i0"]])
            ->expect(class: Content::class, arguments: ["content" => ["#i1"]])
            ->expect(class: Content::class, arguments: ["content" => ["#i2"]]);

        $metadata->fake("onDelete")
            ->return(true)
            ->repeat(2)
            ->fake("getContent")
            ->return(["#i0"])
            ->return(["#i1"])
            ->return(["#i2"]);

        $system->fake("getEnvVariable")
            ->expect(name: "HOME")
            ->return("#home");

        $dir->fake("is")
            ->return(true)
            ->expect(dir: "#home/.local/bin")
            ->expect(dir: "/usr/local/bin")
            ->expect(dir: "#home/.local/bin/#f1")
            ->return(true)
            ->expect(dir: "#home/.local/bin/#f2")
            ->return(false)
            ->expect(dir: "/usr/local/bin/#f3")
            ->fake("getFilenames")
            ->expect(dir: "#home/.local/bin")
            ->return(["#f0", "#f1", "#f2"])
            ->expect(dir: "/usr/local/bin")
            ->return(["#f3"]);

        $file->fake("open")
            ->expect(file: "#home/.local/bin/#f2")
            ->return("#f2-handle")
            ->expect(file: "/usr/local/bin/#f3")
            ->return("#f3-handle")
            ->fake("getLine")
            ->expect(stream: "#f2-handle")
            ->return("#f2-shebang")
            ->return("# valvoid/fusion")
            ->return("require '#r/o/o/t/#f2-executable';")
            ->return("#f3-shebang")
            ->expect(stream: "#f3-handle")
            ->return("# valvoid/fusion")
            // other package
            ->return("require '#r/o/o/#f3-executable';")
            ->fake("close")
            ->expect(stream: "#f2-handle")
            ->return(true)
            ->expect(stream: "#f3-handle")
            ->fake("unlink")
            ->expect(file: "#home/.local/bin/#f2")
            ->return(true);

        $link->fake("is")
            ->expect(file: "#home/.local/bin/#f0")
            ->return(true)
            ->expect(file: "#home/.local/bin/#f1")
            ->return(false)
            ->expect(file: "#home/.local/bin/#f2")
            ->expect(file: "/usr/local/bin/#f3");

        $group->fake("getInternalMetas")
            ->return([
                "#i0" => $metadata,
                "#i1" => $metadata,
                "#i2" => $metadata,
            ]);

        $directory->fake("getRootDir")
            ->return("#r/o/o/t")
            ->repeat(1)
            ->fake("delete")
            ->expect(file: "#r/o/o/t");

        $system->fake("getOsFamily")
            ->return("Linux");

        (new Remove(
            box: $box,
            log: $log,
            system: $system,
            group: $group,
            dir: $dir,
            file: $file,
            directory: $directory,
            link: $link,
            config: []

        ))->execute();
    }

    public function testWindowsWrapperCleanup(): void
    {
        $box = $this->recycleMock(Box::class);
        $log = $this->recycleMock(Log::class);
        $system = $this->createMock(System::class);
        $group = $this->recycleMock(Group::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);
        $directory = $this->createMock(Directory::class);
        $link = $this->createMock(Link::class);

        $system->fake("getEnvVariable")
            ->expect(name: "USERPROFILE")
            ->return("#userprofile")
            ->expect(name: "ProgramFiles")
            ->return("#programfiles");

        $dir->fake("is")
            ->return(true)
            ->expect(dir: "#userprofile/Valvoid/bin")
            ->expect(dir: "#programfiles/Valvoid/bin")
            ->expect(dir: "#userprofile/Valvoid/bin/#f1.bat")
            ->return(true)
            ->expect(dir: "#userprofile/Valvoid/bin/#f2.bat")
            ->return(false)
            ->expect(dir: "#programfiles/Valvoid/bin/#f3.bat")
            ->fake("getFilenames")
            ->expect(dir: "#userprofile/Valvoid/bin")
            ->return(["#f0.bat", "#f1.bat", "#f2.bat"])
            ->expect(dir: "#programfiles/Valvoid/bin")
            ->return(["#f3.bat"]);

        $file->fake("open")
            ->expect(file: "#userprofile/Valvoid/bin/#f2.bat")
            ->return("#f2-handle")
            ->expect(file: "#programfiles/Valvoid/bin/#f3.bat")
            ->return("#f3-handle")
            ->fake("getLine")
            ->expect(stream: "#f2-handle")
            ->return("rem valvoid/fusion")
            ->return("@php \"#r/o/o/t/#f2-executable\" %*")

            ->return("rem valvoid/fusion")
            ->expect(stream: "#f3-handle")
            // other package
            ->return("@php \"#r/o/o/#f3-executable\" %*")
            ->fake("close")
            ->expect(stream: "#f2-handle")
            ->return(true)
            ->expect(stream: "#f3-handle")
            ->fake("unlink")
            ->expect(file: "#userprofile/Valvoid/bin/#f2.bat")
            ->return(true);

        $link->fake("is")
            ->expect(file: "#userprofile/Valvoid/bin/#f0.bat")
            ->return(true)
            ->expect(file: "#userprofile/Valvoid/bin/#f1.bat")
            ->return(false)
            ->expect(file: "#userprofile/Valvoid/bin/#f2.bat")
            ->expect(file: "#programfiles/Valvoid/bin/#f3.bat");

        $directory->fake("getRootDir")
            ->return("#r/o/o/t")
            ->repeat(1)
            ->fake("delete")
            ->expect(file: "#r/o/o/t");

        $system->fake("getOsFamily")
            ->return("Windows");

        (new Remove(
            box: $box,
            log: $log,
            system: $system,
            group: $group,
            dir: $dir,
            file: $file,
            directory: $directory,
            link: $link,
            config: []

        ))->execute();
    }
}