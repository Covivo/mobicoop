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

use App\App\Entity\App;
use App\Community\Entity\Community;
use App\Event\Entity\Event;
use App\Gamification\Entity\Badge;
use App\Image\Entity\Image;
use App\Image\Exception\OwnerNotFoundException;
use App\User\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Security;

/**
 * @internal
 *
 * @coversNothing
 */
class ImageOwnerAccessTest extends TestCase
{
    /**
     * @dataProvider owners
     */
    public function testImagesFollowTheRightsOnTheirOwner(string $ownerClass, int $authorId, ?string $grantedRight, bool $expected)
    {
        $requester = $this->user(1);
        $owner = User::class === $ownerClass ? $this->user($authorId) : $this->createMock($ownerClass);
        if (method_exists($ownerClass, 'getUser')) {
            $owner->method('getUser')->willReturn($this->user($authorId));
        }

        $this->assertSame($expected, $this->access($requester, $grantedRight)->canManageImagesOf($owner));
    }

    public function owners(): array
    {
        return [
            'own profile' => [User::class, 1, null, true],
            'other profile' => [User::class, 2, null, false],
            'other profile, allowed' => [User::class, 2, 'user_update', true],
            'own event' => [Event::class, 1, null, true],
            'other event' => [Event::class, 2, null, false],
            'other event, unrelated right' => [Event::class, 2, 'user_update', false],
            'own community' => [Community::class, 1, null, true],
            'other community, allowed' => [Community::class, 2, 'community_update', true],
            'badge' => [Badge::class, 1, null, false],
            'badge, allowed' => [Badge::class, 1, 'badge_update', true],
        ];
    }

    public function testAnApplicationIsNotTheUserWithTheSameId()
    {
        $app = $this->createMock(App::class);
        $app->method('getId')->willReturn(1);

        $this->assertFalse($this->access($app, null)->canManageImagesOf($this->user(1)));
    }

    public function testAnImageWithoutOwnerCannotBeManaged()
    {
        $this->assertFalse($this->access($this->user(1), 'user_update')->canManageImage(new Image()));
        $this->assertFalse($this->access($this->user(1), 'user_update')->canManageImagesOf(null));
    }

    private function user(int $id): User
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($id);

        return $user;
    }

    private function access($requester, ?string $grantedRight): ImageOwnerAccess
    {
        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($requester);
        $security->method('isGranted')->willReturnCallback(function ($right) use ($grantedRight) {
            return $right === $grantedRight;
        });
        $imageManager = $this->createMock(ImageManager::class);
        $imageManager->method('getOwner')->willThrowException(new OwnerNotFoundException('none'));

        return new ImageOwnerAccess($security, $imageManager);
    }
}
