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

namespace Valvoid\Fusion\Tests\Units\Tasks\Shift;

use Valvoid\Fusion\Dir\Dir as Directory;
use Valvoid\Fusion\Tasks\Shift\Executable;
use Valvoid\Fusion\Wrappers\Dir;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class ExecutableTest extends Wrapper
{
    public function testRootShift(): void
    {
        $directory = $this->createMock(Directory::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);

        $directory->fake("getStateDir")
            ->return("/#s")
            ->fake("getRootDir")
            ->return("/#r")
            ->fake("copy")
            ->expect(from: "/#s/#f0", to: "/#r/#f0")
            ->expect(from: "/#s/#f1", to: "/#r/#f1");

        $dir->fake("is")
            ->expect(dir: "/#s/#p0")
            ->return(false)
            ->expect(dir: "/#s/#p1")
            ->fake("getFilenames")
            ->return(["#f0", "#f1", "#d0"]);

        $file->fake("is")
            ->expect(file: "/#s/#f0")
            ->return(true)
            ->expect(file: "/#s/#f1")
            ->expect(file: "/#s/#d0")
            ->return(false)
            ->fake("open")
            ->expect(file: "/#s/#f0")
            ->return("#resource0")
            ->expect(file: "/#s/#f1")
            ->return("#resource1")
            ->fake("getLine")
            ->expect(stream: "#resource0")
            ->return("# valvoid/fusion")
            ->return(false)
            ->return("rem valvoid/fusion")
            ->expect(stream: "#resource1")
            ->return(false)
            ->fake("close")
            ->expect(stream: "#resource0")
            ->return(true)
            ->expect(stream: "#resource1");

        $executable = new Executable(
            directory: $directory,
            dir: $dir,
            file: $file,
            paths: ["/#p0", "/#p1"]
        );

        $executable->shift();
    }

    public function testCustomRootShift(): void
    {
        $directory = $this->createMock(Directory::class);
        $dir = $this->createMock(Dir::class);
        $file = $this->createMock(File::class);

        $directory->fake("getStateDir")
            ->return("/#s")
            ->fake("getRootDir")
            ->return("/#r")
            ->fake("createDir")
            ->expect(dir: "/#r/#p1")
            ->return(true)
            ->fake("copy")
            ->expect(from: "/#s/#p1/#f0", to: "/#r/#p1/#f0")
            ->expect(from: "/#s/#p1/#f1", to: "/#r/#p1/#f1");

        $dir->fake("is")
            ->expect(dir: "/#s/#p0")
            ->return(false)
            ->expect(dir: "/#s/#p1")
            ->return(true)
            ->fake("getFilenames")
            ->return(["#f0", "#f1", "#d0"]);

        $file->fake("is")
            ->expect(file: "/#s/#p1/#f0")
            ->return(true)
            ->expect(file: "/#s/#p1/#f1")
            ->expect(file: "/#s/#p1/#d0")
            ->return(false)
            ->fake("open")
            ->expect(file: "/#s/#p1/#f0")
            ->return("#resource0")
            ->expect(file: "/#s/#p1/#f1")
            ->return("#resource1")
            ->fake("getLine")
            ->expect(stream: "#resource0")
            ->return("# valvoid/fusion")
            ->return(false)
            ->return("rem valvoid/fusion")
            ->expect(stream: "#resource1")
            ->return(false)
            ->fake("close")
            ->expect(stream: "#resource0")
            ->return(true)
            ->expect(stream: "#resource1");

        $executable = new Executable(
            directory: $directory,
            dir: $dir,
            file: $file,
            paths: ["/#p0", "/#p1"]
        );

        $executable->shift();
    }
}