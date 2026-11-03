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

namespace Valvoid\Fusion\Tests\Units\Util\Reference;

use Valvoid\Fusion\Util\Reference\Normalizer;
use Valvoid\Reflex\Test\Wrapper;

class NormalizerTest extends Wrapper
{
    private array $versions = [
        "3.0.0" => ["major" => 3, "minor" => 0, "patch" => 0, "release" => "", "build" => ""],
        "2.0.2" => ["major" => 2, "minor" => 0, "patch" => 2, "release" => "", "build" => ""],
        "2.0.1" => ["major" => 2, "minor" => 0, "patch" => 1, "release" => "", "build" => ""],
        "2.0.0" => ["major" => 2, "minor" => 0, "patch" => 0, "release" => "", "build" => ""],
        "1.0.3" => ["major" => 1, "minor" => 0, "patch" => 3, "release" => "", "build" => ""],
        "1.0.2" => ["major" => 1, "minor" => 0, "patch" => 2, "release" => "", "build" => ""],
        "1.0.1" => ["major" => 1, "minor" => 0, "patch" => 1, "release" => "", "build" => ""],
        "1.0.0" => ["major" => 1, "minor" => 0, "patch" => 0, "release" => "", "build" => ""],
        "0.2.0+1" => ["major" => 0, "minor" => 2, "patch" => 0, "release" => "", "build" => "1"],
        "0.2.0-b" => ["major" => 0, "minor" => 2, "patch" => 0, "release" => "b", "build" => ""],
        "0.1.0" => ["major" => 0, "minor" => 1, "patch" => 0, "release" => "", "build" => ""]
    ];

    public function testParenthesesReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 10,
                "minor" => 3,
                "patch" => 0,
                "build" => "",
                "release" => "",
                "sign" => ""

            // OR
            ], "||", [[
                "major" => 2,
                "minor" => 0,
                "patch" => 2,
                "build" => "",
                "release" => "",

                // min over major
                // greater than or equal
                "sign" => ">="

            // OR
            ], "||", [
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // absolute
                "sign" => "=="
            ]]]
        );

        $this->validate($versions)
            ->as([
                "3.0.0" => $this->versions["3.0.0"],
                "2.0.2" => $this->versions["2.0.2"],
                "0.1.0" => $this->versions["0.1.0"]
            ]);
    }

    public function testOrReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // no sign
                // default range (>=0.1.0 && <1.1.0)
                "sign" => ""

            // OR
            ], "||", [
                "major" => 3,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // greater than or equal
                "sign" => ">="
            ]]
        );

        $this->validate($versions)
            ->as([
                "0.2.0+1" => $this->versions["0.2.0+1"],
                "0.1.0" => $this->versions["0.1.0"],
                "3.0.0" => $this->versions["3.0.0"]
            ]);
    }

    public function testAndReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",

                // b > a and
                // empty production > a
                "release" => "a",

                // no sign
                // default range (>=0.0.0 && <1.0.0)
                // all bigger non-breaking changes
                "sign" => ""

            // AND
            ], "&&", [
                "major" => 0,
                "minor" => 2,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // greater than or equal
                "sign" => ">="
            ]]
        );

        $this->validate($versions)
            ->as([
                "0.2.0+1" => $this->versions["0.2.0+1"]
            ]);
    }

    public function testReleaseReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",

                // b > a and
                // empty production > a
                "release" => "a",

                // no sign
                // default range (>=0.0.0 && <1.0.0)
                // all bigger non-breaking changes
                "sign" => ""
            ]]
        );

        $this->validate($versions)
            ->as([
                "0.2.0+1" => $this->versions["0.2.0+1"],
                "0.2.0-b" => $this->versions["0.2.0-b"],
                "0.1.0" => $this->versions["0.1.0"]
            ]);
    }

    public function testDefaultRangeReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",

                // empty
                // production only
                "release" => "",

                // no sign
                // default range (>=0.0.0 && <1.0.0)
                // all bigger non-breaking changes
                "sign" => ""
            ]]
        );

        $this->validate($versions)
            ->as([
                "0.2.0+1" => $this->versions["0.2.0+1"],
                "0.1.0" => $this->versions["0.1.0"]
            ]);
    }

    public function testAbsoluteReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 1,
                "minor" => 0,
                "patch" => 0,
                "release" => "",
                "build" => "",

                // absolute
                "sign" => "=="
            ]]
        );

        $this->validate($versions)
            ->as([
                "1.0.0" => $this->versions["1.0.0"]
            ]);
    }

    public function testEmptyAndReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 3,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // absolute
                "sign" => "=="

            // AND
            ], "&&", [
                "major" => 2,
                "minor" => 0,
                "patch" => 2,
                "build" => "",
                "release" => "",

                // absolute
                "sign" => "=="
            ]]
        );

        $this->validate($versions)
            ->as([]);
    }

    public function testExclusionReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 2,
                "minor" => 0,
                "patch" => 2,
                "release" => "",
                "build" => "",

                // absolute exclusion
                "sign" => "!="
            ]]
        );

        $this->validate($versions)
            ->as([
                "3.0.0" => $this->versions["3.0.0"],
                "2.0.1" => $this->versions["2.0.1"],
                "2.0.0" => $this->versions["2.0.0"],
                "1.0.3" => $this->versions["1.0.3"],
                "1.0.2" => $this->versions["1.0.2"],
                "1.0.1" => $this->versions["1.0.1"],
                "1.0.0" => $this->versions["1.0.0"],
                "0.2.0+1" => $this->versions["0.2.0+1"],
                "0.2.0-b" => $this->versions["0.2.0-b"],
                "0.1.0" => $this->versions["0.1.0"],
            ]);
    }

    public function testNestedAndReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[[ // group
                "major" => 2,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // greater than or equal
                "sign" => ">="

            // AND
            ], "&&", [
                "major" => 3,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // smaller than
                "sign" => "<"

            // OR
            ], "||", [
                "major" => 0,
                "minor" => 1,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // absolute
                "sign" => "=="
            ]]]
        );

        $this->validate($versions)
            ->as([
                "2.0.2" => $this->versions["2.0.2"],
                "2.0.1" => $this->versions["2.0.1"],
                "2.0.0" => $this->versions["2.0.0"],
                "0.1.0" => $this->versions["0.1.0"]
            ]);
    }

    public function testOverlappingOrReference(): void
    {
        $versions = Normalizer::getFilteredVersions(
            $this->versions, [[
                "major" => 2,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // greater than or equal
                "sign" => ">="

            // OR
            ], "||", [
                "major" => 3,
                "minor" => 0,
                "patch" => 0,
                "build" => "",
                "release" => "",

                // greater than or equal
                "sign" => ">="
            ]]
        );

        $this->validate($versions)
            ->as([
                "3.0.0" => $this->versions["3.0.0"],
                "2.0.2" => $this->versions["2.0.2"],
                "2.0.1" => $this->versions["2.0.1"],
                "2.0.0" => $this->versions["2.0.0"],
            ]);
    }
}