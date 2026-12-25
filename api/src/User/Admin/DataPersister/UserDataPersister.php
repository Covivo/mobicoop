<?php
/**
 * Copyright (c) 2020, MOBICOOP. All rights reserved.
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

namespace App\User\Admin\DataPersister;

use ApiPlatform\Core\DataPersister\ContextAwareDataPersisterInterface;
use App\Auth\ServiceAdmin\AuthManager;
use App\User\Admin\Service\UserManager;
use App\User\Entity\User;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Data persister for User in administration context.
 */
final class UserDataPersister implements ContextAwareDataPersisterInterface
{
    private $request;
    private $userManager;
    private $authManager;

    public function __construct(RequestStack $requestStack, UserManager $userManager, AuthManager $authManager)
    {
        $this->request = $requestStack->getCurrentRequest();
        $this->userManager = $userManager;
        $this->authManager = $authManager;
    }

    public function supports($data, array $context = []): bool
    {
        if ($data instanceof User) {
            switch ($context) {
                case isset($context['collection_operation_name']):
                    return 'ADMIN_post' == $context['collection_operation_name'];

                    break;

                case isset($context['item_operation_name']):
                    return 'ADMIN_patch' == $context['item_operation_name'] || 'ADMIN_delete' == $context['item_operation_name'];

                    break;

                default:
                    return false;

                    break;
            }
        } else {
            return false;
        }
    }

    public function persist($data, array $context = [])
    {
        if (isset($context['collection_operation_name']) && 'ADMIN_post' == $context['collection_operation_name']) {
            $this->authManager->checkGrantable($this->getRoleIds($data->getRolesTerritory()));
            $data = $this->userManager->addUser($data);
        } elseif (isset($context['item_operation_name']) && 'ADMIN_patch' == $context['item_operation_name']) {
            // for a patch operation, we update only some fields, we pass them to the method for further checkings
            $fields = json_decode($this->request->getContent(), true);
            if (isset($fields['rolesTerritory'])) {
                $this->authManager->checkGrantable($this->getRoleIds($fields['rolesTerritory']), $this->getHeldRoleIds($data));
            }
            $data = $this->userManager->patchUser($data, $fields);
        }

        return $data;
    }

    public function remove($data, array $context = [])
    {
        if (isset($context['item_operation_name']) && 'ADMIN_delete' == $context['item_operation_name']) {
            return $this->userManager->deleteUser($data);
        }
    }

    private function getRoleIds(?array $rolesTerritory): array
    {
        return array_map(function ($roleTerritory) {
            return $roleTerritory['role'] ?? null;
        }, $rolesTerritory ?? []);
    }

    private function getHeldRoleIds(User $user): array
    {
        return array_map(function ($userAuthAssignment) {
            return $userAuthAssignment->getAuthItem()->getId();
        }, $user->getUserAuthAssignments());
    }
}
