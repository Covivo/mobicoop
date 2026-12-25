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

namespace App\Upload\Naming;

use App\Upload\Service\UploadedFileChecker;
use Symfony\Component\PropertyAccess\PropertyAccess;
use Vich\UploaderBundle\Exception\NameGenerationException;
use Vich\UploaderBundle\Mapping\PropertyMapping;
use Vich\UploaderBundle\Naming\ConfigurableInterface;
use Vich\UploaderBundle\Naming\NamerInterface;

/**
 * Names an uploaded file after a property of its owner, and refuses the files its profile does not allow.
 *
 * Every upload mapping must use this namer: it is the last check before the file is written in a public folder.
 */
class RestrictedPropertyNamer implements NamerInterface, ConfigurableInterface
{
    private $checker;
    private $property;
    private $profile;

    public function __construct(UploadedFileChecker $checker)
    {
        $this->checker = $checker;
    }

    public function configure(array $options): void
    {
        if (empty($options['property']) || empty($options['profile'])) {
            throw new \InvalidArgumentException('Options "property" and "profile" are required');
        }

        $this->property = $options['property'];
        $this->profile = $options['profile'];
    }

    public function name($object, PropertyMapping $mapping): string
    {
        $extension = $this->checker->check($mapping->getFile($object), $this->profile);
        $name = (string) PropertyAccess::createPropertyAccessor()->getValue($object, $this->property);

        if ('' === $name) {
            throw new NameGenerationException(sprintf('File name could not be generated: property %s is empty.', $this->property));
        }

        return $this->checker->checkName($name).'.'.$extension;
    }
}
