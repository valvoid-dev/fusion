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

use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Log\Log;
use Valvoid\Fusion\Tasks\Register\Executable;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Fusion\Wrappers\Link;
use Valvoid\Fusion\Wrappers\System;
use Valvoid\Reflex\Test\Wrapper;

class ExecutableTest extends Wrapper
{
    public function testUnixDependencyDirCleanup(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createStub(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createStub(Log::class);
        $directory = $this->createStub(Directory::class);
        $system = $this->createStub(System::class);

        $file->fake("exists")
            ->expect(file: "#root")
            ->return(true)
            ->fake("is")
            ->expect(file: "#root/#f0")
            ->return(true)
            ->expect(file: "#root/#f1")
            ->expect(file: "#root/#d0")
            ->return(false) // custom dir
            ->fake("open")
            ->expect(file: "#root/#f0")
            ->return("#resource")
            ->expect(file: "#root/#f1")
            ->fake("getLine")
            ->expect(stream: "#resource")
            ->return("#shebang")
            ->return("# valvoid/fusion") // marker
            ->return("###") // not fusion file
            ->return(false) // custom files
            ->fake("close")
            ->return(true)
            ->repeat(1)
            ->fake("unlink")
            ->expect(file: "#root/#f0")
            ->return(true);

        $dir->fake("getFilenames")
            ->return(["#f0", "#f1", "#d0"]);

        $system->fake("getOsFamily")
            ->return("Linux");

        new Executable(
            scope: "", // root only
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "#root",
            depth: 1
        );
    }

    public function testUnixDependencyRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $directory = $this->createStub(Directory::class);
        $system = $this->createStub(System::class);

        $prefix = "#!/usr/bin/env php\n" .
            "<?php # valvoid/fusion\n";

        $file->fake("exists")
            ->expect(file: "#root/sub")
            ->return(false)
            ->expect(file: "#root/sub/#f0")
            ->return(false)
            ->expect(file: "#root/sub/#f1")
            ->return(true) // filename taken = collision
            ->repeat(1) // same check in loop
            ->expect(file: "#root/sub/#f1_#i1.1")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0") // fallback int
            ->return(false)
            ->fake("put")
            ->expect(file: "#root/sub/#f0", data: $prefix .
                "require dirname(__FILE__, 2) . '/#d0/#p0/#f0';")
            ->return(1)
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0", data: $prefix .
                "require dirname(__FILE__, 2) . '/#d1/#p1/#f1';")
            ->fake("chmod")
            ->expect(file: "#root/sub/#f0", permissions: 0755)
            ->return(true)
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0", permissions: 0755);

        $dir->fake("create")
            ->expect(dir: "#root/sub")
            ->return(true);

        $link->fake("is")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0")
            ->return(false); // no symlinks inside projects executable dir

        $log->fake("notice")
            ->return(null);

        $system->fake("getOsFamily")
            ->return("Linux");

        $executable = new Executable(
            scope: "", // root only
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "#root/sub",
            depth: 2 // subpath in root
        );

