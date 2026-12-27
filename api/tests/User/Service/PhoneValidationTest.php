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

namespace App\User\Service;

use App\Action\Entity\Action;
use App\Action\Repository\ActionRepository;
use App\App\Entity\App;
use App\Security\AttemptLimiter;
use App\User\Controller\UserCheckPhoneToken;
use App\User\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

/**
 * @internal
 *
 * @coversNothing
 */
class PhoneValidationTest extends TestCase
{
    private $limiter;

    protected function setUp(): void
    {
        $this->limiter = new AttemptLimiter(new ArrayAdapter());
    }

    public function testTheCodeValidatesThePhoneOfTheConnectedUserOnce(): void
    {
        $user = $this->user('0600000000', '1234');

        $response = $this->check($user, '0600000000', '1234');

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(['id', 'phoneValidatedDate'], array_keys(json_decode($response->getContent(), true)));
        $this->assertNotNull($user->getPhoneValidatedDate());
        $this->assertSame('{}', $this->check($user, '0600000000', '1234')->getContent());
    }

    /**
     * @dataProvider refusals
     */
    public function testAnythingElseIsRefused(?string $expected, ?string $telephone, ?string $code): void
    {
        $user = $this->user('0600000000', $expected);

        $response = $this->check($user, $telephone, $code);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('{}', $response->getContent());
        $this->assertNull($user->getPhoneValidatedDate());
    }

    public function refusals(): array
    {
        return [
            'no code expected, none given' => [null, '0600000000', null],
            'no code given' => ['1234', '0600000000', null],
            'empty code' => ['1234', '0600000000', ''],
            'wrong code' => ['1234', '0600000000', '4321'],
            'phone of somebody else' => ['1234', '0611111111', '1234'],
            'no phone' => ['1234', null, '1234'],
        ];
    }

    public function testAnApplicationCannotValidateAPhone(): void
    {
        $this->expectException(AccessDeniedException::class);
        $this->check(new App(), '0600000000', '1234');
    }

    public function testTheCodeCannotBeGuessed()
    {
        $user = $this->user('0600000000', '1234');
        for ($i = 0; $i < AttemptLimiter::MAX_FAILURES; ++$i) {
            $this->check($user, '0600000000', '0000');
        }
        $this->check($user, '0600000000', '1234');

        $this->assertNull($user->getPhoneValidatedDate());
    }

    private function user(string $telephone, ?string $code): User
    {
        $user = new User();
        $user->setTelephone($telephone);
        $user->setPhoneToken($code);

        return $user;
    }

    private function check($requester, ?string $telephone, ?string $code)
    {
        $actionRepository = $this->createMock(ActionRepository::class);
        $actionRepository->method('findOneBy')->willReturn(new Action());

        $reflection = new \ReflectionClass(UserManager::class);
        $userManager = $reflection->newInstanceWithoutConstructor();
        foreach ([
            'entityManager' => $this->createMock(EntityManagerInterface::class),
            'eventDispatcher' => $this->createMock(EventDispatcherInterface::class),
            'actionRepository' => $actionRepository,
        ] as $name => $value) {
            $property = $reflection->getProperty($name);
            $property->setAccessible(true);
            $property->setValue($userManager, $value);
        }

        $security = $this->createMock(Security::class);
        $security->method('getUser')->willReturn($requester);
        $data = new User();
        $data->setTelephone($telephone);
        $data->setPhoneToken($code);

        return (new UserCheckPhoneToken($userManager, $security, $this->limiter))($data);
    }
}
