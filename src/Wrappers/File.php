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
 * Abstract standard file logic.
 */
class File
{
    /**
     * Writes data to file.
     *
     * @param string $file File.
     * @param mixed $data Data.
     * @return int|false The function returns the number of
     * bytes that were written to the file, or false on failure.
     */
    public function put(string $file, mixed $data, int $flags = 0, $context = null): int|false
    {
        return file_put_contents($file, $data, $flags, $context);
    }

    /**
     * Checks whether a file or directory exists.
     *
     * @param string $file File.
     * @return bool True if the file exists, false otherwise.
     */
    public function exists(string $file): bool
    {
        return file_exists($file);
    }

    /**
     * Reads entire file into a string.
     *
     * @param string $file File.
     * @return string|false The function returns the read
     * data or false on failure.
     */
    public function get(string $file): string|false
    {
        return file_get_contents($file);
    }

    /**
     * Returns required file content.
     *
     * @param string $file File.
     * @param mixed ...$variables Variable to extract.
     * @return mixed Content.
     */
    public function require(string $file, mixed ...$variables): mixed
    {
        if ($variables) {
            extract(...$variables);
            unset($variables);
        }

        return require $file;
    }

    /**
     * Returns included file content.
     *
     * @param string $file File.
     * @return mixed Content.
     */
    public function include(string $file): mixed
    {
        return include $file;
    }

    /**
     * Tells whether the filename is a regular file
     *
     * @param string $file Path to the file.
     * @return bool true if the filename exists and is a regular file,
     * false otherwise.
     */
    public function is(string $file): bool
    {
        return is_file($file);
    }

    /**
     * Deletes a file
     *
     * @param string $file Path to the file.
     * @return bool true on success or false on failure.
     */
    public function unlink(string $file): bool
    {
        return unlink($file);
    }

    /**
     * Copies file
     *
     * @param string $from Path to the source file.
     * @param string $to The destination path.
     * @return bool true on success or false on failure.
     */
    public function copy(string $from, string $to): bool
    {
        return copy($from, $to);
    }

    /**
     * Gets file modification time
     *
     * @param string $file Path to the file.
     * @return int|false the time the file was last modified,
     * or false on failure. The time is returned as a Unix
     * timestamp, which is suitable for the date function.
     */
    public function time(string $file): int|false
    {
        return filemtime($file);
    }

    /**
     * Generate a hash value using the contents of a given file
     *
     * @param string $algo Name of selected hashing algorithm
     * @param string $file URL describing location of file to be hashed; Supports fopen wrappers.
     * @param bool $binary [optional] When set to <b>TRUE</b>, outputs raw binary data.
     * <b>FALSE</b> outputs lowercase hexits.
     * @return string|false a string containing the calculated message digest as lowercase hexits
     *  unless <i>binary</i> is set to true in which case the raw
     *  binary representation of the message digest is returned.
     */
    public function hash(string $algo, string $file, bool $binary): string|false
    {
        return hash_file($algo, $file, $binary);
    }

    /**
     * Changes file mode.
     *
     * @param string $file Path to the file.
     * @param int $permissions Thre octal number.
     * @return bool True on success or false on failure.
     */
    public function chmod(string $file, int $permissions): bool
    {
        return chmod($file, $permissions);
    }

    /**
     * Returns file permissions.
     *
     * @param string $file Path to the file.
     * @return int|false the permissions on the file, or false on failure.
     */
    public function permissions(string $file):  int|false
    {
        return fileperms($file);
    }

    /**
     * Opens file.
     *
     * @param string $file Path to the file.
     * @param string $mode The mode parameter specifies the type of access
     * you require to the stream.
     * @return resource|false a file pointer resource on success,
     * or false on error.
     */
    public function open(string $file, string $mode)
    {
        return fopen($file, $mode);
    }

    /**
     * Gets line from file pointer.
     *
     * @param resource $stream The file pointer must be valid, and must
     * point to a file successfully opened by fopen() or fsockopen()
     * (and not yet closed by fclose()).
     * @param int|null $length [optional]
     * Reading ends when length - 1 bytes have been
     * read, on a newline (which is included in the return value), or on EOF
     * (whichever comes first). If no length is specified, it will keep
     * reading from the stream until it reaches the end of the line.
     * @return string|false a string of up to length - 1 bytes read from
     * the file pointed to by handle. If an error occurs, returns false.
     */
    public function getLine($stream, ?int $length = null): string|false
    {
        return fgets($stream, $length);
    }

    /**
     * Closes an open file pointer.
     *
     * @param resource $stream The file pointer must be valid, and
     * must point to a file successfully opened by fopen or fsockopen.
     * @return bool true on success or false on failure.
     */
    public function close($stream): bool
    {
        return fclose($stream);
    }
}