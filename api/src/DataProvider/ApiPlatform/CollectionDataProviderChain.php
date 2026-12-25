<?php

/**
 * Copyright (c) 2018, MOBICOOP. All rights reserved.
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

namespace App\DataProvider\ApiPlatform;

use ApiPlatform\Core\DataProvider\ContextAwareCollectionDataProviderInterface;
use ApiPlatform\Core\DataProvider\RestrictedDataProviderInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Runs the first collection data provider supporting the operation.
 *
 * A provider may return something other than a list (null, an object or a Response). The result is then kept
 * on the request, for ReadListener to use it as the data of the operation.
 */
class CollectionDataProviderChain implements ContextAwareCollectionDataProviderInterface
{
    public const RESULT_ATTRIBUTE = '_collection_result';

    private $dataProviders;
    private $requestStack;

    public function __construct(iterable $dataProviders, RequestStack $requestStack)
    {
        $this->dataProviders = $dataProviders;
        $this->requestStack = $requestStack;
    }

    public function getCollection(string $resourceClass, string $operationName = null, array $context = []): iterable
    {
        foreach ($this->dataProviders as $dataProvider) {
            if ($dataProvider instanceof RestrictedDataProviderInterface
                && !$dataProvider->supports($resourceClass, $operationName, $context)) {
                continue;
            }

            $result = $dataProvider->getCollection($resourceClass, $operationName, $context);

            if (is_iterable($result)) {
                return $result;
            }

            if ($request = $this->requestStack->getCurrentRequest()) {
                $request->attributes->set(self::RESULT_ATTRIBUTE, $result);
            }

            return [];
        }

        return [];
    }
}
