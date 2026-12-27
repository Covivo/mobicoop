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

namespace App\Carpool\Security;

use App\App\Entity\App;
use App\Carpool\Entity\Ask;
use App\User\Entity\User;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;

/**
 * @internal
 *
 * @coversDefaultClass \App\Carpool\Security\AskVoter
 */
class AskVoterTest extends TestCase
{
    public function testOnlyTheTwoCarpoolersReadThePayments(): void
    {
        $ask = $this->createMock(Ask::class);
        $ask->method('getUser')->willReturn($this->user(1));
        $ask->method('getUserRelated')->willReturn($this->user(2));

        $this->assertSame(AskVoter::ACCESS_GRANTED, $this->vote($this->user(1), $ask));
        $this->assertSame(AskVoter::ACCESS_GRANTED, $this->vote($this->user(2), $ask));
        $this->assertSame(AskVoter::ACCESS_DENIED, $this->vote($this->user(3), $ask));
        $this->assertSame(AskVoter::ACCESS_DENIED, $this->vote(new App(), $ask));
        $this->assertSame(AskVoter::ACCESS_DENIED, $this->vote($this->user(1), null));
    }

    private function vote($requester, $subject): int
    {
        $token = $this->createMock(TokenInterface::class);
        $token->method('getUser')->willReturn($requester);

        return (new AskVoter())->vote($token, $subject, [AskVoter::ASK_PAYMENT_READ]);
    }

    private function user(int $id): User
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($id);

        return $user;
    }
}
