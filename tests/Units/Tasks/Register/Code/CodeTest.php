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

namespace Valvoid\Fusion\Tests\Units\Tasks\Register\Code;

use Valvoid\Fusion\Dir\Dir;
use Valvoid\Fusion\Tasks\Register\Code\Code;
use Valvoid\Fusion\Wrappers\File;
use Valvoid\Reflex\Test\Wrapper;

class CodeTest extends Wrapper
{
    public function testRegistration(): void
    {
        $file = $this->createMock(File::class);
        $dir = $this->createMock(Dir::class);

        $prefixes = "<?php\nreturn [" .
            "\n\t'Valvoid\Fusion\Tests' => '#p0/tests'," .
            "\n\t'Valvoid\Fusion' => '#p0/src'," .
            "\n\t'Valvoid\Box' => '#p1/src',\n];";

        $file->fake("exists")
            ->expect(file: "#s0/lazy.php")
            ->return(true)
            ->expect(file: "#s0/asap.php")
            ->expect(file: "#s1/lazy.php")
            ->expect(file: "#s1/asap.php")
            ->expect(file: "#s2/lazy.php")
            ->return(false) // files are optional
            ->expect(file: "#s2/asap.php")
            ->fake("require")
            ->expect(file: "#s0/lazy.php")
            ->return([
                'Valvoid\Fusion\Bus\Bus' => '/src/Bus/Bus.php',
                'Valvoid\Fusion\Fusion' => '/src/Fusion.php',

                // test multiple code sources like test
                // longer must be first
                'Valvoid\Fusion\Tests\Units\FusionTest' => '/tests/Units/FusionTest.php',
            ])
            ->expect(file: "#s0/asap.php")
            ->return(["/#f0"])
            ->expect(file: "#s1/lazy.php")
            ->return(['Valvoid\Box\Box' => '/src/Box.php',])
            ->expect(file: "#s1/asap.php")
            ->return([
                "/#f1",
                "/#f1.1"
            ])
            ->fake("get")
            ->expect(file: dirname(__DIR__, 5) .
                "/src/Tasks/Register/Code/Autoloader.php")
            ->return("\$asap = [];\$prefixes = []")
            ->fake("put")
            ->expect(file: "#d0/Autoloader.php",
                data: "\$asap = [" .
                "\n\t\t'#p0/#f0'," .
                "\n\t\t'#p1/#f1'," .
                "\n\t\t'#p1/#f1.1'," .
                "\n\t];\$prefixes = [" .
                "\n\t\t'Valvoid\Fusion\Tests' => '#p0/tests'," .
                "\n\t\t'Valvoid\Fusion' => '#p0/src'," .
                "\n\t\t'Valvoid\Box' => '#p1/src'," .
                "\n\t]")
            ->return(true)
            ->expect(file: "#s0/prefixes.php", data: $prefixes)
            ->expect(file: "#s1/prefixes.php", data: $prefixes)
            ->expect(file: "#s2/prefixes.php", data: $prefixes);

        $dir->fake("createDir")
            ->expect(dir: "#d0")
            ->return(true);

        $code = new Code($file, $dir);

        $code->collectInflatedCode("#s0", "#p0");
        $code->collectInflatedCode("#s1", "#p1");
        $code->collectInflatedCode("#s2", "#p3");
        $code->writeAutoloader("#d0", "#path"); // root package
        $code->writePrefixes(); // per package state
    }
}