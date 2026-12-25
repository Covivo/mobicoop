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

namespace App\User\Filter;

use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGenerator;
use App\User\Entity\User;
use Doctrine\Common\Persistence\ManagerRegistry;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\QueryBuilder;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversNothing
 */
class TokenFilterTest extends TestCase
{
    /**
     * @dataProvider values
     *
     * @param mixed $value
     */
    public function testTheTokenIsNeverPartOfTheQuery(string $filterClass, string $property, $value, string $expected)
    {
        $queryBuilder = (new QueryBuilder($this->createMock(EntityManagerInterface::class)))->select('u')->from(User::class, 'u');
        $filter = new $filterClass($this->createMock(ManagerRegistry::class), null, null, [$property => null]);

        $filter->apply($queryBuilder, new QueryNameGenerator(), User::class, 'get', ['filters' => [$property => $value]]);

        $parameter = $property.'_p1';
        $this->assertStringContainsString('u.'.$property.' = :'.$parameter, $queryBuilder->getDQL());
        $this->assertStringNotContainsString("'", $queryBuilder->getDQL());
        $this->assertSame($expected, $queryBuilder->getParameter($parameter)->getValue());
    }

    public function values(): array
    {
        $cases = [];
        foreach ([[EmailTokenFilter::class, 'emailToken'], [PwdTokenFilter::class, 'pwdToken']] as list($class, $property)) {
            $cases[$property.' token'] = [$class, $property, '123456', '123456'];
            $cases[$property.' injection'] = [$class, $property, "x' OR 'a'='a", "x' OR 'a'='a"];
            $cases[$property.' list'] = [$class, $property, ['x'], ''];
        }

        return $cases;
    }
}
