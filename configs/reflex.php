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

$root = dirname(__DIR__);
$config = [
    "units" => [
        "ignore" => "$root/src/Wrappers",
        "tests" =>  "$root/tests/Units"
    ],
    "integrations" => [
        "tests" =>  "$root/tests/Integrations",
    ]
];

if (extension_loaded("xdebug"))
    $config["units"]["code"] = "$root/src";

return $config;