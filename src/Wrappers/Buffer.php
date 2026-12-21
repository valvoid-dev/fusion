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

namespace Valvoid\Fusion\Wrappers;

/**
 * Output buffer abstraction to improve testability.
 */
class Buffer
{
    /**
     * Activates output buffering.
     *
     * @return bool True on success or false on failure.
     */
    public function activate(): bool
    {
        return ob_start();
    }

    /**
     * Returns current buffer contents and delete current output buffer
     *
     * @return string|false The contents of the output buffer and end output buffering.
     * If output buffering isn't active then false is returned.
     */
    public function get(): string|false
    {
        return ob_get_clean();
    }
}