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

namespace App\Auth\Rule;

use App\Auth\Entity\AuthItem;
use App\Match\Entity\Mass;
use App\User\Entity\User;
use PHPUnit\Framework\TestCase;

/**
 * @internal
 *
 * @coversDefaultClass \App\Auth\Rule\MassAuthor
 */
class MassAuthorTest extends TestCase
{
    public function testOnlyTheAuthorOfAMassIsAccepted()
    {
        $author = $this->user(1);
        $mass = new Mass();
        $mass->setUser($author);

        $this->assertTrue((new MassAuthor())->execute($author, new AuthItem(), ['mass' => $mass]));
        $this->assertFalse((new MassAuthor())->execute($this->user(2), new AuthItem(), ['mass' => $mass]));
        $this->assertFalse((new MassAuthor())->execute($author, new AuthItem(), []));
    }

    private function user(int $id): User
    {
        $user = $this->createMock(User::class);
        $user->method('getId')->willReturn($id);

        return $user;
    }
}
