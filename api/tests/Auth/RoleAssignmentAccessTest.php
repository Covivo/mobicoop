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

namespace App\Auth;

use ApiPlatform\Core\Annotation\ApiResource;
use App\Auth\Entity\AuthItem;
use App\Auth\Entity\UserAuthAssignment;
use App\Auth\Repository\AuthItemRepository;
use App\Auth\Security\UserAuthAssignmentVoter;
use App\Auth\Service\AuthManager;
use App\Auth\ServiceAdmin\AuthManager as AdminAuthManager;
use App\User\Admin\DataPersister\UserDataPersister;
use App\User\Admin\Service\UserManager;
use App\User\Entity\User;
use Doctrine\Common\Annotations\AnnotationReader;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Serializer\Annotation\Groups;

/**
 * @internal
 *
 * @coversNothing
 */
class RoleAssignmentAccessTest extends TestCase
{
    public function testEveryRoleAssignmentOperationRequiresTheRightToAssign()
    {
        $resource = (new AnnotationReader())->getClassAnnotation(new \ReflectionClass(UserAuthAssignment::class), ApiResource::class);
        $operations = array_merge(array_values($resource->collectionOperations), array_values($resource->itemOperations));

        $this->assertCount(5, $operations);
        foreach ($operations as $operation) {
            $this->assertSame("is_granted('auth_item_assign',object)", $operation['security'] ?? null);
        }
    }

    public function testRolesCannotBeWrittenThroughTheUserResource()
    {
        $groups = (new AnnotationReader())->getPropertyAnnotation(new \ReflectionProperty(User::class, 'userAuthAssignments'), Groups::class);

        $this->assertSame(['readUser'], $groups->getGroups());
    }

    /**
     * @dataProvider rights
     */
    public function testVoterFollowsTheRightToAssign(bool $authorized, int $vote)
    {
        $authManager = $this->createMock(AuthManager::class);
        $authManager->method('isAuthorized')->with('auth_item_assign')->willReturn($authorized);

        $voter = new UserAuthAssignmentVoter($authManager);

        $this->assertSame($vote, $voter->vote($this->createMock(TokenInterface::class), null, ['auth_item_assign']));
        $this->assertSame(UserAuthAssignmentVoter::ACCESS_ABSTAIN, $voter->vote($this->createMock(TokenInterface::class), null, ['user_read']));
    }

    public function rights(): array
    {
        return [[true, UserAuthAssignmentVoter::ACCESS_GRANTED], [false, UserAuthAssignmentVoter::ACCESS_DENIED]];
    }

    public function testAnAdministratorCannotCreateASuperAdministrator()
    {
        $user = new User();
        $user->setRolesTerritory([['role' => AuthItem::ROLE_SUPER_ADMIN]]);
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->never())->method('addUser');

        $this->expectException(AccessDeniedHttpException::class);
        $this->persister($userManager, AuthItem::ROLE_ADMIN)->persist($user, ['collection_operation_name' => 'ADMIN_post']);
    }

    public function testAnAdministratorCannotPromoteAUser()
    {
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->never())->method('patchUser');

        $this->expectException(AccessDeniedHttpException::class);
        $this->persister($userManager, AuthItem::ROLE_ADMIN, [['role' => AuthItem::ROLE_SUPER_ADMIN]])
            ->persist($this->userWith(AuthItem::ROLE_USER_REGISTERED_FULL), ['item_operation_name' => 'ADMIN_patch']);
    }

    public function testRolesAlreadyHeldAreKept()
    {
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->once())->method('patchUser')->willReturnArgument(0);

        $this->persister($userManager, AuthItem::ROLE_ADMIN, [['role' => AuthItem::ROLE_COMMUNITY_MANAGER], ['role' => AuthItem::ROLE_ADMIN]])
            ->persist($this->userWith(AuthItem::ROLE_COMMUNITY_MANAGER), ['item_operation_name' => 'ADMIN_patch']);
    }

    public function testASuperAdministratorCanPromoteAUser()
    {
        $userManager = $this->createMock(UserManager::class);
        $userManager->expects($this->once())->method('patchUser')->willReturnArgument(0);

        $this->persister($userManager, AuthItem::ROLE_SUPER_ADMIN, [['role' => AuthItem::ROLE_SUPER_ADMIN]])
            ->persist($this->userWith(AuthItem::ROLE_USER_REGISTERED_FULL), ['item_operation_name' => 'ADMIN_patch']);
    }

    private function persister(UserManager $userManager, int $requesterRole, array $rolesTerritory = []): UserDataPersister
    {
        $requestStack = new RequestStack();
        $requestStack->push(new Request([], [], [], [], [], [], json_encode(['rolesTerritory' => $rolesTerritory])));

        $authManager = $this->createMock(AuthManager::class);
        $authManager->method('getAuthItems')->willReturn([['id' => $this->role($requesterRole), 'name' => 'role']]);

        return new UserDataPersister(
            $requestStack,
            $userManager,
            new AdminAuthManager($this->createMock(EntityManagerInterface::class), $authManager, $this->createMock(AuthItemRepository::class))
        );
    }

    private function userWith(int $roleId): User
    {
        $assignment = new UserAuthAssignment();
        $assignment->setAuthItem($this->role($roleId));
        $user = new User();
        $user->addUserAuthAssignment($assignment);

        return $user;
    }

    private function role(int $id): AuthItem
    {
        $role = $this->createMock(AuthItem::class);
        $role->method('getId')->willReturn($id);

        return $role;
    }
}
