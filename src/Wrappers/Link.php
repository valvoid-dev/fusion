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
 * Abstract standard link logic.
 */
class Link
{
    /**
     * Checks whether a file is a symbolic link.
     *
     * @param string $file File to check.
     * @return bool True if the file exists and is a symbolic link, false otherwise.
     */
    public function is(string $file): bool
    {
        return is_link($file);
    }

    /**
     * Creates a symbolic link.
     *
     * @param string $target Target of the link.
     * @param string $link The link name.
     * @return bool true on success or false on failure.
     */
    public function create(string $target, string $link): bool
    {
        return symlink($target, $link);
    }

    /**
     * Deletes a file.
     *
     * @param string $file Path to the file.
     * @return bool true on success or false on failure.
     */
    public function delete(string $file): bool
    {
        return unlink($file);
    }

    /**
     * Returns the target of a symbolic link.
     *
     * @param string $file The symbolic link path.
     * @return string|false the contents of the symbolic link path or false on error.
     */
    public function getTarget(string $file): string|false
    {
        return readlink($file);
    }
}