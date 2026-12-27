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
use App\User\Entity\User;
use App\User\Repository\UserRepository;
use Symfony\Component\Serializer\Exception\NotNormalizableValueException;
use Symfony\Component\Serializer\Normalizer\AbstractNormalizer;
use Symfony\Component\Serializer\Normalizer\ContextAwareDenormalizerInterface;

/**
 * Reads an existing user nested in another resource as a link to this user: its other fields are ignored.
 * An account can be changed only through the operations of the User resource, which check the rights on it.
 */
final class NestedUserDenormalizer implements ContextAwareDenormalizerInterface
{
    private $iriConverter;
    private $userRepository;

    public function __construct(IriConverterInterface $iriConverter, UserRepository $userRepository)
    {
        $this->iriConverter = $iriConverter;
        $this->userRepository = $userRepository;
    }

    public function supportsDenormalization($data, $type, $format = null, array $context = [])
    {
        return User::class === $type
            && is_array($data)
            && isset($data[$this->identifierKey($format)])
            && true === ($context['api_allow_update'] ?? null)
            && !isset($context[AbstractNormalizer::OBJECT_TO_POPULATE]);
    }

    public function denormalize($data, $type, $format = null, array $context = [])
    {
        $identifier = $data[$this->identifierKey($format)];
        $user = is_numeric($identifier)
            ? $this->userRepository->find((int) $identifier)
            : $this->iriConverter->getItemFromIri((string) $identifier, ['fetch_data' => true]);

        if (!$user instanceof User) {
            throw new NotNormalizableValueException('Unknown user.');
        }

        return $user;
    }

    private function identifierKey(?string $format): string
    {
        return 'jsonld' === $format ? '@id' : 'id';
    }
}
