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

use Autoloader;
use Valvoid\Box\Box;
use Valvoid\Reflex\Test\Wrapper;

class AutoloaderTest extends Wrapper
{
    private string $root;

    public function __construct(Box $box)
    {
        $this->root = realpath(__DIR__ . "/../../../../../src/Tasks/Register/Code");
        require "$this->root/Autoloader.php";

        parent::__construct($box);
    }

    public function testRoot()
    {
        $autoloader = new Autoloader;

        $this->validate($autoloader->getRoot())
            ->as(dirname($this->root, 2));
    }

    public function testCallback(): void
    {
        $autoloader = new Autoloader;
        $fixture = "Valvoid\\Fusion\\Tests\\Units\\Tasks\\Register\\Code\\LazyFixture";

        $autoloader->addPrefix('Valvoid\Fusion\Tests', '/tests');

        $this->validate($autoloader->register())
            ->as(true);

        $this->validate(class_exists($fixture))
            ->as(true);

        $this->validate($autoloader->unregister())
            ->as(true);
    }

    public function testPrefix()
    {
        $autoloader = new Autoloader;

        $autoloader->addPrefix("#prefix0", "#p0");
        $autoloader->addPrefix("#prefix0\\#0.1", "#p1");

        $this->validate($autoloader->getPrefixes())
            ->as([ // longer must match first
                "#prefix0\\#0.1" => "#p1",
                "#prefix0" => "#p0",
            ]);
    }
}