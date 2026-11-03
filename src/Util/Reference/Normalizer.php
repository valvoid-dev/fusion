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

namespace Valvoid\Fusion\Util\Reference;

use Valvoid\Fusion\Util\Pattern\Interpreter as PatternInterpreter;

/**
 * Reference normalizer util.
 */
class Normalizer
{
    /**
     * Returns versions that pass reference pattern.
     *
     * @param array $versions All versions.
     * @param array $reference Reference pattern to test versions against.
     * @return array<string, array{
     *     build: string,
     *     release: string,
     *     offset: string,
     *     major: string,
     *     minor: string,
     *     patch: string
     * }> Filtered versions.
     */
    public static function getFilteredVersions(array &$versions, array $reference): array
    {
        $intersections = [];
        $groups = [];

        foreach ($reference as $entry)

            // logical OR
            // take current group intersection and
            // reset matches
            if ($entry === "||") {
                if ($groups)
                    $intersections += array_intersect_key(...$groups);

                $groups = [];
            }

            // reference pattern filter
            // group semantic versions that pass it
            elseif (isset($entry["sign"])) {
                $group = [];

                foreach ($versions as $inline => $inflated)
                    if (PatternInterpreter::isMatch($inflated, $entry))
                        $group[$inline] = $inflated;

                $groups[] = $group;

            // logical grouping ()
            // take nested expression
            } elseif ($entry !== "&&")
                $groups[] = self::getFilteredVersions($versions, $entry);

        if ($groups)
            $intersections += array_intersect_key(...$groups);

        return $intersections;
    }
}