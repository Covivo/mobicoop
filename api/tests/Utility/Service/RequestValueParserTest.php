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

use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class RequestValueParserTest extends TestCase
{
    /**
     * @dataProvider identifiers
     *
     * @param mixed $value
     */
    public function testId($value, int $expected)
    {
        $this->assertSame($expected, RequestValueParser::id($value));
    }

    public function identifiers(): array
    {
        return [
            [12, 12], ['12', 12], ['/territories/12', 12], ['territories/12', 12],
            ['', 0], [null, 0], [['12'], 0], ['12 OR 1=1', 0], ['1) OR (1=1', 0], ['/territories/12 OR 1', 0], ['-1', 0], ["12\n", 12],
        ];
    }

    public function testOtherValues()
    {
        $this->assertSame([1, 2, 0], RequestValueParser::ids(['a' => '1', 'b' => '/x/2', 'c' => "3'"]));
        $this->assertSame([4], RequestValueParser::ids('4'));
        $this->assertSame('%a%', RequestValueParser::contains('a'));
        $this->assertSame('', RequestValueParser::text(['a']));
        $this->assertSame('DESC', RequestValueParser::direction('desc'));
        $this->assertSame('ASC', RequestValueParser::direction('desc, (select 1)'));
        $this->assertSame('ASC', RequestValueParser::direction(['desc']));
    }
}
