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

namespace App\Security;

use ApiPlatform\Core\Annotation\ApiResource;
use App\Action\Repository\ActionRepository;
use App\Auth\Service\AuthManager;
use App\User\Entity\User;
use App\User\Service\UserManager;
use Doctrine\Common\Annotations\AnnotationReader;
use Doctrine\ORM\EntityManagerInterface;
use Gesdinet\JWTRefreshTokenBundle\Model\RefreshTokenManagerInterface;
use Lexik\Bundle\JWTAuthenticationBundle\Services\JWTTokenManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * @internal
 *
 * @coversNothing
 */
class TokenLoginTest extends TestCase
{
    private const VALIDITY = 3600;

    /**
     * @dataProvider invalidTokenBodies
     */
    public function testTokenLoginRefusesInvalidBodiesWithoutSearchingAUser(string $body)
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('getRepository');
        $authenticator = $this->tokenAuthenticator($em);

        $credentials = $authenticator->getCredentials($this->request($body));

        $this->assertNull($credentials);
        $this->assertNull($authenticator->getUser($credentials, $this->createMock(UserProviderInterface::class)));
    }

    public function invalidTokenBodies(): array
    {
        return [
            [''], ['{}'], ['[]'], ['{"passwordToken":null}'], ['{"passwordToken":""}'], ['{"passwordToken":[null]}'],
            ['{"passwordToken":{"a":null}}'], ['{"passwordToken":true}'], ['{"email":"a@example.com","emailToken":[null]}'],
            ['{"email":["a@example.com"],"emailToken":"123456"}'], ['{"emailToken":"123456"}'],
        ];
    }

    /**
     * @dataProvider passwordTokens
     */
    public function testPasswordTokenMustMatchAndBeRecent(?string $stored, string $sent, ?int $age, bool $expected)
    {
        $user = $this->createMock(User::class);
        $user->method('getPwdToken')->willReturn($stored);
        $user->method('getPwdTokenDate')->willReturn(is_null($age) ? null : new \DateTime('-'.$age.' seconds'));

        $authenticator = $this->tokenAuthenticator($this->createMock(EntityManagerInterface::class));

        $this->assertSame($expected, $authenticator->checkCredentials(['passwordToken' => $sent], $user));
    }

    public function passwordTokens(): array
    {
        return [
            'valid' => ['token', 'token', 60, true],
            'expired' => ['token', 'token', self::VALIDITY + 60, false],
            'without date' => ['token', 'token', null, false],
            'different' => ['token', 'other', 60, false],
            'no pending request' => [null, 'token', 60, false],
        ];
    }

    /**
     * @dataProvider invalidDelegateBodies
     */
    public function testDelegateLoginRefusesInvalidBodiesWithoutSearchingAUser(string $body)
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects($this->never())->method('getRepository');
        $authenticator = new DelegateAuthenticator(
            $em,
            $this->createMock(JWTTokenManagerInterface::class),
            $this->createMock(RefreshTokenManagerInterface::class),
            $this->createMock(ParameterBagInterface::class),
            $this->createMock(UserManager::class),
            $this->createMock(AuthManager::class),
            $this->createMock(EventDispatcherInterface::class)
        );

        $credentials = $authenticator->getCredentials($this->request($body));

        $this->assertNull($credentials);
        $this->assertNull($authenticator->getUser($credentials, $this->createMock(UserProviderInterface::class)));
    }

    public function invalidDelegateBodies(): array
    {
        return [
            [''], ['{}'], ['{"username":"a","username_delegate":"b"}'],
            ['{"username":[null],"username_delegate":"b","password":"c"}'],
            ['{"username":"a","username_delegate":[null],"password":"c"}'],
        ];
    }

    public function testAdminUserListingRequiresTheRightToListUsers()
    {
        $resource = (new AnnotationReader())->getClassAnnotation(new \ReflectionClass(User::class), ApiResource::class);

        $this->assertSame("is_granted('admin_user_list',object)", $resource->collectionOperations['accessAdmin']['security'] ?? null);
    }

    private function tokenAuthenticator(EntityManagerInterface $em): TokenAuthenticator
    {
        return new TokenAuthenticator(
            $em,
            $this->createMock(JWTTokenManagerInterface::class),
            $this->createMock(RefreshTokenManagerInterface::class),
            $this->createMock(ParameterBagInterface::class),
            $this->createMock(ActionRepository::class),
            $this->createMock(EventDispatcherInterface::class),
            self::VALIDITY
        );
    }

    private function request(string $body): Request
    {
        return new Request([], [], [], [], [], [], $body);
    }
}
