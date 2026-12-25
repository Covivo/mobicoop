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

use App\Controller\PrivateDocumentController;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGenerator;
use Symfony\Component\Routing\RequestContext;
use Symfony\Component\Routing\Route;
use Symfony\Component\Routing\RouteCollection;

/**
 * @internal
 *
 * @coversNothing
 */
class PrivateDocumentManagerTest extends TestCase
{
    private const NAME = '12-1700000000 é.pdf';

    private $folder;
    private $manager;

    protected function setUp(): void
    {
        $this->folder = sys_get_temp_dir().'/'.uniqid('documents');
        mkdir($this->folder.'/users/proofs', 0700, true);
        file_put_contents($this->folder.'/users/proofs/'.self::NAME, 'content');
        file_put_contents($this->folder.'/users/secret.txt', 'secret');
        $this->manager = new PrivateDocumentManager($this->folder, $this->urlGenerator('api.example.com'), 'secret');
    }

    protected function tearDown(): void
    {
        unlink($this->folder.'/users/proofs/'.self::NAME);
        unlink($this->folder.'/users/secret.txt');
        rmdir($this->folder.'/users/proofs');
        rmdir($this->folder.'/users');
        rmdir($this->folder);
    }

    public function testTheLinkTargetsTheApiThatReceivesTheRequest()
    {
        $this->assertStringStartsWith(
            'https://api.example.com/private-documents/identity-proof/12-1700000000%20%C3%A9.pdf?',
            $this->manager->getUrl(PrivateDocumentManager::IDENTITY_PROOF, self::NAME)
        );
    }

    public function testASignedLinkGivesTheDocument()
    {
        list($path, $query) = $this->link();

        $this->assertSame('/private-documents/identity-proof/'.self::NAME, $path);
        $response = $this->show(PrivateDocumentManager::IDENTITY_PROOF, self::NAME, $query);
        $this->assertSame($this->folder.'/users/proofs/'.self::NAME, $response->getFile()->getPathname());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    /**
     * @dataProvider invalidLinks
     */
    public function testAnyOtherLinkIsRefused(string $type, string $name, array $changes)
    {
        $this->expectException(NotFoundHttpException::class);
        $this->show($type, $name, array_merge($this->link()[1], $changes));
    }

    public function invalidLinks(): array
    {
        $type = PrivateDocumentManager::IDENTITY_PROOF;

        return [
            'unsigned' => [$type, self::NAME, ['signature' => null]],
            'wrong signature' => [$type, self::NAME, ['signature' => 'x']],
            'signature list' => [$type, self::NAME, ['signature' => ['x']]],
            'extended' => [$type, self::NAME, ['expires' => (string) (time() + 999999)]],
            'other document' => [$type, 'other.pdf', []],
            'other type' => [PrivateDocumentManager::SOLIDARY_PROOF, self::NAME, []],
            'unknown type' => ['payment', self::NAME, []],
        ];
    }

    public function testASignedLinkCannotLeaveTheFolderNorOutliveItsDate()
    {
        $this->assertNull($this->manager->getUrl(PrivateDocumentManager::IDENTITY_PROOF, '../secret.txt'));
        $valid = time() + 60;
        $signature = hash_hmac('sha256', json_encode(['private-document', PrivateDocumentManager::IDENTITY_PROOF, '../secret.txt', $valid]), 'secret');
        $this->assertNull($this->manager->getPath(PrivateDocumentManager::IDENTITY_PROOF, '../secret.txt', $valid, $signature));

        $expired = time() - 10;
        $signature = hash_hmac('sha256', json_encode(['private-document', PrivateDocumentManager::IDENTITY_PROOF, self::NAME, $expired]), 'secret');
        $this->assertNull($this->manager->getPath(PrivateDocumentManager::IDENTITY_PROOF, self::NAME, $expired, $signature));
        $this->assertNull($this->manager->getUrl(PrivateDocumentManager::IDENTITY_PROOF, null));
    }

    private function urlGenerator(string $host): UrlGenerator
    {
        $routes = new RouteCollection();
        $routes->add(PrivateDocumentManager::ROUTE, new Route('/private-documents/{type}/{fileName}'));

        return new UrlGenerator($routes, new RequestContext('', 'GET', $host, 'https'));
    }

    private function link(): array
    {
        $url = parse_url($this->manager->getUrl(PrivateDocumentManager::IDENTITY_PROOF, self::NAME));
        parse_str($url['query'], $query);

        return [rawurldecode($url['path']), $query];
    }

    private function show(string $type, string $name, array $query)
    {
        return (new PrivateDocumentController())->show($type, $name, new Request($query), $this->manager);
    }
}
