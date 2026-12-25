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

namespace App\Upload\Service;

use Symfony\Component\HttpFoundation\File\File;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpKernel\Exception\UnsupportedMediaTypeHttpException;

/**
 * Decides whether a file sent by a user may be stored under the public upload folder.
 *
 * Only the extensions listed for a profile are accepted, whatever the web server is able to execute.
 */
class UploadedFileChecker
{
    public const PROFILE_IMAGE = 'image';
    public const PROFILE_DOCUMENT = 'document';
    public const PROFILE_DATA = 'data';

    private const EXTENSIONS = [
        self::PROFILE_IMAGE => ['jpg', 'jpeg', 'jpe', 'jfif', 'png', 'gif', 'webp'],
        self::PROFILE_DOCUMENT => ['pdf', 'jpg', 'jpeg', 'jpe', 'jfif', 'png', 'gif', 'webp', 'bmp', 'heic'],
        self::PROFILE_DATA => ['csv', 'txt', 'xml', 'json', 'zip'],
    ];

    private const IMAGE_MIME_TYPES = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];

    private const FORBIDDEN_NAME_PART = '/^(ph(p\d*|tml|ar|ps|t)|p?html?|shtml|cgi|pl|py|sh|asp|aspx|jsp|htaccess|htpasswd)$/i';

    /**
     * Check the file and return the extension to store it with.
     *
     * @throws UnsupportedMediaTypeHttpException if the file is not accepted for the profile
     */
    public function check(File $file, string $profile): string
    {
        if (!isset(self::EXTENSIONS[$profile])) {
            throw new \InvalidArgumentException('Unknown upload profile '.$profile);
        }

        $extension = $this->getExtension($file);
        if (!in_array($extension, self::EXTENSIONS[$profile], true)) {
            throw new UnsupportedMediaTypeHttpException('File extension not allowed');
        }

        if (self::PROFILE_IMAGE === $profile && !in_array($file->getMimeType(), self::IMAGE_MIME_TYPES, true)) {
            throw new UnsupportedMediaTypeHttpException('File content is not an allowed image');
        }

        return $extension;
    }

    /**
     * Check a base name, without its final extension, and return it stripped of any folder.
     *
     * @throws UnsupportedMediaTypeHttpException if the name is empty, hidden or contains an executable extension
     */
    public function checkName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));

        if ('' === $name || '.' === $name[0] || preg_match('/[\x00-\x1f]/', $name)) {
            throw new UnsupportedMediaTypeHttpException('File name not allowed');
        }

        foreach (array_slice(explode('.', $name), 1) as $part) {
            if (preg_match(self::FORBIDDEN_NAME_PART, trim($part))) {
                throw new UnsupportedMediaTypeHttpException('File name not allowed');
            }
        }

        return $name;
    }

    private function getExtension(File $file): string
    {
        $extension = $file instanceof UploadedFile ? $file->getClientOriginalExtension() : $file->getExtension();

        return strtolower('' !== $extension ? $extension : (string) $file->guessExtension());
    }
}
