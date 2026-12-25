<?php
/**
 * Copyright (c) 2022, MOBICOOP. All rights reserved.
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
use App\User\Entity\IdentityProof;
use App\User\Entity\User;
use App\Utility\Service\RequestValueParser;
use Doctrine\ORM\QueryBuilder;

final class IdentityStatusFilter extends AbstractContextAwareFilter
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
                    'description' => 'Filter for identity status',
                    'name' => 'identityStatus',
                    'type' => 'integer',
                ],
            ];
        }

        return $description;
    }

    protected function filterProperty(string $property, $value, QueryBuilder $queryBuilder, QueryNameGeneratorInterface $queryNameGenerator, string $resourceClass, string $operationName = null)
    {
        if ('identityStatus' != $property) {
            return;
        }

        $statuses = array_map('intval', is_array($value) ? array_filter($value, 'is_scalar') : [RequestValueParser::text($value)]);
        $statusesParameter = $queryNameGenerator->generateParameterName('identityStatuses');

        $where = 'u.identityStatus IN (:'.$statusesParameter.')';
        if (is_array($value) && in_array(IdentityProof::STATUS_NONE, $statuses, true)) {
            $where .= ' OR u.identityStatus IS NULL';
        }

        $queryBuilder
            ->andWhere($where)
            ->setParameter($statusesParameter, $statuses)
            ->andWhere('u.status != :status')
            ->setParameter('status', User::STATUS_PSEUDONYMIZED)
        ;
    }
}
