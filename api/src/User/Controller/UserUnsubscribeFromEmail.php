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

use App\User\Repository\UserRepository;
use App\User\Service\UserManager;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Unsubscribes the owner of an unsubscribe token from the news. The token is the only proof of identity:
 * the response must not reveal anything about the account.
 *
 * @author Maxime Bardot <maxime.bardot@mobicoop.org>
 */
class UserUnsubscribeFromEmail
{
    private $userManager;
    private $userRepository;

    public function __construct(UserManager $userManager, UserRepository $userRepository)
    {
        $this->userManager = $userManager;
        $this->userRepository = $userRepository;
    }

    public function __invoke(Request $request): Response
    {
        $token = json_decode($request->getContent(), true)['unsubscribeToken'] ?? null;
        if (!is_string($token) || '' === trim($token) || !$user = $this->userRepository->findOneBy(['unsubscribeToken' => $token])) {
            throw new NotFoundHttpException('Unknown unsubscribe token');
        }

        return new JsonResponse(
            ['unsubscribeMessage' => $this->userManager->unsubscribeFromEmail($user)->getUnsubscribeMessage()],
            Response::HTTP_CREATED
        );
    }
}
