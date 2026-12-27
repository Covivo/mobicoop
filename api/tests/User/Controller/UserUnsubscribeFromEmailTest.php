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

namespace App\User\Controller;

use App\User\Entity\User;
use App\User\Repository\UserRepository;
use App\User\Service\UserManager;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * @internal
 *
 * @coversDefaultClass \App\User\Controller\UserUnsubscribeFromEmail
 */
class UserUnsubscribeFromEmailTest extends TestCase
{
    public function testOnlyTheMessageIsReturned(): void
    {
        $user = new User();
        $user->setEmail('owner@example.org');
        $user->setUnsubscribeMessage('done');
        $userRepository = $this->createMock(UserRepository::class);
        $userRepository->method('findOneBy')->with(['unsubscribeToken' => 'token'])->willReturn($user);
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->once())->method('unsubscribeFromEmail')->with($user)->willReturn($user);

        $response = (new UserUnsubscribeFromEmail($userManager, $userRepository))($this->request('{"unsubscribeToken":"token","password":"other"}'));

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('{"unsubscribeMessage":"done"}', $response->getContent());
    }

    /**
     * @dataProvider missingTokens
     */
    public function testATokenIsRequired(string $body): void
    {
        $userRepository = $this->createMock(UserRepository::class);
        $userRepository->expects($this->never())->method('findOneBy');
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->never())->method('unsubscribeFromEmail');

        $this->expectException(NotFoundHttpException::class);
        (new UserUnsubscribeFromEmail($userManager, $userRepository))($this->request($body));
    }

    public function missingTokens(): array
    {
        return [[''], ['{}'], ['"token"'], ['{"unsubscribeToken":null}'], ['{"unsubscribeToken":""}'], ['{"unsubscribeToken":["token"]}']];
    }

    private function request(string $body): Request
    {
        return new Request([], [], [], [], [], [], $body);
    }
}
