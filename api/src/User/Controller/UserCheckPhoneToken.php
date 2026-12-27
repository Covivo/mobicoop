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
 **************************/

namespace App\User\Controller;

use App\Security\AttemptLimiter;
use App\User\Entity\User;
use App\User\Service\UserManager;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Security;

/**
 * Validates the phone number of the connected user, with the code sent to this number.
 *
 * @author Maxime Bardot <maxime.bardot@mobicoop.org>
 */
class UserCheckPhoneToken
{
    private $userManager;
    private $security;
    private $attemptLimiter;

    public function __construct(UserManager $userManager, Security $security, AttemptLimiter $attemptLimiter)
    {
        $this->userManager = $userManager;
        $this->security = $security;
        $this->attemptLimiter = $attemptLimiter;
    }

    public function __invoke(User $data): Response
    {
        $user = $this->security->getUser();
        if (!$user instanceof User) {
            throw new AccessDeniedException();
        }

        $subject = (string) $user->getId();
        if ($this->attemptLimiter->isBlocked('phone', $subject)) {
            return new JsonResponse();
        }
        if (!$this->userManager->checkPhoneToken($user, $data->getTelephone(), $data->getPhoneToken())) {
            $this->attemptLimiter->fail('phone', $subject);

            return new JsonResponse();
        }
        $this->attemptLimiter->reset('phone', $subject);

        return new JsonResponse([
            'id' => $user->getId(),
            'phoneValidatedDate' => $user->getPhoneValidatedDate()->format(\DateTime::ATOM),
        ], Response::HTTP_CREATED);
    }
}
