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

use ApiPlatform\Core\EventListener\ReadListener as ApiPlatformReadListener;
use Symfony\Component\HttpKernel\Event\RequestEvent;

/**
 * Reads the data of the operation, including the collection operations whose result is not a list.
 */
class ReadListener
{
    private $decorated;

    public function __construct(ApiPlatformReadListener $decorated)
    {
        $this->decorated = $decorated;
    }

    public function onKernelRequest(RequestEvent $event): void
    {
        $this->decorated->onKernelRequest($event);

        $attributes = $event->getRequest()->attributes;

        if ($attributes->has(CollectionDataProviderChain::RESULT_ATTRIBUTE)) {
            $attributes->set('data', $attributes->get(CollectionDataProviderChain::RESULT_ATTRIBUTE));
            $attributes->remove(CollectionDataProviderChain::RESULT_ATTRIBUTE);
        }
    }
}
