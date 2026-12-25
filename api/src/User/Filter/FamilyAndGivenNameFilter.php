<?php
/**
 * Copyright (c) 2019, MOBICOOP. All rights reserved.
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

use ApiPlatform\Core\Bridge\Doctrine\Orm\Filter\AbstractContextAwareFilter;
use ApiPlatform\Core\Bridge\Doctrine\Orm\Util\QueryNameGeneratorInterface;
use App\Utility\Service\RequestValueParser;
use Doctrine\ORM\QueryBuilder;

final class FamilyAndGivenNameFilter extends AbstractContextAwareFilter
{
    // This function is only used to hook in documentation generators (supported by Swagger and Hydra)
    public function getDescription(string $resourceClass): array
    {
        if (!$this->properties) {
            return [];
        }

        $description = [];
        foreach ($this->properties as $property => $strategy) {
            $description[$property] = [
                'property' => $property,
                'type' => 'string',
                'required' => false,
                'swagger' => [
                    'description' => 'Filter by givenName and/or familyName',
                    'name' => 'q',
                    'type' => 'string',
                ],
            ];
        }

        return $description;
    }

    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        if ('q' != $property) {
            return;
        }

        $rootAlias = $queryBuilder->getRootAliases()[0];

        $nameParameter = $queryNameGenerator->generateParameterName('name');

        $queryBuilder
            ->andWhere("{$rootAlias}.givenName LIKE :{$nameParameter} OR {$rootAlias}.familyName LIKE :{$nameParameter} OR CONCAT({$rootAlias}.givenName,' ',{$rootAlias}.familyName) LIKE :{$nameParameter} OR CONCAT({$rootAlias}.familyName,' ',{$rootAlias}.givenName) LIKE :{$nameParameter}")
            ->setParameter($nameParameter, RequestValueParser::contains($value))
        ;
    }
}
