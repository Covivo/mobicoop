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

namespace App\Community\Admin\Controller;

use App\Community\Admin\Service\CommunitySecurityManager;
use App\Community\Entity\Community;
use App\Community\Entity\CommunitySecurity;
use App\Community\Repository\CommunityRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

/**
 * @internal
 *
 * @coversDefaultClass \App\Community\Admin\Controller\CreateCommunitySecurityAction
 */
class CreateCommunitySecurityActionTest extends TestCase
{
    public function testAManagerOfTheCommunityReplacesItsFile(): void
    {
        $this->assertInstanceOf(CommunitySecurity::class, $this->send(new Community(), true, 1));
    }

    public function testAnyoneElseIsRefused(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->send(new Community(), false, 0);
    }

    public function testAnUnknownCommunityIsRefused(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->send(null, true, 0);
    }

    private function send(?Community $community, bool $granted, int $created)
    {
        $manager = $this->createMock(CommunitySecurityManager::class);
        $manager->expects($this->exactly($created))->method('createSecurity')->willReturn(new CommunitySecurity());
        $repository = $this->createMock(CommunityRepository::class);
        $repository->method('find')->with(7)->willReturn($community);
        $security = $this->createMock(Security::class);
        $security->method('isGranted')->with('admin_community_update', $community)->willReturn($granted);

        $file = new UploadedFile(__FILE__, 'members.csv', null, null, true);

        return (new CreateCommunitySecurityAction($manager, $repository, $security))(new Request([], ['communityId' => '7'], [], [], ['file' => $file]));
    }
}