        $executable->register("#i0", "/#d0", "/#p0/#f0");
        $executable->register("#i1/#i1.1", "/#d1", "/#p1/#f1");
    }

    public function testWindowsDependencyRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $directory = $this->createStub(Directory::class);
        $system = $this->createStub(System::class);

        $prefix = "rem valvoid/fusion\r\n";

        $file->fake("exists")
            ->expect(file: "#root/sub")
            ->return(false)
            ->expect(file: "#root/sub/#f0.bat")
            ->return(false)
            ->expect(file: "#root/sub/#f1.bat")
            ->return(true) // filename taken = collision
            ->repeat(1) // same check in loop
            ->expect(file: "#root/sub/#f1_#i1.1.bat")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1.bat")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0.bat") // fallback int
            ->return(false)
            ->fake("put")
            ->expect(file: "#root/sub/#f0.bat", data: $prefix .
                "@php \"%~dp0..\#d0\#p0\#f0\" %*")
            ->return(1)
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0.bat", data: $prefix .
                "@php \"%~dp0..\#d1\#p1\#f1\" %*");

        $dir->fake("create")
            ->expect(dir: "#root/sub")
            ->return(true);

        $link->fake("is")
            ->expect(file: "#root/sub/#f1_#i1.1_#i1_0.bat")
            ->return(false); // no symlinks inside projects executable dir

        $log->fake("notice")
            ->return(null);

        $system->fake("getOsFamily")
            ->return("Windows");

        $executable = new Executable(
            scope: "", // root only
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "#root/sub",
            depth: 2 // subpath in root
        );

        $executable->register("#i0", "/#d0", "/#p0/#f0");
        $executable->register("#i1/#i1.1", "/#d1", "/#p1/#f1");
    }

    public function testUnixSystemRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createStub(Log::class);
        $directory = $this->createMock(Directory::class);
        $system = $this->createMock(System::class);

        $file->fake("exists")
            ->expect(file: "")
            ->return(false)
            // collision tested already
            ->expect(file: "/usr/local/bin/#f0")
            ->fake("open")
            ->expect(file: "/usr/local/bin/#f0")
            ->return("#resource0")
            ->expect(file: "/usr/local/bin/#f1")
            ->return("#resource1")
            ->fake("getLine")
            ->expect(stream: "#resource0")
            ->return("#line0")
            ->return("<?php # valvoid/fusion")
            // subpath target to check offset
            ->return("require '/#s0/#s1/#s2/#s4';")
            ->return("####") // not wrapper files
            ->expect(stream: "#resource1")
            ->repeat(2)
            ->fake("close")
            ->expect(stream: "#resource0")
            ->return(true)
            ->expect(stream: "#resource1")
            ->fake("unlink")
            ->expect(file: "/usr/local/bin/#f0")
            ->return(true)
            ->fake("put")
            ->expect(file: "/usr/local/bin/#f0",
                data: "#!/usr/bin/env php\n" .
                "<?php # valvoid/fusion\n" .
                "require '/#s0/#s1/#s2/#p0/#f0';")
            ->return(1)
            ->fake("chmod")
            ->expect(file: "/usr/local/bin/#f0", permissions: 0755)
            ->return(true);

        $dir->fake("create")
            ->expect(dir: "")
            ->return(true) // deps
            ->fake("is")
            ->expect(dir: "/usr/local/bin")
            ->return(true)
            ->expect(dir: "/usr/local/bin/#f0")
            ->return(false)
            ->expect(dir: "/usr/local/bin/#f1")
            ->expect(dir: "/usr/local/bin/#d0")
            ->return(true)
            ->fake("writable")
            ->expect(dir: "/usr/local/bin")
            ->return(true)
            ->fake("getFilenames")
            ->expect(dir: "/usr/local/bin")
            ->return(["#f0", "#f1", "#d0", "#f2"]);

        $system->fake("getOsFamily")
            ->return("Linux");

        $directory->fake("getRootDir")
            ->return("/#s0/#s1/#s2") // cwd segments
            ->repeat(1);

        $link->fake("is")
            ->expect(file: "/usr/local/bin/#f0")
            ->return(false)
            ->expect(file: "/usr/local/bin/#f1")
            ->expect(file: "/usr/local/bin/#d0")
            ->expect(file: "/usr/local/bin/#f2")
            ->return(true)
            ->expect(file: "/usr/local/bin/#f0")
            ->return(false);

        $executable = new Executable(
            scope: "system",
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "", // deps only
            depth: 0 // deps only
        );

        $executable->register("#i0", "", "/#p0/#f0");
    }

    public function testUnixUserRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $directory = $this->createMock(Directory::class);
        $system = $this->createMock(System::class);

        $file->fake("exists")
            ->expect(file: "")
            ->return(false)
            ->expect(file: "#p1/.local/bin/#f0") // cleanup done in perv test
            ->fake("put")
            ->expect(file: "#p1/.local/bin/#f0",
                data: "#!/usr/bin/env php\n" .
                "<?php # valvoid/fusion\n" .
                "require '/#s0/#s1/#s2/#p0/#f0';")
            ->return(1)
            ->fake("chmod")
            ->expect(file: "#p1/.local/bin/#f0", permissions: 0755)
            ->return(true);

        $dir->fake("create")
            ->expect(dir: "")
            ->return(true)
            ->expect(dir: "#p1/.local/bin")
            ->fake("is")
            ->expect(dir: "#p1/.local/bin")
            ->return(false);

        $link->fake("is")
            ->expect(file: "#p1/.local/bin/#f0")
            ->return(false);  // cleanup done in perv test

        $system->fake("getOsFamily")
            ->return("Linux")
            ->fake("getEnvVariable")
            ->expect(name: "PATH")
            ->return("#p0" . PATH_SEPARATOR. "#p1/.local/bin" .
                PATH_SEPARATOR. "#p2")
            ->expect(name: "HOME")
            ->return("#p1");

        $directory->fake("getRootDir")
            ->return("/#s0/#s1/#s2"); // cwd segments

        $executable = new Executable(
            scope: "user", // root only
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "", // deps only
            depth: 0 // deps only
        );

        $executable->register("#i0", "", "/#p0/#f0");
    }

    public function testWindowsSystemRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $directory = $this->createMock(Directory::class);
        $system = $this->createMock(System::class);

        $file->fake("exists")
            ->expect(file: "")
            ->return(false)
            ->expect(file: "#p1/Valvoid/bin/#f0.bat") // collision already tested
            ->fake("open")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat")
            ->return("#resource0")
            ->expect(file: "#p1/Valvoid/bin/#f1.bat")
            ->return("#resource1")
            ->fake("getLine")
            ->expect(stream: "#resource0")
            ->return("rem valvoid/fusion")
            ->return('@php "/#s0/#s1/#s2/#p0/#f0" %*')
            ->return("###")
            ->expect(stream: "#resource1")
            ->return(false)
            ->fake("close")
            ->expect(stream: "#resource0")
            ->return(true)
            ->expect(stream: "#resource1")
            ->fake("unlink")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat")
            ->return(true)
            ->fake("put")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat",
                data: "rem valvoid/fusion\r\n" .
                "@php \"/#s0/#s1/#s2/#p0/#f0\" %*")
            ->return(1);

        $dir->fake("create")
            ->expect(dir: "")
            ->return(true)
            ->fake("is")
            ->expect(dir: "#p1/Valvoid/bin")
            ->return(true)
            ->expect(dir: "#p1/Valvoid/bin/#f0.bat")
            ->return(false)
            ->expect(dir: "#p1/Valvoid/bin/#f1.bat")
            ->fake("writable")
            ->expect(dir: "#p1/Valvoid/bin")
            ->return(true)
            ->fake("getFilenames")
            ->expect(dir: "#p1/Valvoid/bin")
            ->return(["#f0.bat", "#f1.bat", "#d0", "#f2"]);

        $system->fake("getOsFamily")
            ->return("Windows")
            ->fake("getEnvVariable")
            ->expect(name: "ProgramFiles")
            ->return("#p1")
            ->expect(name: "PATH")
            ->return("#p0" . PATH_SEPARATOR. "#p1/Valvoid/bin" .
                PATH_SEPARATOR. "#p2");

        $directory->fake("getRootDir")
            ->return("/#s0/#s1/#s2") // cwd segments
            ->repeat(1);

        $link->fake("is")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat")
            ->return(false)
            ->expect(file: "#p1/Valvoid/bin/#f1.bat")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat");

        $executable = new Executable(
            scope: "system",
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "", // deps only
            depth: 0 // deps only
        );

        $executable->register("#i0", "", "/#p0/#f0");
    }

    public function testWindowsUserRegistration(): void
    {
        $file = $this->createMock(File::class);
        $link = $this->createMock(Link::class);
        $dir = $this->createMock(Dir::class);
        $log = $this->createMock(Log::class);
        $directory = $this->createMock(Directory::class);
        $system = $this->createMock(System::class);

        $file->fake("exists")
            ->expect(file: "")
            ->return(false)
            ->expect(file: "#p1/Valvoid/bin/#f0.bat") // collision already tested
            ->fake("put")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat",
                data: "rem valvoid/fusion\r\n" .
                "@php \"/#s0/#s1/#s2/#p0/#f0\" %*")
            ->return(1);

        $dir->fake("create")
            ->expect(dir: "")
            ->return(true)
            ->expect(dir: "#p1/Valvoid/bin")
            ->fake("is")
            ->expect(dir: "#p1/Valvoid/bin")
            ->return(false);

        $system->fake("getOsFamily")
            ->return("Windows")
            ->fake("getEnvVariable")
            ->expect(name: "USERPROFILE")
            ->return("#p1")
            ->expect(name: "PATH")
            ->return("#p0" . PATH_SEPARATOR. "#p1/Valvoid/bin" .
                PATH_SEPARATOR. "#p2");

        $directory->fake("getRootDir")
            ->return("/#s0/#s1/#s2"); // cwd segments

        $link->fake("is")
            ->expect(file: "#p1/Valvoid/bin/#f0.bat")
            ->return(false);

        $executable = new Executable(
            scope: "user",
            file: $file,
            link: $link,
            dir: $dir,
            log: $log,
            directory: $directory,
            system: $system,
            root: "", // deps only
            depth: 0 // deps only
        );

        $executable->register("#i0", "", "/#p0/#f0");
    }
}