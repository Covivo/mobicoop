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

namespace App\Serializer;

use ApiPlatform\Core\Api\IriConverterInterface;
use App\Carpool\Entity\Proposal;
use App\User\Entity\User;
use App\User\Repository\UserRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;

/**
 * @internal
 *
 * @coversDefaultClass \App\Serializer\NestedUserDenormalizer
 */
class NestedUserDenormalizerTest extends TestCase
{
    private const NESTED = ['api_allow_update' => true];

    private $user;
    private $denormalizer;

    protected function setUp(): void
    {
        $this->user = new User();
        $this->user->setEmail('owner@example.org');
        $this->user->setPassword('hash');

        $iriConverter = $this->createMock(IriConverterInterface::class);
        $iriConverter->method('getItemFromIri')->willReturnMap([['/users/5', ['fetch_data' => true], $this->user], ['/proposals/5', ['fetch_data' => true], new Proposal()]]);
        $userRepository = $this->createMock(UserRepository::class);
        $userRepository->method('find')->willReturnMap([[5, $this->user], [6, null]]);

        $this->denormalizer = new NestedUserDenormalizer($iriConverter, $userRepository);
    }

    /**
     * @dataProvider nestedUsers
     *
     * @param mixed $identifier
     */
    public function testNestedUserIsOnlyALink(string $format, string $key, $identifier): void
    {
        $data = [$key => $identifier, 'email' => 'other@example.org', 'password' => 'other'];

        $this->assertTrue($this->denormalizer->supportsDenormalization($data, User::class, $format, self::NESTED));
        $this->assertSame($this->user, $this->denormalizer->denormalize($data, User::class, $format, self::NESTED));
        $this->assertSame('owner@example.org', $this->user->getEmail());
        $this->assertSame('hash', $this->user->getPassword());
    }

    public function nestedUsers(): array
    {
        return [['jsonld', '@id', '/users/5'], ['json', 'id', 5], ['json', 'id', '5'], ['json', 'id', '/users/5'], ['xml', 'id', '5']];
    }

    public function testTheUserResourceItselfIsStillWritten(): void
    {
        $context = self::NESTED + ['object_to_populate' => $this->user];

        $this->assertFalse($this->denormalizer->supportsDenormalization(['id' => 5], User::class, 'json', $context));
        $this->assertFalse($this->denormalizer->supportsDenormalization(['id' => 5], User::class, 'json', ['api_allow_update' => false]));
        $this->assertFalse($this->denormalizer->supportsDenormalization(['email' => 'new@example.org'], User::class, 'json', self::NESTED));
        $this->assertFalse($this->denormalizer->supportsDenormalization(['id' => 5], Proposal::class, 'json', self::NESTED));
    }

    public function testUnknownUserIsRefused(): void
    {
        $this->expectException(NotNormalizableValueException::class);
        $this->denormalizer->denormalize(['id' => 6], User::class, 'json', self::NESTED);
    }

    public function testAnotherResourceIsNotAUser(): void
    {
        $this->expectException(NotNormalizableValueException::class);
        $this->denormalizer->denormalize(['@id' => '/proposals/5'], User::class, 'jsonld', self::NESTED);
    }
}
