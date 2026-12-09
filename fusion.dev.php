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

return [
    "structure" => [
        "/configs" => [
            "/reflex.php" => ":valvoid/reflex/config"
        ],

        "valvoid.com/valvoid" => [

            // reset recursive build
            // its already latest dev state
            "fusion" => null,
            "/dependencies" => "reflex/1.1.0",
        ],

        // use custom name for development executable
        // to avoid conflict with production
        // otherwise Fusion will auto resolve to fusion_valvoid
        "/fusion" => null,
        "/fusion_dev" => "executable"
    ]
];