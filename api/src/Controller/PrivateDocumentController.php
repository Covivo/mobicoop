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

namespace App\Controller;

use App\Upload\Service\PrivateDocumentManager;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\ResponseHeaderBag;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PrivateDocumentController
{
    private const INLINE_TYPES = [
        'pdf' => 'application/pdf',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'png' => 'image/png',
        'gif' => 'image/gif',
    ];

    public function show(string $type, string $fileName, Request $request, PrivateDocumentManager $privateDocumentManager): BinaryFileResponse
    {
        $expires = $request->query->get('expires');
        $signature = $request->query->get('signature');

        $path = is_string($expires) && is_string($signature)
            ? $privateDocumentManager->getPath($type, $fileName, (int) $expires, $signature)
            : null;
        if (is_null($path)) {
            throw new NotFoundHttpException('Document not found');
        }

        $contentType = self::INLINE_TYPES[strtolower(pathinfo($path, PATHINFO_EXTENSION))] ?? null;

        $response = new BinaryFileResponse($path, 200, [
            'Content-Type' => $contentType ?? 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
        ], false);
        $response->headers->set('Cache-Control', 'private, no-store');
        $response->headers->set('Content-Disposition', is_null($contentType) ? ResponseHeaderBag::DISPOSITION_ATTACHMENT : ResponseHeaderBag::DISPOSITION_INLINE);

        return $response;
    }
}
