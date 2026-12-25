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
use App\Community\Filter\TerritoryFilter as CommunityTerritoryFilter;
use App\Event\Filter\TerritoryFilter as EventTerritoryFilter;
use App\RelayPoint\Filter\TerritoryFilter as RelayPointTerritoryFilter;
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
class FilterInjectionTest extends TestCase
{
    private const PAYLOAD = "7' OR INJECTED='1";

    /**
     * @dataProvider filters
     *
     * @param mixed $value
     */
    public function testARequestValueIsNeverPartOfTheQuery(string $filterClass, string $property, $value)
    {
        $queryBuilder = $this->apply($filterClass, $property, $value);

        $this->assertStringContainsString('WHERE', $queryBuilder->getDQL());
        $this->assertStringNotContainsString('INJECTED', $queryBuilder->getDQL());
    }

    public function filters(): array
    {
        $point = json_encode(['lat' => self::PAYLOAD, 'lgt' => self::PAYLOAD]);

        return [
            [LoginFilter::class, 'login', self::PAYLOAD],
            [EmailTokenFilter::class, 'emailToken', self::PAYLOAD],
            [PwdTokenFilter::class, 'pwdToken', self::PAYLOAD],
            [UnsubscribeTokenFilter::class, 'unsubscribeToken', self::PAYLOAD],
            [FamilyAndGivenNameFilter::class, 'q', self::PAYLOAD],
            [IdentityStatusFilter::class, 'identityStatus', self::PAYLOAD],
            [IdentityStatusFilter::class, 'identityStatus', ['0', self::PAYLOAD, ['x']]],
            [IsInCommunityFilter::class, 'communitiesExclude', self::PAYLOAD],
            [ODRangeOriginFilter::class, 'origin', $point],
            [ODRangeOriginFilter::class, 'origin', self::PAYLOAD],
            [ODRangeDestinationFilter::class, 'destination', $point],
            [DirectionTerritoryFilter::class, 'directionTerritory', '/territories/'.self::PAYLOAD],
            [HomeAddressDirectionTerritoryFilter::class, 'homeAddressDirectionTerritory', self::PAYLOAD],
            [HomeAddressTerritoryFilter::class, 'homeAddressTerritory', self::PAYLOAD],
            [HomeAddressWaypointTerritoryFilter::class, 'homeAddressWaypointTerritory', self::PAYLOAD],
            [ODTerritoryFilter::class, 'oDTerritory', self::PAYLOAD],
            [WaypointTerritoryFilter::class, 'waypointTerritory', self::PAYLOAD],
            [CommunityTerritoryFilter::class, 'territory', ['/territories/3', self::PAYLOAD]],
            [EventTerritoryFilter::class, 'territory', ['/territories/3', self::PAYLOAD]],
            [RelayPointTerritoryFilter::class, 'territory', ['/territories/3', self::PAYLOAD]],
        ];
    }

    /**
     * @dataProvider territoryFilters
     */
    public function testATerritoryIsFoundByIdentifierOrIri(string $filterClass, string $property)
    {
        foreach (['12', '/territories/12'] as $value) {
            $this->assertSame(12, $this->apply($filterClass, $property, $value)->getParameter('territory_p1')->getValue());
        }
    }

    public function territoryFilters(): array
    {
        return [
            [DirectionTerritoryFilter::class, 'directionTerritory'],
            [HomeAddressDirectionTerritoryFilter::class, 'homeAddressDirectionTerritory'],
            [HomeAddressTerritoryFilter::class, 'homeAddressTerritory'],
            [HomeAddressWaypointTerritoryFilter::class, 'homeAddressWaypointTerritory'],
            [ODTerritoryFilter::class, 'oDTerritory'],
            [WaypointTerritoryFilter::class, 'waypointTerritory'],
        ];
    }

    public function testUsersWithoutIdentityStatusAreFoundWithTheNoneStatus()
    {
        $this->assertStringContainsString('IS NULL', $this->apply(IdentityStatusFilter::class, 'identityStatus', ['0', '1'])->getDQL());
        $this->assertStringNotContainsString('IS NULL', $this->apply(IdentityStatusFilter::class, 'identityStatus', ['1', '2'])->getDQL());
    }

    private function apply(string $filterClass, string $property, $value): QueryBuilder
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->method('getExpressionBuilder')->willReturn(new \Doctrine\ORM\Query\Expr());
        $queryBuilder = (new QueryBuilder($em))->select('u')->from(User::class, 'u');
        $filter = new $filterClass($this->createMock(ManagerRegistry::class), null, null, [$property => null]);
        $filter->apply($queryBuilder, new QueryNameGenerator(), User::class, 'get', ['filters' => [$property => $value]]);

        return $queryBuilder;
    }
}
