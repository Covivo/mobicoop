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

namespace App\Image\Service;

use App\Community\Entity\Community;
use App\Editorial\Entity\Editorial;
use App\Event\Entity\Event;
use App\Gamification\Entity\Badge;
use App\Image\Entity\Image;
use App\Image\Exception\OwnerNotFoundException;
use App\MassCommunication\Entity\Campaign;
use App\RelayPoint\Entity\RelayPoint;
use App\RelayPoint\Entity\RelayPointType;
use App\Solidary\Entity\Structure;
use App\User\Entity\User;
use Symfony\Component\Security\Core\Security;

/**
 * An image can only be added, replaced or removed by someone who can edit what it illustrates.
 */
class ImageOwnerAccess
{
    private const UPDATE_RIGHTS = [
        User::class => 'user_update',
        Event::class => 'event_update',
        Community::class => 'community_update',
        RelayPoint::class => 'relay_point_update',
        RelayPointType::class => 'relay_point_type_update',
        Campaign::class => 'campaign_update',
        Badge::class => 'badge_update',
        Editorial::class => 'editorial_update',
        Structure::class => 'structure_update',
    ];

    private const AUTHORED = [Event::class, Community::class, RelayPoint::class, Campaign::class];

    private $security;
    private $imageManager;

    public function __construct(Security $security, ImageManager $imageManager)
    {
        $this->security = $security;
        $this->imageManager = $imageManager;
    }

    public function canManageImage(Image $image): bool
    {
        try {
            return $this->canManageImagesOf($image->getRelayPointType() ?: $this->imageManager->getOwner($image));
        } catch (OwnerNotFoundException $exception) {
            return false;
        }
    }

    /**
     * @param null|object $owner
     */
    public function canManageImagesOf($owner): bool
    {
        $requester = $this->security->getUser();

        if ($requester instanceof User) {
            $author = $owner instanceof User ? $owner : ($this->isAuthored($owner) ? $owner->getUser() : null);
            if ($author instanceof User && $author->getId() === $requester->getId()) {
                return true;
            }
        }

        foreach (self::UPDATE_RIGHTS as $class => $right) {
            if ($owner instanceof $class) {
                return $this->security->isGranted($right, $owner);
            }
        }

        return false;
    }

    private function isAuthored($owner): bool
    {
        foreach (self::AUTHORED as $class) {
            if ($owner instanceof $class) {
                return true;
            }
        }

        return false;
    }
}
