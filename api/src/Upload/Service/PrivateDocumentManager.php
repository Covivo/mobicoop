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

use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

/**
 * Gives access to the documents kept out of the public folder, through signed links that expire.
 * A link is only handed out in a response whose access is already controlled.
 */
class PrivateDocumentManager
{
    public const IDENTITY_PROOF = 'identity-proof';
    public const SOLIDARY_PROOF = 'solidary-proof';

    public const ROUTE = 'private_document';
    public const LINK_VALIDITY = 3600;

    private const FOLDERS = [
        self::IDENTITY_PROOF => 'users/proofs/',
        self::SOLIDARY_PROOF => 'solidary/proofs/',
    ];

    private $folder;
    private $urlGenerator;
    private $secret;

    /**
     * @param string $folder Folder of the private documents
     */
    public function __construct(string $folder, UrlGeneratorInterface $urlGenerator, string $secret)
    {
        $this->folder = rtrim($folder, '/').'/';
        $this->urlGenerator = $urlGenerator;
        $this->secret = $secret;
    }

    /**
     * @return null|string A temporary link on the API that receives the current request
     */
    public function getUrl(string $type, ?string $fileName): ?string
    {
        if (is_null($fileName) || '' === $fileName || $fileName !== basename($fileName)) {
            return null;
        }
        $expires = time() + self::LINK_VALIDITY;

        return $this->urlGenerator->generate(self::ROUTE, [
            'type' => $type,
            'fileName' => $fileName,
            'expires' => $expires,
            'signature' => $this->sign($type, $fileName, $expires),
        ], UrlGeneratorInterface::ABSOLUTE_URL);
    }

    /**
     * @return null|string The path of the document, null if the link is not valid or the document does not exist
     */
    public function getPath(string $type, string $fileName, int $expires, string $signature): ?string
    {
        if (
            !isset(self::FOLDERS[$type])
            || $expires < time()
            || !hash_equals($this->sign($type, $fileName, $expires), $signature)
            || $fileName !== basename($fileName)
        ) {
            return null;
        }
        $path = $this->folder.self::FOLDERS[$type].$fileName;

        return is_file($path) ? $path : null;
    }

    private function sign(string $type, string $fileName, int $expires): string
    {
        return hash_hmac('sha256', json_encode(['private-document', $type, $fileName, $expires]), $this->secret);
    }
}
