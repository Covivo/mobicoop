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

namespace App\User\Entity;

use Doctrine\Common\Annotations\AnnotationReader;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @internal
 *
 * @coversDefaultClass \App\User\Entity\User
 */
class UserSelfUpdateTest extends TestCase
{
    /**
     * @dataProvider fields
     */
    public function testAUserCannotWriteWhatThePlatformChecks(string $field)
    {
        $groups = (new AnnotationReader())->getPropertyAnnotation(new \ReflectionProperty(User::class, $field), Groups::class);

        $this->assertNotContains('write', $groups->getGroups());
    }

    public function fields(): array
    {
        return array_map(function (string $field) { return [$field]; }, [
            'validatedDate', 'phoneValidatedDate', 'identityStatus', 'parentalConsentDate', 'parentalConsentUuid',
            'solidaryStructures', 'operates', 'oldEmail', 'oldTelephone', 'oldDrivingLicenceNumber', 'oldHomeAddress',
        ]);
    }
}
