<?php

/**
 * Copyright (c) 2026, MOBICOOP. All rights reserved.
 * This project is dual licensed under AGPL and proprietary licence.
 ***************************
 *    This program is free software: you can redistribute it and/or modify
 *    it under the terms of the GNU Affero General Public License as
 *    published by the Free Software Foundation, either version 3 of the
 *    License, or (at your option) any later version.
 *
 *    This program is distributed in the hope that it will be useful,
 *    but WITHOUT ANY WARRANTY; without even the implied warranty of
 *    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 *    GNU Affero General Public License for more details.
 *
 *    You should have received a copy of the GNU Affero General Public License
 *    along with this program.  If not, see <gnu.org/licenses>.
 ***************************
 *    Licence MOBICOOP described in the file
 *    LICENSE
 */

namespace App\Utility\Service;

/**
 * Turns raw request values into values that are safe to use as query parameters.
 */
class RequestValueParser
{
    /**
     * Get the identifier of a resource, given as an identifier or as an IRI.
     *
     * @param mixed $value
     *
     * @return int The identifier, 0 if the value holds none
     */
    public static function id($value): int
    {
        if (is_int($value)) {
            return $value;
        }

        return is_string($value) && preg_match('#(?:^|/)(\d+)$#', $value, $matches) ? (int) $matches[1] : 0;
    }

    /**
     * @param mixed $values
     *
     * @return int[]
     */
    public static function ids($values): array
    {
        return array_values(array_map([self::class, 'id'], is_array($values) ? $values : [$values]));
    }

    /**
     * Get the pattern of a "contains" search.
     *
     * @param mixed $value
     */
    public static function contains($value): string
    {
        return '%'.self::text($value).'%';
    }

    /**
     * @param mixed $value
     */
    public static function text($value): string
    {
        return is_scalar($value) ? (string) $value : '';
    }

    /**
     * @param mixed $value
     */
    public static function direction($value): string
    {
        return is_string($value) && 'desc' === strtolower($value) ? 'DESC' : 'ASC';
    }
}
